<?php

namespace SlimApp;

use RedBeanPHP\Facade as R;

Class Auth{

    public static function is_user_auth(){
        if(!empty($_SESSION["user"]["id"])){
            $fUser = R::findOne("users", "email = :email", [":email" => $_SESSION["user"]["email"]]);
            if(!$fUser->blocked){
                return $fUser;
            }
        }
        return false;
    }

}