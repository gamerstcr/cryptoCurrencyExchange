<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception;

class RobotApiController
{

    public $request;
    public $response;
    public $args;

    /**
     * @UserRoute('/api/statistics/robot', methods={"POST"})
     */
    public function robotStatsAction()
    {

        R::begin();
        try {

            $body = $this->request->getBody();
    
            $data = json_decode($body, true);

            $post = new \SlimApp\Post($data);
            $postsData = $post->get([
                "robot_type"
            ]);

            if ($postsData["robot_type"] !== "demo" && $postsData["robot_type"] !== "real") {
                throw new ValidationException('robot_type must be `demo` or `real`');
            }

            if($postsData["robot_type"] == "real"){
                $total_assets = \SlimApp\Wallet::getBalance($_SESSION["user"]["id"], "USDT");
            }

            if($postsData["robot_type"] == "demo"){
                $total_assets = \SlimApp\Wallet::getDemoBalance($_SESSION["user"]["id"]);
            }

            $array = [
                "status" => "success",
                "total_assets" => $total_assets,
                "total_realized_pnp" => 0,
                "robot_type" => $postsData["robot_type"]
            ];

        } catch (\SlimApp\ValidationException | Exception $e) {
            R::rollback();
        
            $array = [
                "status" => "err",
                "msg" => $e instanceof \SlimApp\ValidationException ? $e->getMessage() : "An error occurred during your request, please try the form again"
            ];
        }

        return \SlimApp\Response::prepare($this->response, "json", $array);

    }

    /**
     * @UserRoute('/api/statistics/trades', methods={"POST"})
     */
    public function tradesStatisticsAction()
    {

        $body = $this->request->getBody();
    
        $data = json_decode($body, true);

        $post = new \SlimApp\Post($data);
        $postsData = $post->get([
            "robot_type",
            "page",
            "max_on_page"
        ]);
        
        R::begin();
        try {
        
            if ($postsData["robot_type"] !== "demo" && $postsData["robot_type"] !== "real") {
                throw new ValidationException('robot_type must be `demo` or `real`');
            }
        
            if ($postsData["page"] === NULL) {
                $postsData["page"] = 1;
            }
        
            if ($postsData["max_on_page"] === NULL) {
                $postsData["max_on_page"] = 1;
            }
        
            // Приведение к int
            $postsData["page"] = (int)$postsData["page"];
            $postsData["max_on_page"] = (int)$postsData["max_on_page"];
        
            // Проверка после приведения
            if ($postsData["page"] <= 0 || $postsData["page"] > 1000000) {
                throw new ValidationException('page must be int and <= 1000000');
            }
        
            if ($postsData["max_on_page"] <= 0 || $postsData["max_on_page"] > 100) {
                throw new ValidationException('max_on_page must be int and <= 100');
            }
        
            $fUser = R::findOne("users", "id = :id", [":id" => $_SESSION["user"]["id"]]);
        
            if (empty($fUser->id)) {
                throw new ValidationException('user not found');
            }
        
            // Определим смещение
            $page = $postsData["page"];
            $limit = $postsData["max_on_page"];
            $offset = ($page - 1) * $limit;
        
            // Получаем trades (LIMIT и OFFSET подставлены напрямую, как числа)
            $trades = R::findAll("robotrades",
                "user = :user AND robot_type = :robot_type AND active = :active 
                 ORDER BY id DESC LIMIT $limit OFFSET $offset", [
                ":user" => $fUser->id,
                ":robot_type" => $postsData["robot_type"],
                ":active" => true
            ]);
        
            // Всего записей
            $totalCount = R::count("robotrades", "user = :user AND robot_type = :robot_type AND active = :active", [
                ":user" => $fUser->id,
                ":robot_type" => $postsData["robot_type"],
                ":active" => true
            ]);
        
            // Подсчёт страниц
            $totalPages = max(1, ceil($totalCount / $limit));
        
            // Преобразуем трейды в массив
            $tradesArray = [];
        
            foreach ($trades as $trade) {
                $tradesArray[] = [
                    "type" => $trade->type,
                    "leverage" => $trade->leverage,
                    "currency" => $trade->currency,
                    "status" => $trade->status,
                    "investment" => $trade->investment,
                    "in_currency_amount" => $trade->in_currency_amount,
                    "starting_balance" => $trade->starting_balance,
                    "ending_balance" => $trade->ending_balance,
                    // "profit" => round($trade->starting_balance - $trade->ending_balance, 8),
                    "start_date" => $trade->start_date,
                    "end_date" => $trade->end_date
                ];
            }
        
            // Ответ
            $array = [
                "status" => "success",
                "trades" => $tradesArray,
                "pages" => $totalPages
            ];
        
            R::commit();
        
        } catch (\SlimApp\ValidationException | Exception $e) {
            R::rollback();
        
            $array = [
                "status" => "err",
                "msg" => $e instanceof \SlimApp\ValidationException ? $e->getMessage() : "An error occurred during your request, please try the form again"
            ];
        }
        
        return \SlimApp\Response::prepare($this->response, "json", $array);
        

    }

    /**
     * @UserRoute('/api/robot/get/settings', methods={"POST"})
     */
    public function robotGetSettingsAction()
    {

        $body = $this->request->getBody();
    
        $data = json_decode($body, true);

        $post = new \SlimApp\Post($data);

        $postsData = $post->get([
            "robot_type",
        ]);

        R::begin();
        try {

            if($postsData["robot_type"] != "demo" && $postsData["robot_type"] != "real"){
                throw new ValidationException('robot_type must be `demo` or `real`');
            }

            $robot = new Robot();

            $fUser = R::findOne("users", "id = :id", [":id" => $_SESSION["user"]["id"]]);

            if(empty($fUser->id)){
                throw new ValidationException('user not found');
            }

            $fRobot = R::findOne("robots", "user = :user AND type = :type", [":user" => $fUser->id, ":type" => $postsData["robot_type"]]);
            
            $robot_key = NULL;

            $trade_currencies = [];

            if(!empty($fRobot->id)){
                $settings = json_decode($fRobot->settings, true);

                $trade_currencies = $settings["trade_currencies"];

                $leverage = $settings["leverage"];

                $minTradeAmount = $settings["minTradeAmount"];

                $maxTradeAmount = $settings["maxTradeAmount"];
            }

            if(!empty($fUser->robot_key)){
                $robot_key = $fUser->robot_key;
            }

            $array = [
                "status" => "success",
                "settings" => [
                    "robot_key" => $robot_key,
                    "trade_currencies" => $trade_currencies,
                    "avaliable_currencies" => $robot->avaliablePairs,
                    "leverage" => $leverage,
                    "minTradeAmount" => $minTradeAmount,
                    "maxTradeAmount" => $maxTradeAmount,
                ],
            ];

        } catch (\SlimApp\ValidationException | Exception $e) {
            R::rollback();
        
            $array = [
                "status" => "err",
                "msg" => $e instanceof \SlimApp\ValidationException ? $e->getMessage() : "An error occurred during your request, please try the form again"
            ];
        }

        return \SlimApp\Response::prepare($this->response, "json", $array);

    }

    /**
     * @UserRoute('/api/robot/set/settings', methods={"POST"})
     */
    public function robotSetSettingsAction()
    {

        $body = $this->request->getBody();
    
        $data = json_decode($body, true);

        $post = new \SlimApp\Post($data);

        $postsData = $post->get([
            "robot_type",
            // "startAmount",
            "leverage",
            "minTradeAmount",
            "maxTradeAmount",
            // "tradesCount",
            "pairs",
        ]);

        R::begin();
        try {

            $robot = new \SlimApp\Robot();

            if($postsData["robot_type"] != "demo" && $postsData["robot_type"] != "real"){
                throw new ValidationException('robot_type must be `demo` or `real`');
            }

            if(!in_array($postsData["leverage"], [3, 5, 20, 50, 100])){
                throw new ValidationException('leverage must be 3, 5, 20, 50, 100');
            }

            if (!v::floatVal()->between(5, 10000)->validate($postsData["minTradeAmount"])) {
                throw new ValidationException("minTradeAmount must be min 5 and <= 10000");
            }

            if (!v::floatVal()->between(5, 10000)->validate($postsData["maxTradeAmount"])) {
                throw new ValidationException("maxTradeAmount must be min 25 and <= 10000");
            } 

            if($postsData["pairs"] != "all"){
                foreach($postsData["pairs"] as $index => $pair){
                    if(!in_array($pair, $robot->avaliablePairs)){
                        throw new ValidationException("selected pair #".$index." ".$pair." unavalidable");
                    }
                }
            }

            $fUser = R::findOne("users", "id = :id", [":id" => $_SESSION["user"]["id"]]);

            if(empty($fUser->id)){
                throw new ValidationException('user not found');
            }

            $robot = R::findOne("robots", "user = :user AND type = :type", [":user" => $fUser->id, ":type" => $postsData["robot_type"]]);

            if(empty($robot->id)){
                $robot = R::dispense("robots");
                $robot -> user = $fUser->id;
                $robot -> type = $postsData["robot_type"];
                $robot -> step = 0;
            }

            $robot -> settings = json_encode([
                "trade_currencies" => $postsData["pairs"],
                "leverage" => $postsData["leverage"],
                "minTradeAmount" => $postsData["minTradeAmount"],
                "maxTradeAmount" => $postsData["maxTradeAmount"]
            ]);

            R::store($robot);
            R::commit();

            $array = [
                "status" => "success",
                "settings" => [
                    "robot_key" => $fUser->robot_key,
                    "trade_currencies" => $postsData["pairs"]
                ],
            ];

        } catch (\SlimApp\ValidationException | Exception $e) {
            R::rollback();
        
            $array = [
                "status" => "err",
                "msg" => $e->getMessage() //$e instanceof \SlimApp\ValidationException ? $e->getMessage() : "An error occurred during your request, please try the form again"
            ];
        }

        return \SlimApp\Response::prepare($this->response, "json", $array);

    }

    /**
     * @UserRoute('/api/robot/toggle', methods={"POST"})
     */
    public function robotToggleAction()
    {

        $body = $this->request->getBody();
    
        $data = json_decode($body, true);

        $post = new \SlimApp\Post($data);

        $postsData = $post->get([
            "robot",
            "account_type"
        ]);

        R::begin();
        try {

            if($postsData["robot"] != "start" && $postsData["robot"] != "stop"){
                throw new ValidationException('robot action must be `start` or `stop`');
            }

            if($postsData["account_type"] != "demo" && $postsData["account_type"] != "real"){
                throw new ValidationException('account_type action must be `demo` or `real`');
            }

            $fUser = R::findOne("users", "id = :id", [":id" => $_SESSION["user"]["id"]]);

            if(empty($fUser->id)){
                throw new ValidationException('user not found');
            }

            if($postsData["account_type"] == "real"){
                
                if(empty($fUser->robot_key)){
                    throw new ValidationException('provide robot_key on settings page');
                }
            }

            $robot = R::findOne("robots", "user = :user AND type = :type", [":user" => $fUser->id, ":type" => $postsData["account_type"]]);

            if(empty($robot->id)){
                $robot = R::dispense("robots");
                $robot -> user = $fUser->id;
                $robot -> type = $postsData["account_type"];
                $robot -> step = 0;
                $robot -> settings = json_encode([
                    "trade_currencies" => "all",
                    "leverage" => 20,
                    "minTradeAmount" => 25,
                    "maxTradeAmount" => 25
                ]);
            }

            switch ($postsData["account_type"]) {
                /*
                    Робот Demo
                */
                case "demo":

                    switch ($postsData["robot"]) {
                        case "start":

                            if($robot -> started_at){
                                R::exec("DELETE FROM `robotrades` WHERE `runid` = :runid AND `active` = :active", [
                                    ':runid' => $robot -> id . "_" . strtotime($robot -> started_at),
                                    ':active' => false
                                ]);
                            }

                            $robot -> status = "working";
                            $robot -> state = true;
                            $robot -> step = 0;
                            $robot -> started_at = date("Y-m-d H:i:s");

                            $msg = "The robot is running";

                            break;
                        case "stop":

                            R::exec("DELETE FROM `robotrades` WHERE `runid` = :runid AND `active` = :active", [
                                ':runid' => $robot -> id . "_" . strtotime($robot -> started_at),
                                ':active' => false
                            ]);
                            
                            $robot -> status = "stopped";
                            $robot -> state = false;
                            $robot -> step = 0;
                            $robot -> started_at = NULL;

                            $msg = "Robot stopped";

                            break;
                    }

                    break;
                /*
                    Робот Real
                */
                case "real":
                    
                    switch ($postsData["robot"]) {
                        case "start":

                            if(\SlimApp\Wallet::getBalance($fUser->id, "USDT") < 500){
                                throw new ValidationException('for the robot to work your balance must be more than 500 USDT');
                            }

                            $robot -> status = "working";
                            $robot -> state = true;
                            $robot -> step = 0;
                            $robot -> started_at = date("Y-m-d H:i:s");

                            $msg = "The robot is running";

                            break;
                        case "stop":
                            
                            $robot -> status = "stopping";
                            $robot -> state = false;
                            $robot -> started_at = NULL;

                            /*
                                Добавить тут планировщик для остановки бота
                            */

                            $msg = "The robot will be stopped within an hour";

                            break;
                    }

                    break;
            }

            R::store($robot);
            R::commit();

            $array = [
                "status" => "success",
                "msg" => $msg
            ];

        } catch (\SlimApp\ValidationException | Exception $e) {
            R::rollback();
        
            $array = [
                "status" => "err",
                "msg" => $e instanceof \SlimApp\ValidationException ? $e->getMessage() : "An error occurred during your request, please try the form again"
            ];
        }

        return \SlimApp\Response::prepare($this->response, "json", $array);

    }

    /**
     * @UserRoute('/api/robot/status', methods={"POST"})
     */
    public function robotStatusAction()
    {

        $body = $this->request->getBody();
    
        $data = json_decode($body, true);

        $post = new \SlimApp\Post($data);

        $postsData = $post->get([
            "account_type"
        ]);

        try {

            if($postsData["account_type"] != "demo" && $postsData["account_type"] != "real"){
                throw new ValidationException('account_type action must be `demo` or `real`');
            }

            $fUser = R::findOne("users", "id = :id", [":id" => $_SESSION["user"]["id"]]);

            if(empty($fUser->id)){
                throw new ValidationException('user not found');
            }

            if($postsData["account_type"] == "real"){
                
                if(empty($fUser->robot_key)){
                    throw new ValidationException('provide robot_key on settings page');
                }
            }

            $robot = R::findOne("robots", "user = :user AND type = :type", [":user" => $fUser->id, ":type" => $postsData["account_type"]]);

            $robot_status = false;

            if(!empty($robot->id) && $robot -> status == "working"){
                $robot_status = true;
            }

            $array = [
                "status" => "success",
                "robot_status" => $robot_status,
                "account_type" => $postsData["account_type"]
            ];

        } catch (\SlimApp\ValidationException | Exception $e) {
            R::rollback();
        
            $array = [
                "status" => "err",
                "msg" => $e instanceof \SlimApp\ValidationException ? $e->getMessage() : "An error occurred during your request, please try the form again"
            ];
        }

        return \SlimApp\Response::prepare($this->response, "json", $array);

    }

    /**
     * @UserRoute('/api/robot/activateKey', methods={"POST"})
     */
    public function robotActivateAction()
    {

        $body = $this->request->getBody();
    
        $data = json_decode($body, true);

        $post = new \SlimApp\Post($data);

        $postsData = $post->get([
            "key",
        ]);

        R::begin();
        try {

            $keyValidation = v::regex('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i');

            if (!$keyValidation->validate($postsData["key"])) {
                throw new ValidationException("invalid robot_key");
            }

            $fKey = R::findOne("keys", "`for` = :for AND `key` = :key", [":for" => "robot", ":key" => $postsData["key"]]);

            if(empty($fKey->id)){
                throw new ValidationException('provide valid robot_key');
            }

            $fUser = R::findOne("users", "id = :id", [":id" => $_SESSION["user"]["id"]]);

            if(empty($fUser->id)){
                throw new ValidationException('user not found');
            }

            $fUser->robot_key = $postsData["key"];

            R::store($fUser);
            R::commit();

            $array = [
                "status" => "success",
                "msg" => "Robot activated"
            ];

        } catch (\SlimApp\ValidationException | Exception $e) {
            R::rollback();
        
            $array = [
                "status" => "err",
                "msg" => $e->getMessage() //$e instanceof \SlimApp\ValidationException ? $e->getMessage() : "An error occurred during your request, please try the form again"
            ];
        }

        return \SlimApp\Response::prepare($this->response, "json", $array);

    }

    /**
     * @UserRoute('/api/robot/buyActivateKey', methods={"POST"})
     */
    public function robotBuyActivateKeyAction()
    {

        $body = $this->request->getBody();
    
        $data = json_decode($body, true);

        $post = new \SlimApp\Post($data);

        $postsData = $post->get([
            "key_type",
        ]);

        R::begin();
        try {

            if($postsData["key_type"] != "standart" && $postsData["key_type"] != "premium" && $postsData["key_type"] != "vip"){
                throw new ValidationException('key_type must be `standart` or `premium` or `vip`');
            }

            $fUser = R::findOne("users", "id = :id", [":id" => $_SESSION["user"]["id"]]);

            if(empty($fUser->id)){
                throw new ValidationException('user not found');
            }

            /*
                Добавить списание с баланса стоимости ключа
            */

            $key = \SlimApp\Uuidv4::guidv4();

            $nKey = R::dispense("keys");
            $nKey -> for = "robot";
            $nKey -> key_type = $postsData["key_type"];
            $nKey -> key = $key;
            $nKey -> created = date("Y-m-d H:i:s");
            R::store($nKey);

            $array = [
                "status" => "success",
                "msg" => "Key activated",
                "key" => $key,
                "key_type" => $postsData["key_type"],
                "for" => "robot"
            ];

        } catch (\SlimApp\ValidationException | Exception $e) {
            R::rollback();
        
            $array = [
                "status" => "err",
                "msg" => $e instanceof \SlimApp\ValidationException ? $e->getMessage() : "An error occurred during your request, please try the form again"
            ];
        }

        return \SlimApp\Response::prepare($this->response, "json", $array);

    }

}
