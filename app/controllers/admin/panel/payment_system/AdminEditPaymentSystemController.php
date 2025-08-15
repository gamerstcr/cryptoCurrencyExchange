<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception;

class AdminEditPaymentSystemController
{

    public $request;
    public $response;
    public $args;

    /**
     * @AdminsRoute('/admin/panel/ps/edit/{paymentsystem_id}')
     */
    public function editAction()
    {
        $paymentsystem_id = $this->args['paymentsystem_id'];

        $fPS = R::findOne("paymentsystems", "id = :id", [":id" => $paymentsystem_id]);

        if(empty($fPS->id)){
            return $this->response->withHeader('Location', 'https://'.$_SERVER["HTTP_HOST"].'/admin/panel/payment_systems/view/all')->withStatus(302);
        }

        $template = new \SlimApp\Template();
        $html = $template->renderAdmin('/panel/payment_system/edit', ["user" => $_SESSION["admin"], "title" => "Редактирование ПС ".$fPS->name, "ps" => $fPS]);

        return \SlimApp\Response::prepare($this->response, "html", $html);
    }

    /**
     * @Route('/api/admin/ps/edit/{paymentsystem_id}', methods={"POST"})
     */
    public function apiEditAction()
    {

        $logo = false;

        $allowedCategories = [
            "crypto",
            "banks",
            "cash"
        ];

        R::begin();
        try {

            $paymentsystem_id = $this->args['paymentsystem_id'];

            $data = $this->request->getParsedBody();

            $post = new \SlimApp\Post($data);

            $postsData = $post->get([
                "status",
                "name",
                "category",
                "regex"
            ]);

            $fPS = R::findOne("paymentsystems", "id = :id", [":id" => $paymentsystem_id]);

            if(empty($fPS->id)){
                throw new Exception("ПС с id: `".$postsData["id"]."` не найдена");
            }

            if(!in_array($postsData["category"], $allowedCategories)){
                throw new Exception("Выберите категорию");
            }

            if(!v::stringVal()->length(1, 64)->validate($postsData["name"])){
                throw new Exception("Название ПС должно быть от 1 до 64 символов");
            }

            // Валидация регулярных выражений
            if ($postsData["regex"]) {
                // Используем функцию splitRegex для правильного разделения
                $regexArray = \SlimApp\Regex::split($postsData["regex"]);
                
                foreach ($regexArray as $regex) {
                    $regex = trim($regex); // Убираем лишние пробелы
                    
                    // Проверка длины регулярного выражения
                    if (!v::stringVal()->length(1, 256)->validate($regex)) {
                        throw new Exception("Регулярное выражение должно быть от 1 до 256 символов");
                    }
                    
                    // Проверка корректности регулярного выражения
                    if (@preg_match($regex, '') === false) {
                        // Получаем код ошибки регулярного выражения
                        $pregError = preg_last_error();
                        
                        // Сообщение об ошибке с учетом кода
                        switch ($pregError) {
                            case PREG_INTERNAL_ERROR:
                                $errorMsg = "Внутренняя ошибка PCRE";
                                break;
                            case PREG_BACKTRACK_LIMIT_ERROR:
                                $errorMsg = "Превышен лимит откатов";
                                break;
                            case PREG_RECURSION_LIMIT_ERROR:
                                $errorMsg = "Превышен лимит рекурсии";
                                break;
                            case PREG_BAD_UTF8_ERROR:
                                $errorMsg = "Ошибка в UTF-8";
                                break;
                            case PREG_BAD_UTF8_OFFSET_ERROR:
                                $errorMsg = "Ошибка смещения UTF-8";
                                break;
                            default:
                                $errorMsg = "Некорректное регулярное выражение";
                                break;
                        }
                        throw new Exception("{$errorMsg}: {$regex}");
                    }
                }
            }

            if($postsData["name"] != $fPS->name){
                if(R::count("paymentsystems", "name = ?", [$postsData["name"]]) > 0){
                    throw new Exception("ПС c названием `".$postsData["name"]."` уже существует");
                }
            }

            $uploadedFiles = $this->request->getUploadedFiles();
            if(!empty($uploadedFiles["logo"])){
                if ($uploadedFiles["logo"]->getSize() > 0) {

                    $logo = \SlimApp\File::processImg($this->request, "logo", $postsData["name"]);

                    if(!$logo){
                        throw new Exception("Ошибка загрузки лого ПС");
                    }

                    $logoFullPath = $_SERVER["DOCUMENT_ROOT"]."/images/upload/".$fPS -> logo;

                    if(file_exists($logoFullPath)){
                        unlink($logoFullPath);
                    }

                    $fPS -> logo = $logo;

                }
            }

            $fPS -> status = $postsData["status"];
            $fPS -> category = $postsData["category"];
            $fPS -> name = $postsData["name"];
            $fPS -> regex = $postsData["regex"];
            $fPS -> edit = date("Y-m-d H:i:s");
            $id = R::store($fPS);

            $array = [
                "status" => "success",
                "msg" => "ПС: `".$postsData["name"]."` id: ".$id." отредактирована"
            ];

            R::commit();

        } catch (Exception $e) {

            R::rollback();

            if($logo){
                $logoFullPath = $_SERVER["DOCUMENT_ROOT"]."/images/upload/".$logo;

                if(file_exists($logoFullPath)){
                    unlink($logoFullPath);
                }
            }

            $array = [
                "status" => "err",
                "msg" => $e->getMessage()
            ];

        }

        return \SlimApp\Response::prepare($this->response, "json", $array);

    }

}
