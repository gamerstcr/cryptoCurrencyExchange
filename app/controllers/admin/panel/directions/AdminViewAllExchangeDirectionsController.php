<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception;

class AdminViewAllExchangeDirectionsController
{

    public $request;
    public $response;
    public $args;

    /**
     * @AdminsRoute('/admin/panel/exchange/directions/view/all')
     */
    public function allAction()
    {
        $directions = \SlimApp\Admin::findAllDirections();

        $template = new \SlimApp\Template();
        $html = $template->renderAdmin('/panel/exchange_directions/list', [
            "user" => $_SESSION["admin"],
            "title" => "Все направления обмена",
            "directions" => $directions["map"],
            "current_page" => $directions["current_page"],
            "total_pages" => $directions["total_pages"],
            "total_records" => $directions["total_records"]
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);
    }

}
