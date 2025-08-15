<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception;

class AdminAddDetailsController
{

    public $request;
    public $response;
    public $args;

    /**
     * @AdminsRoute('/admin/panel/details/add')
     */
    public function addDetailAction()
    {

        // Подгружаем все платежные системы из базы данных
        $paymentSystems = R::findAll('paymentsystems');

        $paymentSystemsData = [];
        foreach ($paymentSystems as $ps) {
            $paymentSystemsData[] = [
                'id' => $ps["id"],
                'text' => $ps["name"] 
            ];
        }

        $template = new \SlimApp\Template();
        $html = $template->renderAdmin('/panel/exchange/details/add', [
            "user" => $_SESSION["admin"],
            "title" => "Добавить платежные реквизиты",
            "paymentsystems" => $paymentSystemsData,
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);
    }

    /**
     * @Route('/api/admin/panel/details/add', methods={"POST"})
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
                "account_number",
                "payment_system"
            ]);

            if (!v::in(['true', 'false'])->validate($postsData["status"])) {
                throw new Exception("Неправильное значение статуса");
            }

            if (!v::stringVal()->length(1, 64)->validate($postsData["name"])) {
                throw new Exception("Название `Название рекзивита` должно быть от 1 до 64 символов");
            }

            if (R::count("details", "`name` = :name", [":name" => $postsData["name"]]) > 0) {
                throw new Exception("Реквизит с таким `Названием рекзивита` уже существует");
            }

            if (R::count("details", "`payment_system` = :payment_system AND `account_number` = :account_number", [":payment_system" => $postsData["payment_system"], ":account_number" => $postsData["account_number"]]) > 0) {
                throw new Exception("Реквизит с таким `Адресом крипты / картой` для этой пс уже существует");
            }

            $nDetail = R::dispense("details");
            $nDetail -> status = $postsData["status"];
            $nDetail -> name = $postsData["name"];
            $nDetail -> account_number = $postsData["account_number"];
            $nDetail -> payment_system = $postsData["payment_system"];
            $id = R::store($nDetail);

            $array = [
                "status" => "success",
                "msg" => "Реквизит для оплаты успешно добавлен"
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
