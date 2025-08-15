<?php

namespace SlimApp;

use GuzzleHttp\Client;
use GuzzleHttp\Promise;

Class Telegram{

  private $client;
  private $promises = [];
  private $async;

  function __construct($async = true){
    $this->client = new Client(['base_uri' => 'https://api.telegram.org/bot'.$_ENV["TELEGRAM_BOT_TOKEN"].'/']);
    $this->async = $async;
  }

  function send($chatid, $msg){

    $post = [
        'chat_id' => $chatid,
        'parse_mode' => 'html',
        'text'   => $msg,
        'disable_web_page_preview' => true
    ];

    if($this->async){
      $this->promises[] = $this->client->postAsync('sendMessage', ['form_params' => $post]);
    } else {
      $response = $this->client->post('sendMessage', ['form_params' => $post]);
      // Здесь вы можете добавить обработку ответа для синхронного режима
    }

  }

  function sendPhoto($chatid, $photoData, $caption = null) {
      // Save the image data to a file
      $filename = tempnam(sys_get_temp_dir(), 'telegram');
      file_put_contents($filename, $photoData);

      $post = [
          [
              'name'     => 'chat_id',
              'contents' => $chatid
          ],
          [
              'name'     => 'photo',
              'contents' => fopen($filename, 'r')
          ],
          [
              'name'     => 'caption',
              'contents' => $caption
          ]
      ];

      if($this->async){
          $this->promises[] = $this->client->postAsync('sendPhoto', ['multipart' => $post]);
      } else {
          $response = $this->client->post('sendPhoto', ['multipart' => $post]);
          // Здесь вы можете добавить обработку ответа для синхронного режима
      }

      // Delete the temporary file
      unlink($filename);
  }

  function setWebhook(){

    $post = [
        'url' => "https://".$_SERVER["HTTP_HOST"]."/telegram/webhook/".$_ENV["TELEGRAM_BOT_WEBHOOK_PASS"]
    ];

    $promise = $this->client->postAsync('setWebhook', ['form_params' => $post]);

    $result = Promise\Utils::inspect($promise);

    if($result['state'] === 'fulfilled'){
      $response = $result['value'];
      $status = $response->getStatusCode();
      $decoded_json = json_decode($response->getBody(), true);

      if($status == 200){
        if($decoded_json["ok"] == true){
          return true;
        }else if($decoded_json["ok"] == false){
          return false;
        }
      }
    }

    return false;

  }

  function execute(){

    if($this->async){
      Promise\Utils::each($this->promises)->wait();
    }

    foreach($this->promises as $promise){
      $result = Promise\Utils::inspect($promise);
      if($result['state'] === 'fulfilled'){
        $response = $result['value'];
        $status = $response->getStatusCode();
        $decoded_json = json_decode($response->getBody(), true);

        if($status == 200){
          if($decoded_json["ok"] == true){
            return true;
          }else if($decoded_json["ok"] == false){
            return true;
          }
        }else if($status == 403){
            return "deactivated";
        }
      }
    }

    return false;

  }

}
