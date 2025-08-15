<?php

namespace SlimApp;

use Respect\Validation\Validator as v;
use RedBeanPHP\Facade as R;
use Exception;

class SettingsApiController
{
    public $request;
    public $response;
    public $args;

    /**
     * @UserRoute('/api/settings/preferences', methods={"POST"})
     */
    public function apiSettingsPreferencesAction()
    {
        R::begin();
        try {
            $body = $this->request->getBody();
            $data = json_decode($body, true);
            
            $fUser = R::findOne("users", "id = :id", [":id" => $_SESSION["user"]["id"]]);
            if (empty($fUser->id)) {
                throw new ValidationException('user not found');
            }

            // Получаем или создаем запись настроек пользователя
            $userSettings = R::findOne("usersettings", "user_id = :user_id", [":user_id" => $fUser->id]);
            if (empty($userSettings)) {
                $userSettings = R::dispense("usersettings");
                $userSettings->user_id = $fUser->id;
            }

            // Обновляем настройки
            $userSettings->order_notification = isset($data['order_notification']) ? $data['order_notification'] : false;
            $userSettings->audio_notification = isset($data['audio_notification']) ? $data['audio_notification'] : false;
            $userSettings->mask_balance = isset($data['mask_balance']) ? $data['mask_balance'] : false;
            $userSettings->leaderboard_visibility = isset($data['leaderboard_visibility']) ? $data['leaderboard_visibility'] : false;
            $userSettings->updated_at = date("Y-m-d H:i:s");

            R::store($userSettings);

            $array = [
                "status" => "success",
                "msg" => "Preferences saved successfully"
            ];

            R::commit();

        } catch (\SlimApp\ValidationException | Exception $e) {
            R::rollback();
            $array = [
                "status" => "err",
                "msg" => $e->getMessage()
            ];
        }

        return \SlimApp\Response::prepare($this->response, "json", $array);
    }

    /**
     * @UserRoute('/api/settings/contact', methods={"POST"})
     */
    public function apiSettingsContactAction()
    {
        R::begin();
        try {
            $body = $this->request->getBody();
            $data = json_decode($body, true);
            
            $fUser = R::findOne("users", "id = :id", [":id" => $_SESSION["user"]["id"]]);
            if (empty($fUser->id)) {
                throw new ValidationException('user not found');
            }

            // Получаем или создаем запись настроек пользователя
            $userSettings = R::findOne("usersettings", "user_id = :user_id", [":user_id" => $fUser->id]);
            if (empty($userSettings)) {
                $userSettings = R::dispense("usersettings");
                $userSettings->user_id = $fUser->id;
            }

            // Обновляем контактные данные
            $userSettings->contact_platform = isset($data['contact_platform']) ? $data['contact_platform'] : '';
            $userSettings->contact_info = isset($data['contact_info']) ? $data['contact_info'] : '';
            $userSettings->updated_at = date("Y-m-d H:i:s");

            R::store($userSettings);

            $array = [
                "status" => "success",
                "msg" => "Contact info saved successfully"
            ];

            R::commit();

        } catch (\SlimApp\ValidationException | Exception $e) {
            R::rollback();
            $array = [
                "status" => "err",
                "msg" => $e->getMessage()
            ];
        }

        return \SlimApp\Response::prepare($this->response, "json", $array);
    }
} 