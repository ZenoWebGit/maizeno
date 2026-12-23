<?php
/**
 * Unico punto d'ingresso delle chiamate dell'hub. Accetta solo richieste POST firmate.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class ZwhubApiModuleFrontController extends ModuleFrontController
{
    /** @var bool */
    public $ssl = true;

    /** @var bool */
    public $auth = false;

    /** @var bool */
    public $guestAllowed = true;

    /**
     * Nessuna inizializzazione del front office: niente carrello, niente sessione
     * cliente, niente pagina di manutenzione. La risposta è sempre JSON.
     */
    public function init()
    {
        require_once _PS_MODULE_DIR_ . 'zwhub/classes/ZwhubSignature.php';
        require_once _PS_MODULE_DIR_ . 'zwhub/classes/ZwhubStore.php';
        require_once _PS_MODULE_DIR_ . 'zwhub/classes/ZwhubApi.php';

        if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->respond(405, array('ok' => false, 'error' => 'method_not_allowed'));
        }

        $body = (string) file_get_contents('php://input');
        $ip = (string) Tools::getRemoteAddr();

        $reason = ZwhubSignature::reject(
            (string) Configuration::get('ZWHUB_SECRET'),
            isset($_SERVER['HTTP_X_ZWHUB_TIMESTAMP']) ? (string) $_SERVER['HTTP_X_ZWHUB_TIMESTAMP'] : '',
            isset($_SERVER['HTTP_X_ZWHUB_NONCE']) ? (string) $_SERVER['HTTP_X_ZWHUB_NONCE'] : '',
            isset($_SERVER['HTTP_X_ZWHUB_SIGNATURE']) ? (string) $_SERVER['HTTP_X_ZWHUB_SIGNATURE'] : '',
            $body
        );

        if ($reason !== null) {
            $this->respond(401, array('ok' => false, 'error' => $reason));
        }

        if (!$this->isAllowedAddress($ip)) {
            $this->respond(403, array('ok' => false, 'error' => 'address_not_allowed'));
        }

        $payload = json_decode($body, true);

        if (!is_array($payload) || empty($payload['action']) || !is_string($payload['action'])) {
            $this->respond(400, array('ok' => false, 'error' => 'bad_request'));
        }

        $idLog = ZwhubStore::logCall(
            (string) $_SERVER['HTTP_X_ZWHUB_NONCE'],
            $payload['action'],
            isset($payload['id_product']) ? (int) $payload['id_product'] : null,
            $ip
        );

        if ($idLog === false) {
            $this->respond(401, array('ok' => false, 'error' => 'replay'));
        }

        if (!Configuration::get('ZWHUB_ENABLED') && $payload['action'] !== 'salute') {
            ZwhubStore::closeCall($idLog, 'module_disabled');
            $this->respond(503, array('ok' => false, 'error' => 'module_disabled'));
        }

        try {
            $api = new ZwhubApi($this->module, $this->context);
            $data = $api->handle($payload);
            ZwhubStore::closeCall($idLog, 'ok');
            $this->respond(200, array('ok' => true, 'data' => $data));
        } catch (ZwhubApiException $exception) {
            ZwhubStore::closeCall($idLog, $exception->getMessage());
            $this->respond($exception->getCode() ?: 400, array('ok' => false, 'error' => $exception->getMessage()));
        } catch (Exception $exception) {
            ZwhubStore::closeCall($idLog, 'errore: ' . $exception->getMessage());
            Configuration::updateValue('ZWHUB_LAST_ERROR', date('Y-m-d H:i:s') . ' ' . Tools::substr($exception->getMessage(), 0, 200));
            $this->respond(500, array('ok' => false, 'error' => 'internal_error'));
        }
    }

    /**
     * @param string $ip
     *
     * @return bool
     */
    private function isAllowedAddress($ip)
    {
        $allowed = array_filter(array_map('trim', explode(',', (string) Configuration::get('ZWHUB_ALLOWED_IPS'))));

        return empty($allowed) || in_array($ip, $allowed, true);
    }

    /**
     * @param int $status
     * @param array $payload
     */
    private function respond($status, array $payload)
    {
        http_response_code((int) $status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');
        echo json_encode($payload);
        exit;
    }
}
