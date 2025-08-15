<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception;

class AdminEditDetailsController
{

    public $request;
    public $response;
    public $args;

    /**
     * @AdminsRoute('/admin/panel/detail/edit/{detail_id}')
     */
    public function editOrderAction()
    {

        $detail_id = $this->args['detail_id'];

        $fDetail = R::findOne("details", "id = :id", [":id" => $detail_id]);

        if(empty($fDetail->id)){
            return $this->response->withHeader('Location', 'https://'.$_SERVER["HTTP_HOST"].'/admin/panel/details/all')->withStatus(302);
        }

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
        $html = $template->renderAdmin('/panel/exchange/details/edit', [
            "user" => $_SESSION["admin"],
            "title" => "Редактирование платежного реквизита: ".$fDetail->id,
            "detail" => $fDetail,
            "paymentsystems" => $paymentSystemsData
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);
    }

    /**
     * @Route('/api/admin/panel/detail/edit/{detail_id}', methods={"POST"})
     */
    public function apiEditAction()
    {

        $statusParams = [
            "new",
            "await",
            "fulfilled",
            "rejected",
            "paid"
        ];

        R::begin();
        try {

            $detail_id = $this->args['detail_id'];

            $data = $this->request->getParsedBody();

            $post = new \SlimApp\Post($data);

            $postsData = $post->get([
                "action",
                "status",
                "name",
                "account_number",
                "payment_system"
            ]);

            $fDetail = R::findOne("details", "`id` = :id", [":id" => $detail_id]);

            if(empty($fDetail->id)){
                throw new Exception("Реквизит с id: ".$detail_id." не найден");
            }

            if($postsData["action"] == "delete"){
                R::trash($fDetail);
                R::commit();

                $array = [
                    "status" => "success",
                    "msg" => "Реквизит: `".$postsData["name"]."` id: ".$detail_id." удален"
                ];

                return \SlimApp\Response::prepare($this->response, "json", $array);
            }

            if (!v::in(['true', 'false'])->validate($postsData["status"])) {
                throw new Exception("Неправильное значение статуса");
            }

            if (!v::stringVal()->length(1, 64)->validate($postsData["name"])) {
                throw new Exception("Название `Название рекзивита` должно быть от 1 до 64 символов");
            }

            if (R::count("details", "`id` != :id AND `name` = :name", [":id" => $detail_id, ":name" => $postsData["name"]]) > 0) {
                throw new Exception("Реквизит с таким `Названием рекзивита` уже существует");
            }

            if (R::count("details", "`id` != :id AND `payment_system` = :payment_system AND `account_number` = :account_number", [":id" => $detail_id, ":payment_system" => $postsData["payment_system"], ":account_number" => $postsData["account_number"]]) > 0) {
                throw new Exception("Реквизит с таким `Адресом крипты / картой` для этой пс уже существует");
            }
            

            $fDetail -> status = $postsData["status"];
            $fDetail -> name = $postsData["name"];
            $fDetail -> account_number = $postsData["account_number"];
            $fDetail -> payment_system = $postsData["payment_system"];
            $id = R::store($fDetail);

            $array = [
                "status" => "success",
                "msg" => "Реквизит id: ".$detail_id." отредактирован"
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
