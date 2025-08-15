<?php

namespace SlimApp;

use RedBeanPHP\Facade as R;

use Elliptic\EC;
use kornrunner\Keccak;

class Web3
{
    public function message(): string
    {
        $nonce = Nonce::random();
        $message = "Sign this message to confirm you own this wallet address. This action will not cost any gas fees.\n\nNonce: " . $nonce;

        $_SESSION["sign_message"] = $message;

        return $message;
    }

    public function verify($request): string
    {

        $result = $this->verifySignature($_SESSION["sign_message"], $request["signature"], $request["address"]);
        // If $result is true, perform additional logic like logging the user in, or by creating an account if one doesn't exist based on the Ethereum address

        if($result){

            R::begin();
            try {

                $fUser = R::findOne("users", "email = :email", [":email" => $request["address"]."@web3"]);

                if(empty($fUser->id)){

                    $user = new \SlimApp\User();

                    $user -> setValidation(false);

                    $user -> setEmail($request["address"]."@web3");

                    $user -> setloginVia("metamask/trustwallet");

                    $user -> create();

                    $_SESSION["user"] = $user->export();

                }else{

                    $_SESSION["user"] = $fUser->export();

                }

                $auth_url = "Success";

                R::commit();

            } catch (Exception $e) {
    
                R::rollback();
    
                $result = [
                    "status" => "err",
                    "msg" => $e->getMessage()
                ];
    
            }

        }

        return ($result ? $auth_url : 'ERROR');
    }

    protected function verifySignature(string $message, string $signature, string $address): bool
    {
        $hash = Keccak::hash(sprintf("\x19Ethereum Signed Message:\n%s%s", strlen($message), $message), 256);
        $sign = [
            'r' => substr($signature, 2, 64),
            's' => substr($signature, 66, 64),
        ];
        $recid = ord(hex2bin(substr($signature, 130, 2))) - 27;

        if ($recid != ($recid & 1)) {
            return false;
        }

        $pubkey = (new EC('secp256k1'))->recoverPubKey($hash, $sign, $recid);
        $derived_address = '0x' . substr(Keccak::hash(substr(hex2bin($pubkey->encode('hex')), 1), 256), 24);

        //Str::lower($address) 

        return (strtolower($address) === $derived_address);
    }
}