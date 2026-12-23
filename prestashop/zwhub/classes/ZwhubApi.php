<?php
/**
 * Le sette chiamate dell'hub: eventi, prodotto, catalogo, dizionari, applica, stato, salute.
 *
 * Le letture usano query di sola lettura. Le scritture sui prodotti passano dalle
 * classi di PrestaShop (Product), così restano validi hook, indici e cache del negozio.
 * Non vengono mai toccati meta titolo, indirizzo della pagina e categoria principale.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class ZwhubApiException extends Exception
{
}

class ZwhubApi
{
    /** Campi di testo che l'hub può scrivere. */
    const TEXT_FIELDS = 'name,description_short,description,meta_description';

    /** Minuti tra una riconciliazione e la successiva. */
    const RECONCILE_MINUTES = 10;

    /** Schede restituite al massimo da una pagina del catalogo. */
    const CATALOG_PAGE_MAX = 200;

    /** @var Module */
    private $module;

    /** @var Context */
    private $context;

    /**
     * @param Module $module
     * @param Context $context
     */
    public function __construct($module, $context)
    {
        $this->module = $module;
        $this->context = $context;
    }

    /**
     * @param array $payload
     *
     * @return array
     */
    public function handle(array $payload)
    {
        switch ($payload['action']) {
            case 'eventi':
                return $this->events($payload);
            case 'prodotto':
                return $this->product($payload);
            case 'catalogo':
                return $this->catalog($payload);
            case 'dizionari':
                return $this->dictionaries($payload);
            case 'applica':
                return empty($payload['restore']) ? $this->apply($payload) : $this->restore($payload);
            case 'stato':
                return $this->state($payload);
            case 'salute':
                return $this->health();
        }

        throw new ZwhubApiException('unknown_action', 400);
    }

    /**
     * @param array $payload
     *
     * @return array
     */
    private function events(array $payload)
    {
        $after = isset($payload['after']) ? max(0, (int) $payload['after']) : 0;
        $limit = isset($payload['limit']) ? (int) $payload['limit'] : 200;

        // Chiedere gli eventi dopo N significa averli ricevuti fino a N.
        Configuration::updateValue('ZWHUB_DELIVERED', $after);
        Configuration::updateValue('ZWHUB_LAST_CALL', date('Y-m-d H:i:s'));

        if (time() - (int) Configuration::get('ZWHUB_LAST_RECONCILE') >= self::RECONCILE_MINUTES * 60) {
            Configuration::updateValue('ZWHUB_LAST_RECONCILE', time());
            ZwhubStore::reconcile();
            ZwhubStore::prune($after);
        }

        $rows = ZwhubStore::eventsAfter($after, $limit);
        $ids = array();

        foreach ($rows as $row) {
            $ids[(int) $row['id_product']] = true;
        }

        $products = $this->productRows(array_keys($ids));
        $events = array();
        $cursor = $after;

        foreach ($rows as $row) {
            $idProduct = (int) $row['id_product'];
            $event = array(
                'id' => (int) $row['id_evento'],
                'id_product' => $idProduct,
                'type' => $row['tipo'],
            );

            if (isset($products[$idProduct])) {
                $event['reference'] = (string) $products[$idProduct]['reference'];
                $event['active'] = (bool) $products[$idProduct]['active'];

                if ($row['tipo'] === 'product_update'
                    && $products[$idProduct]['stato'] === ZwhubStore::STATE_APPROVED
                    && (int) $products[$idProduct]['id_lang'] > 0) {
                    $event['fields_hash'] = $this->fieldsHash($idProduct, (int) $products[$idProduct]['id_lang']);
                }
            }

            $events[] = $event;
            $cursor = (int) $row['id_evento'];
        }

        return array('events' => $events, 'cursor' => $cursor);
    }

    /**
     * @param array $payload
     *
     * @return array
     */
    private function product(array $payload)
    {
        $idLang = $this->languageId($payload);
        $product = $this->loadProduct($payload, $idLang);
        $idProduct = (int) $product->id;

        $categories = array();
        $defaultName = '';
        $full = Product::getProductCategoriesFull($idProduct, $idLang);

        foreach (is_array($full) ? $full : array() as $category) {
            $categories[] = array('id' => (int) $category['id_category'], 'name' => (string) $category['name']);

            if ((int) $category['id_category'] === (int) $product->id_category_default) {
                $defaultName = (string) $category['name'];
            }
        }

        if ($defaultName === '' && (int) $product->id_category_default > 0) {
            $default = new Category((int) $product->id_category_default, $idLang);
            $defaultName = (string) $default->name;
        }

        $features = array();
        $rows = Db::getInstance()->executeS(
            'SELECT fp.`id_feature`, fl.`name`, fp.`id_feature_value`, fvl.`value`
            FROM `' . _DB_PREFIX_ . 'feature_product` fp
            LEFT JOIN `' . _DB_PREFIX_ . 'feature_lang` fl
                ON (fl.`id_feature` = fp.`id_feature` AND fl.`id_lang` = ' . (int) $idLang . ')
            LEFT JOIN `' . _DB_PREFIX_ . 'feature_value_lang` fvl
                ON (fvl.`id_feature_value` = fp.`id_feature_value` AND fvl.`id_lang` = ' . (int) $idLang . ')
            WHERE fp.`id_product` = ' . $idProduct . '
            ORDER BY fp.`id_feature`, fp.`id_feature_value`'
        );

        foreach (is_array($rows) ? $rows : array() as $row) {
            $features[] = array(
                'id_feature' => (int) $row['id_feature'],
                'name' => (string) $row['name'],
                'id_feature_value' => (int) $row['id_feature_value'],
                'value' => (string) $row['value'],
            );
        }

        $attributes = array();
        $rows = Db::getInstance()->executeS(
            'SELECT DISTINCT agl.`name` AS group_name, al.`name` AS attribute_name, a.`position`
            FROM `' . _DB_PREFIX_ . 'product_attribute` pa
            INNER JOIN `' . _DB_PREFIX_ . 'product_attribute_combination` pac
                ON (pac.`id_product_attribute` = pa.`id_product_attribute`)
            INNER JOIN `' . _DB_PREFIX_ . 'attribute` a ON (a.`id_attribute` = pac.`id_attribute`)
            INNER JOIN `' . _DB_PREFIX_ . 'attribute_lang` al
                ON (al.`id_attribute` = a.`id_attribute` AND al.`id_lang` = ' . (int) $idLang . ')
            INNER JOIN `' . _DB_PREFIX_ . 'attribute_group_lang` agl
                ON (agl.`id_attribute_group` = a.`id_attribute_group` AND agl.`id_lang` = ' . (int) $idLang . ')
            WHERE pa.`id_product` = ' . $idProduct . '
            ORDER BY agl.`name`, a.`position`'
        );

        foreach (is_array($rows) ? $rows : array() as $row) {
            $attributes[(string) $row['group_name']][] = (string) $row['attribute_name'];
        }

        $images = array();
        $imageType = ImageType::getFormattedName('large');

        foreach (Image::getImages($idLang, $idProduct) as $image) {
            $images[] = array(
                'id' => (int) $image['id_image'],
                'url' => $this->context->link->getImageLink((string) $product->link_rewrite, (int) $image['id_image'], $imageType),
            );
        }

        return array(
            'id_product' => $idProduct,
            'reference' => (string) $product->reference,
            'active' => (bool) $product->active,
            'brand' => array(
                'id' => (int) $product->id_manufacturer,
                'name' => (int) $product->id_manufacturer > 0 ? (string) Manufacturer::getNameById((int) $product->id_manufacturer) : '',
            ),
            'default_category' => array('id' => (int) $product->id_category_default, 'name' => $defaultName),
            'categories' => $categories,
            'features' => $features,
            'attributes' => empty($attributes) ? new stdClass() : $attributes,
            'images' => $images,
            'texts' => array(
                'name' => (string) $product->name,
                'description_short' => (string) $product->description_short,
                'description' => (string) $product->description,
                'meta_title' => (string) $product->meta_title,
                'meta_description' => (string) $product->meta_description,
                'link_rewrite' => (string) $product->link_rewrite,
            ),
        );
    }

    /**
     * Le schede già presenti nel catalogo, a pagine, in ordine di identificativo.
     * Sola lettura: servono all'hub come esempi di scrittura.
     *
     * @param array $payload
     *
     * @return array
     */
    private function catalog(array $payload)
    {
        $idLang = $this->languageId($payload);
        $idShop = (int) $this->context->shop->id;
        $after = isset($payload['after']) ? max(0, (int) $payload['after']) : 0;
        $limit = isset($payload['limit']) ? (int) $payload['limit'] : 100;
        $limit = max(1, min(self::CATALOG_PAGE_MAX, $limit));

        $rows = Db::getInstance()->executeS(
            'SELECT p.`id_product`, p.`reference`, ps.`active`, ps.`id_category_default`, ps.`date_add`, ps.`date_upd`,
                m.`name` AS brand, cl.`name` AS default_category, z.`stato`,
                pl.`name`, pl.`description_short`, pl.`description`, pl.`meta_description`
            FROM `' . _DB_PREFIX_ . 'product` p
            INNER JOIN `' . _DB_PREFIX_ . 'product_shop` ps
                ON (ps.`id_product` = p.`id_product` AND ps.`id_shop` = ' . $idShop . ')
            INNER JOIN `' . _DB_PREFIX_ . 'product_lang` pl
                ON (pl.`id_product` = p.`id_product` AND pl.`id_lang` = ' . (int) $idLang . ' AND pl.`id_shop` = ' . $idShop . ')
            LEFT JOIN `' . _DB_PREFIX_ . 'manufacturer` m ON (m.`id_manufacturer` = p.`id_manufacturer`)
            LEFT JOIN `' . _DB_PREFIX_ . 'category_lang` cl
                ON (cl.`id_category` = ps.`id_category_default` AND cl.`id_lang` = ' . (int) $idLang . ' AND cl.`id_shop` = ' . $idShop . ')
            LEFT JOIN `' . _DB_PREFIX_ . 'zwhub_prodotto` z ON (z.`id_product` = p.`id_product`)
            WHERE p.`id_product` > ' . $after . '
            ORDER BY p.`id_product` ASC
            LIMIT ' . $limit,
            true,
            false
        );

        $rows = is_array($rows) ? $rows : array();
        $categories = array();

        if (!empty($rows)) {
            $ids = array();

            foreach ($rows as $row) {
                $ids[] = (int) $row['id_product'];
            }

            $links = Db::getInstance()->executeS(
                'SELECT `id_product`, `id_category`
                FROM `' . _DB_PREFIX_ . 'category_product`
                WHERE `id_product` IN (' . implode(',', $ids) . ')
                ORDER BY `id_product`, `id_category`',
                true,
                false
            );

            foreach (is_array($links) ? $links : array() as $link) {
                $categories[(int) $link['id_product']][] = (int) $link['id_category'];
            }
        }

        $products = array();
        $cursor = $after;

        foreach ($rows as $row) {
            $idProduct = (int) $row['id_product'];
            $cursor = $idProduct;

            $products[] = array(
                'id_product' => $idProduct,
                'reference' => (string) $row['reference'],
                'active' => (bool) $row['active'],
                'brand' => (string) $row['brand'],
                'default_category' => array(
                    'id' => (int) $row['id_category_default'],
                    'name' => (string) $row['default_category'],
                ),
                'category_ids' => isset($categories[$idProduct]) ? $categories[$idProduct] : array(),
                'review_state' => $row['stato'] === null ? '' : (string) $row['stato'],
                'date_add' => (string) $row['date_add'],
                'date_upd' => (string) $row['date_upd'],
                'texts' => array(
                    'name' => (string) $row['name'],
                    'description_short' => (string) $row['description_short'],
                    'description' => (string) $row['description'],
                    'meta_description' => (string) $row['meta_description'],
                ),
            );
        }

        return array('products' => $products, 'cursor' => $cursor, 'more' => count($rows) === $limit);
    }

    /**
     * @param array $payload
     *
     * @return array
     */
    private function dictionaries(array $payload)
    {
        $idLang = $this->languageId($payload);
        $idShop = (int) $this->context->shop->id;

        $rows = Db::getInstance()->executeS(
            'SELECT c.`id_category`, c.`id_parent`, c.`active`, c.`is_root_category`, cl.`name`
            FROM `' . _DB_PREFIX_ . 'category` c
            INNER JOIN `' . _DB_PREFIX_ . 'category_lang` cl
                ON (cl.`id_category` = c.`id_category` AND cl.`id_lang` = ' . (int) $idLang . ' AND cl.`id_shop` = ' . $idShop . ')
            ORDER BY c.`level_depth`, c.`id_category`'
        );

        $byId = array();

        foreach (is_array($rows) ? $rows : array() as $row) {
            $byId[(int) $row['id_category']] = $row;
        }

        $categories = array();

        foreach ($byId as $id => $row) {
            if ((int) $row['id_parent'] === 0) {
                continue;
            }

            $path = array();
            $cursor = $id;
            $guard = 0;

            while (isset($byId[$cursor]) && $guard++ < 20) {
                if ((int) $byId[$cursor]['id_parent'] !== 0 && !(int) $byId[$cursor]['is_root_category']) {
                    array_unshift($path, (string) $byId[$cursor]['name']);
                }

                $cursor = (int) $byId[$cursor]['id_parent'];
            }

            $categories[] = array(
                'id' => $id,
                'id_parent' => (int) $row['id_parent'],
                'name' => (string) $row['name'],
                'path' => implode(' > ', $path),
                'active' => (bool) $row['active'],
            );
        }

        $features = array();

        foreach (Feature::getFeatures($idLang) as $feature) {
            $values = array();

            foreach (FeatureValue::getFeatureValuesWithLang($idLang, (int) $feature['id_feature']) as $value) {
                $values[] = array('id' => (int) $value['id_feature_value'], 'value' => (string) $value['value']);
            }

            $features[] = array('id' => (int) $feature['id_feature'], 'name' => (string) $feature['name'], 'values' => $values);
        }

        $brands = array();
        $manufacturers = Manufacturer::getManufacturers(false, $idLang, false);

        foreach (is_array($manufacturers) ? $manufacturers : array() as $manufacturer) {
            $brands[] = array('id' => (int) $manufacturer['id_manufacturer'], 'name' => (string) $manufacturer['name']);
        }

        return array('categories' => $categories, 'features' => $features, 'brands' => $brands);
    }

    /**
     * Scrive i testi e aggiunge categorie e specifiche. Prima della prima scrittura
     * salva i valori originali. La stessa chiave ripetuta non riscrive nulla.
     *
     * @param array $payload
     *
     * @return array
     */
    private function apply(array $payload)
    {
        $this->requireWrites();

        $idLang = $this->languageId($payload);
        $key = isset($payload['key']) && is_string($payload['key']) ? trim($payload['key']) : '';

        if ($key === '' || Tools::strlen($key) > 128) {
            throw new ZwhubApiException('bad_key', 400);
        }

        $texts = array();

        foreach (explode(',', self::TEXT_FIELDS) as $field) {
            if (!isset($payload['texts'][$field]) || !is_string($payload['texts'][$field])) {
                throw new ZwhubApiException('missing_text_' . $field, 400);
            }

            $texts[$field] = $payload['texts'][$field];
        }

        if (trim($texts['name']) === '') {
            throw new ZwhubApiException('empty_name', 400);
        }

        $idProduct = isset($payload['id_product']) ? (int) $payload['id_product'] : 0;
        $row = ZwhubStore::getProductRow($idProduct);

        if ($row && $row['last_key'] === $key && $row['fields_hash']
            && in_array($row['stato'], array(ZwhubStore::STATE_APPLIED, ZwhubStore::STATE_APPROVED), true)) {
            return array('fields_hash' => $row['fields_hash'], 'repeated' => true);
        }

        $product = $this->loadProduct($payload, null);
        $categoryIds = $this->validCategoryIds(isset($payload['add_categories']) ? $payload['add_categories'] : array());
        $featureValues = $this->validFeatureValues(isset($payload['feature_values']) ? $payload['feature_values'] : array());

        $original = array();

        foreach ($texts as $field => $value) {
            $current = $product->{$field};
            $original[$field] = is_array($current) && isset($current[$idLang]) ? (string) $current[$idLang] : '';

            if (!is_array($current)) {
                $current = array();
            }

            $current[$idLang] = $value;
            $product->{$field} = $current;
        }

        // Nulla viene scritto se PrestaShop non accetta anche uno solo dei valori.
        $error = $product->validateFields(false, true);

        if ($error === true) {
            $error = $product->validateFieldsLang(false, true);
        }

        if ($error !== true) {
            throw new ZwhubApiException('validation_failed: ' . Tools::substr(strip_tags((string) $error), 0, 180), 422);
        }

        if (!ZwhubStore::saveOriginalOnce($idProduct, $idLang, $original)) {
            throw new ZwhubApiException('original_not_saved', 500);
        }

        $addedCategories = $this->decodeList($row ? $row['added_categories'] : null);
        $addedFeatures = $this->decodeList($row ? $row['added_features'] : null);

        ZwhubStore::$muted = true;

        try {
            $currentCategories = array_map('intval', $product->getCategories());
            $newCategories = array_values(array_diff($categoryIds, $currentCategories));

            if (!empty($newCategories)) {
                $product->addToCategories($newCategories);
                $addedCategories = array_values(array_unique(array_merge($addedCategories, $newCategories)));
            }

            foreach ($featureValues as $pair) {
                if ($this->hasFeatureValue($idProduct, $pair['id_feature'], $pair['id_feature_value'])) {
                    continue;
                }

                $product->addFeaturesToDB($pair['id_feature'], $pair['id_feature_value']);
                $addedFeatures[] = $pair['id_feature'] . ':' . $pair['id_feature_value'];
            }

            // Salvato prima di scrivere i testi: un ripristino sa sempre cosa togliere.
            ZwhubStore::saveProductRow($idProduct, array(
                'id_lang' => (string) $idLang,
                'added_categories' => json_encode($addedCategories),
                'added_features' => json_encode(array_values(array_unique($addedFeatures))),
            ));

            if (!$product->update()) {
                throw new ZwhubApiException('update_failed', 500);
            }
        } finally {
            ZwhubStore::$muted = false;
        }

        $this->reindex($idProduct);
        $hash = $this->fieldsHash($idProduct, $idLang);

        ZwhubStore::saveProductRow($idProduct, array(
            'stato' => $row && $row['stato'] === ZwhubStore::STATE_APPROVED ? ZwhubStore::STATE_APPROVED : ZwhubStore::STATE_APPLIED,
            'last_key' => $key,
            'fields_hash' => $hash,
        ));

        return array('fields_hash' => $hash);
    }

    /**
     * Rimette i testi originali e toglie solo le categorie e le specifiche aggiunte dall'hub.
     *
     * @param array $payload
     *
     * @return array
     */
    private function restore(array $payload)
    {
        $this->requireWrites();

        $idLang = $this->languageId($payload);
        $product = $this->loadProduct($payload, null);
        $idProduct = (int) $product->id;
        $original = ZwhubStore::getOriginal($idProduct, $idLang);

        if ($original === null) {
            throw new ZwhubApiException('no_original', 409);
        }

        foreach (explode(',', self::TEXT_FIELDS) as $field) {
            if (!array_key_exists($field, $original)) {
                continue;
            }

            $current = is_array($product->{$field}) ? $product->{$field} : array();
            $current[$idLang] = (string) $original[$field];
            $product->{$field} = $current;
        }

        $row = ZwhubStore::getProductRow($idProduct);

        ZwhubStore::$muted = true;

        try {
            foreach ($this->decodeList($row ? $row['added_categories'] : null) as $idCategory) {
                if ((int) $idCategory !== (int) $product->id_category_default) {
                    $product->deleteCategory((int) $idCategory);
                }
            }

            foreach ($this->decodeList($row ? $row['added_features'] : null) as $pair) {
                $parts = explode(':', (string) $pair);

                if (count($parts) === 2) {
                    Db::getInstance()->delete(
                        'feature_product',
                        '`id_product` = ' . $idProduct . ' AND `id_feature` = ' . (int) $parts[0] . ' AND `id_feature_value` = ' . (int) $parts[1]
                    );
                }
            }

            // I testi originali sono quelli che il negozio aveva: si riscrivono senza altri controlli.
            if (!$product->update()) {
                throw new ZwhubApiException('update_failed', 500);
            }
        } finally {
            ZwhubStore::$muted = false;
        }

        $this->reindex($idProduct);

        ZwhubStore::saveProductRow($idProduct, array(
            'stato' => ZwhubStore::STATE_RESTORED,
            'last_key' => null,
            'fields_hash' => null,
            'added_categories' => null,
            'added_features' => null,
        ));

        return array('fields_hash' => $this->fieldsHash($idProduct, $idLang), 'restored' => true);
    }

    /**
     * @param array $payload
     *
     * @return array
     */
    private function state(array $payload)
    {
        $states = array('in_attesa' => ZwhubStore::STATE_WAITING, 'approvato' => ZwhubStore::STATE_APPROVED);
        $reviewState = isset($payload['review_state']) ? (string) $payload['review_state'] : '';

        if (!isset($states[$reviewState])) {
            throw new ZwhubApiException('bad_review_state', 400);
        }

        $product = $this->loadProduct($payload, null);

        if (array_key_exists('active', $payload)) {
            if (!is_bool($payload['active'])) {
                throw new ZwhubApiException('bad_active', 400);
            }

            $this->requireWrites();

            if ((bool) $product->active !== $payload['active']) {
                $product->active = $payload['active'];
                ZwhubStore::$muted = true;

                try {
                    if (!$product->update()) {
                        throw new ZwhubApiException('update_failed', 500);
                    }
                } finally {
                    ZwhubStore::$muted = false;
                }
            }
        }

        ZwhubStore::saveProductRow((int) $product->id, array('stato' => $states[$reviewState]));

        return array('active' => (bool) $product->active, 'review_state' => $reviewState);
    }

    /**
     * @return array
     */
    private function health()
    {
        Configuration::updateValue('ZWHUB_LAST_CALL', date('Y-m-d H:i:s'));

        return array(
            'module_version' => (string) $this->module->version,
            'prestashop_version' => _PS_VERSION_,
            'php_version' => PHP_VERSION,
            'enabled' => (bool) Configuration::get('ZWHUB_ENABLED'),
            'writes_enabled' => (bool) Configuration::get('ZWHUB_WRITES'),
            'queue_length' => ZwhubStore::queueLength((int) Configuration::get('ZWHUB_DELIVERED')),
            'multishop' => (bool) Shop::isFeatureActive(),
        );
    }

    private function requireWrites()
    {
        if (!Configuration::get('ZWHUB_WRITES')) {
            throw new ZwhubApiException('writes_disabled', 403);
        }
    }

    /**
     * @param array $payload
     *
     * @return int
     */
    private function languageId(array $payload)
    {
        $idLang = isset($payload['id_lang']) ? (int) $payload['id_lang'] : 0;

        if ($idLang <= 0 || !Language::getLanguage($idLang)) {
            throw new ZwhubApiException('bad_language', 400);
        }

        return $idLang;
    }

    /**
     * @param array $payload
     * @param int|null $idLang una lingua per leggere, null per caricare tutte le lingue prima di scrivere
     *
     * @return Product
     */
    private function loadProduct(array $payload, $idLang)
    {
        $idProduct = isset($payload['id_product']) ? (int) $payload['id_product'] : 0;

        if ($idProduct <= 0) {
            throw new ZwhubApiException('bad_product', 400);
        }

        $product = new Product($idProduct, false, $idLang);

        if (!Validate::isLoadedObject($product)) {
            throw new ZwhubApiException('product_not_found', 404);
        }

        return $product;
    }

    /**
     * @param mixed $ids
     *
     * @return int[]
     */
    private function validCategoryIds($ids)
    {
        if (!is_array($ids)) {
            throw new ZwhubApiException('bad_categories', 400);
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if (empty($ids)) {
            return array();
        }

        $found = Db::getInstance()->executeS(
            'SELECT `id_category` FROM `' . _DB_PREFIX_ . 'category`
            WHERE `id_parent` > 0 AND `id_category` IN (' . implode(',', $ids) . ')'
        );

        if (!is_array($found) || count($found) !== count($ids)) {
            throw new ZwhubApiException('unknown_category', 422);
        }

        return $ids;
    }

    /**
     * Accetta solo valori predefiniti che appartengono davvero alla specifica indicata.
     *
     * @param mixed $pairs
     *
     * @return array
     */
    private function validFeatureValues($pairs)
    {
        if (!is_array($pairs)) {
            throw new ZwhubApiException('bad_feature_values', 400);
        }

        $valid = array();

        foreach ($pairs as $pair) {
            $idFeature = is_array($pair) && isset($pair['id_feature']) ? (int) $pair['id_feature'] : 0;
            $idValue = is_array($pair) && isset($pair['id_feature_value']) ? (int) $pair['id_feature_value'] : 0;

            $exists = $idFeature > 0 && $idValue > 0 && Db::getInstance()->getValue(
                'SELECT `id_feature_value` FROM `' . _DB_PREFIX_ . 'feature_value`
                WHERE `id_feature_value` = ' . $idValue . ' AND `id_feature` = ' . $idFeature . ' AND (`custom` = 0 OR `custom` IS NULL)',
                false
            );

            if (!$exists) {
                throw new ZwhubApiException('unknown_feature_value', 422);
            }

            $valid[$idFeature . ':' . $idValue] = array('id_feature' => $idFeature, 'id_feature_value' => $idValue);
        }

        return array_values($valid);
    }

    /**
     * @param int $idProduct
     * @param int $idFeature
     * @param int $idValue
     *
     * @return bool
     */
    private function hasFeatureValue($idProduct, $idFeature, $idValue)
    {
        return (bool) Db::getInstance()->getValue(
            'SELECT `id_product` FROM `' . _DB_PREFIX_ . 'feature_product`
            WHERE `id_product` = ' . (int) $idProduct . ' AND `id_feature` = ' . (int) $idFeature . '
            AND `id_feature_value` = ' . (int) $idValue,
            false
        );
    }

    /**
     * Impronta dei testi come sono davvero nel database dopo la scrittura.
     *
     * @param int $idProduct
     * @param int $idLang
     *
     * @return string
     */
    private function fieldsHash($idProduct, $idLang)
    {
        $row = Db::getInstance()->getRow(
            'SELECT `name`, `description_short`, `description`, `meta_description`
            FROM `' . _DB_PREFIX_ . 'product_lang`
            WHERE `id_product` = ' . (int) $idProduct . ' AND `id_lang` = ' . (int) $idLang . '
            AND `id_shop` = ' . (int) $this->context->shop->id,
            false
        );

        if (!$row) {
            return '';
        }

        return hash('sha256', json_encode(array(
            (string) $row['name'],
            (string) $row['description_short'],
            (string) $row['description'],
            (string) $row['meta_description'],
        )));
    }

    /**
     * @param int[] $ids
     *
     * @return array righe per id_product con reference, active, stato e id_lang
     */
    private function productRows(array $ids)
    {
        if (empty($ids)) {
            return array();
        }

        $rows = Db::getInstance()->executeS(
            'SELECT p.`id_product`, p.`reference`, ps.`active`, z.`stato`, z.`id_lang`
            FROM `' . _DB_PREFIX_ . 'product` p
            INNER JOIN `' . _DB_PREFIX_ . 'product_shop` ps
                ON (ps.`id_product` = p.`id_product` AND ps.`id_shop` = ' . (int) $this->context->shop->id . ')
            LEFT JOIN `' . _DB_PREFIX_ . 'zwhub_prodotto` z ON (z.`id_product` = p.`id_product`)
            WHERE p.`id_product` IN (' . implode(',', array_map('intval', $ids)) . ')',
            true,
            false
        );

        $byId = array();

        foreach (is_array($rows) ? $rows : array() as $row) {
            $byId[(int) $row['id_product']] = $row;
        }

        return $byId;
    }

    /**
     * @param string|null $json
     *
     * @return array
     */
    private function decodeList($json)
    {
        $list = $json ? json_decode($json, true) : null;

        return is_array($list) ? array_values($list) : array();
    }

    /**
     * @param int $idProduct
     */
    private function reindex($idProduct)
    {
        if (Configuration::get('PS_SEARCH_INDEXATION')) {
            Search::indexation(false, (int) $idProduct);
        }
    }
}
