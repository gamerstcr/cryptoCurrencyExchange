<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception;

class AdminApplicationsController
{

    public $request;
    public $response;
    public $args;

    /**
     * @AdminsRoute('/admin/panel/applications')
     */
    public function applicationsAction()
    {

        $status = isset($_GET["status"]) ? $_GET["status"] : "new";

        $fAplications = \SlimApp\Admin::findAllApplications($status);

        $template = new \SlimApp\Template();
        $html = $template->renderAdmin('/panel/applications', [
            "user" => $_SESSION["admin"],
            "title" => "Все заявки",
            "aplications" => $fAplications["aplications"],
            "current_page" => $fAplications["current_page"],
            "total_pages" => $fAplications["total_pages"],
            "total_records" => $fAplications["total_records"]
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);
    }

    /**
     * @AdminsRoute('/admin/panel/application/{aplication_id}')
     */
    public function applicationEditAction()
    {
        $aplication_id = $this->args['aplication_id'];

        $fAplication = R::findOne("aplications", "id = :id", [":id" => $aplication_id]);

        if(empty($fAplication->id)){
            return $this->response->withHeader('Location', 'https://'.$_SERVER["HTTP_HOST"].'/admin/panel/applications')->withStatus(302);
        }

        if(!empty($fAplication->processed_by_manager) AND $fAplication->processed_by_manager != $_SESSION["admin"]["email"]){
            return $this->response->withHeader('Location', 'https://'.$_SERVER["HTTP_HOST"].'/admin/panel/applications')->withStatus(302);
        }

        $fullfill = isset($_GET["mode"]) ? true : false;

        if($fullfill){
            $fAplication->processed_by_manager = $_SESSION["admin"]["email"];
            $fAplication->edit = date("Y-m-d H:i:s");
            R::store($fAplication);
        }

        $template = new \SlimApp\Template();
        $html = $template->renderAdmin('/panel/aplication', [
            "user" => $_SESSION["admin"],
            "title" => "Заявка ID: ".$aplication_id,
            "aplication" => $fAplication,
            "get" => $_GET,
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);
    }
    
    /**
     * @AdminsRoute('/api/admin/application/edit/{aplication_id}', methods={"POST"})
     */
    public function aplicationEditAction()
    {
        $aplication_id = $this->args['aplication_id'];

        R::begin();
        try{

            $data = $this->request->getParsedBody();

            $post = new \SlimApp\Post($data);
    
            $postData = $post->get([
                "txhash",
                "action"
            ]);
            
            $fAplication = R::findOne("aplications", "id = :id", [":id" => $aplication_id]);

            if(empty($fAplication->id)){
                throw new Exception("Заявка с id: `".$aplication_id."` не найдена");
            }

            if($fAplication->type == "auto_withdraw"){
            
                $fWithdraw = R::findOne("transactions", "id = :id", [":id" => $fAplication->withdraw]);

                if(empty($fWithdraw->id)){
                    throw new Exception("Вывод с id: `".$fWithdraw->id."` не найден");
                }

                if($postData["action"] == "submit_withdraw"){

                    if(empty($postData["txhash"])){
                        throw new Exception("Укажите `TX hash`");
                    }
                    
                    $fWithdraw->status = "success";
                    $fWithdraw->blockchain_hash = $postData["txhash"];

                    $fAplication->status = "success";
                    $fAplication->txhash = $postData["txhash"];
                    
                }else{
                    $fWithdraw->status = "canceled";
                    $fAplication->status = "success";
                }

                R::store($fWithdraw);

                $fAplication->edit = date("Y-m-d H:i:s");
                R::store($fAplication);

                $json = [
                    "status" => "success",
                    "msg" => "Заявка сохранена"
                ];

            }

            R::commit();

        }catch(Exception $e) {

            R::rollback();

            $json = [
                "status" => "err",
                "msg" => $e->getMessage()
            ];

        }
        
        return \SlimApp\Response::prepare($this->response, "json", $json);
    }
    
}
