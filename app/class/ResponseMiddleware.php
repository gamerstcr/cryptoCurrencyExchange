<?php

// ResponseMiddleware.php

namespace SlimApp;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\App;

class ResponseMiddleware implements MiddlewareInterface
{
    private $app;

    public function __construct(App $app)
    {
        $this->app = $app;
    }

    public function process(Request $request, RequestHandlerInterface $handler): Response
    {
        $response = $handler->handle($request);

        // Store the response in the container
        $this->app->getContainer()['response'] = $response;

        return $response;
    }
}
