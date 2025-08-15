<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

use Exception;

class UserApiController
{

    public $request;
    public $response;
    public $args;

    /**
     * @Route('/user/signup', methods={"POST"})
     */
    public function signupAction()
    {

        R::begin();
        try {

            $body = $this->request->getBody();
    
            $data = json_decode($body, true);

            $post = new \SlimApp\Post($data);

            $postsData = $post->get([
                "email",
                "telegram",
                "password",
                "password_re_entrered",
                "g-recaptcha-response"
            ]);

            $email = $postsData["email"];

            $telegram = $postsData["telegram"];

            $password = $postsData["password"];

            $password_re_entrered = $postsData["password_re_entrered"];

            if($_ENV["MYSQL_FROZEN"] == "1"){
                if(!\SlimApp\Recaptcha::validate($postsData["g-recaptcha-response"])){
                    throw new Exception("Solve the captcha.");
                }
            }

            // if(empty($telegram)){
            //     throw new Exception("Enter Telegram.");
            // }

            if($password !== $password_re_entrered){
                throw new Exception("Passwords do not match.");
            }

            if(R::count("users", "email = ?", array($email)) > 0){
                throw new Exception("A user with this email is already registered.");
            }
            
            $user = new User();

            $user -> setEmail($email);

            //$user -> setTelegram($telegram);

            $user -> setPassword($password);

            $user -> setloginVia("email");


            $subject = "Email Confirmation on ".$_SERVER["DOMAIN"];

            $submit_link = "https://".$_ENV["DOMAIN"]."/log-in?submitEmail=".$user->getEmail()."&submitToken=".$user -> submitToken();

            $text = "<p>Welcome to ExChange. To confirm your registration, you need to click the button below.</p>";

            $domain = $_ENV["DOMAIN"];

            $http_origin = @parse_url($_SERVER['HTTP_ORIGIN'])["host"];

            if($http_origin){
                $domain = $http_origin;
            }

            $template = new \SlimApp\Template();
            
            $template = $template->part('mail/blank', [
                "http_host" => $http_origin, // $_ENV["DOMAIN"]
                "heading" => $subject,
                "text" => $text,
                "link_text" => "Confirm Email",
                "link" => $submit_link,
                "email" => $email
            ]);

            if($_ENV["POSTAL_URL"]){
                if(!\SlimApp\Email::send($user->getEmail(), $subject, $text." ".$submit_link, $template)){
                    throw new Exception("Failed to send the email. Please try again");
                }
            }

            $user->create();

            $array = [
                "status" => "success",
                "msg" => "Your account has been created. Check your email to complete registration"
            ];

            R::commit();

        } catch (Exception $e) {

            R::rollback();

            $array = [
                "status" => "err",
                "msg" => $e->getMessage()
            ];

        }

        return \SlimApp\Response::prepare($this->response, "json", $array);

    }

    /**
     * @Route('/user/signin/google', methods={"GET"})
     */
    public function googleOauthAction()
    {
        
        try {

            $array = [
                "status" => "success",
                "url" => \SlimApp\Google::getOauthLink()
            ];

        } catch (Exception $e) {

            R::rollback();

            $array = [
                "status" => "err",
                "msg" => $e->getMessage()
            ];

        }

        return \SlimApp\Response::prepare($this->response, "json", $array);

    }

    /**
     * @Route('/user/signin/google/verify', methods={"POST"})
     */
    public function googleOauthAuthorizeAction()
    {

        $oauth = false;
        $user = false;

        R::begin();
        try {
            
            $body = $this->request->getBody();
    
            $data = json_decode($body, true);

            $post = new \SlimApp\Post($data);

            $postsData = $post->get([
                "code",
            ]);

            // $getData = $get->get([
            //     "code" => ["type" => "string", "min" => 10, "max" => 200]
            // ]);

            $oauth = \SlimApp\Google::getOauthData($postsData["code"]);

            if(empty($oauth["email"])){
                throw new ValidationException('Authorization failed');
            }

            if(!v::email()->validate($oauth["email"])){
                throw new ValidationException('Email incorrect');
            }

            /*
                Получаем созданного пользователя или создаём нового из данных Oauth
            */
            $user = \SlimApp\User::createUserFromGoogleOAuth($oauth);

            \SlimApp\User::createSession($user);

        } catch (\SlimApp\ValidationException | Exception $e) {
            R::rollback();
        
            $array = [
                "status" => "err",
                "msg" => $e instanceof \SlimApp\ValidationException ? $e->getMessage() : "Произошла ошибка во время запроса, попробуйте еще раз"
            ];
        }

        try {

            /*
                Если по какойто причине не удалось получить данные авторизации Oauth
                редиректим на страницу авторизации
            */
            if(!$oauth OR !$user){
                throw new ValidationException('Authorization failed');
            }

            $array = [
                "status" => "success",
                "msg" => "Authorization success"
            ];

        } catch (\SlimApp\ValidationException | Exception $e) {
            R::rollback();
        
            $array = [
                "status" => "err",
                "msg" => $e instanceof \SlimApp\ValidationException ? $e->getMessage() : "Произошла ошибка во время запроса, попробуйте еще раз"
            ];
        }

        return \SlimApp\Response::prepare($this->response, "json", $array);

    }

    /**
     * @Route('/user/siginViaMetamskOrTrustWalletGetMessage', methods={"GET"})
     */
    public function signupViaMetamskOrTrustWalletMessageAction()
    {

        try {

            $web3Controller = new Web3;

            $array = ["message" => $web3Controller->message()];

        } catch (Exception $e) {

            $array = [
                "status" => "err",
                "msg" => $e->getMessage()
            ];

        }

        return \SlimApp\Response::prepare($this->response, "json", $array);

    }

    /**
     * @Route('/user/siginViaMetamskOrTrustWalletVerify', methods={"POST"})
     */
    public function signupViaMetamskOrTrustWalletVerifyAction()
    {

        try {

            $request = json_decode(file_get_contents('php://input'), true);

            if(empty($request["sign_message"])){
                throw new Exception("Sign message is empty");
            }

            $web3Controller = new Web3;

            $array = $web3Controller->verify($request);

        } catch (Exception $e) {

            $array = [
                "status" => "err",
                "msg" => $e->getMessage()
            ];

        }

        return \SlimApp\Response::prepare($this->response, "json", $array);

    }

    /**
     * @Route('/user/login', methods={"POST"})
     */
    public function signinViaEmailAction()
    {

        R::begin();
        try {

            $body = $this->request->getBody();
    
            $data = json_decode($body, true);

            $post = new \SlimApp\Post($data);

            $postsData = $post->get([
                "email",
                "password",
                "g-recaptcha-response"
            ]);

            $email = $postsData["email"];

            $password = $postsData["password"];

            if($_ENV["MYSQL_FROZEN"] == "1"){
                if(!\SlimApp\Recaptcha::validate($postsData["g-recaptcha-response"])){
                    throw new Exception("Please solve the captcha.");
                }
            }

            if(!v::email()->validate($email)){
                throw new Exception("incorrect_email");
            }

            $fUser = R::findOne("users", "email = :email", [":email" => $email]);

            if(empty($fUser->id)){
                throw new Exception("User with this email not found.");
            }

            if (!password_verify($password, $fUser->password)){
                throw new Exception("The password entered is incorrect.");
            }

            if(empty($_SERVER["HTTP_SEC_CH_UA_PLATFORM"])){
                $_SERVER["HTTP_SEC_CH_UA_PLATFORM"] = "-";
            }

            // $subject = "Новый вход на сервисе ".$_ENV["DOMAIN"];

            // $plain_body = "Страна: ".$_SERVER["HTTP_CF_IPCOUNTRY"]." Браузер: ".$_SERVER["HTTP_USER_AGENT"]." Платформа: ".$_SERVER["HTTP_SEC_CH_UA_PLATFORM"]." ip: ".$_SERVER["HTTP_CF_CONNECTING_IP"]." Если это были не вы, смените пароль";

            // $template = new \SlimApp\Template();
            
            // $template = $template->part('mail/signin', [
            //     "header" => $subject,
            //     "http_host" => $_ENV["DOMAIN"],
            //     "text" => $plain_body,
            //     "email" => $email
            // ]);

            // if(!\SlimApp\Email::send($email, $subject, $plain_body, $template)){
            //     throw new Exception("email.send_failed");
            // }

            $exp = time() + ( 86400 * 30 );

            $payload = [
                'sub' => $fUser->id,
                'email' => $fUser->email,
                'user_data' => $fUser->export(),
                'exp' => $exp
            ];
            
            $jwt = JWT::encode($payload, $_ENV["JWT_SECRET"], 'HS256');

            // Сохраняем в RedBean
            $token = R::dispense('token');
            $token->user_id = $fUser->id;
            $token->token = $jwt;
            $token->expires_at = date('Y-m-d H:i:s', $exp);
            R::store($token);

			$array = [
				"status" => "success",
				"msg" => "Authorization successful.",
                "jwt" => $jwt
			];

            R::commit();

        } catch (Exception $e) {

            R::rollback();

            $array = [
                "status" => "err",
                "msg" => $e->getMessage()
            ];

        }

        return \SlimApp\Response::prepare($this->response, "json", $array);

    }

    /**
     * @Route('/user/verify', methods={"POST"})
     */
    public function verifyEmailAction()
    {

        $array = [
            "status" => "err",
            "msg" => "Ссылка устарела"
        ];

        R::begin();
        try {

            $body = $this->request->getBody();
    
            $data = json_decode($body, true);

            $post = new \SlimApp\Post($data);
    
            $postData = $post->get([
                "submitEmail",
                "submitToken",
            ]);
            
            if($postData["submitEmail"] AND $postData["submitToken"]){
    
                if(!v::email()->validate($postData["submitEmail"])){
                    throw new Exception("link_expired");
                }
    
                $fUser = R::findOne("users", "email = :email AND submit_token = :submit_token", [":email" => $postData["submitEmail"], ":submit_token" => $postData["submitToken"]]);
                
                if(!empty($fUser->id)){
                    $fUser -> confirmed = true;
                    $fUser -> submitToken = NULL;
                    R::store($fUser);

                    $array = [
                        "status" => "success",
                        "msg" => "Your email has been successfully confirmed. You can now log in."
                    ];
                }
    
            }

            R::commit();

        } catch (Exception $e) {

            R::rollback();

            $array = [
                "status" => "err",
                "msg" => $e->getMessage()
            ];

        }

        return \SlimApp\Response::prepare($this->response, "json", $array);

    }

    /**
     * @Route('/user/passwordReset', methods={"POST"})
     */
    public function sendPasswordResetLinkAction()
    {

        R::begin();
        try {

            $body = $this->request->getBody();
    
            $data = json_decode($body, true);

            $post = new \SlimApp\Post($data);
    
            $postData = $post->get([
                "email",
                "g-recaptcha-response",
            ]);
            
            if($_ENV["MYSQL_FROZEN"] == "1"){
                if(!\SlimApp\Recaptcha::validate($postsData["g-recaptcha-response"])){
                    throw new Exception("Please solve the captcha.");
                }
            }

            if(!v::email()->validate($postData["email"])){
                throw new Exception("The email entered is incorrect.");
            }

            $fUser = R::findOne("users", "email = :email", [":email" => $postData["email"]]);

            if(empty($fUser->id)){
                throw new Exception("No user found with this email.");
            }

            $submitToken = \SlimApp\Uuidv4::guidv4();

            $subject = "Password recovery. ".$_ENV["DOMAIN"];

            $submit_link = "https://".$_ENV["DOMAIN"]."/reset?email=".$postData["email"]."&token=".$submitToken;

            $text = "<p>To change your password, click the button below.</p>";

            $template = new \SlimApp\Template();
            
            $template = $template->part('mail/blank', [
                "http_host" => $_ENV["DOMAIN"],
                "heading" => $subject,
                "text" => $text,
                "link_text" => "Password recovery.",
                "link" => $submit_link,
                "email" => $postData["email"]
            ]);

            if(!\SlimApp\Email::send($postData["email"], $subject, $text." ".$submit_link, $template)){
                throw new Exception("Failed to send the email. Please check the address and try again.");
            }

            $fUser -> submitToken = $submitToken;
            R::store($fUser);

            R::commit();

            $array = [
                "status" => "success",
                "msg" => "An email with instructions to recover your password has been sent to your email address."
            ];

        } catch (Exception $e) {

            R::rollback();

            $array = [
                "status" => "err",
                "msg" => $e->getMessage()
            ];

        }

        return \SlimApp\Response::prepare($this->response, "json", $array);

    }

    /**
     * @Route('/user/newpassword', methods={"POST"})
     */
    public function setNewPasswordAction()
    {

        R::begin();
        try {

            $body = $this->request->getBody();
    
            $data = json_decode($body, true);

            $post = new \SlimApp\Post($data);
    
            $postData = $post->get([
                "token",
                "email",
                "password",
                "password_re_entrered",
                "g-recaptcha-response",
            ]);

            $token = $postData["token"];

            $email = $postData["email"];

            $password = $postData["password"];

            $password_re_entrered = $postData["password_re_entrered"];

            if($_ENV["MYSQL_FROZEN"] == "1"){
                if(!\SlimApp\Recaptcha::validate($postsData["g-recaptcha-response"])){
                    throw new Exception("Please solve the captcha");
                }
            }

            if($password !== $password_re_entrered){
                throw new Exception("Passwords do not match.");
            }

            if(!v::email()->validate($email)){
                throw new Exception("The email entered is incorrect.");
            }

            $fUser = R::findOne("users", "email = :email AND submit_token = :submit_token", [":email" => $email, ":submit_token" => $token]);
                
            if(empty($fUser->id)){
                throw new Exception("link_expired");
            }

            $fUser -> confirmed = true;
            $fUser -> submitToken = NULL;
            $fUser -> password = password_hash($password, PASSWORD_DEFAULT);
            R::store($fUser);

            R::commit();

            $array = [
                "status" => "success",
                "msg" => "Your password has been successfully changed. You can now log in."
            ];

        } catch (Exception $e) {

            R::rollback();

            $array = [
                "status" => "err",
                "msg" => $e->getMessage()
            ];

        }

        return \SlimApp\Response::prepare($this->response, "json", $array);

    }

    /**
     * @Route('/session', methods={"GET"})
     */
    public function sessionAction()
    {

        try{
            
            \SlimApp\User::getSession();

            $userData = \SlimApp\User::getSession();

            if(!$userData){
                throw new Exception("Authorization required");
            }

            $array = [
                "status" => "success",
                "user_data" => $userData
            ];


        }catch(Exception $e) {
            $array = [
                "status" => "err",
                "msg" => $e->getMessage()
            ];
        }

        return \SlimApp\Response::prepare($this->response, "json", $array);
    }

    /**
     * @Route('/account/get', methods={"GET"})
     */
    public function accountGetAction()
    {

        try{
            
            \SlimApp\User::getSession();

            $userData = \SlimApp\User::getSession();

            if(!$userData){
                throw new Exception("Authorization required");
            }

            $array = [
                "status" => "success",
                "user_data" => $userData,
                "user_total_balance" => 0
            ];


        }catch(Exception $e) {
            $array = [
                "status" => "err",
                "msg" => $e->getMessage()
            ];
        }

        return \SlimApp\Response::prepare($this->response, "json", $array);
    }

}
