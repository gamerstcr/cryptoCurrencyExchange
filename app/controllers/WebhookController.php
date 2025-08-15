<?php

namespace SlimApp;

use Respect\Validation\Validator as v;
use RedBeanPHP\Facade as R;
use GuzzleHttp\Client;
use Symfony\Component\Lock\LockFactory;
use Exception;
use Psr\Http\Message\ResponseInterface;

class WebhookController
{
    public $request;
    public $response;
    public $args;
    
    /**
     * @Route('/webhook/westwallet', methods={"POST"})
     */
    public function westwalletWebhookAction(): ResponseInterface
    {
        try {

            $nWebhookLog = R::dispense("webhooklog");
            $nWebhookLog -> ip = $_SERVER['HTTP_CF_CONNECTING_IP'];
            $nWebhookLog -> body = json_encode($_POST);
            $nWebhookLog -> json = json_encode(file_get_contents("php://input"));
            $nWebhookLog -> created_at = date("Y-m-d H:i:s");
            R::store($nWebhookLog);
            
            // if($_SERVER['HTTP_CF_CONNECTING_IP'] != "5.188.51.47"){
            //     throw new ValidationException('invalid ip');
            // }

            // {
            //     "id":"8024137",
            //     "amount":"10.000000",
            //     "address":"0x7D3B74a547D8a93B4B07dfAe5732baac87f1Ed09",
            //     "dest_tag":"",
            //     "label":"",
            //     "currency":"USDTBEP",
            //     "status":"pending",
            //     "blockchain_confirmations":"0",
            //     "blockchain_hash":"0x213b253cb394279f1fb729399f930fe70e74c58616bd62f4a4325be90f7e0f77",
            //     "fee":"0E-8"
            // }

            $data = $this->request->getParsedBody();

            $post = new \SlimApp\Post($data);

            $postsData = $post->get([
                "id",
                "amount",
                "address",
                "dest_tag",
                "label",
                "currency",
                "status",
                "blockchain_confirmations",
                "blockchain_hash",
                "fee"
            ]);

            if(empty($postsData["amount"])){
                throw new ValidationException('empty amount');
            }

            if(empty($postsData["currency"])){
                throw new ValidationException('empty currency');
            }

            if(empty($postsData["blockchain_hash"])){
                throw new ValidationException('empty blockchain_hash');
            }

            if(empty($postsData["address"])){
                throw new ValidationException('address not found');
            }

            $wallet_owner_user_id = \SlimApp\Wallet::findUserIdByWalletAddress($postsData["address"]);

            if(!$wallet_owner_user_id){
                throw new ValidationException('user not found');
            }

            $wstWallet = new \SlimApp\WstWallet($wallet_owner_user_id);

            $currency_name = $wstWallet->findCurrencyGroupByKey($postsData["currency"]);

            $fTransaction = R::findOne("transactions", "`blockchain_hash` = :blockchain_hash", [":blockchain_hash" => $postsData["blockchain_hash"]]);

            switch (true) {
                case !empty($fTransaction->id):
                    
                    if($fTransaction->status == "completed"){
                        throw new ValidationException('transaction already completed');
                    }
                    
                    if($postsData["status"] == "completed"){
                        $fTransaction->status = "completed";
                        R::store($fTransaction);

                        $wallet_owner_user_id = \SlimApp\Wallet::findUserIdByWalletAddress($postsData["address"]);

                        if(!$wallet_owner_user_id){
                            throw new ValidationException('user not found');
                        }

                        \SlimApp\Wallet::deposit($wallet_owner_user_id, $currency_name, $postsData["amount"]);
                    }

                    break;
                default:
                    
                    $nTransaction = R::dispense("transactions");
                    $nTransaction -> status = $postsData["status"];
                    $nTransaction -> direction = "in";
                    $nTransaction -> from = "WestWallet";
                    $nTransaction -> user = $wallet_owner_user_id;
                    $nTransaction -> currency_code = $postsData["currency"];
                    $nTransaction -> currency = $currency_name;
                    $nTransaction -> amount = $postsData["amount"];
                    $nTransaction -> address = $postsData["address"];
                    $nTransaction -> blockchain_hash = $postsData["blockchain_hash"];
                    $nTransaction -> data = json_encode($postsData);
                    $nTransaction -> created_at = date("Y-m-d H:i:s");
                    R::store($nTransaction);

                    break;
            }

            $array = [
                "status" => "success",
            ];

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
