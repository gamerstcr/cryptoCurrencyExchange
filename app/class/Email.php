<?php

namespace SlimApp;

use Respect\Validation\Validator as v;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Exception;

class Email {

    public static function send($email, $subject, $plain_body, $template) {

        $client = new Client([
            'base_uri' => $_ENV["POSTAL_URL"],
        ]);

        $data = [
            "to" => [$email],
            "from" => "no-reply@".$_ENV["DOMAIN"],
            "subject" => $subject,
            "plain_body" => $plain_body,
            "html_body" => @$template
        ];

        try {
            
            $response = $client->request('POST', $_ENV["POSTAL_URL"], [
                'headers' => [
                    "X-Server-API-Key" => $_ENV["POSTAL_API_KEY"],
                    "Content-Type" => "application/json",
                ],
                'json' => $data,
                'timeout' => 20,  // Таймаут в 20 секунд
            ]);            

            $statusCode = $response->getStatusCode();
            $body = $response->getBody();
            $resp = json_decode($body, true);

            if ($statusCode !== 200) {
                return false;
            }

            if (@$resp["status"] == "success") {
                return true;
            }

        } catch (RequestException $e) {
            throw new Exception("Failed to send email, try again");
        }

    }

}
