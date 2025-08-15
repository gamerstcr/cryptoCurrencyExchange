<?php

namespace SlimApp;

use Symfony\Component\Lock\Store\MemcachedStore;

class MemDB{

    public static $connectionStatus;

    public static $connection;

    static public function connect(){

        if(!self::$connectionStatus){

            self::$connection = new \Memcached();
            self::$connection->addServer('localhost', 11211);

        }

        return self::$connection;

    }

    public static function isJson($string){
        json_decode($string);
        return json_last_error() === JSON_ERROR_NONE;
    }

    static public function getStore(){

        return new MemcachedStore(self::$connection);

    }

    static public function get($key, $percistent = false){

        $value = self::$connection->get($key);

        if($value){

            if(MemDB::isJson($value)){

                $value = json_decode($value, true);

            }

        }

        if($value === false AND $percistent === true){

            $Percistent = R::findOne("memcache", "k = :k", [":k" => $key]);

            if(!empty($Percistent->id)){

                $value = json_decode($Percistent->val, true);

                MemDB::set($key, $value, true);

            }

        }

        return $value;

    }

    static public function set($key, $value, $percistent = false){

        if(is_array($value)){
            $value = json_encode($value);
        }

        if($percistent){

            $Percistent = R::findOne("memcache", "k = :k", [":k" => $key]);

            if(empty($Percistent->id)){

                $Percistent = R::dispense("memcache");

            }

            $Percistent -> k = $key;

            $Percistent -> val = $value;

            R::store($Percistent);
            
        }

        return self::$connection->set($key, $value);

    }

}

MemDB::connect();