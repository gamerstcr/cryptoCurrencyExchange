<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception, DateTime;

class PortfolioController
{

    public $request;
    public $response;
    public $args;

    /**
     * @UserRoute('/user/portfolio', methods={"GET"})
     */
    public function portfolioAction()
    {

        $westWallet = new \SlimApp\WstWallet($_SESSION["user"]["id"]);

        $withdrawals = R::findAll("transactions", "user = :user AND direction = :direction ORDER BY `transactions`.`id` DESC", [":user" => $_SESSION["user"]["id"], ":direction" => "out"]);
        
        

        $template = new \SlimApp\Template();
        $html = $template->render('auth/portfolio', [
            "title" => "Portfolio | Coin Exchange",
            "user" => $_SESSION["user"],
            "currencies" => $westWallet->currencies,
            "deposits" => R::findAll("transactions", "user = :user AND direction = :direction ORDER BY `transactions`.`id` DESC", [":user" => $_SESSION["user"]["id"], ":direction" => "in"]),
            "withdrawals" => $withdrawals,
            "currencies_list" => $westWallet->avaliableCurrencies,
            "explorerLinks" => $westWallet->explorerLinks,
            "trading_pairs" => (new \SlimApp\TradingTerminal())->tradingPairs,
            "trading_pairs_data" => \SlimApp\CryptoPrice::getTradingPairs(),
            "balances_data" => \SlimApp\Wallet::getBalances($_SESSION["user"]["id"]),
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);

    }

    /**
     * @UserRoute('/user/portfoliodemo', methods={"GET"})
     */
    public function portfolioDemoAction()
    {

        $westWallet = new \SlimApp\WstWallet($_SESSION["user"]["id"]);

        $template = new \SlimApp\Template();
        $html = $template->render('auth/portfoliodemo', [
            "title" => "Portfolio | Coin Exchange",
            "user" => $_SESSION["user"],
            "currencies" => $westWallet->currencies,
            "deposits" => R::findAll("transactions", "user = :user AND direction = :direction ORDER BY `transactions`.`id` DESC", [":user" => $_SESSION["user"]["id"], ":direction" => "in"]),
            "withdrawals" => R::findAll("transactions", "user = :user AND direction = :direction ORDER BY `transactions`.`id` DESC", [":user" => $_SESSION["user"]["id"], ":direction" => "out"]),
            "currencies_list" => $westWallet->avaliableCurrencies,
            "explorerLinks" => $westWallet->explorerLinks,
            "trading_pairs" => (new \SlimApp\TradingTerminal())->tradingPairs,
            "trading_pairs_data" => \SlimApp\CryptoPrice::getTradingPairs(),
            "balances_data" => \SlimApp\Wallet::getBalances($_SESSION["user"]["id"]),
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);

    }

}