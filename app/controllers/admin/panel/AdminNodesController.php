<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception;

class AdminNodesController
{

    public $request;
    public $response;
    public $args;

    /**
     * @AdminsRoute('/admin/panel/nodes')
     */
    public function currenciesAction()
    {
        $fNodes = \SlimApp\Admin::findAllNodes();

        $template = new \SlimApp\Template();
        $html = $template->renderAdmin('/panel/node/nodes', [
            "user" => $_SESSION["admin"],
            "title" => "Все ноды",
            "nodes" => $fNodes["nodes"],
            "current_page" => $fNodes["current_page"],
            "total_pages" => $fNodes["total_pages"],
            "total_records" => $fNodes["total_records"]
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);
    }

    /**
     * @AdminsRoute('/admin/panel/node/{node_id}')
     */
    public function currencyAction()
    {
        $node_id = $this->args['node_id'];

        $fNode = R::findOne("nodes", "id = :id", [":id" => $node_id]);

        if(empty($fNode->id)){
            return $this->response->withHeader('Location', 'https://'.$_SERVER["HTTP_HOST"].'/admin/panel/nodes')->withStatus(302);
        }

        $template = new \SlimApp\Template();
        $html = $template->renderAdmin('/panel/node/node', [
            "user" => $_SESSION["admin"],
            "title" => "Редактирование ноды ".$fNode->id,
            "node" => $fNode,
            "cdn" => $_ENV["S3_PUBLIC_PATH"]
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);
    }

    /**
     * @AdminsRoute('/admin/panel/add/node', methods={"GET"})
     */
    public function nodeAddAction()
    {

        // Рендерим шаблон с передачей данных
        $template = new \SlimApp\Template();
        $html = $template->renderAdmin('/panel/node/addNode', [
            "user" => $_SESSION["admin"],
            "title" => "Добавить ноду",
        ]);

        return \SlimApp\Response::prepare($this->response, "html", $html);
    }

    /**
     * @AdminsRoute('/api/admin/panel/nodes/add', methods={"POST"})
     */
    public function currencyAddApiAction()
    {
        $data = $this->request->getParsedBody();
        
        $icon = false;

        R::begin();
        try {
            $post = new \SlimApp\Post($data);

            $postData = $post->get([
                "status",
                "name",
                "chain_name",
                "installation_price",
                "monthly",
                "description",
                "description_of_funding",
                "website",
                "github",
                "twitter",
                "discord",
                "telegram",
                "deployment_guide"
            ]);

            // Валидация полей
            if (!v::in(['active', 'ended', 'hidden', 'awaiting'])->validate($postData["status"])) {
                throw new Exception("Неправильное значение `статуса`");
            }

            if (!v::stringVal()->length(1, 128)->validate($postData["name"])) {
                throw new Exception("`Название` ноды должно быть от 1 до 128 символов");
            }

            if($postData["chain_name"]){
                if (!v::stringVal()->length(1, 128)->validate($postData["chain_name"])) {
                    throw new Exception("`Название сети (chain_name)` ноды должно быть от 1 до 128 символов");
                }
            }
            
            if (!v::floatVal()->between(0, 1000000)->validate($postData["installation_price"])) {
                throw new Exception("Цена установки должна быть в формате числа >= 0 и <= 1000000");
            }

            if (!v::floatVal()->between(0, 1000000)->validate($postData["monthly"])) {
                throw new Exception("Цена `Хостинга / мес` должна быть в формате числа >= 0 и <= 1000000");
            }

            if (!v::stringVal()->length(0, 100000)->validate($postData["description"])) {
                throw new Exception("`Описание ноды` ноды должно быть от 0 до 100000 символов");
            }

            if (!v::stringVal()->length(0, 100000)->validate($postData["description_of_funding"])) {
                throw new Exception("`Описание финансирования` ноды должно быть от 0 до 100000 символов");
            }
            
            if($postData["website"]){
                if (!v::url()->validate($postData["website"])) {
                    throw new Exception("`website` ссылка некорректна");
                }
            }  

            if($postData["github"]){
                if (!v::optional(v::url()->startsWith('https://github.com/'))->validate($postData["github"])) {
                    throw new Exception("`GitHub` ссылка некорректна");
                }
            }   

            if (!empty($postData["twitter"])) {
                if (!v::oneOf(
                    v::url()->startsWith('https://twitter.com/'),
                    v::url()->startsWith('https://x.com/')
                )->validate($postData["twitter"])) {
                    throw new Exception("`Twitter/X` ссылка некорректна");
                }
            }

            if (!empty($postData["discord"])) {
                if (!v::oneOf(
                    v::url()->startsWith('https://discord.gg/'),
                    v::url()->startsWith('https://discord.com/invite/')
                )->validate($postData["discord"])) {
                    throw new Exception("`Discord` ссылка некорректна");
                }
            }

            if (!empty($postData["telegram"])) {
                if (!v::oneOf(
                    v::url()->startsWith('https://t.me/'),
                    v::url()->startsWith('https://telegram.me/'),
                    v::url()->startsWith('https://telegram.dog/'),
                    v::url()->startsWith('https://t.co/')
                )->validate($postData["telegram"])) {
                    throw new Exception("`Telegram` ссылка некорректна");
                }
            }

            if (!empty($postData["deployment_guide"])) {
                if (!v::url()->validate($postData["deployment_guide"])) {
                    throw new Exception("`Deployment Guide` ссылка некорректна");
                }
            }            

            $uploadedFiles = $this->request->getUploadedFiles();

            $uploadedFile = $uploadedFiles['icon'];
            if ($uploadedFile->getError() === UPLOAD_ERR_OK) {
            
                // Получение MIME-типа файла
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $fileContents = $uploadedFile->getStream()->getContents();
                $mime = finfo_buffer($finfo, $fileContents);
                finfo_close($finfo);
            
                // Проверка MIME-типа файла
                $allowedMimeTypes = ['image/png', 'image/jpeg', 'image/jpg', 'image/jpg', 'image/svg+xml'];
                if (!in_array($mime, $allowedMimeTypes)) {
                    throw new Exception("Недопустимый тип файла. Разрешены только png, jpeg, jpg, svg.");
                }
            
                // Загрузка оптимизированного файла в S3
                S3::client();
                $extension = pathinfo($uploadedFile->getClientFilename(), PATHINFO_EXTENSION);
            
                // Получаем путь к временному файлу
                $tempPath = $uploadedFile->getStream()->getMetadata('uri');
                if (!$tempPath || !file_exists($tempPath)) {
                    throw new Exception("Ошибка: временный файл отсутствует.");
                }
            
                $icon = Uuidv4::guidv4() . "." . $extension;
                $result = S3::put($icon, file_get_contents($tempPath));
            
                if (!$result) {
                    throw new Exception("Ошибка при загрузке файла");
                }
            }            

            if(!$icon){
                throw new Exception("Иконка ноды не выбрана");
            }

            // Создание новой ноды
            $nNode = R::dispense("nodes");
            $nNode -> uuid = Uuidv4::guidv4();
            $nNode -> status = $postData["status"];
            $nNode -> icon = $icon;
            $nNode -> name = $postData["name"];
            $nNode -> chain_name = $postData["chain_name"];
            $nNode -> installation_price = number_format((float)$postData["installation_price"], 2, '.', '');
            $nNode -> monthly = number_format((float)$postData["monthly"], 2, '.', '');
            $nNode -> description = $postData["description"];
            $nNode -> description_of_funding = $postData["description_of_funding"];
            $nNode -> website = $postData["website"];
            $nNode -> github = $postData["github"];
            $nNode -> twitter = $postData["twitter"];
            $nNode -> discord = $postData["discord"];
            $nNode -> telegram = $postData["telegram"];
            $nNode -> deployment_guide = $postData["deployment_guide"];
            $nNode -> created_at = date("Y-m-d H:i:s");
            $id = R::store($nNode);

            R::commit();

            $json = [
                "status" => "success",
                "msg" => "Нода ".$postData["name"]." id: ".$id." добавлена"
            ];

        } catch (Exception $e) {

            if($icon){
                S3::delete($icon);
            }

            R::rollback();
            $json = [
                "status" => "err",
                "msg" => $e->getMessage()
            ];
        }

        return \SlimApp\Response::prepare($this->response, "json", $json);
    }

    /**
     * @AdminsRoute('/api/admin/panel/currency/edit/{currency_id}', methods={"POST"})
     */
    public function currencyEditAction()
    {
        $currency_id = $this->args['currency_id'];
        $data = $this->request->getParsedBody();

        R::begin();
        try {
            $post = new \SlimApp\Post($data);

            $postData = $post->get([
                "action",
                "status",
                "order",
                "price",
                "code",
                "name",
                "tech_name", // Добавлено поле
                "min",
                "reserve",
                "decimals",
                "payment_system" // Добавлено поле
            ]);

            $action = $postData["action"];
            
            // Поиск валюты по ID
            $fCurrency = R::findOne("currencies", "id = :id", [":id" => $currency_id]);

            if (empty($fCurrency->id)) {
                throw new Exception("Валюта с id: `".$currency_id."` не найдена");
            }

            if ($action == "0") {  // Редактирование

                // Валидация полей
                if (!v::in(['true', 'false'])->validate($postData["status"])) {
                    throw new Exception("Неправильное значение статуса");
                }

                if (!v::intVal()->between(0, 9999999)->validate($postData["order"])) {
                    throw new Exception("Порядок сортировки должен быть от 0 до 9999999");
                }

                if (!v::intVal()->validate($postData["price"])) {
                    throw new Exception("Выберите источник цены");
                }

                if (!v::stringVal()->length(1, 64)->validate($postData["code"])) {
                    throw new Exception("Код валюты должен быть от 1 до 64 символов");
                }

                if (!v::stringVal()->length(1, 64)->validate($postData["name"])) {
                    throw new Exception("Название валюты должно быть от 1 до 64 символов");
                }

                if (!v::stringVal()->length(0, 64)->validate($postData["tech_name"])) {
                    throw new Exception("Технический заголовок должен быть от 0 до 64 символов");
                }

                if (!v::floatVal()->between(0.0000001, 1000000000000)->validate($postData["min"])) {
                    throw new Exception("Мин сумма обмена валюты должена быть положительным числом от 0.0000001 до 1 000 000 000 000");
                }

                if (!v::floatVal()->between(0, 1000000000000)->validate($postData["reserve"])) {
                    throw new Exception("Резерв валюты должен быть положительным числом от 0 до 1 000 000 000 000");
                }

                if (!v::intVal()->between(0, 10)->validate($postData["decimals"])) {
                    throw new Exception("Количество знаков после запятой должно быть от 0 до 10");
                }

                $fPaymentSystem = R::findOne("paymentsystems", "id = :id", [":id" => $postData["payment_system"]]);

                if (empty($fPaymentSystem->id)) {
                    throw new Exception("Выберите корректную платежную систему");
                }

                // Проверка на существование валюты с таким кодом
                $existingCurrency = R::findOne("currencies", "id != :id AND `code` = :code", [":id" => $currency_id, ":code" => $postData["code"]]);

                if (!empty($existingCurrency->id)) {
                    throw new Exception("Валюта с таким кодом уже существует");
                }

                // Обновление записи валюты
                $fCurrency->status = $postData["status"];
                $fCurrency->code = $postData["code"];
                $fCurrency->order = $postData["order"];
                $fCurrency->price = $postData["price"];
                $fCurrency->name = $postData["name"];
                $fCurrency->techName = $postData["tech_name"];
                $fCurrency->min = $postData["min"];
                $fCurrency->reserve = $postData["reserve"];
                $fCurrency->decimals = $postData["decimals"];
                $fCurrency->paymentSystem = $postData["payment_system"];
                $fCurrency->editDate = date("Y-m-d H:i:s"); // Обновлено на корректный формат

                R::store($fCurrency);

                $json = [
                    "status" => "success",
                    "msg" => "Валюта успешно отредактирована"
                ];

            } else if ($action == "1") {  // Удаление

                R::trash($fCurrency);

                $json = [
                    "status" => "success",
                    "msg" => "Валюта успешно удалена"
                ];
            }

            R::commit();
        } catch (Exception $e) {
            R::rollback();
            $json = [
                "status" => "err",
                "msg" => $e->getMessage()
            ];
        }
        
        return \SlimApp\Response::prepare($this->response, "json", $json);
    }

}
