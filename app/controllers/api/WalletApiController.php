<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use chillerlan\QRCode\{QRCode, QROptions};

use RedBeanPHP\Facade as R;

use GuzzleHttp\Client;

use Exception;

class WalletApiController
{

    public $request;
    public $response;
    public $args;

    /**
     * @UserRoute('/api/getDepositAddress', methods={"POST"})
     */
    public function getWalletAction()
    {

        R::begin();
        try {

            $body = $this->request->getBody();
    
            $data = json_decode($body, true);

            $post = new \SlimApp\Post($data);

            $postsData = $post->get([
                "network",
            ]);

            $fUser = R::findOne("users", "id = :id", [":id" => $_SESSION["user"]["id"]]);

            if(empty($fUser->id)){
                throw new ValidationException('user not found');
            }

            $westWallet = new \SlimApp\WstWallet($fUser->id);

            $walletData = $westWallet -> findOrCreateAddress($postsData["network"]);

            $wallet_balance = \SlimApp\Wallet::getBalance($fUser->id, $postsData["network"]);

            $version = 1;

            $qrCodeSvg = null;

            while($version <= 40){
                try{
                    $options = new QROptions([
                        'version'        => $version,
                        'outputType'     => QRCode::OUTPUT_MARKUP_SVG,
                        'eccLevel'       => QRCode::ECC_M,
                        'scale'          => 2,
                        'addQuietzone'   => false,
                        'bgColor'        => [255, 255, 255],
                        'markupDark'     => '#000000',
                        'markupLight'    => '#ffffff',
                    ]);

                    $qrCode = new QRCode($options);
                    $qrCodeSvg = $qrCode->render($walletData["address"]);
                    break;

                } catch (Exception $e) {
                    if(stripos($e->getMessage(), 'code length overflow.') !== false){
                        $version++;
                    } else {
                        throw $e;
                    }
                }
            }

            $array = [
                "status" => "success",
                "address" => $walletData["address"],
                "dest_tag" => $walletData["dest_tag"],
                "coin" => $postsData["network"],
                "qr" => $qrCodeSvg,
                "balance" => $wallet_balance,
                ...$westWallet -> getCurrencyLimitsByTicker($postsData["network"])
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
     * @UserRoute('/api/getWithdrawInfo', methods={"POST"})
     */
    public function getWithdrawInfoAction()
    {

        R::begin();
        try {

            $body = $this->request->getBody();
    
            $data = json_decode($body, true);

            $post = new \SlimApp\Post($data);

            $postsData = $post->get([
                "coin",
            ]);

            if(empty($postsData["coin"])){
                throw new ValidationException('coin not found');
            }

            $fUser = R::findOne("users", "id = :id", [":id" => $_SESSION["user"]["id"]]);

            if(empty($fUser->id)){
                throw new ValidationException('user not found');
            }

            $westWallet = new \SlimApp\WstWallet($fUser->id);

            $array = [
                "status" => "success",
                ...$westWallet -> getCurrencyLimitsByTicker($postsData["coin"])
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
     * @UserRoute('/api/wallet/withdraw', methods={"POST"})
     */
    public function userWalletAction()
    {

        R::begin();
        try {

            $body = $this->request->getBody();
    
            $data = json_decode($body, true);

            $post = new \SlimApp\Post($data);

            $postsData = $post->get([
                "network",
                "currency",
                "amount",
                "address"
            ]);

            $fUser = R::findOne("users", "id = :id", [":id" => $_SESSION["user"]["id"]]);

            if(empty($fUser->id)){
                throw new ValidationException('user not found');
            }

            $westWallet = new \SlimApp\WstWallet(false);

            /*
            if($westWallet->minWithdrawAmount[$postsData["currency"]] > $postsData["amount"]){
                throw new ValidationException('min withdraw amount '.$westWallet->minWithdrawAmount[$postsData["network"]].' '.$postsData["network"]);
            }
            */

            $balances = \SlimApp\Wallet::getBalances($fUser->id);

            if(!array_key_exists($postsData["currency"], $balances["balances"])){
                throw new Exception("invalid currency ".$currencyNames[$postsData["currency"]]);
            }

            if($balances["balances"][$postsData["currency"]] < $postsData["amount"]){
                throw new ValidationException('insufficient funds');
            }

            if(!$westWallet->validateCryptoAddress($postsData["address"], $postsData["network"])){
                throw new ValidationException('invalid address');
            }

            \SlimApp\Wallet::decrease($fUser->id, $postsData["currency"], $postsData["amount"]);

            $platform = "";
            if(isset($_SERVER["HTTP_SEC_CH_UA_PLATFORM"])){
                $platform = " Platform: ".$_SERVER["HTTP_SEC_CH_UA_PLATFORM"];
            }

            $nWithdrawTransaction = R::dispense("transactions");
            $nWithdrawTransaction -> status = "pending";
            $nWithdrawTransaction -> direction = "out";
            $nWithdrawTransaction -> from = "user ".$fUser->id." wallet";
            $nWithdrawTransaction -> user = $fUser->id;
            $nWithdrawTransaction -> currency = $postsData["currency"];
            $nWithdrawTransaction -> currency_code = $postsData["network"];
            $nWithdrawTransaction -> amount = $postsData["amount"];
            $nWithdrawTransaction -> address = $postsData["address"];
            $nWithdrawTransaction -> blockchain_hash = NULL;
            $nWithdrawTransaction -> data = json_encode([
                "user_ip" => $_SERVER['HTTP_CF_CONNECTING_IP'],
                "user_country" => $_SERVER["HTTP_CF_IPCOUNTRY"],
                "user_ua" => $_SERVER["HTTP_USER_AGENT"],
                "platform" => $platform
            ]);
            $nWithdrawTransaction -> created_at = date("Y-m-d H:i:s");
            $withdraw_id = R::store($nWithdrawTransaction);

            $withdraw = [
                "id" => $withdraw_id,
                "status" => "manager_action_required",
                "requires_confirmation" => true,
                "email" => $_SESSION["user"]["email"],
                "currency_ticker" => $postsData["currency"],
                "currency" => $postsData["network"],
                "amount" => $postsData["amount"],
                "address" => $postsData["address"],
                "date" => date("Y-m-d"),
                "time" => date("H:i:s")
            ];

            $withdraw_user = \SlimApp\Withdraw::findUserById($_SESSION["user"]["id"]);

            \SlimApp\Withdraw::newAplication($withdraw, $withdraw_user, "Подтверждение вывода", type: "auto_withdraw");
            \SlimApp\Withdraw::notifyManagers($withdraw, $withdraw_user, "Подтверждение вывода");

            $array = [
                "status" => "success",
                "msg" => "Transaction sent for processing"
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
     * @UserRoute('/api/wallet/transactions', methods={"GET"})
     */
    public function userTransactionsAction()
    {
        try {

            $fUser = R::findOne("users", "id = :id", [":id" => $_SESSION["user"]["id"]]);

            if (empty($fUser->id)) {
                throw new ValidationException('user not found');
            }

            $transactions = R::findAll("transactions", " `user` = :user ORDER BY created_at DESC", [
                ":user" => $fUser->id,
            ]);

            $result = [];

            foreach ($transactions as $tx) {
                $result[] = [
                    "id" => $tx->id,
                    "status" => $tx->status,
                    "direction" => $tx->direction,
                    "currency" => $tx->currency,
                    "amount" => $tx->amount,
                    "address" => $tx->address,
                    "blockchain_hash" => $tx->blockchain_hash,
                    "data" => json_decode($tx->data, true),
                    "created_at" => $tx->created_at
                ];
            }

            $array = [
                "status" => "success",
                "transactions" => $result
            ];

        } catch (\SlimApp\ValidationException | Exception $e) {

            $array = [
                "status" => "err",
                "msg" => $e->getMessage()
            ];
        }

        return \SlimApp\Response::prepare($this->response, "json", $array);
    }

    /**
     * @UserRoute('/api/wallet/getBalances', methods={"POST"})
     */
    public function userWalletsBalancesAction()
    {

        R::begin();
        try {
            
            $fUser = R::findOne("users", "id = :id", [":id" => $_SESSION["user"]["id"]]);

            if(empty($fUser->id)){
                throw new ValidationException('user not found');
            }

            $userWalletsBalances = [];

            $westWallet = new \SlimApp\WstWallet(false);
            
            foreach($westWallet->avaliableCurrencies as $key => $currency){
                $userWalletsBalances[$key] = number_format(0, 8, '.', '');
            }

            $fWallets = R::findAll("wallets", "user = :user", [":user" => $fUser->id]);

            foreach ($fWallets as $wallet) {
                $currency = $wallet["currency"];
                $balance = number_format($wallet["balance"], 8, '.', '');
            
                switch (true) {
                    case str_starts_with($currency, "USDT"):

                        if (!isset($userWalletsBalances["USDT"])) {
                            $userWalletsBalances["USDT"] = 0;
                        }

                        $userWalletsBalances["USDT"] += $balance;

                        break;
            
                    case str_starts_with($currency, "USDC"):

                        if (!isset($userWalletsBalances["USDC"])) {
                            $userWalletsBalances["USDC"] = 0;
                        }

                        $userWalletsBalances["USDC"] += $balance;

                        break;

                    default: 

                        $userWalletsBalances[$currency] = $balance;

                        break;
                }
            }

            $array = [
                "status" => "success",
                "balances" => $userWalletsBalances,
                "total_balance" => 0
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
     * @UserRoute('/api/wallet/getCurrencyNetworks', methods={"POST"})
     */
    public function userCurrencyNetworksAction()
    {

        R::begin();
        try {
            
            $fUser = R::findOne("users", "id = :id", [":id" => $_SESSION["user"]["id"]]);

            if(empty($fUser->id)){
                throw new ValidationException('user not found');
            }

            $body = $this->request->getBody();
    
            $data = json_decode($body, true);

            $post = new \SlimApp\Post($data);

            $postsData = $post->get([
                "currency",
            ]);

            $westWallet = new \SlimApp\WstWallet(false);

            if(!array_key_exists($postsData["currency"], $westWallet -> avaliableCurrencies)){
                throw new ValidationException('currency not found');
            }

            $array = [
                "status" => "success",
                "networks" => $westWallet -> avaliableCurrencies[$postsData["currency"]],
                "currency" => $postsData["currency"]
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
