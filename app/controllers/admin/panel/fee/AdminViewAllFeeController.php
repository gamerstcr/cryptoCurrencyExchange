<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception;

class AdminViewAllFeeController
{

    public $request;
    public $response;
    public $args;

    /**
     * @AdminsRoute('/admin/panel/fee/all')
     */
    public function viewAllOrdersAction()
    {
        $fees = \SlimApp\Admin::findAllFees();

        $template = new \SlimApp\Template();
        $html = $template->renderAdmin('/panel/exchange/fee/list', [
            "user" => $_SESSION["admin"],
            "title" => "Все модификаторы цен",
            "fees" => $fees["map"],
            "current_page" => $fees["current_page"],
            "total_pages" => $fees["total_pages"],
            "total_records" => $fees["total_records"]
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);
    }

}
