<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception, DateTime;

class ResetController
{

    public $request;
    public $response;
    public $args;

    /**
     * @Route('/reset', methods={"GET"})
     */
    public function resetAction()
    {

        if (empty($_GET["token"]) OR empty($_GET["email"])) {
            return $this->response->withHeader('Location', 'https://'.$_SERVER["HTTP_HOST"].'/signin')->withStatus(302);
        }

        $token = $_GET["token"];
        $email = $_GET["email"];
    
        $template = new \SlimApp\Template();
        $html = $template->render('auth/reset', [
            "title" => "Sign In | Coin Exchange",
            "token" => $token,
            "email" => $email,
            "g_recaptcha_data_sitekey" => $_ENV["TURNSTILE_PUBLIC_KEY"]
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);

    }
    
    /**
     * @Route('/api/reset', methods={"POST"})
     */
    public function resetEmailAction()
    {

        R::begin();
        try {

            $data = $this->request->getParsedBody();;

            $post = new \SlimApp\Post($data);
    
            $postData = $post->get([
                "token",
                "email",
                "password",
                "repeat-password",
                "g-recaptcha-response",
            ]);

            $token = $postData["token"];

            $email = $postData["email"];

            $password = $postData["password"];

            $password_re_entrered = $postData["repeat-password"];

            if(!\SlimApp\Recaptcha::validateTurnstile($postData["g-recaptcha-response"])){
                throw new Exception("Solve the captcha");
            }

            if($password !== $password_re_entrered){
                throw new Exception("Passwords do not match");
            }

            if(!v::email()->validate($email)){
                throw new Exception("Link expired");
            }

            $fUser = R::findOne("users", "email = :email AND submit_token = :submit_token", [":email" => $email, ":submit_token" => $token]);
                
            if(empty($fUser->id)){
                throw new Exception("Link expired");
            }

            $fUser -> confirmed = true;
            $fUser -> submitToken = NULL;
            $fUser -> password = password_hash($password, PASSWORD_DEFAULT);
            R::store($fUser);

            R::commit();

            $array = [
                "status" => "success",
                "msg" => "The password has been changed"
            ];

        } catch (Exception $e) {

            R::rollback();

            $array = [
                "status" => "err",
                "msg" => $e->getMessage()
            ];

        }

        return \SlimApp\Response::prepare($this->response, "json", $array);

    }

}