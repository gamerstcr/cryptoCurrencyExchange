<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception, DateTime;

class ForgotController
{

    public $request;
    public $response;
    public $args;

    /**
     * @Route('/forgot', methods={"GET"})
     */
    public function forgotAction()
    {

        if (isset($_SESSION["user"])) {
            return $this->response->withHeader('Location', 'https://'.$_SERVER["HTTP_HOST"].'/user/portfolio')->withStatus(302);
        }
    
        $template = new \SlimApp\Template();
        $html = $template->render('auth/forgot', [
            "title" => "Forgot Password | Coin Exchange",
            "g_recaptcha_data_sitekey" => $_ENV["TURNSTILE_PUBLIC_KEY"]
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);

    }

    /**
     * @Route('/api/forgot', methods={"POST"})
     */
    public function forgotPasswordApiAction()
    {

        R::begin();
        try {

            $data = $this->request->getParsedBody();

            $post = new \SlimApp\Post($data);
    
            $postData = $post->get([
                "email",
                "g-recaptcha-response",
            ]);

            if(!\SlimApp\Recaptcha::validateTurnstile($postData["g-recaptcha-response"])){
                throw new Exception("Solve the captcha");
            }

            if(!v::email()->validate($postData["email"])){
                throw new Exception("Incorrect email");
            }

            $fUser = R::findOne("users", "email = :email", [":email" => $postData["email"]]);

            if(empty($fUser->id)){
                throw new Exception("User with this email not found");
            }

            $submitToken = \SlimApp\Uuidv4::guidv4();
            $subject = "Password Recovery Coin Exchange";

            $submit_link = "https://".$_SERVER["HTTP_HOST"]."/reset?email=".$postData["email"]."&token=".$submitToken;
            
            $text = "<p>To change your password, click the button below</p>";
            
            $template = new \SlimApp\Template();
            
            $template = $template->part('mail/blank', [
                "http_host" => $_SERVER["HTTP_HOST"],
                "heading" => $subject,
                "text" => $text,
                "link_text" => "Password Recovery",
                "link" => $submit_link,
                "email" => $postData["email"]
            ]);
            
            if(!\SlimApp\Email::send($postData["email"], $subject, $text." ".$submit_link, $template)){
                throw new Exception("Failed to send the email. Please check the address and try again");
            }            

            $fUser -> submitToken = $submitToken;
            R::store($fUser);

            R::commit();

            $array = [
                "status" => "success",
                "msg" => "Email with password recovery instructions has been sent to your email address"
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