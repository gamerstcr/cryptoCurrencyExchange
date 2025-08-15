<?php

namespace SlimApp;

use RedBeanPHP\Facade as R;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

use Exception;

class Binance
{
    public static function update()
    {
        $client = new Client();
        $apiUrl = "https://api.binance.com/api/v3/ticker/price";
        
        try {
            $response = $client->get($apiUrl);
            $cs = json_decode($response->getBody(), true);

            if (empty($cs)) {
                return false;
            }

            foreach($cs as $c){

                $p = R::findOne("prices", "source = :source AND symbol = :symbol", [":source" => "binance", ":symbol" => $c["symbol"]]);

                if(empty($p->id)){
                    $p = R::dispense("prices");
                }

                $p -> source = "binance";
                $p -> symbol = $c["symbol"];
                $p -> price = $c["price"];
                $p -> updated = date("Y-m-d H:i:s");
                R::store($p);

            }

        } catch (RequestException $e) {
            // Handle the exception or log the error
            return false;
        }
    }
}
