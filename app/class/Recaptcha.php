<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use GuzzleHttp\Client;

use Exception;

Class Recaptcha{

    /*
        Google Captcha v2
    */  
    public static function validate(mixed $recaptchaResponse) {

        if(empty($_ENV["G_RECAPTCHA_SECRET_KEY"])){
            return true;
        }

        if(!is_string($recaptchaResponse)){
            return false;
        }

        $client = new Client();
        $response = $client->request('POST', 'https://www.google.com/recaptcha/api/siteverify', [
            'form_params' => [
                'secret' => $_ENV["G_RECAPTCHA_SECRET_KEY"],
                'response' => $recaptchaResponse
            ]
        ]);

        $res = json_decode((string) $response->getBody(), true);

        if (@$res["success"] == true) {
            return true;
        }

        return false;
    }

    /*
        Cloudflare Turnstile

        https://developers.cloudflare.com/turnstile/migration/recaptcha/
    */  
    public static function validateTurnstile(mixed $turnstileResponse) {

        if(!is_string($turnstileResponse)){
            return false;
        }

        $client = new Client();
        $response = $client->request('POST', 'https://challenges.cloudflare.com/turnstile/v0/siteverify', [
            'form_params' => [
                'secret' => $_ENV["TURNSTILE_SECRET_KEY"],
                'response' => $turnstileResponse
            ]
        ]);

        $res = json_decode((string) $response->getBody(), true);

        if (@$res["success"] == true) {
            return true;
        }

        return false;
    }

}