<?php

namespace System;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use Exception;

class Get {
    public $data = [];
    private $validation;

    public function __construct($data){
        $this->data = $data;
        $this->validation = new Validation();
    }

    public function get($keyOrKeys){
        if(is_string($keyOrKeys)) {
            if (isset($this->data[$keyOrKeys])) {
                return $this->data[$keyOrKeys];
            }
            return NULL;
        } else if(is_array($keyOrKeys)){
            $responseArray = [];
            foreach($keyOrKeys as $key => $params){
                $val = $this->get($key);
                $min = isset($params['min']) ? $params['min'] : null;
                $max = isset($params['max']) ? $params['max'] : null;
                $type = isset($params['type']) ? $params['type'] : null;
                $required = isset($params['required']) ? $params['required'] : false;
                $err_msg = isset($params['err_msg']) ? $params['err_msg'] : null;
                $this->validation->validate($type, $val, $required, $min, $max, $err_msg, $key);
                $responseArray[$key] = $val;
            }
            return $responseArray;
        }
    }
}