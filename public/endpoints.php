<?php

use phpDocumentor\Reflection\DocBlockFactory;

$dir = new RecursiveDirectoryIterator('../app/controllers');
$iter = new RecursiveIteratorIterator($dir);
$regex = new RegexIterator($iter, '/^.+\.php$/i', RecursiveRegexIterator::GET_MATCH);

$docblockFactory = DocBlockFactory::createInstance();

foreach ($regex as $file) {
    require_once($file[0]);
    $controllerClassName = '\SlimApp\\' . basename($file[0], '.php');
    if (class_exists($controllerClassName)) {
        $reflector = new ReflectionClass($controllerClassName);
        $methods = $reflector->getMethods(ReflectionMethod::IS_PUBLIC);
        foreach ($methods as $method) {
            $docComment = $method->getDocComment();
            if ($docComment !== false) {
                $docblock = $docblockFactory->create($docComment);
                $annotations = $docblock->getTagsByName('Route');
                foreach ($annotations as $annotation) {
                    $annotationString = $annotation->getDescription()->getBodyTemplate();
                    $parsedAnnotations = \SlimApp\AnnotationParser::parseMethods($annotationString);
                    $app->map($parsedAnnotations["methods"], preg_replace('/[^a-zA-Z0-9\/{}_{}]/', '', $parsedAnnotations["route"]), function($request, $response, $args) use ($controllerClassName, $method) {
                        $controller = new $controllerClassName();
                        $controller->request = $request;
                        $controller->response = $response;
                        $controller->args = $args;
                        return call_user_func([$controller, $method->getName()]);
                    });
                }
                $adminsPanelAnnotations = $docblock->getTagsByName('AdminsRoute');
                $app->group('/admin/panel', function () use ($app, $adminsPanelAnnotations, $controllerClassName, $method) {
                    foreach ($adminsPanelAnnotations as $annotation) {
                        $annotationString = $annotation->getDescription()->getBodyTemplate();
                        $parsedAnnotations = \SlimApp\AnnotationParser::parseMethods($annotationString);

                        $app->map($parsedAnnotations["methods"], preg_replace('/[^a-zA-Z0-9\/{}_{}]/', '', $parsedAnnotations["route"]), function($request, $response, $args) use ($controllerClassName, $method) {
                            $controller = new $controllerClassName();
                            $controller->request = $request;
                            $controller->response = $response;
                            $controller->args = $args;
                            return call_user_func([$controller, $method->getName()]);
                        });
                    }
                })->add($sessionMiddleware);
                $adminsPanelAnnotations = $docblock->getTagsByName('UserRoute');
                $app->group('/account', function () use ($app, $adminsPanelAnnotations, $controllerClassName, $method) {
                    foreach ($adminsPanelAnnotations as $annotation) {
                        $annotationString = $annotation->getDescription()->getBodyTemplate();
                        $parsedAnnotations = \SlimApp\AnnotationParser::parseMethods($annotationString);

                        $app->map($parsedAnnotations["methods"], preg_replace('/[^a-zA-Z0-9\/{}_{}]/', '', $parsedAnnotations["route"]), function($request, $response, $args) use ($controllerClassName, $method) {
                            $controller = new $controllerClassName();
                            $controller->request = $request;
                            $controller->response = $response;
                            $controller->args = $args;
                            return call_user_func([$controller, $method->getName()]);
                        });
                    }
                })->add($userSessionMiddleware);
            }
        }
    }
}
