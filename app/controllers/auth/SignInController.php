<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception, DateTime;

class SignInController
{

    public $request;
    public $response;
    public $args;

    public function submit_email(){

        if(empty($_GET["submitEmail"]) OR empty($_GET["submitToken"])){
            return false;
        }

        if(!v::email()->validate($_GET["submitEmail"])){
            return false;
        }

        $fUser = R::findOne("users", "email = :email AND submit_token = :submit_token", [":email" => $_GET["submitEmail"], ":submit_token" => $_GET["submitToken"]]);
        
        if(!empty($fUser->id)){
            $fUser -> confirmed = true;
            $fUser -> submitToken = NULL;
            R::store($fUser);

            return true;
        }

        return false;

    }

    /**
     * @Route('/signin', methods={"GET"})
     */
    public function signinAction()
    {

        if (isset($_SESSION["user"])) {
            return $this->response->withHeader('Location', 'https://'.$_SERVER["HTTP_HOST"].'/user/portfolio')->withStatus(302);
        }

        $status_msg = "";
        if($this->submit_email()){
            $status_msg = '
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <span class="alert-inner--icon"><i class="fa-solid fa-circle-check"></i></span>
                    <span class="alert-inner--text">Email confirmed</span>
                </div>
            ';
        }
    
        $template = new \SlimApp\Template();
        $html = $template->render('auth/signin', [
            "title" => "Sign In | Coin Exchange",
            "g_recaptcha_data_sitekey" => $_ENV["TURNSTILE_PUBLIC_KEY"],
            "status_msg" => $status_msg
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);

    }

    
    /**
     * @Route('/api/signin', methods={"POST"})
     */
    public function signinViaEmailAction()
    {

        R::begin();
        try {

            $data = $this->request->getParsedBody();

            $post = new \SlimApp\Post($data);

            $postsData = $post->get([
                "email",
                "password",
                "g-recaptcha-response"
            ]);

            $email = $postsData["email"];

            $password = $postsData["password"];
            
            if(!\SlimApp\Recaptcha::validateTurnstile($postsData["g-recaptcha-response"])){
                throw new Exception("Solve the captcha");
            }

            if(!v::email()->validate($email)){
                throw new Exception("Email incorrect");
            }

            $fUser = R::findOne("users", "email = :email", [":email" => $email]);

            if(empty($fUser->id)){
                throw new Exception("The user with this email address was not found");
            }

            if (!password_verify($password, $fUser->password)){
                throw new Exception("Incorrect password");
            }

            if($fUser->blocked){
                throw new Exception("Account blocked");
            }

            if($fUser->confirmed == false){
                throw new Exception("Confirm your email by clicking on the link sent to your email");
            }

            $subject = "Login to your personal account on Coin Exchange";

            $plain_body = "Login Country: ".$_SERVER["HTTP_CF_IPCOUNTRY"]."\n";

            $plain_body .= "Browser: ".$_SERVER["HTTP_USER_AGENT"]."\n";

            if(isset($_SERVER["HTTP_SEC_CH_UA_PLATFORM"])){
                $plain_body .= "Platform: ".$_SERVER["HTTP_SEC_CH_UA_PLATFORM"]."\n";
            }

            $plain_body .= "ip: ".$_SERVER["HTTP_CF_CONNECTING_IP"]."\n";

            $plain_body .= "If it's not you, change your passwords and contact technical support if necessary";

            $template = new \SlimApp\Template();
            
            $template = $template->part('mail/blank', [
                "http_host" => $_SERVER["HTTP_HOST"],
                "text" => $plain_body,
                "email" => $email
            ]);

            if(!\SlimApp\Email::send($email, $subject, $plain_body, $template)){
                throw new Exception("Email Sending Error");
            }

            $_SESSION["user"] = $fUser->export();

            $redirect = "/user/portfolio";

            if(!$fUser->admin){

            }

            $platform = "";
            if(isset($_SERVER["HTTP_SEC_CH_UA_PLATFORM"])){
                $platform = " Platform: ".$_SERVER["HTTP_SEC_CH_UA_PLATFORM"];
            }

            $nActivityLog = R::dispense("activitylog");
            $nActivityLog -> user = $fUser->id;
            $nActivityLog -> country = $_SERVER["HTTP_CF_IPCOUNTRY"];
            $nActivityLog -> ua = $_SERVER["HTTP_USER_AGENT"];
            $nActivityLog -> platform = $platform;
            $nActivityLog -> ip = $_SERVER["HTTP_CF_CONNECTING_IP"];
            $nActivityLog -> date = date("H:i:s m.d.Y");
            R::store($nActivityLog);

			$array = [
				"status" => "success",
				"msg" => "Authorization was successful",
                "redirect" => $redirect,
                "timeout" => 1000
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