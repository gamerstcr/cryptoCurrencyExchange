<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception, DateTime;

class SignUpController
{

    public $request;
    public $response;
    public $args;

    /**
     * @Route('/signup', methods={"GET"})
     */
    public function signupAction()
    {

        if (isset($_SESSION["user"])) {
            return $this->response->withHeader('Location', 'https://'.$_SERVER["HTTP_HOST"].'/user/portfolio')->withStatus(302);
        }
    
        $template = new \SlimApp\Template();

        $html = $template->part("auth/signup", [
            "title" => "Create Account | Crypto Exchange & Wallet",
            "g_recaptcha_data_sitekey" => $_ENV["TURNSTILE_PUBLIC_KEY"]
        ], "static");

        return \SlimApp\Response::prepare($this->response, "html", $html);

    }

    /**
     * @Route('/api/signup', methods={"POST"})
     */
    public function signupViaEmailAction()
    {

        R::begin();
        try {

            $data = $this->request->getParsedBody();

            $post = new \SlimApp\Post($data);

            $postsData = $post->get([
                "email",
                "password",
                "repeat-password",
                "g-recaptcha-response"
            ]);

            $email = $postsData["email"];

            $password = $postsData["password"];

            $password_re_entrered = $postsData["repeat-password"];

            if(!\SlimApp\Recaptcha::validateTurnstile($postsData["g-recaptcha-response"])){
                throw new Exception("Solve the captcha");
            }

            if($password !== $password_re_entrered){
                throw new Exception("Passwords do not match");
            }

            $email = str_replace(" ", "", $email);
            $email = mb_strtolower($email);

            if(R::count("users", "email = ?", array($email)) > 0){
                throw new Exception("User with this email is already registered");
            }
            
            $user = new User();

            $user -> setloginVia("email");

            $user -> setEmail($email);

            $user -> setPassword($password);

            $subject = "Login to your personal account on Coin Exchange";

            $submit_link = "https://".$_SERVER["HTTP_HOST"]."/signin?submitEmail=".$user->getEmail()."&submitToken=".$user->submitToken();

            $text = "<p>Welcome to Coin Exchange</p>
                     <p>To confirm your registration, please click the button below</p>";

            $template = new \SlimApp\Template();
            
            $template = $template->part('mail/blank', [
                "http_host" => $_SERVER["HTTP_HOST"],
                "heading" => "Email confirmation for registration on Coin Exchange",
                "text" => $text,
                "link_text" => "Submit Email",
                "link" => $submit_link,
                "email" => $email
            ]);

            if(!\SlimApp\Email::send($user->getEmail(), $subject, $text." ".$submit_link, $template)){
                throw new Exception("Email Sending Error");
            }

            $user->create();

            $fUser = R::findOne("users", "email = :email", [":email" => $email]);

            if(empty($fUser->id)){
                throw new Exception("The user with this email address was not found");
            }

            $_SESSION["user"] = $fUser->export();

            $array = [
                "status" => "success",
                "msg" => "Your account has been created",
                "redirect" => "/user/portfolio",
                "timeout" => 3000
            ];

            R::commit();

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