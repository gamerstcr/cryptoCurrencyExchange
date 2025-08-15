<?php

ini_set('session.gc_maxlifetime', 86400);

date_default_timezone_set('Europe/Kiev');

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();

Sentry\init(['dsn' => $_ENV["SENTRY_DSN"] ]);

require "lib/rb.php";

R::setup($_ENV["MYSQL_DSN"], $_ENV["MYSQL_USER"], $_ENV["MYSQL_PASSWORD"], (bool)$_ENV["MYSQL_FROZEN"]);

if(!R::testConnection()){
    exit("Ошибка подключения к бд");
}

$domain = $_ENV["DOMAIN"];

$http_origin = @parse_url($_SERVER['HTTP_ORIGIN'])["host"];

if($http_origin){
    $domain = $http_origin;
}

session_set_cookie_params([
    'lifetime' => 86400, // Session cookie will last until the browser is closed
    'path' => '/', // Make the cookie available for the entire domain
    'domain' => '.'.$domain, // Set your domain; include a leading dot to allow all subdomains
    'secure' => true, // Set to true if using HTTPS
    'httponly' => false, // Prevent JavaScript from accessing the cookie
    'samesite' => 'None' // Adjust according to your needs; 'None' for cross-site, 'Strict' for maximum security
]);

//session_cache_limiter(false);
session_start();