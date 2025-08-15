<?php

namespace SlimApp;

use Exception;

class Response {

    public $response;

    public function setResponse($value) {
        $this->response = $value;
    }

    public function getResponse() {
        return $this->response;
    }

    public function writter(string $string) {
        $response = $this->response;
        $response->getBody()->write($string);
        return $response;
    }

    public function header($headerKey, $headerValue) {
        $this->response = $this->response->withHeader($headerKey, $headerValue);
    }

    public static function prepare($response, $type, mixed $responseString) {

        $responseInstance = new Response();
        $responseInstance->response = $response;

        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';

        $domain = $_ENV["DOMAIN"];

        $http_origin = @parse_url($_SERVER['HTTP_ORIGIN'])["host"];

        if($http_origin){
            $domain = $http_origin;
        }

        if($domain == "localhost"){
            $protocol = "http";
        }
    
        // Add Access-Control headers for regular requests
        $responseInstance->header('Access-Control-Allow-Origin', $protocol."://".$domain);
        $responseInstance->header('Access-Control-Allow-Credentials', 'true');
        $responseInstance->header('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
        $responseInstance->header('Access-Control-Allow-Headers', 'Content-Type, Authorization');
    
        // Set the correct Content-Type header based on the response type
        if ($type == "html") {
            $responseInstance->header('Content-Type', 'text/html; charset=UTF-8');
        } elseif ($type == "json") {
            // Ensure the response is properly encoded as JSON
            $responseString = json_encode($responseString);
            $responseInstance->header('Content-Type', 'application/json');
        }
    
        // Write the response content and send the response
        return $responseInstance->writter($responseString);
    }
    
}
