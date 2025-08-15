<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception;

class AdminViewAllTickersController
{

    public $request;
    public $response;
    public $args;

    /**
     * @AdminsRoute('/admin/panel/exchange/tickers/view/all')
     */
    public function tickersAction()
    {
        $tickers = \SlimApp\Admin::findAllTickers();

        $template = new \SlimApp\Template();
        $html = $template->renderAdmin('/panel/tickers/list', [
            "user" => $_SESSION["admin"],
            "title" => "Все тикеры",
            "tickers" => $tickers["map"],
            "current_page" => $tickers["current_page"],
            "total_pages" => $tickers["total_pages"],
            "total_records" => $tickers["total_records"]
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);
    }

}
