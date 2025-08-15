<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception, DateTime;

class LogoutController
{

    public $request;
    public $response;
    public $args;

    /**
     * @Route('/user/logout', methods={"GET"})
     */
    public function logoutAction()
    {

        \SlimApp\User::logout();

        return $this->response->withHeader('Location', 'https://'.$_SERVER["HTTP_HOST"].'/signin')->withStatus(302);

    }

}