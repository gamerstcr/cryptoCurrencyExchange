<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception;

class AdminEditFeeController
{

    public $request;
    public $response;
    public $args;

    /**
     * @AdminsRoute('/admin/panel/fee/edit/{fee_id}')
     */
    public function editOrderAction()
    {

        $fee_id = $this->args['fee_id'];

        $fFee = R::findOne("fee", "id = :id", [":id" => $fee_id]);

        if(empty($fFee->id)){
            return $this->response->withHeader('Location', 'https://'.$_SERVER["HTTP_HOST"].'/admin/panel/fee/all')->withStatus(302);
        }

        $currencies = R::findAll('currencies');

        $currenciesData = [];
        foreach ($currencies as $currency) {
            $currenciesData[] = [
                "id" => $currency["id"],
                "text" => $currency["tech_name"] ? $currency["tech_name"] : $currency["name"]
            ];
        }

        $template = new \SlimApp\Template();
        $html = $template->renderAdmin('/panel/exchange/fee/edit', [
            "user" => $_SESSION["admin"],
            "title" => "Редактирование модификатора цены: ".$fFee->id,
            "fee" => $fFee,
            "currencies" => $currenciesData,
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);
    }

    /**
     * @Route('/api/admin/panel/fee/edit/{fee_id}', methods={"POST"})
     */
    public function apiEditAction()
    {

        R::begin();
        try {

            $fee_id = $this->args['fee_id'];

            $data = $this->request->getParsedBody();

            $post = new \SlimApp\Post($data);

            $postsData = $post->get([
                "action",
                "status",
                "name",
                "in_currency",
                "out_currency",
                "price_modificator"
            ]);

            $fFee = R::findOne("fee", "id = :id", [":id" => $fee_id]);

            if(empty($fFee->id)){
                throw new Exception("Модификатор цены с id: `".$fee_id."` не найден");
            }

            if($postsData["action"] == "delete"){
                R::trash($fFee);
                R::commit();

                $array = [
                    "status" => "success",
                    "msg" => "Модификатор цены: id: ".$fee_id." удален"
                ];

                return \SlimApp\Response::prepare($this->response, "json", $array);
            }

            if (!v::in(['true', 'false'])->validate($postsData["status"])) {
                throw new Exception("Неправильное значение статуса");
            }

            if (!v::stringVal()->length(1, 64)->validate($postsData["name"])) {
                throw new Exception("Название `Название модификатора` должно быть от 1 до 64 символов");
            }

            if (R::count("fee", "`name` = :name AND `id` != :id", [":name" => $postsData["name"], ":id" => $fee_id]) > 0) {
                throw new Exception("Модификатор с таким `Названием рекзивита` уже существует");
            }

            if (R::count("currencies", "`id` = :in_currency", [":in_currency" => $postsData["in_currency"]]) == 0) {
                throw new Exception("Выберите `in_currency`");
            }

            if (R::count("currencies", "`id` = :out_currency", [":out_currency" => $postsData["out_currency"]]) == 0) {
                throw new Exception("Выберите `out_currency`");
            }

            if (R::count("fee", "`id` != :id AND `in_currency` = :in_currency AND `out_currency` = :out_currency", [":id" => $fee_id, ":in_currency" => $postsData["in_currency"], ":out_currency" => $postsData["out_currency"]]) > 0) {
                throw new Exception("Модификатор с таким `in_currency` для этой `out_currency` уже существует");
            }

            if (!v::intVal()->between(-1000, -1)->validate($postsData["price_modificator"]) && 
                !v::intVal()->between(1, 1000)->validate($postsData["price_modificator"])) {
                throw new Exception("Модификатор курса должен быть либо в диапазоне от -1000 до -1, либо от 1 до 1000");
            }

            $fFee -> status = $postsData["status"];
            $fFee -> name = $postsData["name"];
            $fFee -> in_currency = $postsData["in_currency"];
            $fFee -> out_currency = $postsData["out_currency"];
            $fFee -> price_modificator = $postsData["price_modificator"];
            $id = R::store($fFee);

            $array = [
                "status" => "success",
                "msg" => "Модификатор id: ".$fee_id." успешно отредактирован"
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
