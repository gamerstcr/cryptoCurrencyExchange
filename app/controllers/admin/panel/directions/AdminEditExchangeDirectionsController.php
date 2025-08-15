<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception;

class AdminEditExchangeDirectionsController
{

    public $request;
    public $response;
    public $args;

    /**
     * @AdminsRoute('/admin/panel/direction/edit/{direction_id}')
     */
    public function editAction()
    {
        $direction_id = $this->args['direction_id'];

        $direction = R::findOne("exchangedirections", "id = :id", [":id" => $direction_id]);

        if(empty($direction->id)){
            return $this->response->withHeader('Location', 'https://'.$_SERVER["HTTP_HOST"].'/admin/panel/exchange/directions/view/all')->withStatus(302);
        }

        $currencies = R::findAll('currencies');

        $currenciesData = [];
        foreach ($currencies as $cr) {
            $currenciesData[] = [
                'id' => $cr["id"],
                'text' => $cr["tech_name"] ? $cr["tech_name"] : $cr["name"]
            ];
        }

        $template = new \SlimApp\Template();
        $html = $template->renderAdmin('/panel/exchange_directions/edit', [
            "user" => $_SESSION["admin"],
            "title" => "Редактирование ПС ".$direction->name,
            "direction" => $direction,
            "currencies" => $currenciesData
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);
    }

    /**
     * @Route('/api/admin/direction/edit/{direction_id}', methods={"POST"})
     */
    public function apiEditAction()
    {

        $outCurrencies = [];

        R::begin();
        try {

            $direction_id = $this->args['direction_id'];

            $data = $this->request->getParsedBody();

            $post = new \SlimApp\Post($data);

            $postsData = $post->get([
                "action",
                "status",
                "fee",
                "name",
                "in_currency",
                "out_currencies"
            ]);

            $fDR = R::findOne("exchangedirections", "id = :id", [":id" => $direction_id]);

            if(empty($fDR->id)){
                throw new Exception("Направление обмена с id: `".$direction_id."` не найдено");
            }

            if($postsData["action"] == "delete"){
                R::trash($fDR);
                R::commit();

                $array = [
                    "status" => "success",
                    "msg" => "Направление обмена: `".$postsData["name"]."` id: ".$direction_id." удалено"
                ];

                return \SlimApp\Response::prepare($this->response, "json", $array);
            }

            if($postsData["fee"]){
                if (!v::intVal()->between(-1000, -1)->validate($postsData["fee"]) && 
                    !v::intVal()->between(1, 1000)->validate($postsData["fee"])) {
                    throw new Exception("Комиссия должна быть либо в диапазоне от -1000 до -1, либо от 1 до 1000");
                }
            }else{
                $postsData["fee"] = 0;
            }

            if(!v::stringVal()->length(1, 128)->validate($postsData["name"])){
                throw new Exception("Наименование направления обмена должно быть от 0 до 128 символов");
            }

            if($postsData["name"] != $fDR->name){
                if(R::count("exchangedirections", "name = ?", [$postsData["name"]]) > 0){
                    throw new Exception("Направление с названием `".$postsData["name"]."` уже существует");
                }
            }
            
            if(R::count("currencies", "id = ?", [$postsData["in_currency"]]) <= 0){
                throw new Exception("Выберите валюту `Отдаю`");
            }

            if(count($postsData["out_currencies"]) == 0){
                throw new Exception("Выберите мин 1 валюту `Получаю`");
            }

            foreach($postsData["out_currencies"] as $currency){
                if(R::count("currencies", "id = ?", [$currency]) > 0){
                    $outCurrencies[] = $currency;
                }
            }

            $fDR -> status = $postsData["status"];
            $fDR -> fee = $postsData["fee"];
            $fDR -> name = $postsData["name"];
            $fDR -> in = $postsData["in_currency"];
            $fDR -> out = json_encode($outCurrencies, JSON_UNESCAPED_UNICODE);
            $fDR -> edit = date("Y-m-d H:i:s");
            $id = R::store($fDR);

            $array = [
                "status" => "success",
                "msg" => "Направление обмена: `".$postsData["name"]."` id: ".$id." отредактировано"
            ];

            R::commit();

        } catch (Exception $e) {

            R::rollback();

            $array = [
                "status" => "err",
                "msg" => $e->getMessage()
            ];

        }

        return \SlimApp\Response::prepare($this->response, "json", $array);

    }

}
