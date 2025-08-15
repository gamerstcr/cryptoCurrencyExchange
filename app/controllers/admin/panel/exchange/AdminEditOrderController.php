<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception;

class AdminEditOrderController
{

    public $request;
    public $response;
    public $args;

    /**
     * @AdminsRoute('/admin/panel/order/{order_id}')
     */
    public function editOrderAction()
    {

        $order_id = $this->args['order_id'];

        $fOrder = R::findOne("orders", "id = :id", [":id" => $order_id]);

        if(empty($fOrder->id)){
            return $this->response->withHeader('Location', 'https://'.$_SERVER["HTTP_HOST"].'/admin/panel/exchange/orders/view/all')->withStatus(302);
        }

        $fExchangeHistoryRecord = R::findOne("exchangehistory", "`order` = :order", [":order" => $fOrder -> id]);

        $template = new \SlimApp\Template();
        $html = $template->renderAdmin('/panel/exchange/orders/edit', [
            "user" => $_SESSION["admin"],
            "title" => "Все заявки",
            "order" => $fOrder,
            "exchange_history_record" => $fExchangeHistoryRecord
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);
    }

    /**
     * @Route('/api/admin/panel/order/{order_id}', methods={"POST"})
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

            $order_id = $this->args['order_id'];

            $data = $this->request->getParsedBody();

            $post = new \SlimApp\Post($data);

            $postsData = $post->get([
                "status",
                "email",
                "direction",
                "in_currency_name",
                "out_currency_name",
                "out_currency_amount",
                "review_name",
                "review",
                "created"
            ]);

            $fOrder = R::findOne("orders", "id = :id", [":id" => $order_id]);

            if(empty($fOrder->id)){
                throw new Exception("Заявка на обмен с id: `".$postsData["id"]."` не найден");
            }

            if(!in_array($postsData["status"], $statusParams)){
                throw new Exception("Выбранный параметр `статус` не доступен");
            }

            if (!v::floatVal()->between(0.00000001, 1000000000)->validate($postsData["out_currency_amount"])) {
                throw new Exception("Сумма валюты out должна быть в диапазоне от 0.00000001 до 1000000000");
            } 

            if($postsData["status"] == "fulfilled"){
                $in_currency_data = json_decode($fOrder->in_currency_data, true);
                $out_currency_data = json_decode($fOrder->out_currency_data, true);

                $nHistoryRecord = R::findOne("exchangehistory", "`order` = :order", [":order" => $fOrder -> id]);

                if(empty($nHistoryRecord->id)){
                    $nHistoryRecord = R::dispense("exchangehistory");
                    $nHistoryRecord -> order = $fOrder -> id;
                }

                $nHistoryRecord -> in_currency_name = $in_currency_data["name"];
                $nHistoryRecord -> in_currency_icon = $in_currency_data["icon"];
                $nHistoryRecord -> in_amount = number_format($fOrder->in_currency_amount, 8, '.', '');
                $nHistoryRecord -> out_currency_name = $out_currency_data["name"];
                $nHistoryRecord -> out_currency_icon = $out_currency_data["icon"];
                $nHistoryRecord -> out_amount = number_format($fOrder->out_currency_amount, 8, '.', '');
                
                if(!empty($postsData["review_name"])){
                    $nHistoryRecord -> reviewName = $postsData["review_name"];
                }else{
                    $nHistoryRecord -> reviewName = NULL;
                }

                if(!empty($postsData["review"])){
                    $nHistoryRecord -> review = $postsData["review"];
                }else{
                    $nHistoryRecord -> review = NULL;
                }

                $nHistoryRecord -> date = $fOrder->created;
                R::store($nHistoryRecord);
            }

            $fOrder -> status = $postsData["status"];
            //$fPS -> email = $postsData["email"];
            $fOrder -> out_currency_amount = $postsData["out_currency_amount"];
            $id = R::store($fOrder);

            $array = [
                "status" => "success",
                "msg" => "Заявка на обмен id: ".$order_id." отредактирована"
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
