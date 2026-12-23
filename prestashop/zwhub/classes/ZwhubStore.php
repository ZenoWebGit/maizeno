<?php
/**
 * Tabelle del modulo: coda degli eventi, stato per prodotto, originali, registro.
 * Il modulo scrive solo qui e, tramite le classi di PrestaShop, sui prodotti.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class ZwhubStore
{
    const STATE_HISTORICAL = 'storico';
    const STATE_NEW = 'nuovo';
    const STATE_WAITING = 'in_attesa';
    const STATE_APPLIED = 'proposta_applicata';
    const STATE_APPROVED = 'approvato';
    const STATE_RESTORED = 'ripristinato';
    const STATE_DELETED = 'eliminato';

    /** Secondi entro cui due eventi uguali sullo stesso prodotto diventano uno solo. */
    const COALESCE_SECONDS = 60;

    /** Giorni di conservazione nel registro: letture e scritture. */
    const KEEP_READS_DAYS = 2;
    const KEEP_WRITES_DAYS = 180;

    /** @var bool vero mentre il modulo stesso scrive su un prodotto: gli hook non accodano nulla */
    public static $muted = false;

    /**
     * @return bool
     */
    public static function install()
    {
        $engine = _MYSQL_ENGINE_;
        $queries = array(
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'zwhub_coda` (
                `id_evento` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_product` INT UNSIGNED NOT NULL,
                `tipo` VARCHAR(32) NOT NULL,
                `date_add` DATETIME NOT NULL,
                PRIMARY KEY (`id_evento`),
                KEY `id_product` (`id_product`)
            ) ENGINE=' . $engine . ' DEFAULT CHARSET=utf8mb4',
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'zwhub_prodotto` (
                `id_product` INT UNSIGNED NOT NULL,
                `stato` VARCHAR(32) NOT NULL,
                `id_lang` INT UNSIGNED NULL,
                `last_key` VARCHAR(128) NULL,
                `fields_hash` CHAR(64) NULL,
                `added_categories` TEXT NULL,
                `added_features` TEXT NULL,
                `date_add` DATETIME NOT NULL,
                `date_upd` DATETIME NOT NULL,
                PRIMARY KEY (`id_product`)
            ) ENGINE=' . $engine . ' DEFAULT CHARSET=utf8mb4',
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'zwhub_originali` (
                `id_product` INT UNSIGNED NOT NULL,
                `id_lang` INT UNSIGNED NOT NULL,
                `dati` MEDIUMTEXT NOT NULL,
                `date_add` DATETIME NOT NULL,
                PRIMARY KEY (`id_product`, `id_lang`)
            ) ENGINE=' . $engine . ' DEFAULT CHARSET=utf8mb4',
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'zwhub_registro` (
                `id_registro` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `nonce` CHAR(32) NOT NULL,
                `azione` VARCHAR(32) NOT NULL,
                `id_product` INT UNSIGNED NULL,
                `esito` VARCHAR(255) NOT NULL,
                `ip` VARCHAR(45) NOT NULL,
                `date_add` DATETIME NOT NULL,
                PRIMARY KEY (`id_registro`),
                UNIQUE KEY `nonce` (`nonce`),
                KEY `date_add` (`date_add`)
            ) ENGINE=' . $engine . ' DEFAULT CHARSET=utf8mb4',
        );

        foreach ($queries as $query) {
            if (!Db::getInstance()->execute($query)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Segna come storico ogni prodotto non ancora noto al modulo: non verrà elaborato
     * a meno che qualcuno lo chieda.
     *
     * @return bool
     */
    public static function markExistingAsHistorical()
    {
        $now = pSQL(date('Y-m-d H:i:s'));

        return (bool) Db::getInstance()->execute(
            'INSERT IGNORE INTO `' . _DB_PREFIX_ . 'zwhub_prodotto` (`id_product`, `stato`, `date_add`, `date_upd`)
            SELECT p.`id_product`, \'' . pSQL(self::STATE_HISTORICAL) . '\', \'' . $now . '\', \'' . $now . '\'
            FROM `' . _DB_PREFIX_ . 'product` p'
        );
    }

    /**
     * @param int $idProduct
     *
     * @return array|false
     */
    public static function getProductRow($idProduct)
    {
        return Db::getInstance()->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . 'zwhub_prodotto` WHERE `id_product` = ' . (int) $idProduct,
            false
        );
    }

    /**
     * @param int $idProduct
     * @param array $values
     *
     * @return bool
     */
    public static function saveProductRow($idProduct, array $values)
    {
        $now = date('Y-m-d H:i:s');
        $data = array('date_upd' => pSQL($now));

        foreach ($values as $column => $value) {
            $data[bqSQL($column)] = $value === null ? null : pSQL($value);
        }

        if (self::getProductRow($idProduct)) {
            return Db::getInstance()->update('zwhub_prodotto', $data, '`id_product` = ' . (int) $idProduct, 0, true);
        }

        $data['id_product'] = (int) $idProduct;
        $data['date_add'] = pSQL($now);

        if (!isset($data['stato'])) {
            $data['stato'] = pSQL(self::STATE_NEW);
        }

        return Db::getInstance()->insert('zwhub_prodotto', $data, true);
    }

    /**
     * Accoda un evento. Chiamato dagli hook: una sola scrittura, nessuna chiamata verso l'esterno.
     *
     * @param int $idProduct
     * @param string $type
     *
     * @return bool
     */
    public static function queue($idProduct, $type)
    {
        $last = Db::getInstance()->getRow(
            'SELECT `tipo`, `date_add` FROM `' . _DB_PREFIX_ . 'zwhub_coda`
            WHERE `id_product` = ' . (int) $idProduct . ' ORDER BY `id_evento` DESC',
            false
        );

        if ($last && $last['tipo'] === $type && (time() - strtotime($last['date_add'])) < self::COALESCE_SECONDS) {
            return true;
        }

        return Db::getInstance()->insert('zwhub_coda', array(
            'id_product' => (int) $idProduct,
            'tipo' => pSQL($type),
            'date_add' => pSQL(date('Y-m-d H:i:s')),
        ));
    }

    /**
     * @param int $after
     * @param int $limit
     *
     * @return array
     */
    public static function eventsAfter($after, $limit)
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `id_evento`, `id_product`, `tipo`, `date_add` FROM `' . _DB_PREFIX_ . 'zwhub_coda`
            WHERE `id_evento` > ' . (int) $after . ' ORDER BY `id_evento` ASC LIMIT ' . max(1, min(500, (int) $limit)),
            true,
            false
        );

        return is_array($rows) ? $rows : array();
    }

    /**
     * @param int $after
     *
     * @return int
     */
    public static function queueLength($after)
    {
        return (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'zwhub_coda` WHERE `id_evento` > ' . (int) $after,
            false
        );
    }

    /**
     * Prodotti presenti nel negozio e sconosciuti al modulo: copre le creazioni
     * che non passano dagli hook.
     *
     * @param int $limit
     *
     * @return int numero di prodotti recuperati
     */
    public static function reconcile($limit = 500)
    {
        $rows = Db::getInstance()->executeS(
            'SELECT p.`id_product` FROM `' . _DB_PREFIX_ . 'product` p
            LEFT JOIN `' . _DB_PREFIX_ . 'zwhub_prodotto` z ON z.`id_product` = p.`id_product`
            WHERE z.`id_product` IS NULL ORDER BY p.`id_product` ASC LIMIT ' . (int) $limit,
            true,
            false
        );

        if (!is_array($rows)) {
            return 0;
        }

        foreach ($rows as $row) {
            self::saveProductRow((int) $row['id_product'], array('stato' => self::STATE_NEW));
            self::queue((int) $row['id_product'], 'reconciled');
        }

        return count($rows);
    }

    /**
     * @param int $delivered ultimo evento già consegnato all'hub
     */
    public static function prune($delivered)
    {
        $events = pSQL(date('Y-m-d H:i:s', time() - 30 * 86400));
        $reads = pSQL(date('Y-m-d H:i:s', time() - self::KEEP_READS_DAYS * 86400));
        $writes = pSQL(date('Y-m-d H:i:s', time() - self::KEEP_WRITES_DAYS * 86400));

        Db::getInstance()->execute(
            'DELETE FROM `' . _DB_PREFIX_ . 'zwhub_coda` WHERE `id_evento` <= ' . (int) $delivered . ' AND `date_add` < \'' . $events . '\''
        );
        Db::getInstance()->execute(
            'DELETE FROM `' . _DB_PREFIX_ . 'zwhub_registro`
            WHERE (`azione` NOT IN (\'applica\', \'stato\') AND `date_add` < \'' . $reads . '\') OR `date_add` < \'' . $writes . '\''
        );
    }

    /**
     * Registra la chiamata e, insieme, rifiuta un numero usa e getta già visto.
     *
     * @param string $nonce
     * @param string $action
     * @param int|null $idProduct
     * @param string $ip
     *
     * @return int|false identificativo della riga, false se il numero è già stato usato
     */
    public static function logCall($nonce, $action, $idProduct, $ip)
    {
        $inserted = Db::getInstance()->insert('zwhub_registro', array(
            'nonce' => pSQL($nonce),
            'azione' => pSQL(Tools::substr($action, 0, 32)),
            'id_product' => $idProduct ? (int) $idProduct : null,
            'esito' => 'in corso',
            'ip' => pSQL($ip !== '' ? Tools::substr($ip, 0, 45) : 'sconosciuto'),
            'date_add' => pSQL(date('Y-m-d H:i:s')),
        ), true, true, Db::INSERT_IGNORE);

        if (!$inserted || !Db::getInstance()->Affected_Rows()) {
            return false;
        }

        return (int) Db::getInstance()->Insert_ID();
    }

    /**
     * @param int $idLog
     * @param string $outcome
     */
    public static function closeCall($idLog, $outcome)
    {
        Db::getInstance()->update('zwhub_registro', array(
            'esito' => pSQL(Tools::substr($outcome, 0, 255)),
        ), '`id_registro` = ' . (int) $idLog);
    }

    /**
     * @param int $idProduct
     * @param int $idLang
     *
     * @return array|null
     */
    public static function getOriginal($idProduct, $idLang)
    {
        $json = Db::getInstance()->getValue(
            'SELECT `dati` FROM `' . _DB_PREFIX_ . 'zwhub_originali`
            WHERE `id_product` = ' . (int) $idProduct . ' AND `id_lang` = ' . (int) $idLang,
            false
        );

        $data = $json ? json_decode($json, true) : null;

        return is_array($data) ? $data : null;
    }

    /**
     * Salva i valori originali una volta sola: le scritture successive non li sovrascrivono.
     *
     * @param int $idProduct
     * @param int $idLang
     * @param array $data
     *
     * @return bool
     */
    public static function saveOriginalOnce($idProduct, $idLang, array $data)
    {
        if (self::getOriginal($idProduct, $idLang) !== null) {
            return true;
        }

        return Db::getInstance()->insert('zwhub_originali', array(
            'id_product' => (int) $idProduct,
            'id_lang' => (int) $idLang,
            'dati' => pSQL(json_encode($data), true),
            'date_add' => pSQL(date('Y-m-d H:i:s')),
        ));
    }
}
