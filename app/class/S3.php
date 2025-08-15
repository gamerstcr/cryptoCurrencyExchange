<?php

namespace SlimApp;

use Aws\S3\S3Client;
use Aws\Credentials\Credentials;

Class S3{

    public static $client;

    public static function client(){

        $credentials = new Credentials($_ENV["S3_ACCESS_KEY_ID"], $_ENV["S3_SECRET_ACCESS_KEY"]);

        $options = [
            'region' => 'auto',
            'endpoint' => $_ENV["S3_URL"],
            'version' => 'latest',
            'credentials' => $credentials
        ];

        self::$client = new S3Client($options);

    }

    public static function listFiles(){
        try{
            // Initialize the S3 client
            self::client();
    
            $listObjectsResult = self::$client->listObjects([
                'Bucket' => $_ENV["S3_BUCKET"]
            ]);
    
            // Check if listObjects was successful
            if ($listObjectsResult['@metadata']['statusCode'] === 200) {
                // Get the list of objects
                $objects = $listObjectsResult['Contents'];
    
                // Extract the keys (file names)
                $fileNames = array_map(function($object){
                    return $object['Key'];
                }, $objects);
    
                return $fileNames;
            } else {
                return NULL;
            }
        }catch (\Aws\S3\Exception\S3Exception $e) {
            // Handle the exception (or do nothing if you want to suppress it)
            // For example, you can log the error or take corrective action
            // Log::error('S3Exception: ' . $e->getMessage());
    
            return NULL; // or throw a different exception or return a default value
        }catch(Exception $e) {
            return NULL;
        }
    }    

    public static function put($key, $body, $contentType = null)
    {
        // Если $contentType не указан, определить его по расширению файла
        if (!$contentType) {
            $contentType = self::detectMimeType($key, $body);
        }

        $result = self::$client->putObject([
            'Bucket' => $_ENV["S3_BUCKET"],
            'Key' => $key,
            'Body' => $body,
            'ContentType' => $contentType,
        ]);

        return isset($result['@metadata']['statusCode']) && $result['@metadata']['statusCode'] === 200;
    }

    public static function detectMimeType($key, $body)
    {
        $extension = strtolower(pathinfo($key, PATHINFO_EXTENSION));

        $mimeTypes = [
            'svg'  => 'image/svg+xml',
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif'  => 'image/gif',
            'webp' => 'image/webp',
            'pdf'  => 'application/pdf',
            'json' => 'application/json',
            'txt'  => 'text/plain',
            'html' => 'text/html',
            'css'  => 'text/css',
            'js'   => 'application/javascript',
        ];

        return $mimeTypes[$extension] ?? 'application/octet-stream';
    }

    public static function delete($key){
        // Initialize the S3 client
        self::client();
    
        $result = self::$client->deleteObject([
            'Bucket' => $_ENV["S3_BUCKET"],
            'Key' => $key
        ]);
    
        // Check if the deletion was successful
        if (isset($result['@metadata']['statusCode']) && $result['@metadata']['statusCode'] === 204) {
            return true;
        } else {
            return false;
        }
    }    

    public static function get($key){
        try{
            if(empty($key)){
                return NULL;
            }

            S3::client();

            $getObjectResult = self::$client->getObject([
                'Bucket' => $_ENV["S3_BUCKET"],
                'Key' => $key,
            ]);
        
            // Check if getObject was successful
            if ($getObjectResult['@metadata']['statusCode'] === 200) {
                // Get the content of the object
                return $getObjectResult['Body']->getContents();
            } else {
                return NULL;
            }
        }catch (\Aws\S3\Exception\S3Exception $e) {
            // Handle the exception (or do nothing if you want to suppress it)
            // For example, you can log the error or take corrective action
            // Log::error('S3Exception: ' . $e->getMessage());

            echo $e->getMessage();
            
            return NULL; // or throw a different exception or return a default value
        }catch(Exception $e) {
            return NULL;
        }
    }

}