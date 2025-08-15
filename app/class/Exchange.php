<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

use Exception;

class Exchange
{
    
    function findCurrency($currency_id){
        return R::findOne("currencies", "id = :id AND status = :status", [":id" => $currency_id, ":status" => "true"]);
    }

    function findCurrencyPaymentSystem($paymentsystem_id){
        return R::findOne("paymentsystems", "id = :id AND status = :status", [":id" => $paymentsystem_id, ":status" => "true"]);
    }

    function findPriceModificator($in_currency, $out_currency){
        return R::findOne("fee", "`status` = :status AND `in_currency` = :in_currency AND `out_currency` = :out_currency", [":status" => "true", ":in_currency" => $in_currency, ":out_currency" => $out_currency]);
    }

    function findCurrencyPrice($price_id){
        return R::findOne("prices", "id = :id", [":id" => $price_id]);
    }

    function getCurrencyOutVariants($in_currency, $out_currencies){

        $outCurrenciesMap = [];

        $fInCurrency = self::findCurrency($in_currency);

        if (empty($fInCurrency->id)) {
            return false;
        }

        $paymentSystem = self::findCurrencyPaymentSystem($fInCurrency->payment_system);

        if (empty($paymentSystem->id)) {
            return false;
        }

        $inCurrencyPrice = self::findCurrencyPrice($fInCurrency->price);

        if (empty($inCurrencyPrice->id)) {
            return false;
        }
     
        $min = 0;

        $usdt_price = false;

        foreach ($out_currencies as $outCurrency) {
            $fOutCurrency = self::findCurrency($outCurrency);

            if (!empty($fOutCurrency->id)) {
                $outCurrencyPrice = self::findCurrencyPrice($fOutCurrency->price);

                if($fOutCurrency->id == $fInCurrency->id){
                    continue;
                }

                if (!empty($outCurrencyPrice->id)) {

                    $inCurrencyUsdtPrice = $inCurrencyPrice->price;

                    /*
                        Применяем модификатор цены
                    */
                    $fee = self::findPriceModificator($in_currency, $fOutCurrency->id);

                    if(!empty($fee->price_modificator)){
                        $feePercentage = $fee->price_modificator / 100;
                        
                        if ($fee->price_modificator < 0) {
                            // Subtract the fee percentage from the total price
                            $inCurrencyUsdtPrice -= $inCurrencyUsdtPrice * abs($feePercentage);
                        } else {
                            // Add the fee percentage to the total price
                            $inCurrencyUsdtPrice += $inCurrencyUsdtPrice * $feePercentage;
                        }
                    }    

                    // if($in_currency == 15 AND $fOutCurrency->id == 20){

                    //     echo "<pre>";

                    //     echo " было: ".$inCurrencyPrice->price." стало: ".$inCurrencyUsdtPrice." %: ".$fee->price_modificator;

                    //     exit();
                    // }

                    // Рассчитываем количество inCurrency, которое можно получить за 1 единицу outCurrency
                    $price = $inCurrencyUsdtPrice / $outCurrencyPrice->price;

                    // Форматируем цену с учетом нужного количества знаков после запятой
                    // $formattedPrice = number_format($price, $fOutCurrency["decimals"], '.', '');
                    $formattedPrice = $price;

                    if($fOutCurrency->code == "USDT"){
                        $usdt_price = $formattedPrice;

                        // Расчет min как количество inCurrency, эквивалентное 200 долларов
                        $minCurrencyRequired = 200 / $inCurrencyPrice->price;  // Теперь 200 долларов делится на цену
                        if ($minCurrencyRequired > $min) {
                            $min = number_format($minCurrencyRequired, $fInCurrency["decimals"], '.', '');
                        }

                        if(!empty($fInCurrency->min)){
                            $min = $fInCurrency->min;
                        }
                        
                    }

                    // $fOutCurrency["tech_name"]
                    $outCurrenciesMap[$fOutCurrency["id"]] = $formattedPrice;
                }
            }
        }

        $regex = $paymentSystem->regex ? $paymentSystem->regex : false;

        if($regex){
            $regex = \SlimApp\Regex::split($regex);
        }

        $currency_name = $fInCurrency->tech_name ? $fInCurrency->tech_name : $fInCurrency->name;

        if(strripos($currency_name, "USDT")){
            $usdt_price = 1;
        }

        return [
            "category" => $paymentSystem->category,
            "in_currency_id" => $fInCurrency->id,
            "in_currency_category" => $paymentSystem->category,
            "in_currency_icon" => $paymentSystem->logo,
            "params" => [
                "prices" => $outCurrenciesMap,
                "usdt_price" => $usdt_price,
                "regex" => $regex,
                "decimals" => (int)$fInCurrency->decimals,
                "reserve" => (float)$fInCurrency->reserve,
                "min" => $min,
                "icon" => $paymentSystem->logo,
                "name" => $currency_name,
                "code" => $fInCurrency->code,
            ]
        ]; 

    }

    function getExchangeDirections(){
        
        $exchangeDirectionsMap = [];

        $allExchangeDirections = R::findAll("exchangedirections", "status = :status", [":status" => "true"]);

        foreach ($allExchangeDirections as $direction) {
            
            $exchangeDirection = self::getCurrencyOutVariants($direction["in"], json_decode($direction["out"], true));

            if($exchangeDirection){
                $exchangeDirectionsMap[$exchangeDirection["category"]][$exchangeDirection["in_currency_id"]] = $exchangeDirection["params"];
            }
        }

        return $exchangeDirectionsMap;

    }

    public function calculate($in_currency, $out_currency, $in_currency_amount)
    {
        
        $inCurrency = self::findCurrency($in_currency);

        if (empty($inCurrency->id)) {
            throw new Exception("in_currency.not_found");
        }

        $outCurrency = self::findCurrency($out_currency);

        if (empty($outCurrency->id)) {
            throw new Exception("out_currency.not_found");
        }

        if (!v::floatVal()->between(0.00000001, 1000000000)->validate($in_currency_amount)) {
            throw new Exception("amount_must_be_from_0.00000001_to_1000000000");
        } 

        $currencyOutVariants = self::getCurrencyOutVariants($inCurrency->id, [$outCurrency->id]);

        $out_currency_amount = number_format($in_currency_amount * $currencyOutVariants["params"]["prices"][$outCurrency->id], $outCurrency->decimals, '.', '');

        if($out_currency_amount > $outCurrency->reserve){
            throw new Exception("Недостаточный резерв для выбранной валюты вывода");
        }

        $inPaymentSystem = self::findCurrencyPaymentSystem($inCurrency->payment_system);

        if (empty($inPaymentSystem->id)) {
            return false;
        }

        $outPaymentSystem = self::findCurrencyPaymentSystem($outCurrency->payment_system);

        if (empty($outPaymentSystem->id)) {
            return false;
        }

        return [
            "in_currency" => $in_currency,
            "in_currency_name" => $inCurrency->tech_name ? $inCurrency->tech_name : $inCurrency->name,
            "in_currency_code" => $inCurrency->code,
            "in_currency_id" => $inCurrency->id,
            "in_currency_icon" => $currencyOutVariants["in_currency_icon"],
            "in_currency_price" => $in_currency,
            "in_currency_amount" => $in_currency_amount,
            "in_currency_payment_system" => $inPaymentSystem->id,
            "out_currency" => $out_currency,
            "out_currency_name" => $outCurrency->tech_name ? $outCurrency->tech_name : $outCurrency->name,
            "out_currency_code" => $outCurrency->code,
            "out_currency_icon" => $outPaymentSystem->logo,
            "out_currency_id" => $outCurrency->id,
            "exchange_rate" => $currencyOutVariants["params"]["prices"][$outCurrency->id],
            "out_currency_reserve" => $outCurrency->reserve,
            "out_currency_amount" => $out_currency_amount,
            "in_category" => $currencyOutVariants["in_currency_category"],
            "out_category" => $outPaymentSystem->category
        ];

    }

    public function generateRandomHistoryExchangeRecord(){

        $types = [
            "crypto",
            "cash",
            "banks"
        ];

        $exchangesDirectionsMap = [];

        $exchange = new \SlimApp\Exchange();

        $exchangesDirections = $exchange->getExchangeDirections();

        foreach($types as $type){
            foreach($exchangesDirections[$type] as $k => $exchangesDirection){
                $exchangesDirectionsMap[$k] = $exchangesDirection;
            }
        }

        /*
            Получаем ID валюты
        */
        $randomExchangeDirectionId = array_rand($exchangesDirectionsMap);

        /*
            Получаем рандомную валюту
        */
        $exchangeDirection = $exchangesDirectionsMap[$randomExchangeDirectionId];

        /*
            Получаем список доступных направлений для этой валюты
        */
        $randomDirectionUsdtPrice = $exchangeDirection["usdt_price"];

        if(!$randomDirectionUsdtPrice){
            throw new Exception("У валюты ".$exchangeDirection["name"]." нет стоимости в USDT");
        }

        /*
            Получаем цену в usdt за одну монету in_currency
        */
        $randomDirectionPrices = $exchangeDirection["prices"];

        /*
            Выбираем случайную валюту обмена
        */
        $randomDirectionOutCurrencyId = array_rand($randomDirectionPrices);
        
        $out_currency = $exchangesDirectionsMap[$randomDirectionOutCurrencyId];

        /*
            Генерируем случайную сумму от 200$ до 800$
        */
        $usdt_amount = rand(200, 800);
        /*
            Получаем количество монет in, эквивалентное сгенерированной сумме в USDT в диапазоне 200$ до 800$.
        */
        $total_in_amount = $usdt_amount / $randomDirectionUsdtPrice;

        $in_amount = number_format($total_in_amount, $exchangeDirection["decimals"], '.', '');

        $calculated = self::calculate($randomExchangeDirectionId, $randomDirectionOutCurrencyId, $in_amount);

        return [
            "date" => date("Y-m-d H:i:s"),
            "in_currency_name" => $exchangeDirection["name"],
            "in_currency_icon" => $exchangeDirection["icon"],
            "in_amount" => number_format($calculated["in_currency_amount"], 8, '.', ''),
            "out_currency_name" => $out_currency["name"],
            "out_currency_icon" => $out_currency["icon"],
            "out_amount" => number_format($calculated["out_currency_amount"], 8, '.', ''),
        ];

    }

    public static function processOrders($pair, $current_price) {
        try {
            // Получаем все ордера со статусом new для данной пары
            $orders = R::find('orders', 'pair = :pair AND status = :status ORDER BY created_at ASC', [
                ':pair' => $pair,
                ':status' => 'new'
            ]);

            if (empty($orders)) {

                echo "Orders not found ".$pair." <br>";

                return false;
            }

            $pairTokens = explode('_', $pair);
            $baseCurrency = $pairTokens[0];  // Первая валюта в паре
            $quoteCurrency = $pairTokens[1]; // Вторая валюта в паре

            foreach ($orders as $order) {

                echo "order_price: ".$order->order_price."<br>";

                echo "current_price: ".$current_price."<br>";


                // Для ордеров на покупку: проверяем, если цена ордера >= текущей цены
                if ($order->order_type == 'buy' && $order->order_price >= $current_price) {
                   
                    // Выполняем обмен
                    Wallet::decrease($order->user, $baseCurrency, $order->order_quantity);
                    Wallet::deposit($order->user, $quoteCurrency, $order->order_value);

                    // Обновляем статус ордера
                    $order->status = 'filled';
                    $order->filled = $order->order_quantity;
                    $order->executed_at = date('Y-m-d H:i:s');
                    R::store($order);

                }
                // Для ордеров на продажу: проверяем, если цена ордера <= текущей цены
                else if ($order->order_type == 'sell' && $order->order_price <= $current_price) {
                    // Проверяем баланс покупателя
                    
                    // Пересчитываем стоимость по текущей цене
                    $current_value = $order->order_quantity * $current_price;
                    // Выполняем обмен по текущей цене
                    Wallet::decrease($order->user, $quoteCurrency, $current_value);
                    Wallet::deposit($order->user, $baseCurrency, $order->order_quantity);

                    // Обновляем статус ордера и сохраняем фактическую цену исполнения
                    $order->status = 'filled';
                    $order->filled = $order->order_quantity;
                    $order->order_price = $current_price; // Обновляем цену на текущую
                    $order->order_value = $current_value; // Обновляем стоимость на актуальную
                    $order->executed_at = date('Y-m-d H:i:s');
                    R::store($order);
                }
            }

            return true;
        } catch (Exception $e) {
            error_log("Error processing orders: " . $e->getMessage());
            return false;
        }
    }

    public function getCurrentPrice($pair) {
        try {
            $client = new Client();
            $response = $client->get("https://api.binance.com/api/v3/ticker/price?symbol=" . str_replace('_', '', $pair));
            $data = json_decode($response->getBody(), true);
            
            if (isset($data['price'])) {
                return floatval($data['price']);
            }
            
            return false;
        } catch (Exception $e) {
            error_log("Error getting current price: " . $e->getMessage());
            return false;
        }
    }
    
}
