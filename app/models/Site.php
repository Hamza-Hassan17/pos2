<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Site extends CI_Model
{
    private $customerPricesTableReady = false;
    private $salesPaidByColumnReady = false;
    private $customerDisplayColumnsReady = false;
    private $receiptFooterColumnsReady = false;

    public function __construct()
    {
        parent::__construct();
    }

    public function ensureCustomerDisplayColumns()
    {
        if ($this->customerDisplayColumnsReady) {
            return true;
        }
        $table = $this->db->dbprefix('settings');
        $columns = [
            'customer_display_lang'       => "VARCHAR(10) DEFAULT 'de'",
            'customer_display_title'      => "VARCHAR(150) DEFAULT 'FLW'",
            'customer_display_heading_de' => "VARCHAR(255) DEFAULT NULL",
            'customer_display_message_de' => "TEXT DEFAULT NULL",
            'customer_display_heading_en' => "VARCHAR(255) DEFAULT NULL",
            'customer_display_message_en' => "TEXT DEFAULT NULL",
        ];
        foreach ($columns as $col => $definition) {
            if (!$this->db->field_exists($col, 'settings')) {
                $this->db->query("ALTER TABLE `{$table}` ADD COLUMN `{$col}` {$definition}");
            }
        }
        $this->customerDisplayColumnsReady = true;
        return true;
    }

    public function getCustomerDisplaySettings()
    {
        $this->ensureCustomerDisplayColumns();
        $row = $this->db->get_where('settings', ['setting_id' => 1], 1)->row();
        $defaultHeadingDe = 'Vielen Dank für Ihren Besuch!';
        $defaultMessageDe = "Bitte besuchen Sie uns bald wieder.\nWenn Sie mit unserem Service zufrieden sind, empfehlen Sie uns gerne weiter. Ansonsten lassen Sie es uns bitte wissen, damit wir uns verbessern können.";
        $defaultHeadingEn = 'Thank you for your visit!';
        $defaultMessageEn = "Please come again.\nIf you are happy with our services, please tell your friends, otherwise let us know so that we can improve.";

        $lang = ($row && !empty($row->customer_display_lang) && in_array($row->customer_display_lang, ['de', 'en'], true))
            ? $row->customer_display_lang
            : 'de';

        return (object) [
            'lang'       => $lang,
            'title'      => ($row && isset($row->customer_display_title) && trim((string) $row->customer_display_title) !== '') ? $row->customer_display_title : 'FLW',
            'heading_de' => ($row && isset($row->customer_display_heading_de) && trim((string) $row->customer_display_heading_de) !== '') ? $row->customer_display_heading_de : $defaultHeadingDe,
            'message_de' => ($row && isset($row->customer_display_message_de) && trim((string) $row->customer_display_message_de) !== '') ? $row->customer_display_message_de : $defaultMessageDe,
            'heading_en' => ($row && isset($row->customer_display_heading_en) && trim((string) $row->customer_display_heading_en) !== '') ? $row->customer_display_heading_en : $defaultHeadingEn,
            'message_en' => ($row && isset($row->customer_display_message_en) && trim((string) $row->customer_display_message_en) !== '') ? $row->customer_display_message_en : $defaultMessageEn,
        ];
    }

    public function ensureReceiptFooterColumns()
    {
        if ($this->receiptFooterColumnsReady) {
            return true;
        }
        $table   = $this->db->dbprefix('settings');
        $columns = [
            'receipt_footer_en'           => 'TEXT DEFAULT NULL',
            'receipt_footer_de'           => 'TEXT DEFAULT NULL',
            'receipt_footer_translations' => 'TEXT DEFAULT NULL',
        ];
        foreach ($columns as $col => $definition) {
            if (!$this->db->field_exists($col, 'settings')) {
                $this->db->query("ALTER TABLE `{$table}` ADD COLUMN `{$col}` {$definition}");
            }
        }
        $this->receiptFooterColumnsReady = true;
        return true;
    }

    public function getReceiptFooterSettings($store = null)
    {
        $this->ensureReceiptFooterColumns();
        $row       = $this->db->get_where('settings', ['setting_id' => 1], 1)->row();
        $defaultEn = ($store && isset($store->receipt_footer) && trim((string) $store->receipt_footer) !== '')
            ? (string) $store->receipt_footer
            : "Terms And Condition\n-No Exchange No Refund";

        $en = ($row && $row->receipt_footer_en !== null) ? (string) $row->receipt_footer_en : $defaultEn;

        return (object) [
            'en' => $en,
        ];
    }

    public function getLocalizedReceiptFooter($language = null, $store = null)
    {
        $footers    = $this->getReceiptFooterSettings($store);
        $sourceText = trim((string) $footers->en);
        if ($sourceText === '') {
            return '';
        }

        $langKey = strtolower(trim((string) $language));
        $langMap = [
            'english'              => 'en',
            'german'               => 'de',
            'arabic'               => 'ar',
            'french'               => 'fr',
            'indonesian'           => 'id',
            'portuguese-brazilian' => 'pt',
            'spanish'              => 'es',
        ];
        $targetIso = isset($langMap[$langKey]) ? $langMap[$langKey] : 'en';
        if ($targetIso === 'en') {
            return $sourceText;
        }

        $hash  = md5($sourceText);
        $row   = $this->db->get_where('settings', ['setting_id' => 1], 1)->row();
        $cache = [];
        if ($row && !empty($row->receipt_footer_translations)) {
            $decoded = json_decode((string) $row->receipt_footer_translations, true);
            if (is_array($decoded) && isset($decoded['hash']) && $decoded['hash'] === $hash) {
                $cache = $decoded;
                if (!empty($cache[$targetIso])) {
                    return (string) $cache[$targetIso];
                }
            }
        }

        $translated = $this->_translateTextAuto($sourceText, 'en', $targetIso);
        if ($translated !== null && trim($translated) !== '') {
            $translated = trim($translated);
            $cache['hash']      = $hash;
            $cache[$targetIso]  = $translated;
            $this->db->update('settings', ['receipt_footer_translations' => json_encode($cache)], ['setting_id' => 1]);
            return $translated;
        }

        if ($targetIso === 'de' && strcasecmp(str_replace("\r\n", "\n", $sourceText), "Terms And Condition\n-No Exchange No Refund") === 0) {
            return "Allgemeine Geschäftsbedingungen\n-Kein Umtausch, keine Rückerstattung";
        }

        return $sourceText;
    }

    private function _httpGetSimple($url)
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
            $resp = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return ($code === 200 && is_string($resp) && $resp !== '') ? $resp : null;
        }
        $ctx = stream_context_create([
            'http' => [
                'method'  => 'GET',
                'timeout' => 5,
                'header'  => "User-Agent: Mozilla/5.0\r\n",
            ],
            'ssl' => [
                'verify_peer'      => false,
                'verify_peer_name' => false,
            ],
        ]);
        $resp = @file_get_contents($url, false, $ctx);
        return (is_string($resp) && $resp !== '') ? $resp : null;
    }

    private function _translateTextAuto($text, $sourceIso, $targetIso)
    {
        $url  = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl=' . rawurlencode($sourceIso) . '&tl=' . rawurlencode($targetIso) . '&dt=t&q=' . rawurlencode($text);
        $resp = $this->_httpGetSimple($url);
        if ($resp !== null) {
            $json = json_decode($resp, true);
            if (is_array($json) && isset($json[0]) && is_array($json[0])) {
                $out = '';
                foreach ($json[0] as $seg) {
                    if (is_array($seg) && isset($seg[0]) && is_string($seg[0])) {
                        $out .= $seg[0];
                    }
                }
                if (trim($out) !== '') {
                    return $out;
                }
            }
        }

        $mmUrl  = 'https://api.mymemory.translated.net/get?q=' . rawurlencode($text) . '&langpair=' . rawurlencode($sourceIso . '|' . $targetIso);
        $mmResp = $this->_httpGetSimple($mmUrl);
        if ($mmResp !== null) {
            $mmJson = json_decode($mmResp, true);
            if (is_array($mmJson) && isset($mmJson['responseData']['translatedText']) && is_string($mmJson['responseData']['translatedText'])) {
                return html_entity_decode($mmJson['responseData']['translatedText'], ENT_QUOTES, 'UTF-8');
            }
        }

        return null;
    }

    public function ensureSalesPaidByColumn()
    {
        if ($this->salesPaidByColumnReady) {
            return true;
        }
        if (!$this->db->field_exists('paid_by', 'sales')) {
            $table = $this->db->dbprefix('sales');
            $this->db->query("ALTER TABLE `{$table}` ADD COLUMN `paid_by` varchar(50) DEFAULT NULL AFTER `status`");
        }
        $this->salesPaidByColumnReady = true;
        return true;
    }

    public function ensureCustomerPricesTable()
    {
        if ($this->customerPricesTableReady) {
            return true;
        }
        if (!$this->db->table_exists('product_customer_prices')) {
            $table = $this->db->dbprefix('product_customer_prices');
            $this->db->query("CREATE TABLE IF NOT EXISTS `{$table}` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `product_id` int(11) NOT NULL,
                `customer_id` int(11) NOT NULL,
                `price` decimal(25,4) NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `product_customer` (`product_id`, `customer_id`),
                KEY `product_id` (`product_id`),
                KEY `customer_id` (`customer_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci");
        }
        $this->customerPricesTableReady = true;
        return true;
    }

    public function getProductCustomerPrices($product_id)
    {
        $product_id = (int) $product_id;
        if ($product_id <= 0) {
            return [];
        }
        $this->ensureCustomerPricesTable();
        $q = $this->db->get_where('product_customer_prices', ['product_id' => $product_id]);
        $prices = [];
        if ($q && $q->num_rows() > 0) {
            foreach ($q->result() as $row) {
                $prices[(string) $row->customer_id] = (float) $row->price;
            }
        }
        return $prices;
    }

    public function getProductsCustomerPrices($product_ids = [])
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $product_ids))));
        if (empty($ids)) {
            return [];
        }
        $this->ensureCustomerPricesTable();
        $this->db->where_in('product_id', $ids);
        $q = $this->db->get('product_customer_prices');
        $map = [];
        if ($q && $q->num_rows() > 0) {
            foreach ($q->result() as $row) {
                $map[(int) $row->product_id][(string) $row->customer_id] = (float) $row->price;
            }
        }
        return $map;
    }

    public function resolveProductPrice($product, $customer_id = null, $customer_prices = null)
    {
        $base_price = (isset($product->store_price) && (float) $product->store_price > 0)
            ? (float) $product->store_price
            : (float) $product->price;
        if ($customer_id) {
            if ($customer_prices === null) {
                $customer_prices = $this->getProductCustomerPrices($product->id);
            }
            $key = (string) (int) $customer_id;
            if (array_key_exists($key, $customer_prices)) {
                return (float) $customer_prices[$key];
            }
        }
        return $base_price;
    }

    public function getAllCategories()
    {
        $this->db->order_by('code');
        $q = $this->db->get('categories');
        if ($q->num_rows() > 0) {
            foreach (($q->result()) as $row) {
                $data[] = $row;
            }
            return $data;
        }
        return false;
    }

    public function getAllCustomers()
    {
        $q = $this->db->get('customers');
        if ($q->num_rows() > 0) {
            foreach (($q->result()) as $row) {
                $data[] = $row;
            }
            return $data;
        }
        return false;
    }

    public function getAllPrinters()
    {
        $this->db->order_by('title');
        $q = $this->db->get('printers');
        if ($q->num_rows() > 0) {
            foreach (($q->result()) as $row) {
                $data[] = $row;
            }
            return $data;
        }
        return false;
    }

    public function getAllStores()
    {
        $q = $this->db->get('stores');
        if ($q->num_rows() > 0) {
            foreach (($q->result()) as $row) {
                $data[] = $row;
            }
            return $data;
        }
        return false;
    }

    public function getAllSuppliers()
    {
        $q = $this->db->get('suppliers');
        if ($q->num_rows() > 0) {
            foreach (($q->result()) as $row) {
                $data[] = $row;
            }
            return $data;
        }
        return false;
    }

    public function getAllUsers()
    {
        $this->db->select("{$this->db->dbprefix('users')}.id as id, first_name, last_name, {$this->db->dbprefix('users')}.email, company, {$this->db->dbprefix('groups')}.name as group, active, {$this->db->dbprefix('stores')}.name as store")
            ->join('groups', 'users.group_id=groups.id', 'left')
            ->join('stores', 'users.store_id=stores.id', 'left')
            ->group_by('users.id');
        $q = $this->db->get('users');
        if ($q->num_rows() > 0) {
            foreach (($q->result()) as $row) {
                $data[] = $row;
            }
            return $data;
        }
        return false;
    }

    public function getCategoryByCode($code)
    {
        $q = $this->db->get_where('categories', ['code' => $code], 1);
        if ($q->num_rows() > 0) {
            return $q->row();
        }
        return false;
    }

    public function getCategoryByID($id)
    {
        $q = $this->db->get_where('categories', ['id' => $id], 1);
        if ($q->num_rows() > 0) {
            return $q->row();
        }
        return false;
    }

    public function getCustomerByID($id)
    {
        $q = $this->db->get_where('customers', ['id' => $id], 1);
        if ($q->num_rows() > 0) {
            return $q->row();
        }
        return false;
    }

    public function getGiftCard($no)
    {
        $q = $this->db->get_where('gift_cards', ['card_no' => $no], 1);
        if ($q->num_rows() > 0) {
            return $q->row();
        }
        return false;
    }

    public function getGiftCardByID($id)
    {
        $q = $this->db->get_where('gift_cards', ['id' => $id], 1);
        if ($q->num_rows() > 0) {
            return $q->row();
        }
        return false;
    }

    public function getPrinterByID($id)
    {
        $q = $this->db->get_where('printers', ['id' => $id], 1);
        if ($q->num_rows() > 0) {
            return $q->row();
        }
        return false;
    }

    public function getProductByID($id, $store_id = null)
    {
        if (!$store_id) {
            $store_id = $this->session->userdata('store_id');
        }
        $jpsq = "( SELECT product_id, quantity, price from {$this->db->dbprefix('product_store_qty')} WHERE store_id = " . ($store_id ? $store_id : "''") . ' ) AS PSQ';
        $this->db->select("{$this->db->dbprefix('products')}.*, COALESCE(PSQ.quantity, 0) as quantity, COALESCE(PSQ.price, {$this->db->dbprefix('products')}.price) as store_price", false)
        ->join($jpsq, 'PSQ.product_id=products.id', 'left');
        $q = $this->db->get_where('products', ['products.id' => $id], 1);
        if ($q->num_rows() > 0) {
            return $q->row();
        }
        return false;
    }

    public function getQtyAlerts()
    {
        if (!$this->session->userdata('store_id')) {
            return 0;
        }
        $this->db->join("( SELECT (CASE WHEN quantity IS NULL THEN 0 ELSE quantity END) as quantity, product_id from {$this->db->dbprefix('product_store_qty')} WHERE store_id = {$this->session->userdata('store_id')} ) psq", 'products.id=psq.product_id', 'left')
        ->where("psq.quantity < {$this->db->dbprefix('products')}.alert_quantity", null, false)
        ->where('products.alert_quantity >', 0);
        return $this->db->count_all_results('products');
    }

    public function getSettings()
    {
        $q = $this->db->get('settings');
        if ($q->num_rows() > 0) {
            return $q->row();
        }
        return false;
    }

    public function getStoreByID($id = null)
    {
        if (!$id) {
            return false;
        }
        $q = $this->db->get_where('stores', ['id' => $id], 1);
        if ($q->num_rows() > 0) {
            return $q->row();
        }
        return false;
    }

    public function getUpcomingEvents()
    {
        $dt = date('Y-m-d');
        $this->db->where('date >=', $dt)->order_by('date')->limit(5);
        if ($this->Settings->restrict_calendar) {
            $q = $this->db->get_where('calendar', ['user_id' => $this->session->userdata('iser_id')]);
        } else {
            $q = $this->db->get('calendar');
        }
        if ($q->num_rows() > 0) {
            foreach (($q->result()) as $row) {
                $data[] = $row;
            }
            return $data;
        }
        return false;
    }

    public function getUser($id = null)
    {
        if (!$id) {
            $id = $this->session->userdata('user_id');
        }
        $q = $this->db->get_where('users', ['id' => $id], 1);
        if ($q->num_rows() > 0) {
            return $q->row();
        }
        return false;
    }

    public function getUserGroup($user_id = null)
    {
        if ($group_id = $this->getUserGroupID($user_id)) {
            $q = $this->db->get_where('groups', ['id' => $group_id], 1);
            if ($q->num_rows() > 0) {
                return $q->row();
            }
        }
        return false;
    }

    public function getUserGroupID($user_id = null)
    {
        if ($user = $this->getUser($user_id)) {
            return $user->group_id;
        }
        return false;
    }

    public function getUsers()
    {
        $q = $this->db->get('users');
        if ($q->num_rows() > 0) {
            foreach (($q->result()) as $row) {
                $data[] = $row;
            }
            return $data;
        }
        return false;
    }

    public function getUserSuspenedSales()
    {
        $user_id = $this->session->userdata('user_id');
        $this->db->select('id, date, customer_name, hold_ref')
        ->order_by('id desc');
        //->limit(10);
        $this->db->where('store_id', $this->session->userdata('store_id'));
        $q = $this->db->get_where('suspended_sales', ['created_by' => $user_id]);
        if ($q->num_rows() > 0) {
            foreach (($q->result()) as $row) {
                $data[] = $row;
            }
            return $data;
        }
        return false;
    }

    public function registerData($user_id)
    {
        if (!$user_id) {
            $user_id = $this->session->userdata('user_id');
        }
        $q = $this->db->get_where('registers', ['user_id' => $user_id, 'status' => 'open'], 1);
        if ($q->num_rows() > 0) {
            return $q->row();
        }
        return false;
    }
}
