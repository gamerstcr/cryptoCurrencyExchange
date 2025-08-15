<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception;

class AdminAddFeeController
{

    public $request;
    public $response;
    public $args;

    /**
     * @AdminsRoute('/admin/panel/fee/add')
     */
    public function addDetailAction()
    {

        $currencies = R::findAll('currencies');

        $currenciesData = [];
        foreach ($currencies as $currency) {
            $currenciesData[] = [
                "id" => $currency["id"],
                "text" => $currency["tech_name"] ? $currency["tech_name"] : $currency["name"]
            ];
        }

        $template = new \SlimApp\Template();
        $html = $template->renderAdmin('/panel/exchange/fee/add', [
            "user" => $_SESSION["admin"],
            "title" => "Добавить модификатор цены",
            "currencies" => $currenciesData,
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);
    }

    /**
     * @Route('/api/admin/panel/fee/add', methods={"POST"})
     */
    public function apiEditAction()
    {

        R::begin();
        try {

            $data = $this->request->getParsedBody();

            $post = new \SlimApp\Post($data);

            $postsData = $post->get([
                "status",
                "name",
                "in_currency",
                "out_currency",
                "price_modificator"
            ]);

            if (!v::in(['true', 'false'])->validate($postsData["status"])) {
                throw new Exception("Неправильное значение статуса");
            }

            if (!v::stringVal()->length(1, 64)->validate($postsData["name"])) {
                throw new Exception("Название `Название рекзивита` должно быть от 1 до 64 символов");
            }

            if (R::count("fee", "`name` = :name", [":name" => $postsData["name"]]) > 0) {
                throw new Exception("Модификатор с таким `Названием рекзивита` уже существует");
            }

            if (R::count("currencies", "`id` = :in_currency", [":in_currency" => $postsData["in_currency"]]) == 0) {
                throw new Exception("Выберите `in_currency`");
            }

            if (R::count("currencies", "`id` = :out_currency", [":out_currency" => $postsData["out_currency"]]) == 0) {
                throw new Exception("Выберите `out_currency`");
            }

            if (R::count("fee", "`in_currency` = :in_currency AND `out_currency` = :out_currency", [":in_currency" => $postsData["in_currency"], ":out_currency" => $postsData["out_currency"]]) > 0) {
                throw new Exception("Модификатор с таким `in_currency` для этой `out_currency` уже существует");
            }

            if (!v::intVal()->between(-1000, -1)->validate($postsData["price_modificator"]) && 
                !v::intVal()->between(1, 1000)->validate($postsData["price_modificator"])) {
                throw new Exception("Модификатор курса должен быть либо в диапазоне от -1000 до -1, либо от 1 до 1000");
            }

            $nDetail = R::dispense("fee");
            $nDetail -> status = $postsData["status"];
            $nDetail -> name = $postsData["name"];
            $nDetail -> in_currency = $postsData["in_currency"];
            $nDetail -> out_currency = $postsData["out_currency"];
            $nDetail -> price_modificator = $postsData["price_modificator"];
            $id = R::store($nDetail);

            $array = [
                "status" => "success",
                "msg" => "Модификатор успешно добавлен"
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
