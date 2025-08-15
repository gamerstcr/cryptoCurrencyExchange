<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception;

use Symfony\Component\Lock\Store\MemcachedStore;

class Admin{  

    public static function findAllUsers(){
        $records_per_page = isset($_GET['limit']) && is_numeric($_GET['limit']) ? $_GET['limit'] : 12;
        if($records_per_page > 100){
            $records_per_page = 100;
        }
        $page = isset($_GET['page']) && is_numeric($_GET['page']) ? $_GET['page'] : 1;
    
        $usersMap = [];
        $sort = isset($_GET['sort']) ? '`'.$_GET['sort'].'`' : '`users`.`id`';
        $order = isset($_GET['order']) ? $_GET['order'] : 'DESC';
    
        $search = isset($_GET['q']) ? trim(strtolower($_GET['q'])) : '';
        // Clean search query from special characters that might interfere
        $search = preg_replace('/[^\w@.-]/', '', $search);
        $searchQuery = '';
        $searchParams = [];
        if($search != ''){
            // Only search in fields that actually exist in the users table
            $searchQuery = " LOWER(sponsor) LIKE ? OR LOWER(email) LIKE ? OR LOWER(auth_via) LIKE ? OR LOWER(telegram) LIKE ? OR LOWER(oauth) LIKE ?";
            $searchParams = array_fill(0, 5, '%' . $search . '%');
        }
    
        // Count total records with search conditions
        if($search != ''){
            $total_records = R::count('users', $searchQuery, $searchParams);
        } else {
            $total_records = R::count('users');
        }
        $total_pages = ceil($total_records / $records_per_page);
    
        if($total_pages == 0){
            $total_pages = 1;
        }
    
        $limit = $records_per_page;
        $offset = ($page - 1) * $records_per_page;
    
        $orderByClause = "ORDER BY $sort $order";
        if($search != ''){
            $users = R::findAll('users', "$searchQuery $orderByClause LIMIT ?, ?", array_merge($searchParams, [$offset, $limit]));
        } else {
            $users = R::findAll('users', "$orderByClause LIMIT ?, ?", [$offset, $limit]);
        }
        
        foreach($users as $user){
            $fUserCountry = R::findOne("activitylog", "user = :user ORDER BY `activitylog`.`id` ASC", [":user" => $user->id]);

            $usersMap[] = [
                ...$user,
                'country' => $fUserCountry
            ];
        }
        return [
            "users" => $usersMap,
            "total_pages" => $total_pages,
            "total_records" => $total_records,
            "current_page" => $page
        ];
    }    

    public static function findAllNodes(){
        $records_per_page = isset($_GET['limit']) && is_numeric($_GET['limit']) ? $_GET['limit'] : 12; // Количество записей на страницу
        if($records_per_page > 100){
            $records_per_page = 100;
        }
        $page = isset($_GET['page']) && is_numeric($_GET['page']) ? $_GET['page'] : 1; // Текущая страница
    
        $nodesMap = [];
        $sort = isset($_GET['sort']) ? '`'.$_GET['sort'].'`' : '`nodes`.`id`';
        $order = isset($_GET['order']) ? $_GET['order'] : 'DESC';
    
        $total_records = R::count('nodes'); // Общее количество записей
        $total_pages = ceil($total_records / $records_per_page); // Общее количество страниц
    
        if($total_pages == 0){
            $total_pages = 1;
        }
    
        $limit = $records_per_page; // Лимит равен количеству записей на страницу
        $offset = ($page - 1) * $records_per_page; // Смещение рассчитывается как (номер страницы - 1) * количество записей на страницу
    
        $nodes = R::findAll('nodes', "ORDER BY `nodes`.`id` DESC, $sort $order LIMIT :offset, :limit", [':offset' => $offset, ':limit' => $limit]);
    
        foreach($nodes as $node){

            $nodesMap[] = [
                'id' => $node->id,
                'status' => $node->status,
                'icon' => $_ENV["S3_PUBLIC_PATH"]."/".$node->icon,
                'name' => $node->name,
                'chain_name' => $node->chain_name,
                'installation_price' => $node->installation_price,
                'monthly' => $node->monthly,
                'description' => $node->description,
                'description_of_funding' => $node->description_of_funding,
                'website' => $node->website,
                'github' => $node->github,
                'twitter' => $node->twitter,
                'discord' => $node->discord,
                'telegram' => $node->telegram,
                'deployment_guide' => $node->deployment_guide,
                'created_at' => $node->created_at
            ];
        }
        return [
            "nodes" => $nodesMap,
            "total_pages" => $total_pages,
            "total_records" => $total_records,
            "current_page" => $page
        ];
    }
    
    public static function findAllApplications($status = "new"){
        
        $records_per_page = isset($_GET['limit']) && is_numeric($_GET['limit']) ? $_GET['limit'] : 12; // Количество записей на страницу
        if($records_per_page > 100){
            $records_per_page = 100;
        }
        $page = isset($_GET['page']) && is_numeric($_GET['page']) ? $_GET['page'] : 1; // Текущая страница
    
        $aplicationsMap = [];
        $sort = isset($_GET['sort']) ? '`'.$_GET['sort'].'`' : '`aplications`.`id`';
        $order = isset($_GET['order']) ? $_GET['order'] : 'DESC';
    
        $limit = $records_per_page; // Лимит равен количеству записей на страницу
        $offset = ($page - 1) * $records_per_page; // Смещение рассчитывается как (номер страницы - 1) * количество записей на страницу
    
        $aplications = R::findAll('aplications', "`status` = :status ORDER BY `aplications`.`id` DESC, $sort $order LIMIT :offset, :limit", [":status" => $status, ':offset' => $offset, ':limit' => $limit]);
    
        $total_records = R::count('aplications', "`status` = :status ORDER BY `aplications`.`id` DESC, $sort $order LIMIT :offset, :limit", [":status" => $status, ':offset' => $offset, ':limit' => $limit]); // Общее количество товаров
        $total_pages = ceil($total_records / $records_per_page); // Общее количество страниц

        if($total_pages == 0){
            $total_pages = 1;
        }

        foreach($aplications as $aplication){
            $aplicationsMap[] = [
                ...$aplication,
            ];
        }
        
        return [
            "aplications" => $aplicationsMap,
            "total_pages" => $total_pages,
            "total_records" => $total_records,
            "current_page" => $page
        ];
        
    }    

}    