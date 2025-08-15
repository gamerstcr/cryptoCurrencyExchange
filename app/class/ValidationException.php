<?php

namespace SlimApp;

use Exception;

class ValidationException extends Exception
{
    public function __construct($message = "", $code = 0, Exception $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    public function getValidationMessage()
    {
        // Здесь вы можете форматировать свое сообщение об ошибке
        return $this->getMessage();
    }
}