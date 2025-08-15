<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception, DateTime;

class SettingsController
{

    public $request;
    public $response;
    public $args;

    /**
     * @UserRoute('/user/settings', methods={"GET"})
     */
    public function userSettingsAction()
    {   

        $westWallet = new \SlimApp\WstWallet($_SESSION["user"]["id"]);

        $template = new \SlimApp\Template();
        $html = $template->render('auth/settings', [
            "title" => "Settings | Spot Coin Exchange",
            "user" => $_SESSION["user"],
            "trading_pairs" => (new \SlimApp\TradingTerminal())->tradingPairs,
            "trading_pairs_data" => \SlimApp\CryptoPrice::getTradingPairs(),
            "currencies" => $westWallet->currencies,
            "currencies_list" => $westWallet->avaliableCurrencies
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);

    }

}