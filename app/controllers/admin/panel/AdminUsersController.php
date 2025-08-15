<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception;

class AdminUsersController
{

    public $request;
    public $response;
    public $args;

    /**
     * @AdminsRoute('/admin/back')
     */
    public function backAction()
    {
        $fUser = R::findOne("users", "id = :id", [":id" => $_SESSION["admin"]["id"]]);

        if(!empty($fUser->id)){
            $_SESSION["user"] = $fUser->export();
        }

        return $this->response->withHeader('Location', 'https://'.$_SERVER["HTTP_HOST"].'/admin/panel/users')->withStatus(302);
    }

    /**
     * @AdminsRoute('/admin/panel/users')
     */
    public function productsAction()
    {
        $fUsers = \SlimApp\Admin::findAllUsers();

        $template = new \SlimApp\Template();
        $html = $template->renderAdmin('/panel/users', [
            "user" => $_SESSION["admin"],
            "title" => "Все пользователи",
            "users" => $fUsers["users"],
            "current_page" => $fUsers["current_page"],
            "total_pages" => $fUsers["total_pages"],
            "total_records" => $fUsers["total_records"],
            "get" => $_GET
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);
    }

    /**
     * @AdminsRoute('/admin/panel/user/{user_id}')
     */
    public function userAction()
    {
        $user_id = $this->args['user_id'];

        $fUser = R::findOne("users", "id = :id", [":id" => $user_id]);

        if(empty($fUser->id)){
            return $this->response->withHeader('Location', 'https://'.$_SERVER["HTTP_HOST"].'/admin/panel/users')->withStatus(302);
        }

        $template = new \SlimApp\Template();
        $html = $template->renderAdmin('/panel/user', ["user" => $_SESSION["admin"], "title" => "Пользователь ID: ".$user_id, "fuser" => $fUser, "get" => $_GET]);

        return \SlimApp\Response::prepare($this->response, "html", $html);
    }

    /**
     * @AdminsRoute('/api/admin/user/edit/{user_id}', methods={"POST"})
     */
    public function userEditAction()
    {
        $user_id = $this->args['user_id'];
        $data = $this->request->getParsedBody();

        R::begin();
        try{

            $data = $this->request->getParsedBody();

            $post = new \SlimApp\Post($data);
    
            $postData = $post->get([
                "action",
            ]);

            $action = $postData["action"];
            
            $fUser = R::findOne("users", "id = :id", [":id" => $user_id]);

            if(empty($fUser->id)){
                throw new Exception("Пользователь с id: `".$withdraw_id."` не найден");
            }

            if($action == "login"){  

                $_SESSION["user"] = $fUser->export();

                $json = [
                    "status" => "success",
                    "msg" => "Вы успешно авторизовались под пользователя",
                    "redirect" => "https://".$_SERVER["DOMAIN"]."/"
                ];

            }

            if($action == "edit"){

                $postData = $post->get([
                    "email",
                    "name",
                    "phone",
                    "telegram",
                    "bonus_balance",
                    "ref_balance"
                ]);

                if(!empty($postData["email"])){
                    $postData["email"] = str_replace(" ", "", $postData["email"]);
                    $postData["email"] = mb_strtolower($postData["email"]);

                    if($postData["email"] !== $fUser -> email){
                        if(!v::email()->validate($postData["email"])){
                            throw new Exception("Email введён не верно");
                        }

                        if(R::count("users", "email = ?", array($postData["email"])) > 0){
                            throw new Exception("Пользователь с такми Email уже зарегистрирован");
                        }
                        
                        $fUser->email = $postData['email'];
                    }
                }

                if(!empty($postData["name"])){
                    $validator = v::regex('/^[\p{L}]+$/u')  // Разрешены только буквы, как кириллические, так и латинские
                        ->length(1, 16);  // Длина от 1 до 16 символов

                    if (!$validator->validate($postData["name"])) {
                        throw new Exception("Имя введено не верно");
                    }

                    $fUser->name = $postData['name'];
                }

                if(!empty($postData['phone'])){

                    if (!preg_match("/^\+\d{11,15}$/", $postData['phone'])) {
                        throw new Exception("Логин WhatsApp указан не верно");
                    }

                    $fUser->phone = $postData['phone'];

                }

                if(!empty($postData["telegram"])){
                        
                    if($postData["telegram"] == ""){
                        throw new Exception("Логин Telegram не введён");
                    }

                    if (!v::stringType()->noWhitespace()->length(3, 32)->validate($postData["telegram"])) {
                        throw new Exception("Логин Telegram не может содержать пробелы и символы кроме a-z A-Z 0-9");
                    }

                    if (!preg_match("/^[a-zA-Z0-9_]{3,32}$/", $postData['telegram'])) {
                        throw new Exception("Логин Telegram указан не верно");
                    }

                    $fUser->telegram = $postData['telegram'];

                }

                if(!empty($postData['bonus_balance'])){
                    if (!v::floatVal()->between(0.00, 100000)->validate($postData['bonus_balance'])) {
                        throw new Exception("`bonus_balance` должен быть от 0.00 до 100000");
                    }

                    $fUser->bonus_balance = $postData['bonus_balance'];
                }

                if(!empty($postData['ref_balance'])){
                    if (!v::floatVal()->between(0.00, 100000)->validate($postData['ref_balance'])) {
                        throw new Exception("`ref_balance` должен быть от 0.00 до 100000");
                    }

                    $fUser->ref_balance = $postData['ref_balance'];
                }

                R::store($fUser);

                $json = [
                    "status" => "success",
                    "msg" => "Пользователь отредактирован"
                ];
            }
            
            if($action == "block"){

                $fUser->blocked = true;
                R::store($fUser);

                $json = [
                    "status" => "success",
                    "msg" => "Пользователь заблокирован"
                ];
            }

            if($action == "unblock"){

                $fUser->blocked = false;
                R::store($fUser);

                $json = [
                    "status" => "success",
                    "msg" => "Пользователь разблокирован"
                ];
            }

            R::commit();

        }catch(Exception $e) {

            R::rollback();

            $json = [
                "status" => "err",
                "msg" => $e->getMessage()
            ];

        }
        
        return \SlimApp\Response::prepare($this->response, "json", $json);
    }

    /**
     * @AdminsRoute('/api/admin/user/manualDeposit/{user_id}', methods={"POST"})
     */
    public function userManualDepositAction()
    {
        $user_id = $this->args['user_id'];

        $currencyNames = [
            "BTC" => "BTC",
            "ETH" => "ETH",
            "ETC" => "ETC",
            "LTC" => "LTC",
            "TRX" => "TRX",
            "USDT-TRC-20" => "USDT"
        ];

        $currencyEmailNames = [
            "bitcoin" => "Bitcoin (BTC)",
            "ethereum" => "Ethereum (ETH)",
            "bnb" => "BNB",
            "ethereum-classic" => "Ethereum Classic (ETC)",
            "litecoin" => "Litecoin (LTC)", 
            "tron" => "Tron (TRX)", 
            "trc20-usdt" => "USDT (TRC20)"
        ];

        R::begin();
        try{

            $data = $this->request->getParsedBody();

            $post = new \SlimApp\Post($data);
    
            $postData = $post->get([
                "currency",
                "amount",
                "notify"
            ]);
            
            $fUser = R::findOne("users", "id = :id", [":id" => $user_id]);

            if(empty($fUser->id)){
                throw new Exception("Пользователь с id: `".$user_id."` не найден");
            }

            if(!array_key_exists($postData["currency"], $currencyNames)){
                throw new Exception("Currency not allowed");
            }

            if(!v::floatVal()->validate($postData["amount"])){
                throw new Exception("Invalid amount");
            }

            $tryCreateWallet = false;

            findWallet:

            $fWallet = R::findOne("wallets", "user = :user AND currency = :currency", [":user" => $fUser->id, ":currency" => $currencyNames[$postData["currency"]]]);

            if(empty($fWallet->id)){
                if(!$tryCreateWallet){
                    $tryCreateWallet = true;

                    /*
                        Генерируем новый кошелек
                    */
                    $wallet = new \SlimApp\WstWallet($fUser->id);

                    $address = $wallet->findOrCreateAddress($currencyNames[$postData["currency"]]);

                    goto findWallet;
                }
                throw new Exception("wallet_not_found");
            }

            $date = date("Y-m-d H:i:s");

            $postData["raw_tx"] = "";

            $fWallet->balance = bcadd((string) $fWallet->balance, (string) $postData["amount"], 8);
            
            R::store($fWallet);

            $nTransaction = R::dispense("transactions");
            $nTransaction -> status = "completed";
            $nTransaction -> direction = "in";
            $nTransaction -> from = "Admin";
            $nTransaction -> user = $fWallet->user;
            $nTransaction -> currency_code = $postData["currency"];
            $nTransaction -> currency = $fWallet->currency;
            $nTransaction -> amount = $postData["amount"];
            $nTransaction -> address = $fWallet->address;
            $nTransaction -> blockchain_hash = NULL;
            $nTransaction -> data = json_encode(["virtual" => true, "manager" => $_SESSION["admin"]["email"]]);
            $nTransaction -> created_at = $date;
            R::store($nTransaction);

            if($postData["notify"] == "on"){

                $subject = "Funds deposit confirmed ".$date;
        
                $submit_link = "https://".$_SERVER["HTTP_HOST"]."/account/finance";

                $text = "Currency: <b>".$currencyEmailNames[$currencyNames[$postData["currency"]]]."</b> <b>Amount: ".$postData["amount"]."</b>";

                $template = new \SlimApp\Template();

                $fUser = R::findOne("users", "id = :id", [":id" => $fWallet->user]);
                
                $template = $template->part('mail/transaction', [
                    "http_host" => $_SERVER["HTTP_HOST"],
                    "heading" => $subject,
                    "text" => $text,
                    "link_text" => "My finances",
                    "link" => $submit_link,
                    "email" => $fUser->email
                ]);

                if(!\SlimApp\Email::send($fUser->email, $subject, $text." ".$submit_link, $template)){
                    throw new Exception("Email send failed");
                }

            }

            $json = [
                "status" => "success",
                "msg" => "Начисление прошло успешно"
            ];

            R::commit();

        }catch(Exception $e) {

            R::rollback();

            $json = [
                "status" => "err",
                "msg" => $e->getMessage()
            ];

        }
        
        return \SlimApp\Response::prepare($this->response, "json", $json);
    }

    /**
     * @AdminsRoute('/api/admin/user/manualWithdraw/{user_id}', methods={"POST"})
     */
    public function userManualWithdrawAction()
    {
        $user_id = $this->args['user_id'];

        $currencyNames = [
            "BTC" => "BTC",
            "ETH" => "ETH",
            "ETC" => "ETC",
            "LTC" => "LTC",
            "TRX" => "TRX",
            "USDT-TRC-20" => "USDT"
        ];

        $currencyEmailNames = [
            "bitcoin" => "Bitcoin (BTC)",
            "ethereum" => "Ethereum (ETH)",
            "bnb" => "BNB",
            "ethereum-classic" => "Ethereum Classic (ETC)",
            "litecoin" => "Litecoin (LTC)", 
            "tron" => "Tron (TRX)", 
            "trc20-usdt" => "USDT (TRC20)"
        ];

        R::begin();
        try{

            $data = $this->request->getParsedBody();

            $post = new \SlimApp\Post($data);
    
            $postData = $post->get([
                "currency",
                "amount",
                "notify"
            ]);
            
            $fUser = R::findOne("users", "id = :id", [":id" => $user_id]);

            if(empty($fUser->id)){
                throw new Exception("Пользователь с id: `".$user_id."` не найден");
            }

            if(!array_key_exists($postData["currency"], $currencyNames)){
                throw new Exception("Currency not allowed");
            }

            if(!v::floatVal()->validate($postData["amount"])){
                throw new Exception("Invalid amount");
            }

            $tryCreateWallet = false;

            findWallet:

            $balances = \SlimApp\Wallet::getBalances($fUser->id);

            if(!array_key_exists($currencyNames[$postData["currency"]], $balances["balances"])){
                throw new Exception("invalid currency ".$currencyNames[$postData["currency"]]);
            
            }

            if($balances["balances"][$currencyNames[$postData["currency"]]] < $postData["amount"]){
                throw new ValidationException('insufficient funds');
            }

            \SlimApp\Wallet::decrease($fUser->id, $currencyNames[$postData["currency"]], $postData["amount"]);

            $json = [
                "status" => "success",
                "msg" => "Списание прошло успешно"
            ];

            R::commit();

        }catch(Exception $e) {

            R::rollback();

            $json = [
                "status" => "err",
                "msg" => $e->getMessage()
            ];

        }
        
        return \SlimApp\Response::prepare($this->response, "json", $json);
    }

}
