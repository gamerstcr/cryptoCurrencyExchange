<?php

declare(strict_types=1);

namespace SlimApp;

use GuzzleHttp\Client;

use Exception;

class Google
{
    /*
        Получаем ссылку для авторизации Google Oauth
    */
    public static function getOauthLink()
    {
        /*
            https://snipp.ru/php/oauth-google

            1) Необходимо создать новый проект на https://console.developers.google.com/cloud-resource-manager
            2) Создаём идентификатор API Oauth (OAuth client ID)
        */
        $params = array(
            'client_id'     => $_ENV["GOOGLE_OAUTH_CLIENT_ID"],
            'redirect_uri'  => 'https://'.$_ENV["DOMAIN"].'/user/oauth/google',
            'response_type' => 'code',
            'scope'         => 'https://www.googleapis.com/auth/userinfo.email', // https://www.googleapis.com/auth/userinfo.profile
            'state'         => '123'
        );

        /*
            Ссылка по которой должен перейти пользователь для авторизации через Google
        */
        return 'https://accounts.google.com/o/oauth2/auth?' . urldecode(http_build_query($params));
    }

    /*
        Получаем данные из гранта авторизации Google Oauth
    */
    public static function getOauthData($code)
    {
        try {
            // Создаем новый HTTP клиент
            $client = new Client();
            // Отправляем код для получения токена (POST-запрос).
            $params = [
                'client_id'     => $_ENV["GOOGLE_OAUTH_CLIENT_ID"],
                'client_secret' => $_ENV["GOOGLE_OAUTH_SECRET_ID"],
                'redirect_uri'  => 'https://'.$_ENV["DOMAIN"].'/user/oauth/google',
                'grant_type'    => 'authorization_code',
                'code'          => $code
            ];
            $response = $client->post('https://accounts.google.com/o/oauth2/token', [
                'form_params' => $params,
                'verify' => false
            ]);
            $data = json_decode($response->getBody()->getContents(), true);
            if (!empty($data['access_token'])) {
                // Токен получили, получаем данные пользователя.
                $params = [
                    'access_token' => $data['access_token'],
                    'id_token'     => $data['id_token'],
                    'token_type'   => 'Bearer',
                    'expires_in'   => 3599
                ];
                $response = $client->get('https://www.googleapis.com/oauth2/v1/userinfo?' . http_build_query($params));
                $info = json_decode($response->getBody()->getContents(), true);
                return $info;
            }
        } catch (Exception $e) {
            // В случае ошибки, вы можете залогировать ее здесь

            echo "exception ";
            print_r($e->getMessage());
            exit();
        }
        return false;
    }
}