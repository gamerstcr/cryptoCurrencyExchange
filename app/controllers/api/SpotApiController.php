<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use chillerlan\QRCode\{QRCode, QROptions};

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception;

use SlimApp\Wallet;

class SpotApiController
{

    public $request;
    public $response;
    public $args;

    /**
     * @UserRoute('/api/spot', methods={"POST"})
     */
    public function apiSpotAction()
    {

        $balance_changed = false;

        R::begin();
        try {

            
            $data = $this->request->getParsedBody();

            $post = new \SlimApp\Post($data);

            $postsData = $post->get([
                "pair",
                "order_type",   //   buy / sell
                "order_market", //   false / true
                "limit_order_price",
                "limit_order_value",
                "limit_order_quantity",
                "market_order_value",
                "market_order_second_currency_value",
                "limit_balance_percentage_slider"
            ]);

            $fUser = R::findOne("users", "id = :id", [":id" => $_SESSION["user"]["id"]]);

            if(empty($fUser->id)){
                throw new ValidationException('user not found');
            }

            if(!in_array($postsData["pair"], (new \SlimApp\TradingTerminal())->tradingPairs)){
                throw new ValidationException('invalid trading pair '.$postsData["pair"]);
            }

            if(!in_array($postsData["order_type"], ["buy", "sell"])){
                throw new ValidationException('invalid order type, allowed `sell` / `buy`');
            }

            if(!in_array($postsData["order_market"], ["true", "false"])){
                throw new ValidationException('invalid order_market, allowed `true` / `false`');
            }

            if (!($postsData["limit_order_price"] > 0)) {
                throw new Exception("limit_order_price should be greater than 0");
            }

            if (!v::floatVal()->between(0.000001, 100000000000000)->validate($postsData["limit_order_price"])) {
                throw new Exception("limit_order_price should be from 0.00000001 to 100 000 000 000 000");
            }

            if($postsData["order_market"] == "false"){

                if (!($postsData["limit_order_value"] > 0)) {
                    throw new Exception("limit_order_value should be greater than 0");
                }

                if (!v::floatVal()->between(0.000001, 100000000000000)->validate($postsData["limit_order_value"])) {
                    throw new Exception("limit_order_value should be from 0.00000001 to 100 000 000 000 000");
                }

            }else{

                if (!($postsData["market_order_second_currency_value"] > 0)) {
                    throw new Exception("market_order_second_currency_value should be greater than 0");
                }

                if (!v::floatVal()->between(0.000001, 100000000000000)->validate($postsData["market_order_second_currency_value"])) {
                    throw new Exception("market_order_second_currency_value should be from 0.00000001 to 100 000 000 000 000");
                }

            }

            $pairTokens = explode("_", $postsData["pair"]);

            /*
                Стоимость ордера в валюте B
            */
            if($postsData["order_market"] == "false"){
                
                $balances = \SlimApp\Wallet::getBalances($_SESSION["user"]["id"]);

                if (in_array($postsData["limit_balance_percentage_slider"], ["25", "50", "75", "100"])) {

                    // Приводим процент к числу
                    $percentage = (float) $postsData["limit_balance_percentage_slider"];

                    if ($postsData["order_type"] == "buy") {
                        // Вычисляем процент от суммы в балансе (для пары: $pairTokens[1])
                        $balance = $balances["balances"][$pairTokens[1]];
                        $postsData["limit_order_value"] = $balance * ($percentage / 100);
                    }

                    if ($postsData["order_type"] == "sell") {
                        // Вычисляем процент от суммы в балансе (для пары: $pairTokens[0])
                        $balance = $balances["balances"][$pairTokens[0]];
                        $postsData["limit_order_value"] = $balance * ($percentage / 100);
                    }

                }

                /*
                    Лимитный ордер
                */
                $order_quantity = number_format($postsData["limit_order_value"] / $postsData["limit_order_price"], 8, '.', '');

                $order_price = $postsData["limit_order_price"] * $order_quantity;

                /*
                    Проверяем баланс пользователя в валюте B
                */

                if($postsData["order_type"] == "buy"){

                    if($balances["balances"][$pairTokens[1]] < $postsData["limit_order_value"]){
                        throw new Exception("insufficient buy balance");
                    }

                    Wallet::decrease($fUser->id, $pairTokens[1], $postsData["limit_order_value"]);
                }

                if($postsData["order_type"] == "sell"){
                    
                    if($balances["balances"][$pairTokens[0]] < $postsData["limit_order_value"]){
                        throw new Exception("insufficient sell balance");
                    }
                    
                    Wallet::decrease($fUser->id, $pairTokens[0], $order_quantity);
                }

                $nOrder = R::dispense("orders");
                $nOrder -> user = $fUser->id;
                $nOrder -> status = "new";
                $nOrder -> pair = $postsData["pair"];
                $nOrder -> order_type = $postsData["order_type"];
                $nOrder -> order_market = $postsData["order_market"];
                $nOrder -> order_price = $postsData["limit_order_price"];
                $nOrder -> order_value = $postsData["limit_order_value"];
                $nOrder -> order_quantity = $order_quantity;
                $nOrder -> filled = 0.00000;
                $nOrder -> executed_at = NULL;
                $nOrder -> created_at = date("Y-m-d H:i:s");
                R::store($nOrder);

            }else{

                $balances = Wallet::getBalances($_SESSION["user"]["id"]);

                if($postsData["order_type"] == "buy"){

                    $user_balance = $balances["balances"][$pairTokens[1]];

                }

                if($postsData["order_type"] == "sell"){
                    
                    $user_balance = $balances["balances"][$pairTokens[0]];
                    
                }

                /*
                    Подгружаем текущую цену для Order Market
                */
                $cryptoPrices = \SlimApp\CryptoPrice::getTradingPairs();

                apiSpotAction:

                /*
                    Цена не в usd а в валюте A
                */
                $market_order_price = $cryptoPrices[$postsData["pair"]]["price_usd"];

                $order_quantity = number_format($postsData["market_order_second_currency_value"] / $market_order_price, 8, '.', '');

                if($postsData["order_type"] == "buy"){
                    if($balances["balances"][$pairTokens[1]] < $postsData["market_order_second_currency_value"]){

                        if($balance_changed == false){
                            $postsData["market_order_second_currency_value"] = $balances["balances"][$pairTokens[1]];
                            $balance_changed = true;

                            goto apiSpotAction;
                        }

                        throw new Exception("Insufficient market buy balance");
                    }

                    Wallet::decrease($fUser->id, $pairTokens[1], $postsData["market_order_second_currency_value"]);
                    Wallet::deposit($fUser->id, $pairTokens[0], $postsData["market_order_value"]);
                }

                if($postsData["order_type"] == "sell"){
                    if($balances["balances"][$pairTokens[0]] < $postsData["market_order_value"]){
                        
                        if($balance_changed == false){
                            $postsData["market_order_value"] = $balances["balances"][$pairTokens[0]];
                            $balance_changed = true;

                            goto apiSpotAction;
                        }
                        
                        throw new Exception("Insufficient market sell balance");
                    }

                    Wallet::decrease($fUser->id, $pairTokens[0], $postsData["market_order_value"]);
                    Wallet::deposit($fUser->id, $pairTokens[1], $postsData["market_order_second_currency_value"]);
                }

                $nOrder = R::dispense("orders");
                $nOrder -> user = $fUser->id;
                $nOrder -> status = "filled";
                $nOrder -> pair = $postsData["pair"];
                $nOrder -> order_type = $postsData["order_type"];
                $nOrder -> order_market = $postsData["order_market"];
                $nOrder -> order_price = $market_order_price;
                $nOrder -> order_value = $postsData["market_order_second_currency_value"];
                $nOrder -> order_quantity = $postsData["market_order_value"];
                $nOrder -> filled = $postsData["market_order_value"];
                $nOrder -> executed_at = date("Y-m-d H:i:s");
                $nOrder -> created_at = date("Y-m-d H:i:s");
                R::store($nOrder);

            }

            $array = [
                "status" => "success",
                "msg" => "Order placed",
                "redirect" => "/trade/".$postsData["pair"],
                "timeout" => 2000
            ];

            R::commit();

        } catch (\SlimApp\ValidationException | Exception $e) {

            R::rollback();

            $array = [
                "status" => "err",
                "msg" => $e->getMessage()
            ];

        }

        return \SlimApp\Response::prepare($this->response, "json", $array);

    }

    /**
     * @UserRoute('/api/spot/cancel', methods={"POST"})
     */
    public function apiSpotCancelAction()
    {
        R::begin();
        try {
            $body = $this->request->getBody();
    
            $data = json_decode($body, true);

            $post = new \SlimApp\Post($data);
            
            $postsData = $post->get([
                "order_id",
                "pair"
            ]);

            if (empty($postsData["order_id"])) {
                throw new ValidationException('order_id is required');
            }

            $fUser = R::findOne("users", "id = :id", [":id" => $_SESSION["user"]["id"]]);
            if (empty($fUser->id)) {
                throw new ValidationException('user not found');
            }

            $order = R::findOne("orders", "id = :id AND user = :user AND status = 'new'", [
                ":id" => $postsData["order_id"],
                ":user" => $fUser->id
            ]);

            if (empty($order->id)) {
                throw new ValidationException('order not found or cannot be cancelled');
            }

            // Calculate amount to return based on order type
            $pairTokens = explode("_", $order->pair);
            
            if ($order->order_type == "buy") {
                // For buy orders, return the quote currency (USDT)
                $returnAmount = $order->order_price * $order->order_quantity;
                Wallet::deposit($fUser->id, $pairTokens[1], $returnAmount);
            } else {
                // For sell orders, return the base currency (e.g., ETH)
                $returnAmount = $order->order_quantity;
                Wallet::deposit($fUser->id, $pairTokens[0], $returnAmount);
            }

            // Update order status to cancelled
            $order->status = "cancelled";
            $order->executed_at = date("Y-m-d H:i:s");
            R::store($order);

            $array = [
                "status" => "success",
                "msg" => "Order cancelled successfully and funds returned",
                "redirect" => "/trade/".$postsData["pair"],
                "timeout" => 2000,
            ];

            R::commit();

        } catch (\SlimApp\ValidationException | Exception $e) {
            R::rollback();
            $array = [
                "status" => "err",
                "msg" => $e->getMessage()
            ];
        }

        return \SlimApp\Response::prepare($this->response, "json", $array);
    }

}
