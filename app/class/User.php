<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception;

Class User{

    public $id = NULL;
    public $validation = true;
    public $firstName = NULL;
    public $surname = NULL;
    public $refferal = NULL;
    public $submitToken = NULL;
    public $name = NULL;
    public $telegram = NULL;
    public $email;
    public $password = NULL;
    public $authVia;

    public function setValidation(bool $value){
        $this->validation = $value;
    }

    public function setFirstName(string $value){
        if($this->validation){
            $validator = v::alnum()
                ->noWhitespace()
                ->length(1, 16)
                ->not(v::regex('/<.*>/'));

            if (!$validator->validate($value)) {
                throw new Exception("Username invalid");
            }
        }
        $this->firstName = $value;
    }

    public function setTelegram(string $value){
        if($this->validation){
            $value = str_replace("@", "", $value);

            if($value == ""){
                throw new Exception("Логин Telegram не введён");
            }

            if (!v::stringType()->noWhitespace()->length(3, 32)->validate($value)) {
                throw new Exception("Логин Telegram не может содержать пробелы и символы кроме a-z A-Z 0-9");
            }

            if (!preg_match("/^[a-zA-Z0-9_]{3,32}$/", $value)) {
                throw new Exception("Логин Telegram указан не верно");
            }
        }
        $this->telegram = $value;
    }

    public function setSurname(string $value){
        if($this->validation){
            $validator = v::alnum()
                ->noWhitespace()
                ->length(1, 16)
                ->not(v::regex('/<.*>/'));

            if (!$validator->validate($value)) {
                throw new Exception("Username invalid");
            }
        }
        $this->surname = $value;
    }

    public function setRefferal(string $value){
        if($this->validation){
            if(R::count("users", "id = :id", [":id" => $value]) < 1){
                throw new Exception("Refferal with this ID not found");
            }
        }
        $this->refferal = $value;
    }

    public function setEmail(string $value){
        if($this->validation){
            $value = mb_strtolower($value);
            if(!v::email()->validate($value)){
                throw new Exception("Email incorrect");
            }
        }
        $this->email = $value;
    }

    public function setName(string $value) {
        if($this->validation) {
            $validator = v::regex('/^[\p{L}]+$/u') // Allows Unicode letters (both Latin and Cyrillic)
                ->noWhitespace()
                ->length(1, 16)
                ->not(v::regex('/<.*>/'));
    
            if (!$validator->validate($value)) {
                throw new Exception("Name invalid");
            }
        }
        $this->name = $value;
    }    

    public function setPassword(string $value){
        if($this->validation){
            if(!v::length(8, 32)->validate($value)){
                throw new Exception("Password must be min 8 chars and max 32 chars");
            }
        }
        $this->password = password_hash($value, PASSWORD_DEFAULT);
    }

    public function setloginVia(string $value){
        if($this->validation){
            switch ($value) {
                case "email":
                    break;
                case "metamask/trustwallet":
                    break;
                case "coinbase":
                    break;
                default:
                    throw new Exception("Incorrect login method");
            }
        }
        $this->authVia = $value;
    }

    public function submitToken(){
        $this->submitToken = \SlimApp\Uuidv4::guidv4();
        return $this->submitToken;
    }

    public function getEmail(){
        return $this->email;
    }

    public function create(){
        $savedUser = R::dispense("users");
        $savedUser->email = $this->email;
        $savedUser->authVia = $this->authVia;
        $savedUser->password = $this->password;
        $savedUser->confirmed = false;
        $savedUser->verified = false;
        $savedUser->admin = false;
        $savedUser->telegram = NULL;
        $savedUser->ref = NULL;
        $savedUser->refBalance = 0;
        $savedUser->demo_balance = 1000;
        $savedUser->wallets = NULL;
        $savedUser->submitToken = $this->submitToken;
        $savedUser->blocked = false;
        $savedUser->created = date("Y-m-d H:i:s");
    
        // Store the user bean
        $this->id = R::store($savedUser); // RedBeanPHP should auto-generate the ID
    }    

    /*
        Функция для создания сессии
    */
    public static function createSession(\RedBeanPHP\OODBBean $user): void
    {
        $_SESSION['user'] = $user;

        $encrypt_key = \SlimApp\Uuidv4::guidv4();

        $encrypt_key .= password_hash($user->id, PASSWORD_DEFAULT);

        $_SESSION["encrypt_key"] = hash('sha512', $encrypt_key);
    }

    /*
        Функция для авторизации / входа через Google Oauth
    */
    public static function createUserFromGoogleOAuth(mixed $info): mixed
    {
        try {
            if(!$info){
                return false;
            }

            $sponsor = "LUNA";
            if(isset($_SESSION["ref"]["sponsor_nickname"])){
                $sponsor = $_SESSION["ref"]["sponsor_nickname"];
            }

            // Проверка на уникальность email
            $user = R::findOne('users', 'email = ?', [$info['email']]);
            if($user){
                // Пользователь с таким email уже существует, возвращаем его
                return $user;
            }

            // Создание нового пользователя
            $user = R::dispense('users');
            $user->confirmed = true;
            $user->oauth = "google";
            $user->sponsor = $sponsor;
            $user->nickname = NULL;
            $user->email = $info['email'];
            $user->password = password_hash(bin2hex(random_bytes(10)), PASSWORD_DEFAULT); // Генерируем случайный пароль
            $user->is_blocked = false;
            $user->tokens = NULL;
            $user->balance = 0;
            $user->frozen_balance = 0;
            // Данные пользовательского пользователя
            $user->telegram = NULL;
            // Добавление даты регистрации и поля для блокировки пользователя
            $user->created = date("Y-m-d H:i:s");
            R::store($user);

            return $user;
        } catch (Exception $e) {
            // В случае ошибки, вы можете залогировать ее здесь
        }
        return false;
    }

    public function export(){
        $exporteduser = R::findOne("users", "id = :id", [":id" => $this->id]);
        if(!empty($exporteduser->id)){
            return $exporteduser->export;
        }
        return false;
    }

    public static function login($recaptchaResponse, $email, $password, $google2FA)
    {

        R::begin();
        try{
			
			if(!User::recaptcha($recaptchaResponse)){
				throw new Exception("Enter captcha");
            }

            if(!v::email()->validate($email)){
                throw new Exception("Email entered incorrectly");
            }

            if(!v::stringVal()->length(6, 24)->validate($password)){
                throw new Exception("Password entered incorrectly");
            }

            $user = R::findOne("users", "email = ?", array($email));
			 
            if(empty($user->id)){
				throw new Exception("The user with this email address was not found or the password is incorrect");
			}

            if (!empty($user->second_factor_2fa)) {
                if (empty($google2FA)) {
                    throw new Exception("Enter 2FA code");
                }
                $ga = new PHPGangsta_GoogleAuthenticator();
                $oneCode = $ga->getCode($user->second_factor_2fa);
                if (!$ga->verifyCode($user->second_factor_2fa, $google2FA, 2)) {
                    throw new Exception("Code expired or incorrect");
                }
            }

            if (!password_verify($password, $user->password)){
                throw new Exception("The user with this email address was not found or the password is incorrect");
            }

            $_SESSION["user"] = $user->export();

			$msg = [
				"status" => "success",
				"msg" => "Authorization was successful"
			];

        }catch(Exception $e) {
            $msg = [
				"status" => "err",
				"msg" => $e->getMessage()
			];
            R::rollback();
        }

        return $msg;

    }

    public static function setNewPass($recaptchaResponse, $token, $password){
        
        R::begin();
        try{
			
			if(!User::recaptcha($recaptchaResponse)){
			 	throw new Exception("Enter captcha");
            }

            if(!v::stringVal()->length(1, 256)->validate($token)){
                throw new Exception("Request a link again or contact support");
            }

            if(!v::stringVal()->length(6, 24)->validate($password)){
                throw new Exception("Password must be at least 6 characters and no longer than 24 characters");
            }

            $user = R::findOne("users", "confirm_token = ?", array($token));
			 
            if(empty($user->id)){
				throw new Exception("Link expired, please request a link again or contact support");
			}
                
            if($user->confirm_token !== $token){
				throw new Exception("Link expired, please request a link again or contact support");
			}

            $user -> password = password_hash($password, PASSWORD_DEFAULT);
            $user -> confirmed = true;
            $user -> confirmToken = "";
            $user -> confirm = date("H:i:s-d.m.Y");
            R::store($user);

            R::commit();
			
			$msg = [
				"status" => "success",
				"msg" => "Password changed successfully"
			];

        }catch(Exception $e) {
			$msg = [
				"status" => "err",
				"msg" => $e->getMessage()
			];
            R::rollback();
        }

        return $msg;

    }

    public static function passwordReset($recaptchaResponse, $email){
        
        R::begin();
        try{
			
			if(!User::recaptcha($recaptchaResponse)){
			 	throw new Exception("Enter captcha");
            }

            if(!v::email()->validate($email)){
                throw new Exception("Email entered incorrectly");
            }

            $user = R::findOne("users", "email = ?", array($email));
			 
            if(empty($user->id)){
				throw new Exception("If this email was registered on our service, you will receive an email with a link to the password recovery form");
			}
                
            $tokenGeneric = "DNe6BQVgMHzFFavP7zaURbHsUPUv5PYLmVVXDnfFybr8tR926cdsLzdXGR2yFoGchHSj";

            $confirmToken = hash('sha512', $tokenGeneric.bin2hex(openssl_random_pseudo_bytes(64)));

            $subject = "Password recovery on ".$_SERVER["HTTP_HOST"];

            $msg = "https://".$_SERVER["HTTP_HOST"]."/resetpassword?token=".$confirmToken;

            $plain_body = "To recover your password, follow the link: ".@$msg;

            if(!User::sendEmail($email, $subject, $plain_body, $msg, "ResetEmail")){
                throw new Exception("Failed to send confirmation email, please try again");
            }

            $user -> confirmToken = $confirmToken;
            R::store($user);

            R::commit();
			
			$msg = [
				"status" => "success",
				"msg" => "If this email was registered on our service, you will receive an email with a link to the password recovery form"
			];

        }catch(Exception $e) {
			$msg = [
				"status" => "err",
				"msg" => $e->getMessage()
			];
            R::rollback();
        }

        return $msg;

    }
    
    public static function confirm($token){

        R::begin();
        try{

            if(!v::stringVal()->length(1, 256)->validate($token)){
                return false;
            }
 
            if(empty($error)){

                $fUser = R::findOne("users", "confirm_token = ?", array($token));

                if(!empty($fUser->id)){
                    
                    if($fUser->confirmed == false){
                        
                        $fUser->confirmed = true;
                        $fUser->confirm_token = "";
                        $fUser->confirm = date("H:i:s-d.m.Y");

                        R::store($fUser);

                        return true;

                    }

                }

            }

            return false;

        }catch(Exception $e) {
            return false;
            R::rollback();
        }

    }

    public static function adminLogin($recaptchaResponse, $email, $password){

        R::begin();
        try{
			
			if(!\SlimApp\Recaptcha::validate($recaptchaResponse)){
                throw new Exception("Введите капчу");
            }

            if(!v::email()->validate($email)){
                throw new Exception("Email введен не верно");
            }

            if(!v::stringVal()->length(6, 24)->validate($password)){
                throw new Exception("Пароль введен не верно");
            }

            $user = R::findOne("users", "email = ?", array($email));
			 
            if(empty($user->id)){
				throw new Exception("Пользователь с данным Email адресом не найден или пароль не подтвержден.");
			}

            if($user->admin == 0){
				throw new Exception("Пользователь с данным Email адресом не найден или пароль не подтвержден.");
			}

            if (!password_verify($password, $user->password)){
                throw new Exception("Пользователь с данным Email адресом не найден или пароль не подтвержден.");
            }

            $_SESSION["admin"] = $user->export();
			
            R::commit();

			$msg = [
				"status" => "success",
				"msg" => "Авторизация прошла успешно"
			];

        }catch(Exception $e) {
            $msg = [
				"status" => "err",
				"msg" => $e->getMessage()
			];
            R::rollback();
        }

        return $msg;

    }

	public static function logout(){

        try{
			
			unset($_SESSION["user"], $_SESSION["admin"]);
			
			$msg = [
				"status" => "success"
			];
		
		}catch(Exception $e) {
            $msg = [
				"status" => "err",
				"msg" => $e->getMessage()
			];
        }
		
		return $msg;

    }
	
	public static function getSession($full = false){

        try{
			
			$email = @$_SESSION["user"]["email"];
			
			if(!v::email()->validate($email)){
                throw new Exception("Authorization required");
            }
			
			$user = R::findOne("users", "email = ?", array($email));
			 
            if(empty($user->id)){
				throw new Exception("The user with this email address was not found or the password is incorrect");
			}

            if($user->blocked){
				throw new Exception("account.blocked");
			}

            if(!$full){
                $user = [
                    ...$user
                ];

                unset($user["password"], $user["submit_token"], $user["admin"], $user["auth_via"]);
            }
		
		}catch(Exception $e) {
            return false;
        }
		
		 return $user;
		
	}
	
	public static function is_auth(){

		R::begin();
        try{
			
			$email = @$_SESSION["user"]["email"];
			
			if(!v::email()->validate($email)){
                throw new Exception("Authorization required");
            }
			
			$user = R::findOne("users", "email = ?", array($email));
			 
            if(empty($user->id)){
				throw new Exception("The user with this email address was not found or the password is incorrect");
			}

            R::commit();
			
			return true;
		
		}catch(Exception $e) {
            return false;
        }
		
	}

    public static function is_admin_auth(){

        try{
			
			$email = @$_SESSION["admin"]["email"];
			
			if(!v::email()->validate($email)){
                throw new Exception("Authorization required");
            }
			
			$user = R::findOne("users", "email = ?", array($email));
			 
            if(empty($user->id)){
				throw new Exception("The user with this email address was not found or the password is incorrect");
			}
			
			return true;
		
		}catch(Exception $e) {
            return false;
        }
		
	}

    public static function createOrGetBTCStandaloneWallet(){

        try{
			
			$user_id = @$_SESSION["user"]["id"];

            $email = @$_SESSION["user"]["email"];

			if(!v::email()->validate($email)){
                throw new Exception("Authorization required");
            }
			
			$user = R::findOne("users", "email = ?", array($email));
			 
            if(empty($user->id)){
				throw new Exception("Authorization required");
			}

            $msg = [
                "status" => "err",
                "msg" => "Failed to fetch wallet address, please try again"
            ];

            $client = new Client();

            $response = $client->request('POST', 'https://cryptopaymentsapi.p.rapidapi.com/api/BTC/createOrGetStandaloneWallet', [
                'form_params' => [
                    'token' => $GLOBALS["config"]["CryptoPaymentsApi_TOKEN"],
                    'user_id' => $user_id
                ],
                'headers' => [
                    'X-RapidAPI-Host' => 'cryptopaymentsapi.p.rapidapi.com',
                    'X-RapidAPI-Key' => '0bfe0a417cmsh4bff8d662aeaf63p10815cjsn36366fcea365',
                    'content-type' => 'application/x-www-form-urlencoded',
                ],
            ]);

            $responseData = json_decode((string)$response->getBody()->getContents(), true);

            if($responseData["status"] == true){     
                $msg = [
                    "status" => "success",
                    "msg" => $responseData
                ];
            }
		
		}catch(Exception $e) {
            $msg = [
				"status" => "err",
				"msg" => "Failed to fetch wallet address, please try again"
			];
        }
		
		return $msg;

    }

    public static function addDepositToHistory($transaction){
        
        $nDeposit = R::dispense("deposits");

        $nDeposit -> user = $transaction["user"];

        $nDeposit -> currency = $transaction["currency"];

        $nDeposit -> amount = $transaction["amount"];

        $nDeposit -> tx_hash = $transaction["tx_hash"];

        $nDeposit -> date = date("Y-m-d H:i:s");

        R::store($nDeposit);

    }

    public static function increaseBalance($email, $transaction){
        
        self::addDepositToHistory($transaction);

        R::begin();
        try{

            $nDeposit = R::findOne("balances", "user = :user AND currency = :currency", [":user" =>  $transaction["user"], ":currency" => $transaction["currency"]]);

            if(empty($nDeposit->id)){
                
                $nDeposit = R::dispense("balances");

                $nDeposit -> currency = $transaction["currency"];

                $nDeposit -> user = $transaction["user"];

                $nDeposit -> balance = $transaction["amount"];

                $nDeposit -> freezed_balance = 0;

            }else{
                
                $nDeposit -> balance = $transaction["amount"] + $nDeposit -> balance;

            }

            R::store($nDeposit);

            $subject = "Deposit confirmed - ".date("Y-m-d H:i:s");

            $msg = "The deposited funds of ".$transaction["amount"]." ".$transaction["currency"]." are now available in your account. Sign in to check your balance.";

            $link = "https://".$_SERVER["HTTP_HOST"]."/deposit";

            if(!User::sendEmail($email, $subject, $msg, $link, "Deposit")){
                throw new Exception("Failed to send email");
            }

            R::commit();

            echo "OK";

        }catch(Exception $e) {

            R::rollback();

            echo $e->getMessage();

        }

    }

}