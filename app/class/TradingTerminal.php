<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception, DateTime;

class TradingTerminal
{

    public $tradingPairs = [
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
        // "XMR_USDT",
        "ADA_USDT",
        "DASH_USDT",
        "BCH_USDT",
        "ZEC_USDT",
        "ETC_USDT",
        "SHIB_USDT",
        "EOS_USDT",
        "XLM_USDT",

        // "BTC_ETH",
        // "ETH_BTC",
        // "BNB_BTC",
        // "BNB_ETH",
        // "BCH_BTC",
        // "LTC_BTC",
        // "XRP_BTC",
        // "ADA_BTC",
        // "SOL_BTC",
        // "DOGE_BTC"
    ];

}