<?php
/**
 * ZW Hub: collega il negozio all'hub che prepara le schede prodotto.
 *
 * Il modulo è volutamente sottile. Gli hook scrivono una riga nella coda e basta:
 * nessuna chiamata verso l'esterno durante il salvataggio di un prodotto. Tutto il
 * resto avviene quando l'hub chiama il controller "api" con una richiesta firmata.
 * Nessun override, nessuna modifica a tabelle o file di PrestaShop.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/classes/ZwhubStore.php';

class Zwhub extends Module
{
    public function __construct()
    {
        $this->name = 'zwhub';
        $this->tab = 'administration';
        $this->version = '1.1.0';
        $this->author = 'Zeno Web';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = array('min' => '1.7.6.0', 'max' => _PS_VERSION_);

        parent::__construct();

        $this->displayName = $this->l('ZW Hub');
        $this->description = $this->l('Collega il negozio all\'hub che prepara le schede prodotto.');
        $this->confirmUninstall = $this->l('Disinstallare? Le tabelle con gli originali salvati restano nel database.');
    }

    /**
     * Dopo l'installazione il modulo è spento: non registra eventi e non accetta scritture
     * finché qualcuno non lo accende dalla pagina di configurazione.
     *
     * @return bool
     */
    public function install()
    {
        return parent::install()
            && ZwhubStore::install()
            && ZwhubStore::markExistingAsHistorical()
            && $this->registerHook('actionObjectProductAddAfter')
            && $this->registerHook('actionProductAdd')
            && $this->registerHook('actionObjectProductUpdateAfter')
            && $this->registerHook('actionObjectImageAddAfter')
            && $this->registerHook('actionObjectProductDeleteAfter')
            && Configuration::updateValue('ZWHUB_ENABLED', 0)
            && Configuration::updateValue('ZWHUB_WRITES', 0)
            && Configuration::updateValue('ZWHUB_DELIVERED', 0)
            && Configuration::updateValue('ZWHUB_LAST_RECONCILE', time());
    }

    /**
     * Le quattro tabelle del modulo restano: contengono gli originali dei prodotti
     * riscritti e servono a ripristinarli anche dopo una reinstallazione.
     *
     * @return bool
     */
    public function uninstall()
    {
        foreach (array('ZWHUB_ENABLED', 'ZWHUB_WRITES', 'ZWHUB_SECRET', 'ZWHUB_ALLOWED_IPS', 'ZWHUB_DELIVERED',
            'ZWHUB_LAST_RECONCILE', 'ZWHUB_LAST_CALL', 'ZWHUB_LAST_ERROR') as $key) {
            Configuration::deleteByName($key);
        }

        return parent::uninstall();
    }

    public function hookActionObjectProductAddAfter($params)
    {
        $this->onCreated(isset($params['object']) ? $params['object'] : null);
    }

    public function hookActionProductAdd($params)
    {
        $this->onCreated(isset($params['product']) ? $params['product'] : null);
    }

    public function hookActionObjectProductUpdateAfter($params)
    {
        if (ZwhubStore::$muted || !$this->isListening() || !isset($params['object']->id)) {
            return;
        }

        try {
            $idProduct = (int) $params['object']->id;
            $row = ZwhubStore::getProductRow($idProduct);

            if (!$row) {
                // Prodotto mai visto: è nato senza passare dagli hook di creazione.
                ZwhubStore::saveProductRow($idProduct, array('stato' => ZwhubStore::STATE_NEW));
                ZwhubStore::queue($idProduct, 'product_add');
            } elseif (!in_array($row['stato'], array(ZwhubStore::STATE_HISTORICAL, ZwhubStore::STATE_DELETED), true)) {
                ZwhubStore::queue($idProduct, 'product_update');
            }
        } catch (Throwable $exception) {
            $this->remember($exception);
        }
    }

    public function hookActionObjectImageAddAfter($params)
    {
        if (ZwhubStore::$muted || !$this->isListening() || empty($params['object']->id_product)) {
            return;
        }

        try {
            $idProduct = (int) $params['object']->id_product;
            $row = ZwhubStore::getProductRow($idProduct);

            if ($row && !in_array($row['stato'], array(ZwhubStore::STATE_HISTORICAL, ZwhubStore::STATE_DELETED), true)) {
                ZwhubStore::queue($idProduct, 'image_add');
            }
        } catch (Throwable $exception) {
            $this->remember($exception);
        }
    }

    public function hookActionObjectProductDeleteAfter($params)
    {
        if (!$this->isListening() || !isset($params['object']->id)) {
            return;
        }

        try {
            $idProduct = (int) $params['object']->id;
            $row = ZwhubStore::getProductRow($idProduct);

            if ($row && $row['stato'] !== ZwhubStore::STATE_HISTORICAL) {
                ZwhubStore::queue($idProduct, 'product_delete');
            }

            if ($row) {
                ZwhubStore::saveProductRow($idProduct, array('stato' => ZwhubStore::STATE_DELETED));
            }
        } catch (Throwable $exception) {
            $this->remember($exception);
        }
    }

    /**
     * @return string
     */
    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submitZwhub')) {
            $output .= $this->saveSettings();
        }

        return $output . $this->renderStatus() . $this->renderForm();
    }

    /**
     * @param mixed $product
     */
    private function onCreated($product)
    {
        if (!$this->isListening() || !is_object($product) || empty($product->id)) {
            return;
        }

        try {
            $idProduct = (int) $product->id;

            // I due hook di creazione scattano entrambi: il secondo trova già la riga.
            if (!ZwhubStore::getProductRow($idProduct)) {
                ZwhubStore::saveProductRow($idProduct, array('stato' => ZwhubStore::STATE_NEW));
                ZwhubStore::queue($idProduct, 'product_add');
            }
        } catch (Throwable $exception) {
            $this->remember($exception);
        }
    }

    /**
     * @return bool
     */
    private function isListening()
    {
        return (bool) Configuration::get('ZWHUB_ENABLED');
    }

    /**
     * Un errore del modulo non deve mai fermare il salvataggio di un prodotto.
     *
     * @param Throwable $exception
     */
    private function remember($exception)
    {
        try {
            Configuration::updateValue('ZWHUB_LAST_ERROR', date('Y-m-d H:i:s') . ' ' . Tools::substr($exception->getMessage(), 0, 200));
        } catch (Throwable $ignored) {
        }
    }

    /**
     * @return string
     */
    private function saveSettings()
    {
        $enabled = (bool) Tools::getValue('ZWHUB_ENABLED');
        $secret = trim((string) Tools::getValue('ZWHUB_SECRET'));
        $addresses = array_filter(array_map('trim', explode(',', (string) Tools::getValue('ZWHUB_ALLOWED_IPS'))));

        if ($secret !== '' && Tools::strlen($secret) < 32) {
            return $this->displayError($this->l('Il segreto condiviso deve avere almeno 32 caratteri: copia quello generato dall\'hub.'));
        }

        foreach ($addresses as $address) {
            if (!filter_var($address, FILTER_VALIDATE_IP)) {
                return $this->displayError($this->l('Indirizzo non valido:') . ' ' . Tools::safeOutput($address));
            }
        }

        if ($enabled && $secret === '' && !Configuration::get('ZWHUB_SECRET')) {
            return $this->displayError($this->l('Prima di accendere il modulo inserisci il segreto condiviso.'));
        }

        if ($enabled && !Configuration::get('ZWHUB_ENABLED')) {
            // "Nuovo" vuol dire creato da quando il modulo è acceso: tutto il resto è storico.
            ZwhubStore::markExistingAsHistorical();
            Configuration::updateValue('ZWHUB_LAST_RECONCILE', time());
        }

        if ($secret !== '') {
            Configuration::updateValue('ZWHUB_SECRET', $secret);
        }

        Configuration::updateValue('ZWHUB_ENABLED', (int) $enabled);
        Configuration::updateValue('ZWHUB_WRITES', (int) (bool) Tools::getValue('ZWHUB_WRITES'));
        Configuration::updateValue('ZWHUB_ALLOWED_IPS', implode(',', $addresses));

        return $this->displayConfirmation($this->l('Impostazioni salvate.'));
    }

    /**
     * @return string
     */
    private function renderStatus()
    {
        $lines = array(
            $this->l('Segreto condiviso') => Configuration::get('ZWHUB_SECRET') ? $this->l('configurato') : $this->l('non configurato'),
            $this->l('Ultima chiamata dell\'hub') => Configuration::get('ZWHUB_LAST_CALL') ?: $this->l('mai'),
            $this->l('Eventi in attesa di essere letti') => (string) ZwhubStore::queueLength((int) Configuration::get('ZWHUB_DELIVERED')),
            $this->l('Ultimo errore') => Configuration::get('ZWHUB_LAST_ERROR') ?: $this->l('nessuno'),
        );

        $html = '<div class="panel"><div class="panel-heading">' . $this->l('Stato') . '</div><dl class="dl-horizontal">';

        foreach ($lines as $label => $value) {
            $html .= '<dt>' . Tools::safeOutput($label) . '</dt><dd>' . Tools::safeOutput($value) . '</dd>';
        }

        return $html . '</dl></div>';
    }

    /**
     * @return string
     */
    private function renderForm()
    {
        $switch = array(
            array('id' => 'active_on', 'value' => 1, 'label' => $this->l('Sì')),
            array('id' => 'active_off', 'value' => 0, 'label' => $this->l('No')),
        );

        $form = array('form' => array(
            'legend' => array('title' => $this->l('Collegamento con l\'hub'), 'icon' => 'icon-cogs'),
            'input' => array(
                array(
                    'type' => 'switch',
                    'label' => $this->l('Modulo acceso'),
                    'name' => 'ZWHUB_ENABLED',
                    'is_bool' => true,
                    'values' => $switch,
                    'desc' => $this->l('Spento: non registra eventi e rifiuta ogni chiamata dell\'hub. All\'accensione i prodotti già presenti vengono segnati come storici.'),
                ),
                array(
                    'type' => 'switch',
                    'label' => $this->l('Scritture consentite'),
                    'name' => 'ZWHUB_WRITES',
                    'is_bool' => true,
                    'values' => $switch,
                    'desc' => $this->l('No: l\'hub può solo leggere. Sì: può scrivere i testi, aggiungere categorie e specifiche, attivare e disattivare i prodotti.'),
                ),
                array(
                    'type' => 'password',
                    'label' => $this->l('Segreto condiviso'),
                    'name' => 'ZWHUB_SECRET',
                    'desc' => $this->l('Quello generato dall\'hub alla creazione del negozio. Lascia vuoto per non cambiarlo: non viene mai mostrato.'),
                ),
                array(
                    'type' => 'text',
                    'label' => $this->l('Indirizzi ammessi'),
                    'name' => 'ZWHUB_ALLOWED_IPS',
                    'desc' => $this->l('Facoltativo, separati da virgola. Dietro Cloudflare il server vede gli indirizzi di Cloudflare: in quel caso lascia vuoto e limita l\'accesso con una regola su Cloudflare.'),
                ),
            ),
            'submit' => array('title' => $this->l('Salva')),
        ));

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->table = $this->table;
        $helper->name_controller = $this->name;
        $helper->identifier = $this->identifier;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->show_toolbar = false;
        $helper->submit_action = 'submitZwhub';
        $helper->fields_value = array(
            'ZWHUB_ENABLED' => (int) Configuration::get('ZWHUB_ENABLED'),
            'ZWHUB_WRITES' => (int) Configuration::get('ZWHUB_WRITES'),
            'ZWHUB_SECRET' => '',
            'ZWHUB_ALLOWED_IPS' => (string) Configuration::get('ZWHUB_ALLOWED_IPS'),
        );

        return $helper->generateForm(array($form));
    }
}
