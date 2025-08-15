<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception, DateTime;

class SpotController
{

    public $request;
    public $response;
    public $args;

    /**
     * @Route('/trade/{pair}', methods={"GET"})
     */
    public function tradeAction()
    {   

        
        $selected_pair = $this->args['pair'];

        $user = false;
        $user_id = false;
        $balances = [];
        $orders = [];

        if(isset($_SESSION["user"])){
            $user_id = $_SESSION["user"]["id"];
            $user = $_SESSION["user"];
            $balances = \SlimApp\Wallet::getBalances($_SESSION["user"]["id"]);
            $orders = R::findAll("orders", "`user` = :user ORDER BY `orders`.`id` DESC", [":user" => $_SESSION["user"]["id"]]);
        }

        $westWallet = new \SlimApp\WstWallet($user_id);

        if(!in_array($selected_pair, (new \SlimApp\TradingTerminal())->tradingPairs)){
            return $this->response->withHeader('Location', 'https://'.$_SERVER["HTTP_HOST"].'/trade/BTC_USDT')->withStatus(302);
        }

        $template = new \SlimApp\Template();
        $html = $template->render('auth/spot', [
            "title" => $selected_pair." | Spot Coin Exchange",
            "user" => $user,
            "trading_pairs" => (new \SlimApp\TradingTerminal())->tradingPairs,
            "selected_pair" => $selected_pair,
            "trading_pairs_data" => \SlimApp\CryptoPrice::getTradingPairs(),
            "currencies" => $westWallet->currencies,
            "currencies_list" => $westWallet->avaliableCurrencies,
            "balances_data" => $balances,

            'orders' => $orders
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);

    }

}