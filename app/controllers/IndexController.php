<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception, DateTime;

class IndexController
{

    public $request;
    public $response;
    public $args;
    
    public function renderHTML(string $templateName){

        $user = false;

        if(isset($_SESSION["user"])){
            $user = $_SESSION["user"];
        }

        $trading_pairs = (new \SlimApp\TradingTerminal())->tradingPairs;

        $trading_pairs_data = \SlimApp\CryptoPrice::getTradingPairs();
    
        $template = new \SlimApp\Template();

        $header = $template->part("headers/default", [
            "trading_pairs" => $trading_pairs,
            "trading_pairs_data" => $trading_pairs_data,
        ], "static");


        $html = $template->part($templateName, [
            "title" => "Coin Exchange | Crypto Exchange & Wallet | Solana, Ethereum & BTC",
            "header" => $header,
            "user" => $user,
            "trading_pairs" => $trading_pairs,
            "trading_pairs_data" => $trading_pairs_data,
        ], "static");
    
        return \SlimApp\Response::prepare($this->response, "html", $html);

    }

    /**
     * @Route('/', methods={"GET"})
     */
    public function indexAction()
    {

        return self::renderHTML(
            "index"
        );

    }

}