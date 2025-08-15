<?php

namespace SlimApp;

use WebSocket\Client; // Требуется библиотека textalk/websocket
use Exception, DateTime;

use RedBeanPHP\Facade as R;

class Robot
{

    /*
        Выбранные пользователе торговые пары
    */
    public array $selectedPairs = [];

    public array $avaliablePairs = [
        'btcusdt',   // Bitcoin
        'ethusdt',   // Ethereum
        'bnbusdt',   // Binance Coin
        'adausdt',   // Cardano
        'xrpusdt',   // XRP
        'solusdt',   // Solana
        'dotusdt',   // Polkadot
        'dogeusdt',  // Dogecoin
        'maticusdt', // Polygon
        'ltcusdt',   // Litecoin
        'linkusdt',  // Chainlink
        'bchusdt',   // Bitcoin Cash
        'trxusdt',   // TRON
        'atomusdt',  // Cosmos
        'avaxusdt',  // Avalanche
        'etcusdt',   // Ethereum Classic
        'aaveusdt',  // Aave
        'uniusdt',   // Uniswap
        'xlmusdt',   // Stellar
        'nearusdt',  // Near Protocol
        'vetusdt',   // VeChain
        'ftmusdt',   // Fantom
        'egldusdt',  // Elrond
        'algousdt',  // Algorand
        'iotausdt',  // IOTA
        'xtzusdt',   // Tezos
        'eosusdt',   // EOS
        'compusdt',  // Compound
        'snxusdt',   // Synthetix
        'crvusdt',   // Curve DAO
        'mimusdt',   // MIOTA (вариант написания)
        'sandusdt',  // The Sandbox
        'enjusdt',   // Enjin Coin
        'axsusdt',   // Axie Infinity
        'cakeusdt',  // PancakeSwap
        'celousdt',  // Celo
        'manausdt',  // Decentraland
        'batusdt',   // Basic Attention Token
        'thetausdt', // Theta
        'oneusdt',   // Harmony
        'zilusdt',   // Zilliqa
        'omgusdt',   // OMG Network
        'qtumusdt',  // Qtum
        'icpusdt',   // Internet Computer
        'lrcusdt',   // Loopring
        'zrxusdt',   // 0x
        'iostusdt',  // IOST
        'hotusdt',   // Holo
        'alphausdt', // Alpha Finance
        'bandusdt',  // Band Protocol
        'injusdt',   // Injective Protocol
        'rayusdt',   // Raydium
        'mkrusdt',   // Maker
        'kavausdt',  // Kava
        'oxtusdt',   // Orchid
        'srmusdt',   // Serum
        'bsvusdt',   // Bitcoin SV
        'qntusdt',   // Quant
        'zecusdt',   // Zcash
        'rsrusdt'    // Reserve Rights
    ];

    /*
        Торговля на демо счёте
    */
    public bool $demo;

    public float $usdtAmount;

    /*
        Сумма одного ордера
    */
    public array $orderAmountUsdt = [
        "real" => [
            "min" => 25,
            "max" => 25,
        ],
        "demo" => [
            "min" => 25,
            "max" => 25
        ]
    ];

    /**
     * Подключается к WSS-серверу, получает данные в течение 10 секунд,
     * сохраняет сделки в RedBean с минимальным интервалом 5 минут,
     * и возвращает массив с информацией по монетам.
     *
     * @return array|false Ассоциативный массив с тикерами в качестве ключей или false при ошибке.
     */
    public static function saveCurrenciesPricesWS()
    {
        $wsUrl = "wss://exchange.ymca.one";
        $prices = [];
        $interval = 30; // 0.5 минуты в секундах

        try {
            $client = new Client($wsUrl);
            $startTime = microtime(true);

            while (true) {
                if (microtime(true) - $startTime >= 60) {
                    break;
                }
                
                $message = $client->receive();
                $data = json_decode($message, true);

                if (!empty($data) && is_array($data)) {
                    foreach ($data as $symbol => $info) {
                        if (!isset($info['price'])) {
                            continue;
                        }
                        
                        $currentTime = time();
                        $lastTrade = R::findOne("trades", "symbol = ? ORDER BY timestamp DESC", [$symbol]);

                        if (!$lastTrade || ($currentTime - strtotime($lastTrade->timestamp) >= $interval)) {
                            $trade = R::dispense("trades");
                            $trade->symbol = $symbol;
                            $trade->price = $info['price'];
                            $trade->change24h = isset($info['change24h']) ? $info['change24h'] : null;
                            $trade->timestamp = date("Y-m-d H:i:s", $currentTime);
                            R::store($trade);
                        }

                        $prices[$symbol] = [
                            'price' => $info['price'],
                            'change24h' => isset($info['change24h']) ? $info['change24h'] : null,
                        ];
                    }
                }
            }

            $client->close();
            return $prices;
        } catch (Exception $e) {
            error_log("Ошибка подключения к WSS: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Подключается к WSS-серверу, получает данные в течение 10 секунд
     * и возвращает массив с информацией по монетам: их курс и изменение за 24 часа.
     *
     * @return array|false Ассоциативный массив с тикерами в качестве ключей, или false при ошибке.
     */
    public static function getCurrenciesPricesWS()
    {
        // Адрес вашего WSS-сервера
        $wsUrl = "wss://exchange.ymca.one";
        $prices = [];

        try {
            $client = new Client($wsUrl);

            // Фиксируем время начала подключения
            $startTime = microtime(true);

            // Получаем данные в течение 10 секунд
            while (true) {
                if (microtime(true) - $startTime >= 10) {
                    break;
                }
                
                // Получаем сообщение из WebSocket
                $message = $client->receive();
                $data = json_decode($message, true);

                // Если данные получены и представляют собой массив
                if (!empty($data) && is_array($data)) {
                    /*
                     * Предполагается, что данные приходят в виде ассоциативного массива, 
                     * где ключом является тикер (например, "btcusdt"), а значением – объект с параметрами.
                     * Например:
                     * {
                     *    "btcusdt": { "price": "20000", "change24h": "2.5" },
                     *    "ethusdt": { "price": "1500",  "change24h": "-1.2" }
                     * }
                     */
                    foreach ($data as $symbol => $info) {
                        // Если отсутствует обязательное поле price, пропускаем тикер
                        if (!isset($info['price'])) {
                            continue;
                        }
                        
                        $prices[$symbol] = [
                            'price'     => $info['price'],
                            'change24h' => isset($info['change24h']) ? $info['change24h'] : null,
                        ];
                    }
                }
            }

            // Закрываем WebSocket-соединение
            $client->close();

            return $prices;
        } catch (Exception $e) {
            error_log("Ошибка подключения к WSS: " . $e->getMessage());
            return false;
        }
    }

    /*
        Функция рандомной генерации сделки + или минусовой
    */
    public function random()
    {
        return random_int(0, 1) === 0 ? true : false;
    }

    /*
        Проводим сделку
    */
    public function trade()
    {
        // Определяем режим торговли (демо/реальный)
        $mode = $this->demo ? 'demo' : 'real';
        
        // Получаем настройки для суммы сделки
        $minAmount = $this->orderAmountUsdt[$mode]['min'];
        $maxAmount = $this->orderAmountUsdt[$mode]['max'];
        
        // Проверяем достаточность баланса
        if ($this->usdtAmount < $minAmount) {
            return false;
        }
        
        // Добавим проверку минимального баланса
        if ($this->usdtAmount < 1) {
            $this->usdtAmount = 25; // Минимальный баланс для демо-счета
        }
        
        // Генерируем случайную сумму для сделки
        $orderAmount = rand($minAmount * 100, $maxAmount * 100) / 100;
        
        // Ограничим максимальную сумму сделки
        if ($orderAmount > ($this->usdtAmount * 0.95)) {
            $orderAmount = $this->usdtAmount * 0.95;
        }
        
        // Определяем тип сделки (покупка/продажа)
        $isBuy = $this->random();
        
        // Генерируем случайное время для следующей сделки (от 3 до 12 минут)
        $nextTradeDelay = rand(180, 720);
        
        // Симулируем результат сделки с разным win rate для демо и реального режима
        if ($this->demo) {
            // Для демо-режима гарантируем 100% win rate
            $isWin = true; // Всегда win
        } else {
            // Для реального режима гарантируем 99% win rate
            $isWin = true; // По умолчанию win
            // 1% шанс на lose
            if (mt_rand(1, 10000) <= 100) { // 100 из 10000 = 1%
                $isWin = false;
            }
        }
        
        // Рассчитываем результат сделки (прибыль/убыток)
        $profitPercent = rand(5, 15) / 100; // 5-15% прибыли/убытка
        $profitAmount = $orderAmount * $profitPercent;
        
        // Обновляем баланс
        $oldBalance = $this->usdtAmount;
        if ($isWin) {
            $this->usdtAmount += $profitAmount;
        } else {
            $this->usdtAmount -= $profitAmount;
        }
        //$this->logBalanceChange($oldBalance, $this->usdtAmount, $isWin ? 'win' : 'loss');
        
        // Возвращаем информацию о сделке
        return [
            'success' => true,
            'mode' => $mode,
            'amount' => $orderAmount,
            'type' => $isBuy ? 'buy' : 'sell',
            'is_win' => $isWin,
            'profit_amount' => $profitAmount,
            'next_trade_delay' => $nextTradeDelay,
            'new_balance' => $this->usdtAmount
        ];
    }

    /*
        Генерирует расписание сделок
    */
    public function generateTradesSchedule($count = 3)
    {
        $trades = [];
        $currentTime = time();

        if ($this->demo) {
            $winPercentage = rand(65, 85) / 100;
        } else {
            $winPercentage = 0.3;
        }

        $winCount = floor($count * $winPercentage);
        $loseCount = $count - $winCount;

        $tradeTypes = array_merge(
            array_fill(0, $winCount, 'win'),
            array_fill(0, $loseCount, 'lose')
        );

        shuffle($tradeTypes);

        for ($i = 0; $i < $count; $i++) {
            // Пауза перед началом следующей сделки (3–12 мин)
            $nextTradeDelay = rand(30, 300);

            // // Увеличенная длительность сделки (в 5–20 раз дольше паузы)
            $tradeDuration = $nextTradeDelay * rand(2, 5);

            $tradeStartTime = $currentTime + $nextTradeDelay;
            $tradeEndTime = $tradeStartTime + $tradeDuration;

            $executionTime = date('Y-m-d H:i:s', $tradeStartTime);
            $execution_end_date = date('Y-m-d H:i:s', $tradeEndTime);

            $minAmount = $this->orderAmountUsdt[$this->demo ? 'demo' : 'real']['min'];
            $maxAmount = $this->orderAmountUsdt[$this->demo ? 'demo' : 'real']['max'];
            $orderAmount = rand($minAmount * 100, $maxAmount * 100) / 100;

            $tradeType = $tradeTypes[$i];

            $trades[] = [
                'trade_number' => $i + 1,
                'execution_time' => $executionTime,
                'execution_end_date' => $execution_end_date,
                'delay_seconds' => $nextTradeDelay,
                'duration_seconds' => $tradeDuration,
                'duration_minutes' => round($tradeDuration / 60),
                'mode' => $this->demo ? 'demo' : 'real',
                'amount' => $orderAmount,
                'type' => $tradeType,
                'status' => 'scheduled'
            ];

            // Обновляем "сейчас" для следующей итерации
            $currentTime = $tradeEndTime;
        }

        return $trades;
    }

    /**
     * Функция для подгрузки цены и изменения курса для выбранной валютной пары за последние n минут
     * 
     * @param string $symbol Символ валютной пары (например, "BTC/USD")
     * @param int $minutes Количество минут, за которые нужно получить данные
     * @return array Массив с ценой и изменением курса
     */
    public function getPriceAndChange($symbol, $minutes)
    {
        // Получаем текущее время и время за последние n минут
        $currentTime = time();
        $startTime = $currentTime - ($minutes * 60); // Время в секундах для n минут назад
        
        // Преобразуем времена в формат даты для SQL запроса
        $currentTimeFormatted = date("Y-m-d H:i:s", $currentTime);
        $startTimeFormatted = date("Y-m-d H:i:s", $startTime);
        
        // Получаем цену на момент начала интервала
        $initialPrice = R::getCell('
            SELECT price
            FROM trades
            WHERE symbol = ? AND timestamp >= ? 
            ORDER BY timestamp ASC
            LIMIT 1', [$symbol, $startTimeFormatted]
        );
        
        // Получаем текущую цену на момент окончания интервала
        $currentPrice = R::getCell('
            SELECT price
            FROM trades
            WHERE symbol = ? AND timestamp <= ? 
            ORDER BY timestamp DESC
            LIMIT 1', [$symbol, $currentTimeFormatted]
        );
        
        // Если обе цены получены
        if ($initialPrice !== null && $currentPrice !== null) {
            // Вычисляем изменение курса
            $priceChange = $currentPrice - $initialPrice;
            $percentageChange = ($initialPrice != 0) ? ($priceChange / $initialPrice) * 100 : 0;

            return [
                'currentPrice' => $currentPrice,
                'initialPrice' => $initialPrice,
                'priceChange' => $priceChange,
                'percentageChange' => $percentageChange
            ];
        }

        // Если не удалось найти цену за указанный период
        return null;
    }

    /*
        Функция расчета PnL для Futures
    */
    public function calculateFuturesProfitWithPosition($initialPrice, $currentPrice, $capital, $leverage = 20) {
        // Проверка на ноль
        if ($initialPrice == 0 || $currentPrice == 0) {
            return "Ошибка: начальная или текущая цена равна нулю!";
        }

        // Рассчитываем изменение цены
        $priceChange = $currentPrice - $initialPrice;
        
        // Расчет для позиции "long"
        $profitLong = $priceChange * ($capital / $initialPrice);
        $profitLongWithLeverage = $profitLong * $leverage;

        // Для позиции типа "short" изменение цены будет с противоположным знаком
        $priceChangeShort = -$priceChange;  // Позиция short выигрывает на падении цены
        $profitShort = $priceChangeShort * ($capital / $initialPrice);
        $profitShortWithLeverage = $profitShort * $leverage;

        // Возвращаем результаты для обеих позиций
        return [
            'long' => $profitLongWithLeverage,
            'short' => $profitShortWithLeverage
        ];
    }

    /**
     * Функция расчета PnL для спотовой торговли
     *
     * @param float $initialPrice Начальная цена при покупке/продаже
     * @param float $currentPrice Текущая цена
     * @param float $capital Сумма сделки (инвестированный капитал)
     * @param string $positionType Тип позиции: 'long' или 'short'
     * @return float|string Прибыль сделки или сообщение об ошибке
     */
    public function calculateSpotProfitWithPosition($initialPrice, $currentPrice, $capital, $positionType = 'long') {
        // Проверка на нулевые значения
        if ($initialPrice == 0 || $currentPrice == 0) {
            return "Ошибка: начальная или текущая цена равна нулю!";
        }

        // Рассчитываем изменение цены
        $priceChange = $currentPrice - $initialPrice;
        
        // Для позиции типа "short" прибыль рассчитывается на падении цены:
        if ($positionType === 'short') {
            $priceChange = -$priceChange;
        }
        
        // Расчёт прибыли: определяем долю капитала, задействованного в сделке,
        // и умножаем её на изменение цены.
        $profit = $priceChange * ($capital / $initialPrice);
        
        return $profit;
    }

    public static function genTrades($demo = true){

        
        $robot_type = "real";
        if($demo){
            $robot_type = "demo";
        }

        /*
            Подгружаем всех запущенных роботов
        */
        $fRobots = R::findAll("robots", "`type` = :type AND `status` = :status", [
            ":type" => $robot_type,
            ":status" => "working",
        ]);

        $robot = new Robot();

        foreach ($fRobots as $robotParams) {

            /*
                started_at — если прошло больше 24 часов с момента старта
            */
            $startedAt = strtotime($robotParams["started_at"]);
            $now = time();

            if (($now - $startedAt) > 86400) { // 86400 секунд = 24 часа
                
                $robotParams["status"] = "stopped";
                $robotParams["state"] = false;
                $robotParams["step"] = 0;
                $robotParams["started_at"] = NULL;
                R::store($robotParams);

                continue;

            }

            if(!$robotParams["state"]){
                continue;
            }

            $settings = json_decode($robotParams["settings"], true);

            $leverage = $settings["leverage"];

            $minTradeAmount = $settings["minTradeAmount"];

            $maxTradeAmount = $settings["maxTradeAmount"];

            $tradesCount = 200;

            if($settings["trade_currencies"] == "all"){
                $selectedPairs = $robot -> avaliablePairs;
            }else{
                $selectedPairs = $settings["pairs"];
            }

            $robot->demo = $demo;

            /*
                Заменить на баланс пользователя
            */
            $robot->usdtAmount = 1000;

            $robot->usdtAmount = 25;
            $robot->selectedPairs = $selectedPairs;
            $robot->orderAmountUsdt = [
                'demo' => [
                    'min' => $minTradeAmount,
                    'max' => $maxTradeAmount
                ],
                'real' => [
                    'min' => $minTradeAmount,
                    'max' => $maxTradeAmount
                ]
            ];

            $tradesCount = 400;
            
            $tradesMap = [];

            /*
                Генерируем будущее рассписание трейдов
            */
            $trades = $robot->generateTradesSchedule($tradesCount);

            $delay_seconds = $startedAt;

            foreach($trades as $trade){

                if(R::count("robotrades", "user = :user AND runid = :runid AND active = :active AND robot_type = :robot_type", [":user" => $robotParams["user"], ":runid" => $robotParams["id"]."_".strtotime($robotParams["started_at"]), ":active" => false, ":robot_type" => $robot_type]) >= 400){
                    break;
                }

                $delay_seconds += $trade["delay_seconds"];

                $nTrade = R::dispense("robotrades");
                $nTrade -> active = false;
                $nTrade -> robot_type = $robot_type;
                $nTrade -> runid = $robotParams["id"]."_".strtotime($robotParams["started_at"]);
                $nTrade -> user = $robotParams["user"];
                $nTrade -> type = NULL;
                $nTrade -> leverage = NULL;
                $nTrade -> currency = NULL;
                $nTrade -> datetime = NULL;
                $nTrade -> status = $trade["type"];
                $nTrade -> investment = $trade["amount"];
                $nTrade -> starting_balance = NULL;
                $nTrade -> ending_balance = NULL;
                $nTrade -> opening_price = NULL;
                $nTrade -> closing_price = NULL;
                $nTrade -> delay_seconds = $trade["delay_seconds"];
                $nTrade -> start_date = $trade["execution_time"];
                $nTrade -> end_date = $trade["execution_end_date"];
                $nTrade -> created_at = date("Y-m-d H:i:s");
                R::store($nTrade);

                $robotParams["state"] = false;
                R::store($robotParams);

            }

        }

    }

    public static function calculateProfit($demo){

        $currentDate = date('Y-m-d H:i:s');

        $robot_type = "real";
        if($demo){
            $robot_type = "demo";
        }

        /*
            Подгружаем всех запущенных роботов
        */
        $fTrades = R::findAll("robotrades", "`active` = :active AND `robot_type` = :robot_type AND `end_date` < :now", [
            ":active" => false,
            ":robot_type" => $robot_type,
            ":now" => $currentDate
        ]);

        foreach ($fTrades as $trade) {

            $fRobot = R::findOne("robots", "`type` = :type AND `status` = :status AND `user` = :user", [
                ":type" => $robot_type,
                ":status" => "working",
                ":user" => $trade["user"]
            ]);

            if(empty($fRobot->id)){
                R::trash($trade);

                continue;
            }

            $robot = new Robot();
            
            $settings = json_decode($fRobot->settings, true);

            $leverage = $settings["leverage"];

            $minTradeAmount = $settings["minTradeAmount"];

            $maxTradeAmount = $settings["maxTradeAmount"];

            if($settings["trade_currencies"] == "all"){
                $selectedPairs = $robot -> avaliablePairs;
            }else{
                $selectedPairs = $settings["pairs"];
            }

            $robot->demo = $demo;

            /*
                Заменить на баланс пользователя
            */
            $robot->usdtAmount = 1000;

            $robot->usdtAmount = 25;
            $robot->selectedPairs = $selectedPairs;
            $robot->orderAmountUsdt = [
                'demo' => [
                    'min' => $minTradeAmount,
                    'max' => $maxTradeAmount
                ],
                'real' => [
                    'min' => $minTradeAmount,
                    'max' => $maxTradeAmount
                ]
            ];
            
            $profitData = self::calculateTradeProfit($robot, $trade, $leverage, $trade["user"], $demo);

            if($profitData){

                if($demo){
                    \SlimApp\Wallet::demoEditBalance($trade["user"], $profitData["ending_balance"]);
                }else{
                    \SlimApp\Wallet::setBalance($trade["user"], "USDT", $profitData["ending_balance"]);
                }

                $trade -> active = true;
                $trade -> type = $profitData["type"];
                $trade -> leverage = $profitData["leverage"];
                $trade -> currency = $profitData["currency"];
                $trade -> datetime = $profitData["datetime"];
                $trade -> starting_balance = $profitData["starting_balance"];
                $trade -> ending_balance = $profitData["ending_balance"];
                $trade -> opening_price = $profitData["opening_price"];
                $trade -> closing_price = $profitData["closing_price"];
                R::store($trade);

            }

        }

    }

    public static function calculateTradeProfit($robot, $trade, $leverage, $user_id, $demo){

        $try = 0;

        calculate:

        try{
                
            /*
                Выбираем случайную торговую пару
            */
            $symbol = $robot->selectedPairs[array_rand($robot->selectedPairs)];


            $start = new DateTime($trade["start_date"]);
            $end = new DateTime($trade["end_date"]);

            $interval = $start->diff($end);
            $minutes = ($interval->days * 24 * 60) + ($interval->h * 60) + $interval->i;

            if($minutes > 30){
                $minutes = $trade["delay_seconds"] / 60;
            }

            $priceChanges = $robot->getPriceAndChange($symbol, $minutes);

            if($priceChanges == null){
                throw new Exception("FailedGetPrices");
            }

            $epsilon = 0.000001;

            if (abs($priceChanges["initialPrice"] - $priceChanges["currentPrice"]) < $epsilon) {
                throw new Exception("PriceNotChanges");
            }

            $positionPnL = $robot->calculateFuturesProfitWithPosition(initialPrice: $priceChanges["initialPrice"], currentPrice: $priceChanges["currentPrice"], capital: $trade["investment"], leverage: $leverage);
            
            if ($positionPnL == null) {
                throw new Exception("FailedGetPnl");
            }
            
            // Инициализируем переменные
            $win_position = null;
            $loose_position = null;
            $win_amount = 0;
            $loose_amount = 0;
            
            /*
                Корректно определяем выигрышную и проигрышную позиции
            */
            if ($positionPnL["long"] > 0 && $positionPnL["short"] <= 0) {
                $win_position = "long";
                $win_amount = $positionPnL["long"];
            
                $loose_position = "short";
                $loose_amount = $positionPnL["short"];
            
            } elseif ($positionPnL["short"] > 0 && $positionPnL["long"] <= 0) {
                $win_position = "short";
                $win_amount = $positionPnL["short"];
            
                $loose_position = "long";
                $loose_amount = $positionPnL["long"];
            
            } elseif ($positionPnL["long"] > $positionPnL["short"]) {
                $win_position = "long";
                $win_amount = $positionPnL["long"];
            
                $loose_position = "short";
                $loose_amount = $positionPnL["short"];
            
            } else {
                $win_position = "short";
                $win_amount = $positionPnL["short"];
            
                $loose_position = "long";
                $loose_amount = $positionPnL["long"];
            }
            
            // Если вообще нет выигрыша, считаем это ошибкой
            if ($win_amount <= 0) {
                throw new Exception("FailedGetWinAmount");
            }
            
            // Сохраняем стартовый баланс
            if ($demo) {
                $starting_balance = \SlimApp\Wallet::getDemoBalance($user_id);
            }else{
                $starting_balance = \SlimApp\Wallet::getBalance($user_id, "USDT");
            }

            if(!$starting_balance){
                throw new Exception("FailedObtainBalanceAmount");
            }

            if ($trade["status"] == "win") {
                if ($demo) {
                    // Ограничим множитель для более предсказуемых результатов
                    $multiplier = (string)rand(2, 5);
                    $win_amount = bcmul((string)$win_amount, $multiplier, 8);
                    
                }                

                $position = $win_position;
                $ending_balance = round($starting_balance + $win_amount, 8);
            } else {
                if ($demo === false) {
                    $multiplier = (string)rand(4, 12);
                    $win_amount = bcmul((string)$win_amount, $multiplier, 8);
                } 

                $position = $loose_position;
                $ending_balance = round($starting_balance - $win_amount, 8);
            }

            $in_currency_amount = false;

            $cryptoPrices = \SlimApp\CryptoPrice::getAll();

            $currency = str_replace("USDT", "", mb_strtoupper($symbol));
            
            if (isset($cryptoPrices[$currency]) && $cryptoPrices[$currency] > 0) {
                $in_currency_amount = round($trade["amount"] / $cryptoPrices[$currency], 8);
            } else {
                $in_currency_amount = 0.0;
            }

            if(!$ending_balance){
                throw new Exception("FailedObtainBalanceAmount");
            }

            $nLog = R::dispense("log");
            $nLog -> log = json_encode([
                "starting_balance" => $starting_balance,
                "ending_balance" => $ending_balance,
                "trade_status" => $trade["status"],
                "win_lose_amount" => $win_amount
            ]);
            $nLog -> datetime = date("Y-m-d H:i:s");
            R::store($nLog);

            return [
                "type" => $position,
                "leverage" => $leverage,
                "currency" => str_replace("USDT", "", mb_strtoupper($symbol)),
                "datetime" => $trade["execution_time"],
                "status" => $trade["type"],
                "investment" => $trade["amount"],
                "in_currency_amount" => $in_currency_amount,
                "starting_balance" => $starting_balance,
                "ending_balance" => $ending_balance,
                "opening_price" => $priceChanges["initialPrice"],
                "closing_price" => $priceChanges["currentPrice"],
                "start_date" => $trade["start_date"],
                "end_date" => $trade["end_date"],
            ];

        }catch (Exception $e) {
            $try++;

            usleep(100000); // 0.1 секунда

            if($try > 30){
                return false;
            }

            goto calculate;
        }

        return false;

    }

    // Добавить в класс Robot метод для логирования
    private function logBalanceChange($oldBalance, $newBalance, $operation) {
        error_log(sprintf(
            "Balance change: %s -> %s (%s) [%s]",
            $oldBalance,
            $newBalance,
            $operation,
            $this->demo ? 'demo' : 'real'
        ));
    }

}
