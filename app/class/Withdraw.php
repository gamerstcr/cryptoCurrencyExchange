<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use Exception, DateTime;

Class Withdraw{

    public static function findUserById($id){
        return R::findOne("users", "`id` = :id", [":id" => $id]);
    }

    public static function newAplication($withdraw, $withdraw_user, $notify_cause, $type = "withdraw"){
        
        $nAplication = R::dispense("aplications");
        $nAplication -> type = $type;
        $nAplication -> status = "new"; 
        $nAplication -> withdraw = $withdraw["id"]; 
        $nAplication -> withdraw_user_email = $withdraw_user["email"]; 
        $nAplication -> processed_by_manager = NULL; 
        $nAplication -> txid = NULL;
        $nAplication -> notify_cause = $notify_cause;
        $nAplication -> currency = $withdraw["currency"];
        $nAplication -> amount = $withdraw["amount"];
        $nAplication -> address = $withdraw["address"];
        $nAplication -> edit = NULL;
        $nAplication -> date = $withdraw["date"]." ".$withdraw["time"];
        $nAplication -> created = date("Y-m-d H:i:s");
        R::store($nAplication);

    }

    public static function notifyManagers($withdraw, $withdraw_user, $notify_cause = "Сумма свыше 2000$"){

        $managers = R::findAll("users", "admin = :admin", [":admin" => true]);

        foreach($managers as $manager){

            $subject = "Требуется подтверждение вывода ".$_SERVER["HTTP_HOST"];

            $text  = "Новый запрос на вывод: <br><br><hr>";
            $text .= "ID заявки: ".$withdraw["id"]." <br>";
            $text .= "Пользователь: ".$withdraw_user->email." <br>";
            $text .= "Валюта: <b>" . ucfirst($withdraw["currency"]) . "</b> <br>";
            $text .= "Сумма: <b>" . number_format($withdraw["amount"], 8, '.', '') . "</b> <br>";
            $text .= "Примечание: <b>" . $notify_cause . "</b> <br><hr><br>";
            $text .= "Дата: " . $withdraw["time"] . " " . (new DateTime($withdraw["date"]))->format('d.m.Y') . " <br>";

            $template = new \SlimApp\Template();
            
            $template = $template->part('mail/notify', [
                "http_host" => $_SERVER["HTTP_HOST"],
                "heading" => $subject,
                "preheader" => $subject,
                "text" => $text,
                "email" => $manager["email"]
            ]);

            if(!\SlimApp\Email::send($manager["email"], $subject, $text, $template)){
                throw new Exception("Email send failed");
                
            }

        }

    }

    public static function processNew(){

        $withdraws = R::findAll("withdraws", "`status` = :status", [":status" => "new"]);

        foreach($withdraws as $withdraw){

            if($withdraw["requires_confirmation"]){
                $withdraw_user = self::findUserById($withdraw["user"]);
                
                self::newAplication($withdraw, $withdraw_user, "Сумма свыше 2000$");

                self::notifyManagers($withdraw, $withdraw_user, "Сумма свыше 2000$");

                $withdraw["status"] = "await";
            }else{
                $withdraw["status"] = "to_send";
            }
            
            R::store($withdraw);

        }

    }

    public static function processToSend(){

        $withdraws = R::findAll("withdraws", "`status` = :status AND `requires_confirmation` = :requires_confirmation", [":status" => "to_send", ":requires_confirmation" => false]);

        foreach($withdraws as $withdraw){

            R::begin();
            try {

                $fCurrency = R::findOne("wallets", "`user` IS NULL AND `currency` = :currency", [":currency" => $withdraw["currency"]]);

                if(empty($fCurrency->id)){
                    echo "Системный кошелек не найден, вывод id: [".$withdraw["id"]."] валюта: ".$withdraw["currency"]."<br>";

                    continue;
                }

                $node = \SlimApp\Wallet::getNode($withdraw["currency"]);

                switch ($withdraw["currency"]) {
                    case "bitcoin":
                        $balance = $node->getRealtimeBalance();
                        
                        break;
                    case "tron":
                        $balance = $node->getRealtimeBalance($fCurrency->address);
                        
                        break;
                    case "trc20-usdt":
                        $balance = $node->getUSDTRealtimeBalance($fCurrency->address);
                        
                        break;
                    default:
                        $balance = $node->getBalance($fCurrency->address);
                        
                        break;
                }

                /*
                    Если баланс больше amount выводим ошибку
                */
                if(!($balance >= $withdraw["amount"])){
                    
                    echo "Недостаточный баланс, вывод id: [".$withdraw["id"]."]"."<br>";
                    
                    $withdraw["status"] = "manager_action_required";
                    $withdraw["requires_confirmation"] = true;

                    $withdraw_user = self::findUserById($withdraw["user"]);

                    self::newAplication($withdraw, $withdraw_user, "Недостаточный баланс системы");
                    
                    self::notifyManagers($withdraw, $withdraw_user, "Недостаточный баланс системы");

                    R::store($withdraw);

                    R::commit();

                    continue;
                }

                switch ($withdraw["currency"]) {
                    case "ethereum":
                        $txid = $node->sent($fCurrency->address, $withdraw["address"], $withdraw["amount"]);
                        
                        break;
                    case "tron":
                        $txid = $node->sent($fCurrency->address, $withdraw["address"], $withdraw["amount"]);
                        
                        break;
                    case "trc20-usdt":
                        $txid = $node->sent($fCurrency->address, $withdraw["address"], $withdraw["amount"]);
                        
                        break;
                    case "bnb":
                        $txid = $node->sent($fCurrency->address, $withdraw["address"], $withdraw["amount"]);
                        
                        break;
                    default:
                        $txid = $node->sent($withdraw["address"], $withdraw["amount"], true);
                        
                        break;
                }

                $withdraw["status"] = "success";
                $withdraw["txid"] = $txid;

                R::store($withdraw);
            
                R::commit();

            } catch (Exception $e) {
                R::rollback();
            }

        }

    }

    public static function cron(){
        
        self::processNew();

        self::processToSend();

    }

}