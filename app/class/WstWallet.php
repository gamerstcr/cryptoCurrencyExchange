<?php

namespace SlimApp;
use Exception, DateTime;

use RedBeanPHP\Facade as R;

use WestWallet\WestWallet\Client;
use WestWallet\WestWallet\InsufficientFundsException;

use GuzzleHttp\Client as GuzzleClient;

class WstWallet
{

    public $client;

    public $user_id;

    public $avaliableCurrencies = [
        "BTC" => [
            "BTC" => "Bitcoin"
        ],
        "ETH" => [
            "ETH" => "Ethereum"
        ],
        "TRX" => [
            "TRX" => "TRON"
        ],
        "USDT" => [
            "USDTTRC20" => "Tron (TRC20)", 
            "USDTSOL" => "Solana",
            "USDTTON" => "The Open Network",
            "USDTBEP" => "BNB Smart Chain (BEP20)", // alt name
            "USDTBEP20" => "BNB Smart Chain (BEP20)",
            "USDTERC" => "Ethereum (ERC20)", // alt name
            "USDTERC20" => "Ethereum (ERC20)" 
        ],
        "USDC" => [
            "USDCTRC" => "Tron (TRC20)", // alt name
            "USDCTRC20" => "Tron (TRC20)",
            "USDCERC" => "Ethereum (ERC20)", // alt name
            "USDCERC20" => "Ethereum (ERC20)" 
        ],
        "XRP" => [
            "XRP" => "Ripple"
        ],
        "SOL" => [
            "SOL" => "Solana"
        ],
        "DOGE" => [
            "DOGE" => "Dogecoin"
        ],
        "TON" => [
            "TON" => "The Open Network",
        ],
        "BNB" => [
            "BNB20" => "BNB Smart Chain (BEP20)",
        ],
        "LTC" => [
            "LTC" => "Litecoin"
        ],
        "XMR" => [
            "XMR" => "Monero"
        ],
        "ADA" => [
            "ADA" => "Cardano"
        ],
        "DASH" => [
            "DASH" => "Dash"
        ],
        "BCH" => [
            "BCH" => "Bitcoin Cash"
        ],
        "ZEC" => [
            "ZEC" => "Zcash"
        ],
        "NOT" => [
            "NOT" => "Notcoin"
        ],
        "ETC" => [
            "ETC" => "Ethereum Classic"
        ],
        "SHIB" => [
            "SHIB" => "SHIBA INU (BEP-20)"
        ],
        "EOS" => [
            "EOS" => "EOS"
        ],
        "XLM" => [
            "XLM" => "Stellar"
        ]
    ];

    public $currencies = [
        [ "name" => "Bitcoin", "code" => "BTC", "networks" => ["BTC" => "Bitcoin"]],
        [ "name" => "Ethereum", "code" => "ETH", "networks" => ["ETH" => "Ethereum"]],
        [ "name" => "TRON", "code" => "TRX", "networks" => ["TRX" => "TRON"]],
        [ "name" => "USDT", "code" => "USDT", "networks" => ["USDTTRC20" => "Tron (TRC20)", "USDTSOL" => "Solana", "USDTTON" => "The Open Network", "USDTBEP20" => "BNB Smart Chain (BEP20)", "USDTERC20" => "Ethereum (ERC20)"]],
        [ "name" => "USDC", "code" => "USDC", "networks" => ["USDCTRC20" => "Tron (TRC20)", "USDCERC" => "Ethereum (ERC20)"]],
        [ "name" => "Ripple", "code" => "XRP", "networks" => ["XRP" => "Ripple"]],
        [ "name" => "Solana", "code" => "SOL", "networks" => ["SOL" => "Solana"]],
        [ "name" => "Dogecoin", "code" => "DOGE", "networks" => ["DOGE" => "Dogecoin"]],
        [ "name" => "The Open Network", "code" => "TON", "networks" => ["TON" => "The Open Network"]],
        [ "name" => "Litecoin", "code" => "LTC", "networks" => ["LTC" => "Litecoin"]],
        [ "name" => "Monero", "code" => "XMR", "networks" => ["XMR" => "Monero"]],
        [ "name" => "Cardano", "code" => "ADA", "networks" => ["ADA" => "Cardano"]],
        [ "name" => "Dash", "code" => "DASH", "networks" => ["DASH" => "Dash"]],
        [ "name" => "Bitcoin Cash", "code" => "BCH", "networks" => ["BCH" => "Bitcoin Cash"]],
        [ "name" => "Zcash", "code" => "ZEC", "networks" => ["ZEC" => "Zcash"]],
        [ "name" => "Notcoin", "code" => "NOT", "networks" => ["NOT" => "Notcoin"]],
        [ "name" => "Ethereum Classic", "code" => "ETC", "networks" => ["ETC" => "Ethereum Classic"]],
        [ "name" => "SHIBA INU (BEP-20)", "code" => "SHIB", "networks" => ["SHIB" => "SHIBA INU (BEP-20)"]],
        [ "name" => "EOS", "code" => "EOS", "networks" => ["EOS" => "EOS"]],
        [ "name" => "Stellar", "code" => "XLM", "networks" => ["XLM" => "Stellar"]]
    ];

    public $explorerLinks = [
        'BTC' => 'https://www.blockchain.com/en/explorer/transactions/btc',
        'ETH' => 'https://etherscan.io/tx',
        'TRX' => 'https://tronscan.org/#/transaction',
        'USDTTRC' => 'https://tronscan.org/#/transaction',
        'USDTSOL' => 'https://solscan.io/tx',
        'USDTTON' => 'https://tonviewer.com/transaction',
        'USDTBEP' => 'https://bscscan.com/tx',
        'USDTBEP20' => 'https://bscscan.com/tx',
        'USDTERC' => 'https://etherscan.io/tx',
        'USDCTRC20' => 'https://tronscan.org/#/transaction',
        'USDCERC20' => 'https://etherscan.io/tx',
        'XRP' => 'https://xrpscan.com/tx',
        'SOL' => 'https://solscan.io/tx',
        'DOGE' => 'https://blockchair.com/dogecoin/transaction',
        'TON' => 'https://tonviewer.com/transaction',
        'BNB20' => 'https://bscscan.com/tx',
        'LTC' => 'https://litecoinspace.org/tx',
        'XMR' => 'https://blockchair.com/ru/monero/transaction',
        'ADA' => 'https://cardanoscan.io/transaction',
        'DASH' => 'https://explorer.dash.org/insight/tx',
        'BCH' => 'https://explorer.bitcoinunlimited.info/tx',
        'ZEC' => 'https://blockchair.com/zcash/transaction',
        'NOT' => 'https://tonviewer.com/transaction',
        'ETC' => 'https://etc.blockscout.com/tx',
        'SHIB' => 'https://bscscan.com/tx',
        'EOS' => 'https://explorer.evm.eosnetwork.com/tx',
        'XLM' => 'https://blockchair.com/stellar/transaction',
    ];

    public $minWithdrawAmount = [
        "BTC" => 0.0001,
        "ETH" => 0.001,
        "TRX" => 10,
        "USDTTRC" => 1,
        "USDTSOL" => 0.1,
        "USDTTON" => 1,
        "USDTBEP" => 10,
        "USDTERC" => 1,
        "USDCTRC" => 10,
        "USDCERC" => 10,
        "XRP" => 10,
        "SOL" => 0.1,
        "DOGE" => 25,
        "TON" => 1,
        "BNB20" => 0.01,
        "LTC" => 0.025,
        "XMR" => 0.1,
        "ADA" => 2,
        "DASH" => 0.05,
        "BCH" => 0.01,
        "ZEC" => 0.05,
        "NOT" => 50,
        "ETC" => 0.2,
        "SHIB" => 1000000,
        "EOS" => 1,
        "XLM" => 10
    ];

    public function __construct($user_id){

        $this->client = new Client($_ENV["WEST_WALLET_PUBLIC_KEY"], $_ENV["WEST_WALLET_PRIVATE_KEY"]);

        $this->user_id = $user_id;

    }

    public function searchKeyInArray($array, $key) {
        foreach ($array as $k => $value) {
            if ($k == $key) {
                return true; // Ключ найден
            }
    
            // Если значение — это массив, ищем ключ в нем рекурсивно
            if (is_array($value)) {
                if ($this->searchKeyInArray($value, $key)) {
                    return true; // Ключ найден во вложенном массиве
                }
            }
        }
        return false; // Ключ не найден
    }

    public function findCurrencyGroupByKey(string $searchKey): ?string {
        foreach ($this->avaliableCurrencies as $parentKey => $networks) {
            if (array_key_exists($searchKey, $networks)) {
                return $parentKey;
            }
        }
        return null; // если не найдено
    }

    public function generateAddress($currency){
        return $this->client->generateAddress($currency, $_ENV["WEST_WALLET_WEBHOOK_URL"]);
    }

    public function findOrCreateAddress($currency){

        if (!$this->searchKeyInArray($this->avaliableCurrencies, $currency)) {
            throw new ValidationException("currency not avaliable");
        }

        $fWallet = R::findOne("wallets", "user = :user AND currency = :currency", [":user" => $this->user_id, ":currency" => $currency]);

        if(empty($fWallet->id)){
            
            $dest_tag = null;

            $westWalletData = self::generateAddress($currency);

            if(empty($westWalletData["address"])){
                throw new ValidationException("generate wallet failed");
            }

            $address = $westWalletData["address"];

            if(!empty($westWalletData["dest_tag"])){
                $dest_tag = $westWalletData["dest_tag"];
            }

            self::store($currency, $address, $dest_tag);
        }else{
            $address = $fWallet->address;
            $dest_tag = $fWallet->dest_tag;
        }

        return [
            "address" => $address,
            "dest_tag" => $dest_tag
        ];

    }

    public function store($currency, $address, $dest_tag = null){

        $nWallet = R::dispense("wallets");
        $nWallet -> user = $this->user_id;
        $nWallet -> currency = $currency;
        $nWallet -> address = $address;
        $nWallet -> dest_tag = $dest_tag;
        $nWallet -> balance = 0;
        $nWallet -> created_at = date("Y-m-d H:i:s");
        R::store($nWallet);

    }

    public function getCurrencyLimitsByTicker($ticker = "all")
    {
        $tickers = [];

        $client = new GuzzleClient();

        try {
            $response = $client->get('https://api.westwallet.io/wallet/currencies_data');
            $body = $response->getBody();
            $data = json_decode($body, true);

            foreach ($data as $currency) {
                if (isset($currency['tickers']) && in_array(strtoupper($ticker), $currency['tickers'])) {
                    return [
                        'min_receive' => number_format((float)$currency['min_receive'], 8, '.', ''),
                        'min_withdraw' => number_format((float)$currency['min_withdraw'], 8, '.', ''),
                        'fee' => $currency['fee'],
                        'address_regex' => $currency['address_regex']
                    ];
                }else if($ticker == "all"){
                    foreach($currency['tickers'] as $t){
                        $tickers[$t] = [
                            'min_receive' => number_format((float)$currency['min_receive'], 8, '.', ''),
                            'min_withdraw' => number_format((float)$currency['min_withdraw'], 8, '.', ''),
                            'fee' => $currency['fee'],
                            'address_regex' => $currency['address_regex']
                        ];
                    }
                }
            }

        } catch (\Exception $e) {
            
        }

        if($ticker == "all"){
            return $tickers;
        }

        return false;
    }

    /**
     * Валидация крипто адресов для различных блокчейнов
     * 
     * @param string $address Адрес для валидации
     * @param string $currency Код валюты/сети
     * @return bool
     */
    public function validateCryptoAddress($address, $currency)
    {
        $address = trim($address);
        
        if (empty($address)) {
            return false;
        }

        // Определяем сеть по коду валюты
        $network = $this->determineNetwork($currency);
        
        switch ($network) {
            case 'ETH':
            case 'USDTERC20':
            case 'USDCERC20':
                // Ethereum (ETH) и ERC20 токены
                return preg_match('/^0x[a-fA-F0-9]{40}$/', $address);
                
            case 'BTC':
                // Bitcoin (BTC) - поддерживаем legacy и SegWit
                return preg_match('/^[13][a-km-zA-HJ-NP-Z1-9]{25,34}$/', $address) ||
                       preg_match('/^(bc1|[13])[a-zA-HJ-NP-Z0-9]{25,39}$/', $address);
                
            case 'BCH':
                // Bitcoin Cash (BCH)
                return preg_match('/^((bitcoincash:)?(q|p)[a-z0-9]{41})/', $address);
                
            case 'DASH':
                // Dash (DASH)
                return preg_match('/X[1-9A-HJ-NP-Za-km-z]{33}$/', $address);
                
            case 'TRX':
            case 'USDCTRC20':
            case 'USDTTRC20':
                // Tron (TRX) и TRC20 токены
                return preg_match('/T[A-Za-z1-9]{33}/', $address);
                
            case 'DOGE':
                // Dogecoin (DOGE)
                return preg_match('/^D{1}[5-9A-HJ-NP-U]{1}[1-9A-HJ-NP-Za-km-z]{32}$/', $address);
                
            case 'LTC':
                // Litecoin (LTC)
                return preg_match('/^([LM3]{1}[a-km-zA-HJ-NP-Z1-9]{26,33}||ltc1[a-z0-9]{39,59})$/', $address);
                
            case 'XRP':
                // Ripple (XRP)
                return preg_match('/^r[1-9A-HJ-NP-Za-km-z]{25,34}$/', $address);
                
            case 'SOL':
            case 'USDTSOL':
                // Solana (SOL)
                return preg_match('/^[1-9A-HJ-NP-Za-km-z]{32,44}$/', $address);
                
            case 'TON':
            case 'USDTTON':
                // The Open Network (TON)
                return preg_match('/^(EQ|UQ)[A-Za-z0-9_-]{46}$/', $address);
                
            case 'USDTBEP20':
            case 'BNB20':
            case 'SHIB':
                // BNB Smart Chain (BEP20) - использует тот же формат что и Ethereum
                return preg_match('/^0x[a-fA-F0-9]{40}$/', $address);
                
            default:
                // Для неизвестных валют возвращаем false
                return false;
        }
    }

    /**
     * Определяет сеть по коду валюты
     * 
     * @param string $currency Код валюты
     * @return string
     */
    private function determineNetwork($currency)
    {
        // Маппинг валют к сетям
        $currencyToNetwork = [
            'ETH' => 'ETH',
            'BTC' => 'BTC',
            'TRX' => 'TRX',
            'BCH' => 'BCH',
            'DASH' => 'DASH',
            'DOGE' => 'DOGE',
            'LTC' => 'LTC',
            'XRP' => 'XRP',
            'SOL' => 'SOL',
            'TON' => 'TON',
            'BNB' => 'BNB20',
            'USDTTRC20' => 'TRX',
            'USDTSOL' => 'SOL',
            'USDTTON' => 'TON',
            'USDTBEP20' => 'USDTBEP20',
            'USDTERC20' => 'USDTERC20',
            'USDCTRC20' => 'TRX',
            'USDCERC20' => 'USDCERC20',
            'BNB20' => 'BNB20',
            'SHIB' => 'SHIB'
        ];

        return $currencyToNetwork[$currency] ?? $currency;
    }

}