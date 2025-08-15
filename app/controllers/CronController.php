<?php

namespace SlimApp;

use Respect\Validation\Validator as v;
use RedBeanPHP\Facade as R;
use GuzzleHttp\Client;
use Symfony\Component\Lock\LockFactory;
use Exception;
use Psr\Http\Message\ResponseInterface;

class CronController
{
    public $request;
    public $response;
    public $args;
    
    /**
     * @Route('/cronSaveRealtimeCurrenciesPrices', methods={"GET"})
     */
    public function saveCurrenciesPricesCronAction(): ResponseInterface
    {
        try {
            $store = \SlimApp\MemDB::getStore();
            $factory = new LockFactory($store);
            $lock = $factory->createLock('cron-RealtimeCurrencies', 70, false);

            if (!$lock->acquire()) {
                throw new Exception("already runned");
            }

            // Удаляем сделки старше 48 часов
            $this->deleteOldTrades();

            // Отправляем ответ клиенту
            header('Content-Type: application/json');
            echo json_encode(["status" => "success"]);
            flush();

            // Вызываем сохранение цен в фоновом режиме
            \SlimApp\Robot::saveCurrenciesPricesWS();

            exit();

        } catch (Exception $e) {
            // Если произошла ошибка, возвращаем JSON-ответ
            header('Content-Type: application/json');
            echo json_encode([
                "status" => "err",
                "msg" => $e->getMessage()
            ]);
            exit();
        }
    }

    /**
     * @Route('/cronCryptoPrice', methods={"GET"})
     */
    public function cronCryptoPrice(): ResponseInterface
    {
        try {
           
            // Вызываем сохранение цен в фоновом режиме
            \SlimApp\CryptoPrice::updateAll();

            exit();

        } catch (Exception $e) {
            // Если произошла ошибка, возвращаем JSON-ответ
            header('Content-Type: application/json');
            echo json_encode([
                "status" => "err",
                "msg" => $e->getMessage()
            ]);
            exit();
        }
    }

    /**
     * @Route('/cronDemoRobot', methods={"GET"})
     */
    public function cronDemoRobot(): ResponseInterface
    {
        try {
            $store = \SlimApp\MemDB::getStore();
            $factory = new LockFactory($store);
            $lock = $factory->createLock('cron-demo-robot', 50, false);

            if (!$lock->acquire()) {
                //throw new Exception("already runned");
            }

            header('Content-Type: application/json');
            echo json_encode(["status" => "success"]);
            flush();

            \SlimApp\Robot::genTrades(demo: true);

            \SlimApp\Robot::calculateProfit(demo: true);

            //$lock->release();

            exit();

        } catch (Exception $e) {
            // Если произошла ошибка, возвращаем JSON-ответ
            header('Content-Type: application/json');
            echo json_encode([
                "status" => "err",
                "msg" => $e->getMessage()
            ]);
            exit();
        }
    }

    /**
     * @Route('/cronRealRobot', methods={"GET"})
     */
    public function cronRealRobot(): ResponseInterface
    {
        try {
            $store = \SlimApp\MemDB::getStore();
            $factory = new LockFactory($store);
            $lock = $factory->createLock('cron-real-robot', 50, false);

            if (!$lock->acquire()) {
                throw new Exception("already runned");
            }

            header('Content-Type: application/json');
            echo json_encode(["status" => "success"]);
            flush();

            \SlimApp\Robot::genTrades(demo: false);

            \SlimApp\Robot::calculateProfit(demo: false);

            exit();

        } catch (Exception $e) {
            // Если произошла ошибка, возвращаем JSON-ответ
            header('Content-Type: application/json');
            echo json_encode([
                "status" => "err",
                "msg" => $e->getMessage()
            ]);
            exit();
        }
    }

    /**
     * Удаляет сделки, которым более 48 часов.
     */
    private function deleteOldTrades()
    {
        // Текущее время
        $currentTime = time();
        
        // Находим сделки старше 48 часов
        $trades = R::findAll('trades', 'timestamp < ? AND timestamp < ?', [
            date("Y-m-d H:i:s", $currentTime - 48 * 3600), // 48 часов назад
            date("Y-m-d H:i:s", $currentTime) // Текущее время
        ]);

        // Удаляем найденные сделки
        foreach ($trades as $trade) {
            R::trash($trade);
        }
    }

}
