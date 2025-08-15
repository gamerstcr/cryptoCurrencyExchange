<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception;

class AdminAddExchangeDirectionController
{

    public $request;
    public $response;
    public $args;

    /**
     * @AdminsRoute('/admin/panel/exchange/direction/add', methods={"GET"})
     */
    public function addAction()
    {
        $currencies = R::findAll('currencies');

        $currenciesData = [];
        foreach ($currencies as $cr) {
            $currenciesData[] = [
                'id' => $cr["id"],
                'text' => $cr["tech_name"] ? $cr["tech_name"] : $cr["name"]
            ];
        }

        $template = new \SlimApp\Template();
        $html = $template->renderAdmin('/panel/exchange_directions/add', [
            "user" => $_SESSION["admin"],
            "title" => "Добавить направление обмена",
            "currencies" => $currenciesData
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);
    }

    /**
     * @Route('/api/admin/panel/exchange/direction/add', methods={"POST"})
     */
    public function apiAddAction()
    {

        $outCurrencies = [];

        R::begin();
        try {
            
            $data = $this->request->getParsedBody();

            $post = new \SlimApp\Post($data);

            $postsData = $post->get([
                "status",
                "fee",
                "name",
                "in_currency",
                "out_currencies"
            ]);

            if($postsData["fee"]){
                if (!v::intVal()->between(-1000, -1)->validate($postsData["fee"]) && 
                    !v::intVal()->between(1, 1000)->validate($postsData["fee"])) {
                    throw new Exception("Комиссия должна быть либо в диапазоне от -1000 до -1, либо от 1 до 1000");
                }
            }else{
                $postsData["fee"] = 0;
            }

            if(R::count("exchangedirections", "name = ?", [$postsData["name"]]) > 0){
                throw new Exception("Направление с названием `".$postsData["name"]."` уже существует");
            }

            if(!v::stringVal()->length(1, 128)->validate($postsData["name"])){
                throw new Exception("Наименование направления обмена должно быть от 0 до 128 символов");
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

            $nDR = R::dispense("exchangedirections");
            $nDR -> status = $postsData["status"];
            $nDR -> fee = $postsData["fee"];
            $nDR -> name = $postsData["name"];
            $nDR -> in = $postsData["in_currency"];
            $nDR -> out = json_encode($outCurrencies, JSON_UNESCAPED_UNICODE);
            $nDR -> edit = NULL;
            $nDR -> created = date("Y-m-d H:i:s");
            $id = R::store($nDR);

            $array = [
                "status" => "success",
                "msg" => "Направление обмена: `".$postsData["name"]."` id: ".$id." добавлено"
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
