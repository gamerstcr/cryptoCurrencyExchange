<?php

namespace SlimApp;
use Exception, DateTime;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

class Wallet
{

    public static function findUserIdByWalletAddress($address){

        $wallet = R::findOne("wallets", "address = :address", [":address" => $address]);

        if(!empty($wallet->user)){
            return $wallet->user;
        }

        return false;

    }

    public static function deposit($user_id, $currency, $amount){
        
        $wallet = R::findOne("wallets", "user = :user AND currency = :currency", [":user" => $user_id, ":currency" => $currency]);

        if(empty($wallet->id)){
            
            $westWallet = new \SlimApp\WstWallet($user_id);
            $address = $westWallet -> findOrCreateAddress($currency);

            return self::deposit($user_id, $currency, $amount);

        }

        $wallet->balance += $amount; 
        R::store($wallet);

    }

    public static function decrease($user_id, $currency, $amount){
        
        $wallet = R::findOne("wallets", "user = :user AND currency = :currency", [":user" => $user_id, ":currency" => $currency]);

        if(empty($wallet->id)){
            
            $westWallet = new \SlimApp\WstWallet($user_id);
            $address = $westWallet -> findOrCreateAddress($currency);

            return self::decrease($user_id, $currency, $amount);

        }

        $wallet->balance -= $amount; 

        if($wallet->balance < 0){
            $wallet->balance = 0;
        }

        R::store($wallet);

    }

    public static function demoEditBalance($user_id, $new_balance){
        
        if (!v::floatVal()->between(0.01, 1000000)->validate($new_balance)) {
            throw new Exception("Сумма должна быть от 0.01$ до 1000000$");
        }     

        $user = R::findOne("users", "id = :id", [":id" => $user_id]);

        if(empty($user->id)){
            return false;
        }

        $user->demo_balance = $new_balance; 
        R::store($user);

    }

    public static function getDemoBalance($user_id){
        
        $user = R::findOne("users", "id = :id", [":id" => $user_id]);

        if(empty($user->id)){
            return 0;
        }

        return $user->demo_balance;

    }

    public static function getBalance($user_id, $currency){
        
        $wallet = R::findOne("wallets", "user = :user AND currency = :currency", [":user" => $user_id, ":currency" => $currency]);

        if(empty($wallet->id)){
            return 0;
        }

        return $wallet->balance;

    }

    public static function setBalance($user_id, $currency, $new_balance){
        
        $wallet = R::findOne("wallets", "user = :user AND currency = :currency", [":user" => $user_id, ":currency" => $currency]);

        if(empty($wallet->id)){
            return false;
        }

        $wallet->balance = $new_balance;
        R::store($wallet);

        return true;

    }

    public static function getBalances($user_id){

        R::begin();
        try {
            
            $fUser = R::findOne("users", "id = :id", [":id" => $user_id]);

            if(empty($fUser->id)){
                return [];
            }

            $user_total_balance = 0;

            $userWalletsEqUsd = [];

            $userWalletsBalances = [
                "BTC" => 0,
                "TRX" => 0,
                "USDT" => 0,
                "USDC" => 0,
                "BNB" => 0,
                "ETH" => 0,
                "LTC" => 0,
            ];

            $westWallet = new \SlimApp\WstWallet(false);
            
            foreach($westWallet->avaliableCurrencies as $key => $currency){
                $userWalletsBalances[$key] = 0;
            }

            $cryptoPrices = \SlimApp\CryptoPrice::getAll();

            $fWallets = R::findAll("wallets", "user = :user", [":user" => $fUser->id]);

            foreach ($fWallets as $wallet) {
                $currency = $wallet["currency"];

                if($wallet["balance"] > 0){
                    $balance = number_format($wallet["balance"], 8, '.', '');
                }else{
                    $balance = 0;
                }
            
                switch (true) {
                    case str_starts_with($currency, "USDT"):

                        if (!isset($userWalletsBalances["USDT"])) {
                            $userWalletsBalances["USDT"] = 0;
                        }

                        if (!isset($userWalletsEqUsd["USDT"])) {
                            $userWalletsEqUsd["USDT"] = 0;
                        }

                        $user_total_balance += round($balance, 2);

                        $userWalletsBalances["USDT"] += $balance;

                        $userWalletsEqUsd["USDT"] += $balance;

                        break;
            
                    case str_starts_with($currency, "USDC"):

                        if (!isset($userWalletsBalances["USDC"])) {
                            $userWalletsBalances["USDC"] = 0;
                        }

                        if (!isset($userWalletsEqUsd["USDC"])) {
                            $userWalletsEqUsd["USDC"] = 0;
                        }

                        $user_total_balance += round($balance, 2);

                        $userWalletsEqUsd["USDC"] += $balance;

                        $userWalletsBalances["USDC"] += $balance;

                        break;

                    default: 

                        $currency = mb_strtoupper($currency);

                        if (isset($cryptoPrices[$currency]) && $cryptoPrices[$currency] > 0) {
                            // рассчитываем стоимость актива корректно: баланс * цена
                            $user_total_balance += round($balance * $cryptoPrices[$currency], 2);

                            $userWalletsEqUsd[$currency] = number_format($balance * $cryptoPrices[$currency], 2, '.', '');
                        }else{
                            $userWalletsEqUsd[$currency] = 0;
                        }

                        $userWalletsBalances[$currency] = $balance;

                        break;
                }
            }
            
            return [
                "balances" => $userWalletsBalances,
                "balances_eq_usdt" => $userWalletsEqUsd,
                "total_balance" => $user_total_balance,
            ];

        } catch (\SlimApp\ValidationException | Exception $e) {

            return false;

        }

    }

}