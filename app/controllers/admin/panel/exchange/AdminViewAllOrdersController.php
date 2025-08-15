<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception;

class AdminViewAllOrdersController
{

    public $request;
    public $response;
    public $args;

    /**
     * @AdminsRoute('/admin/panel/exchange/orders/view/all')
     */
    public function viewAllOrdersAction()
    {
        $orders = \SlimApp\Admin::findAllOrders();

        $template = new \SlimApp\Template();
        $html = $template->renderAdmin('/panel/exchange/orders/all', [
            "user" => $_SESSION["admin"],
            "title" => "Все заявки",
            "orders" => $orders["map"],
            "current_page" => $orders["current_page"],
            "total_pages" => $orders["total_pages"],
            "total_records" => $orders["total_records"]
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);
    }

}
