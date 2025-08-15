<?php

namespace SlimApp;
use Psr\Http\Message\UploadedFileInterface;

use Exception;

Class File{

    public static function upload(UploadedFileInterface $file, $name = false){

        if($file !== NULL){
				
            $fExtension = pathinfo($file->getClientFilename())['extension'];

            // ,
            if (!in_array($file->getClientMediaType(), ["image/svg+xml", "image/png", "image/jpeg", "image/webp"])) {
                throw new Exception("Этот тип файла не поддерживается, загружайте только svg, png, jpeg, webp");
            }            
            
            genFileName:
            
            $tokenGeneric = "DNe6BQVgMHzFFavP7zaURbHsUPUv5PYLmVVXDnfFybr8tR926cdsLzdXGR2yFoGchHSj".$file->getStream()->getMetadata('uri');

            if(!$name){

                $fileName = hash('sha512', $tokenGeneric.bin2hex(openssl_random_pseudo_bytes(64))).".".$fExtension;

            }else{

                $fileName = (new \SlimApp\Slug())->generator(uniqid()."-".$name).".".$fExtension;

            }
            
            $savePath = $_SERVER["DOCUMENT_ROOT"]."/images/upload/".$fileName;

            if(file_exists($savePath)){
                goto genFileName;
            }
            
            $file->moveTo($savePath);
            
            return $fileName;
            
        }

        return false;

    }

    public static function processImg($request, $img, $name = false){
        $uploadedFiles = $request->getUploadedFiles();
        if(!empty($uploadedFiles[$img])){
            if($uploadedFiles[$img]->getError() === UPLOAD_ERR_OK){
                return File::upload($uploadedFiles[$img], $name);
            }else{
                return false;
            }
        }
    }

}