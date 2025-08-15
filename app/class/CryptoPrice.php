<?php

namespace SlimApp;

use RedBeanPHP\Facade as R;

class CryptoPrice
{

    public static $crypto0xList = [
        "BTC",
        "ETH",
        "BNB",
        "ADA",
        "XRP",
        "SOL",
        "DOT",
        "DOGE",
        "MATIC",
        "LTC",
        "LINK",
        "BCH",
        "TRX",
        "ATOM",
        "AVAX",
        "ETC",
        "AAVE",
        "UNI",
        "XLM",
        "NEAR",
        "VET",
        "FTM",
        "EGLD",
        "ALGO",
        "IOTA",
        "XTZ",
        "EOS",
        "COMP",
        "SNX",
        "CRV",
        "MIOTA",
        "SAND",
        "ENJ",
        "AXS",
        "CAKE",
        "CELO",
        "MANA",
        "BAT",
        "THETA",
        "ONE",
        "ZIL",
        "OMG",
        "QTUM",
        "ICP",
        "LRC",
        "ZRX",
        "IOST",
        "HOT",
        "ALPHA",
        "BAND",
        "INJ",
        "RAY",
        "MKR",
        "KAVA",
        "OXT",
        "SRM",
        "BSV",
        "QNT",
        "ZEC",
        "RSR"
    ];    

    // public static $cryptoCoingeckoList = [
    //     "polkadot" => "DOT",
    //     "chainlink" => "LINK",
    //     "cosmos-hub" => "ATOM",
    //     "cardano" => "ADA",
    //     "ethereum-classic" => "ETC"
    // ];

    public static function updateFrom0x($name)
    {

        $result = file_get_contents("https://app.0xprocessing.com/Api/ConvertCryptoToFiat?InCurrency=".$name."&OutCurrency=USD&InAmount=1");
	
        $result = json_decode($result, true);

        if(empty(@$result["result"])){
            return false;
        }

        $fCrypto = R::findOne("cryptoprice", "name = :name", [":name" => $name]);

        if(empty($fCrypto->id)){
            
            $fCrypto = R::dispense("cryptoprice");
            
        }

        $fCrypto -> name = $name;
        
        $fCrypto -> price_usd = number_format($result["result"], 2, '.', '');
        
        $fCrypto -> updated = date("H:i:s-d.m.Y");
        
        R::store($fCrypto);

    }

    public static function updateFromCoingecko($name, $cryptocurrency)
    {

        $result = file_get_contents("https://api.coingecko.com/api/v3/simple/price?ids=".$name."&vs_currencies=usd");
	
        $result = json_decode($result, true);

        if(empty(@$result["result"])){
            return false;
        }

        $fCrypto = R::findOne("cryptoprice", "name = :name", [":name" => $cryptocurrency]);

        if(empty($fCrypto->id)){
            
            $fCrypto = R::dispense("cryptoprice");
            
        }

        $fCrypto -> name = $cryptocurrency;
        
        $fCrypto -> price_usd = number_format($result["result"], 2, '.', '');
        
        $fCrypto -> updated = date("H:i:s-d.m.Y");
        
        R::store($fCrypto);

    }

    public static function updateFromBinance($only_get_prices = false) {
        // Используем endpoint для получения 24-часовой статистики
        $response = file_get_contents("https://api.binance.com/api/v3/ticker/24hr");
        $tickers = json_decode($response, true);

        if (empty($tickers)) {
            return false;
        }

        $currencyList = [];

        // Добавляем USDT как стабильную единицу с фиксированными значениями
        $currencyList["USDT-TRC-20"] = [
            "name" => "USDT-TRC-20",
            "price_usd" => "1.00",
            "min_price" => "1.00",
            "max_price" => "1.00",
            "percent_change" => "0.00",
            "volume" => "0.00" // Добавлен объем для USDT-TRC-20 (фиксированное значение)
        ];

        foreach ($tickers as $item) {
            $symbol = mb_strtoupper($item["symbol"]);

            // Фильтруем только пары с USDT
            if (!str_ends_with($symbol, "USDT")) {
                continue;
            }

            $currency = str_replace("USDT", "", $symbol);

            // Извлекаем данные и форматируем их
            $lastPrice = number_format((float)$item["lastPrice"], 2, '.', '');
            $lowPrice = number_format((float)$item["lowPrice"], 2, '.', '');
            $highPrice = number_format((float)$item["highPrice"], 2, '.', '');
            $priceChangePercent = number_format((float)$item["priceChangePercent"], 2, '.', '');
            $volume = number_format((float)$item["volume"], 2, '.', ''); // Извлекаем 24h торговый объем

            if (!$only_get_prices) {
                // Поиск записи в базе данных или создание новой
                $fCrypto = R::findOne("cryptoprice", "name = :name", [":name" => $currency]);

                if (empty($fCrypto->id)) {
                    $fCrypto = R::dispense("cryptoprice");
                }

                // Обновляем поля в базе данных
                $fCrypto->name = $currency;
                $fCrypto->price_usd = $lastPrice;
                $fCrypto->min_price = $lowPrice;
                $fCrypto->max_price = $highPrice;
                $fCrypto->percent_change = $priceChangePercent;
                $fCrypto->volume_24h = $volume; // Сохраняем объем в базе данных
                $fCrypto->updated = date("H:i:s-d.m.Y");

                R::store($fCrypto);
            }

            // Добавляем данные в массив $currencyList
            $currencyList[$currency] = [
                "name" => $currency,
                "price_usd" => $lastPrice,
                "min_price" => $lowPrice,
                "max_price" => $highPrice,
                "percent_change" => $priceChangePercent,
                "volume" => $volume // Добавляем объем в $currencyList
            ];
        }

        if ($only_get_prices) {
            return $currencyList;
        }
    }

    public static function updateTradingPairs() {
        // Список интересующих торговых пар в формате "BASE_QUOTE"
        $tradingPairs = [
            "BTC_USDT",
            "ETH_USDT",
            "TRX_USDT",
            "USDC_USDT",
            "XRP_USDT",
            "SOL_USDT",
            "DOGE_USDT",
            "TON_USDT",
            "BNB_USDT",
            "LTC_USDT",
            "XMR_USDT",
            "ADA_USDT",
            "DASH_USDT",
            "BCH_USDT",
            "ZEC_USDT",
            "ETC_USDT",
            "SHIB_USDT",
            "EOS_USDT",
            "XLM_USDT",
            "BTC_ETH",
            "ETH_BTC",
            "BNB_BTC",
            "BNB_ETH",
            "USDC_BTC",
            "USDC_ETH",
            "USDC_BNB",
            "BCH_BTC",
            "LTC_BTC",
            "XRP_BTC",
            "ADA_BTC",
            "SOL_BTC",
            "DOGE_BTC"
        ];

        // Получение информации о доступных торговых парах с Binance
        $exchangeInfoResponse = file_get_contents("https://api.binance.com/api/v3/exchangeInfo");
        $exchangeInfo = json_decode($exchangeInfoResponse, true);

        if (empty($exchangeInfo['symbols'])) {
            return false;
        }

        // Создание списка доступных символов на Binance
        $availableSymbols = [];
        foreach ($exchangeInfo['symbols'] as $symbolInfo) {
            $baseAsset = $symbolInfo['baseAsset'];
            $quoteAsset = $symbolInfo['quoteAsset'];
            $symbol = $baseAsset . '_' . $quoteAsset;
            $availableSymbols[$symbol] = $baseAsset . $quoteAsset;
        }

        // Получение данных о ценах за 24 часа
        $tickerResponse = file_get_contents("https://api.binance.com/api/v3/ticker/24hr");
        $tickers = json_decode($tickerResponse, true);

        if (empty($tickers)) {
            return false;
        }

        $result = [];

        // Обработка и сохранение данных для интересующих торговых пар
        foreach ($tradingPairs as $pair) {
            if (!isset($availableSymbols[$pair])) {
                continue; // Пропустить пары, которых нет на Binance
            }

            $binanceSymbol = $availableSymbols[$pair];

            // Поиск соответствующего тикера
            $tickerData = null;
            foreach ($tickers as $item) {
                if ($item['symbol'] === $binanceSymbol) {
                    $tickerData = $item;
                    break;
                }
            }

            if ($tickerData === null) {
                continue; // Пропустить, если данные не найдены
            }

            // Поиск или создание записи в базе данных
            $tradingPair = R::findOne("tradingpairs", "symbol = :symbol", [":symbol" => $pair]);

            if (empty($tradingPair->id)) {
                $tradingPair = R::dispense("tradingpairs");
            }

            // Обновление данных
            $tradingPair->symbol = $pair;
            $tradingPair->price_usd = $tickerData["lastPrice"];
            $tradingPair->min_price = $tickerData["lowPrice"];
            $tradingPair->max_price = $tickerData["highPrice"];
            $tradingPair->percent_change = $tickerData["priceChangePercent"];
            $tradingPair->volume_24h = $tickerData["volume"];
            $tradingPair->updated = date("H:i:s-d.m.Y");

            // Сохранение записи в базе данных
            R::store($tradingPair);

            \SlimApp\Exchange::processOrders($pair, $tickerData["lastPrice"]);

            // Добавление данных в результат
            $result[$pair] = [
                "price" => $tickerData["lastPrice"],
                "volume" => $tickerData["volume"],
                "highPrice" => $tickerData["highPrice"],
                "lowPrice" => $tickerData["lowPrice"],
                "priceChangePercent" => $tickerData["priceChangePercent"]
            ];
        }

        return $result;
    }

    public static function updateAll(){
        // foreach(self::$crypto0xList as $cryptocurrency){
        //     self::updateFrom0x($cryptocurrency);
        // }  
        
        // foreach(self::$cryptoCoingeckoList as $cryptocurrencyId => $cryptocurrency){
        //     self::updateFromCoingecko($cryptocurrencyId, $cryptocurrency);
        // } 

        self::updateFromBinance();

        self::updateTradingPairs();
    }


    public static function getTradingPairs() {
        /*
            Получаем все торговые пары
        */
        $tradingPairsMap = [];

        // Use the correct table name: trading_pairs (with underscore)
        $fTradingPairs = R::findAll("tradingpairs");

        // Check if any trading pairs were found to avoid null issues
        if (empty($fTradingPairs)) {
            return $tradingPairsMap; // Return empty array if no data
        }

        foreach ($fTradingPairs as $pair) {
            // Ensure the symbol is not null before adding to the map
            if (!empty($pair->symbol)) {

                $symbols = explode("_", $pair->symbol);

                $tradingPairsMap[$pair->symbol] = [
                    'symbol' => $pair->symbol,
                    'price_usd' => $pair->price_usd,
                    'percent_change' => $pair->percent_change,
                    'volume_24h' => $pair->volume_24h,
                    'min_price' => $pair->min_price,
                    'max_price' => $pair->max_price,
                    'updated' => $pair->updated
                ];

                $tradingPairsMap[$symbols[1]."_".$symbols[0]] = [
                    'symbol' => $pair->symbol,
                    'price_usd' => $pair->price_usd,
                    'percent_change' => $pair->percent_change,
                    'volume_24h' => $pair->volume_24h,
                    'min_price' => $pair->min_price,
                    'max_price' => $pair->max_price,
                    'updated' => $pair->updated
                ];

            }
        }

        return $tradingPairsMap;
    }

    public static function getAll(){

        /*
            Получаем все цены на валюты
        */
        $cryptopricesMap = [];

        $fCryptoprices = R::findAll("cryptoprice");

        foreach($fCryptoprices as $cryptoprice){
            $cryptopricesMap[$cryptoprice->name] = $cryptoprice->price_usd;
        }

        $cryptopricesMap["USDT"] = 1;

        return $cryptopricesMap;

    }

}