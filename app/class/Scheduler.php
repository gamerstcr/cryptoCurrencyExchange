<?php

namespace SlimApp;

Class Scheduler{

    public static function put($service, $record){
       
        $nTasks = R::dispense("tasks");
        $nTasks -> service = $service;
        $nTasks -> record = $record;
        $nTasks -> data = $record;
        $nTasks -> created_at = date("Y-m-d H:i:s");
        R::store($nTasks);

    }    

    public static function get(){
       
    }  

    public static function delete(){
       
    } 

}