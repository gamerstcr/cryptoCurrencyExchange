<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception;

class AdminViewAllDetailsController
{

    public $request;
    public $response;
    public $args;

    /**
     * @AdminsRoute('/admin/panel/details/all')
     */
    public function viewAllOrdersAction()
    {
        $details = \SlimApp\Admin::findAllDetails();

        $template = new \SlimApp\Template();
        $html = $template->renderAdmin('/panel/exchange/details/list', [
            "user" => $_SESSION["admin"],
            "title" => "Все платежные реквизиты",
            "details" => $details["map"],
            "current_page" => $details["current_page"],
            "total_pages" => $details["total_pages"],
            "total_records" => $details["total_records"]
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);
    }

}
