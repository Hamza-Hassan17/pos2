<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

define('BASEPATH', dirname(__DIR__, 3) . '/');
require BASEPATH . 'app/config/database.php';

$cfg    = $db['default'];
$prefix = $cfg['dbprefix'] ?? 'tec_';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$m = new mysqli($cfg['hostname'], $cfg['username'], $cfg['password'], $cfg['database']);
$m->set_charset($cfg['char_set'] ?? 'utf8');

// 1. Add paid_by column on sales if missing and backfill from payments
$cols = $m->query("SHOW COLUMNS FROM `{$prefix}sales` LIKE 'paid_by'");
if ($cols->num_rows === 0) {
    $m->query("ALTER TABLE `{$prefix}sales` ADD COLUMN `paid_by` varchar(50) DEFAULT NULL AFTER `status`");
}
$m->query("UPDATE `{$prefix}sales` s
    LEFT JOIN (SELECT sale_id, GROUP_CONCAT(DISTINCT paid_by SEPARATOR ', ') pm FROM `{$prefix}payments` GROUP BY sale_id) p ON p.sale_id = s.id
    SET s.paid_by = p.pm
    WHERE (s.paid_by IS NULL OR s.paid_by = '') AND p.pm IS NOT NULL");

// 2. Update store receipt name (FLW) and receipt footer
$storeName = 'FLW';
$footer    = "Terms And Condition\n-No Exchange No Refund";
$stmt      = $m->prepare("UPDATE `{$prefix}stores` SET name = ?, receipt_footer = ? WHERE id = 1");
$stmt->bind_param('ss', $storeName, $footer);
$stmt->execute();

// 3. Update site_name and currency_prefix (EUR)
$m->query("UPDATE `{$prefix}settings` SET site_name = 'Franko Shop', currency_prefix = 'EUR' WHERE setting_id = 1");

$store    = $m->query("SELECT name, receipt_footer FROM `{$prefix}stores` WHERE id = 1")->fetch_assoc();
$settings = $m->query("SELECT site_name, currency_prefix FROM `{$prefix}settings` WHERE setting_id = 1")->fetch_assoc();

echo "Done! Server database updated:\n";
echo "  site_name       : " . $settings['site_name'] . "\n";
echo "  currency_prefix : " . $settings['currency_prefix'] . "\n";
echo "  store name      : " . $store['name'] . "\n";
echo "  receipt_footer  : " . str_replace("\n", " | ", $store['receipt_footer']) . "\n";
echo "  sales.paid_by   : ready\n";
