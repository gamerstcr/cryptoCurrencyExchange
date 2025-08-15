<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception;

class AdminViewAllPaymentSystemsController
{

    public $request;
    public $response;
    public $args;

    /**
     * @AdminsRoute('/admin/panel/payment_systems/view/all')
     */
    public function currenciesAction()
    {
        $payment_systems = \SlimApp\Admin::findAllPaymentSystems();

        $template = new \SlimApp\Template();
        $html = $template->renderAdmin('/panel/payment_system/list', [
            "user" => $_SESSION["admin"],
            "title" => "Все ПС",
            "payment_systems" => $payment_systems["map"],
            "current_page" => $payment_systems["current_page"],
            "total_pages" => $payment_systems["total_pages"],
            "total_records" => $payment_systems["total_records"]
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);
    }

}
