<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use Exception;

Class Post{

    public $data = [];
    
    public function __construct($data){
        $this->data = $data;
    }

    public function get($keyOrKeys){
        $responseArray = [];
        if(is_array($keyOrKeys)){
            foreach($keyOrKeys as $key){
                $responseArray[$key] = $this->get($key);
            }
            return $responseArray;
        }
        if (isset($this->data[$keyOrKeys])) {
            return $this->data[$keyOrKeys];
        }
        return NULL;
    }

}