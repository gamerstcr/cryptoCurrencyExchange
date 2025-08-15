<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception;

class AdminAuthController
{

    public $request;
    public $response;
    public $args;

    /**
     * @Route('/admin/login', methods={"GET"})
     */
    public function loginAction()
    {
        if (isset($_SESSION["admin"])) {
            return $this->response->withHeader('Location', 'https://'.$_SERVER["HTTP_HOST"].'/admin/panel/users')->withStatus(302);
        }
    
        $template = new \SlimApp\Template();
        $html = $template->renderAdmin('login', ["title" => "Admin Login"]);

        return \SlimApp\Response::prepare($this->response, "html", $html);
    }

    /**
     * @Route('/api/admin/signin', methods={"POST"})
     */
    public function signinAction()
    {
        $parsedBody = $this->request->getParsedBody();

        $recaptchaResponse = null;

        if(!empty($parsedBody['g-recaptcha-response'])){
            $recaptchaResponse = $parsedBody['g-recaptcha-response'];
        }
        
        $email = $parsedBody['email'];
        $password = $parsedBody['password'];
    
        $data = \SlimApp\User::adminLogin($recaptchaResponse, $email, $password);
    
        return \SlimApp\Response::prepare($this->response, "json", $data);
    }

    /**
     * @Route('/admin/panel/logout')
     */
    public function logoutAction()
    {
        $template = new \SlimApp\Template();
    
        $responseData = \SlimApp\User::logout();

        $contentType = $this->request->getHeaderLine('Content-Type');
        if ($contentType === 'application/json') {
            // Return a JSON response
            return \SlimApp\Response::prepare($this->response, "json", $responseData);
        } else {
            // Redirect the user to the login page
            return $this->response->withHeader('Location', 'https://'.$_SERVER["HTTP_HOST"].'/admin/login')->withStatus(302);
        }
    }

}
