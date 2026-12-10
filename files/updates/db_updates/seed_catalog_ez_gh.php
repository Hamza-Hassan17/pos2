<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

if (!in_array('--confirm', $argv, true)) {
    fwrite(STDERR, "Refusing to reset products and invoices without --confirm.\n");
    fwrite(STDERR, "Usage: php files/updates/db_updates/seed_catalog_ez_gh.php --confirm\n");
    exit(1);
}

define('BASEPATH', dirname(__DIR__, 3) . '/');
require BASEPATH . 'app/config/database.php';

$cfg    = $db['default'];
$prefix = $cfg['dbprefix'] ?? 'tec_';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$m = new mysqli($cfg['hostname'], $cfg['username'], $cfg['password'], $cfg['database']);
$m->set_charset($cfg['char_set'] ?? 'utf8');

$catalog = [
    ['code' => 'TASCHE1', 'name' => 'Tasche 1', 'cat_code' => 'Tasche', 'cat_name' => 'Tasche', 'ez' => 10.00, 'gh' => 4.90],
    ['code' => 'TASCHE2', 'name' => 'Tasche 2', 'cat_code' => 'Tasche', 'cat_name' => 'Tasche', 'ez' => 15.00, 'gh' => 7.50],
    ['code' => 'TASCHE3', 'name' => 'Tasche 3', 'cat_code' => 'Tasche', 'cat_name' => 'Tasche', 'ez' => 15.00, 'gh' => 6.90],
    ['code' => 'TASCHE4', 'name' => 'Tasche 4', 'cat_code' => 'Tasche', 'cat_name' => 'Tasche', 'ez' => 17.00, 'gh' => 7.90],
    ['code' => 'TASCHE5', 'name' => 'Tasche 5', 'cat_code' => 'Tasche', 'cat_name' => 'Tasche', 'ez' => 17.00, 'gh' => 8.50],
    ['code' => 'GURTEL1', 'name' => 'Gurtel 1', 'cat_code' => 'GURTEL', 'cat_name' => 'Gurtel', 'ez' => 10.00, 'gh' => 4.95],
    ['code' => 'GURTEL2', 'name' => 'Gurtel 2', 'cat_code' => 'GURTEL', 'cat_name' => 'Gurtel', 'ez' => 10.00, 'gh' => 5.50],
    ['code' => 'GURTEL3', 'name' => 'Gurtel 3', 'cat_code' => 'GURTEL', 'cat_name' => 'Gurtel', 'ez' => 10.00, 'gh' => 3.95],
    ['code' => 'PM1',     'name' => 'PM 1',     'cat_code' => 'PM',     'cat_name' => 'PM',     'ez' => 10.00, 'gh' => 4.00],
    ['code' => 'PM2',     'name' => 'PM 2',     'cat_code' => 'PM',     'cat_name' => 'PM',     'ez' => 10.00, 'gh' => 3.00],
    ['code' => 'LPM1',    'name' => 'LPM 1',    'cat_code' => 'LPM',    'cat_name' => 'LPM',    'ez' => 10.00, 'gh' => 4.95],
    ['code' => 'LPM2',    'name' => 'LPM 2',    'cat_code' => 'LPM',    'cat_name' => 'LPM',    'ez' => 10.00, 'gh' => 4.50],
    ['code' => 'LPM3',    'name' => 'LPM 3',    'cat_code' => 'LPM',    'cat_name' => 'LPM',    'ez' => 13.00, 'gh' => 6.50],
    ['code' => 'LPM4',    'name' => 'LPM 4',    'cat_code' => 'LPM',    'cat_name' => 'LPM',    'ez' => 15.00, 'gh' => 6.90],
];

$m->query("CREATE TABLE IF NOT EXISTS `{$prefix}product_customer_prices` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `product_id` int(11) NOT NULL,
    `customer_id` int(11) NOT NULL,
    `price` decimal(25,4) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `product_customer` (`product_id`, `customer_id`),
    KEY `product_id` (`product_id`),
    KEY `customer_id` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci");

$m->query("DELETE FROM `{$prefix}payments` WHERE sale_id IS NOT NULL");
foreach (['sale_items', 'sales', 'suspended_items', 'suspended_sales', 'combo_items', 'product_store_qty', 'product_customer_prices', 'products'] as $t) {
    $m->query("TRUNCATE TABLE `{$prefix}{$t}`");
}

$existing = [];
$res = $m->query("SELECT id, name FROM `{$prefix}customers`");
while ($row = $res->fetch_assoc()) {
    $existing[strtoupper(trim($row['name']))] = (int) $row['id'];
}
foreach (['GH', 'EZ'] as $cname) {
    if (!isset($existing[$cname])) {
        $stmt = $m->prepare("INSERT INTO `{$prefix}customers` (name, cf1, cf2, phone, email, store_id) VALUES (?, '', '', '', '', 1)");
        $stmt->bind_param('s', $cname);
        $stmt->execute();
        $existing[$cname] = (int) $m->insert_id;
    }
}
$ghId = $existing['GH'];
$ezId = $existing['EZ'];

$catMap = [];
$res = $m->query("SELECT id, code FROM `{$prefix}categories`");
while ($row = $res->fetch_assoc()) {
    $catMap[strtolower($row['code'])] = (int) $row['id'];
}
foreach (['Tasche' => 'Tasche', 'GURTEL' => 'Gurtel', 'PM' => 'PM', 'LPM' => 'LPM'] as $code => $name) {
    $k = strtolower($code);
    if (!isset($catMap[$k])) {
        $stmt = $m->prepare("INSERT INTO `{$prefix}categories` (code, name, image) VALUES (?, ?, 'no_image.png')");
        $stmt->bind_param('ss', $code, $name);
        $stmt->execute();
        $catMap[$k] = (int) $m->insert_id;
    }
}

$m->query("UPDATE `{$prefix}settings` SET default_category = 0 WHERE setting_id = 1");

$stores = [];
$res = $m->query("SELECT id FROM `{$prefix}stores`");
while ($row = $res->fetch_assoc()) {
    $stores[] = (int) $row['id'];
}
if (empty($stores)) {
    $stores = [1];
}

$insProd = $m->prepare("INSERT INTO `{$prefix}products` (code, name, category_id, price, image, tax, cost, tax_method, quantity, barcode_symbology, type, details, alert_quantity) VALUES (?, ?, ?, ?, 'no_image.png', '0', 0, 0, 100, 'code128', 'standard', '', 0)");
$insQty  = $m->prepare("INSERT INTO `{$prefix}product_store_qty` (product_id, store_id, quantity, price) VALUES (?, ?, 100, ?)");
$insCp   = $m->prepare("INSERT INTO `{$prefix}product_customer_prices` (product_id, customer_id, price) VALUES (?, ?, ?)");

foreach ($catalog as $item) {
    $catId = $catMap[strtolower($item['cat_code'])];
    $insProd->bind_param('ssid', $item['code'], $item['name'], $catId, $item['ez']);
    $insProd->execute();
    $pid = (int) $m->insert_id;

    foreach ($stores as $sid) {
        $insQty->bind_param('iid', $pid, $sid, $item['ez']);
        $insQty->execute();
    }

    $insCp->bind_param('iid', $pid, $ezId, $item['ez']);
    $insCp->execute();
    $insCp->bind_param('iid', $pid, $ghId, $item['gh']);
    $insCp->execute();
}

echo "Done! Reset invoices/products and seeded " . count($catalog) . " products for EZ (id={$ezId}) and GH (id={$ghId}).\n";
