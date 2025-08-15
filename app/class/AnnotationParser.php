<?php

namespace SlimApp;

class AnnotationParser
{
    public static function parseMethods($string)
    {
        $pattern = '/\(\'([^\']+)\'\s*,\s*methods=\{([^\}]+)\}\)/';

        preg_match($pattern, $string, $matches);

        if (count($matches) === 0) {
            return [
                "methods" => ["GET"],
                "route" => preg_replace('/[^a-zA-Z0-9\/{}_]/', '', $string),
            ];
        }

        $route = $matches[1];
        $methodsString = $matches[2];

        // Remove both double and single quotes from the methods string
        $methodsString = str_replace(['"', "'"], '', $methodsString);

        // Convert the methods string to an array
        $methods = explode(',', $methodsString);
        $methods = array_map('trim', $methods);

        return [
            "methods" => $methods,
            "route" => $route,
        ];
    }
}