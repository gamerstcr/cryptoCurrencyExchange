<?php

ini_set('display_errors', 1); ini_set('display_startup_errors', 1); error_reporting(E_ALL);

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Factory\AppFactory;

use DI\Container;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Promise\Utils as Promises;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

use Respect\Validation\Validator as v;

require '../vendor/autoload.php';

require "../config.php";

$test = true;

if($_ENV["MODE"] == "dev"){
    ini_set('display_errors', 1); ini_set('display_startup_errors', 1); error_reporting(E_ALL);
}else{
    ini_set('display_errors', 0);
}

$is_dev = false;
if($_ENV["MODE"] == "dev"){
    $is_dev = true;
}

$container = new Container();
AppFactory::setContainer($container);

// Instantiate App
$app = AppFactory::create();

// Add error middleware
$app->addErrorMiddleware(($is_dev), true, true);

$app->add(function (Request $request, RequestHandler $handler): Response {

    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';

    $domain = $_ENV["DOMAIN"];

    $http_origin = @parse_url($_SERVER['HTTP_ORIGIN'])["host"];

    if($http_origin){
        $domain = $http_origin;
    }

    if($domain == "localhost"){
        $protocol = "http";
        $domain .= ":3000";
    }

    $response = $handler->handle($request);
    return $response
        ->withHeader('Access-Control-Allow-Origin',  $protocol."://".$domain)
        ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
        ->withHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With')
        ->withHeader('Access-Control-Allow-Credentials', 'true');
});

// Обработка preflight-запросов
$app->options('/{routes:.+}', function (Request $request, Response $response): Response {
    return $response;
});

// Create a middleware to check for the Admin session
$sessionMiddleware = function ($request, $handler) {
    $response = new \Slim\Psr7\Response();

    // Check if the user session exists
    if (isset($_SESSION["admin"])) {
        // User session exists, proceed with the request
        return $handler->handle($request);
    } 

    // User session does not exist
    // Check the request's Content-Type header
    $contentType = $request->getHeaderLine('Content-Type');
    if ($contentType === 'application/json') {
        // Return a JSON error response
        $responseData = [
            "status" => false,
            "err" => "Authorization required"
        ];
        $response->getBody()->write(json_encode($responseData, JSON_UNESCAPED_UNICODE));
        return $response;
    } else {
        // Redirect the user to the login page
        return $response->withHeader('Location', 'https://'.$_SERVER["HTTP_HOST"].'/admin/login')->withStatus(302);
    }
};

// Create a middleware to check for the User session
$userSessionMiddleware = function ($request, $handler) {
    $response = new \Slim\Psr7\Response();

    // Check if the user session exists
    if (isset($_SESSION["user"])) {
        // User session exists, proceed with the request
        return $handler->handle($request);
    } 

    // User session does not exist
    // Check the request's Content-Type header
    $contentType = $request->getHeaderLine('Content-Type');
    if ($contentType === 'application/json') {
        // Return a JSON error response
        $responseData = [
            "status" => false,
            "err" => "User not authenticated"
        ];
        $response->getBody()->write(json_encode($responseData, JSON_UNESCAPED_UNICODE));
        return $response;
    } else {
        // Redirect the user to the login page
        return $response->withHeader('Location', 'https://'.$_SERVER["HTTP_HOST"].'/signin')->withStatus(302);
    }
};

require "endpoints.php";

$app->run();

\Sentry\captureLastError();
