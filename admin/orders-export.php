<?php
declare(strict_types=1);
require __DIR__ . '/_inc/init.php';
require __DIR__ . '/_inc/orders_filter.php';

[$whereSql, $params] = orders_filter_from_request();
$st = db()->prepare("SELECT o.*, (SELECT GROUP_CONCAT(CONCAT(oi.product_name, IF(oi.variant_name IS NULL, '', CONCAT(' (', oi.variant_name, ')')), ' x', oi.quantity) SEPARATOR '; ')
    FROM order_items oi WHERE oi.order_id = o.id) AS items FROM orders o $whereSql ORDER BY o.id DESC");
$st->execute($params);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="orders-' . date('Y-m-d-His') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows ৳ and Bangla correctly
$csvSafe = function ($v) {
    $v = (string)$v;
    return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v; // prevent spreadsheet formula injection
};
fputcsv($out, ['Order No', 'Date', 'Status', 'Customer', 'Phone', 'District', 'Area', 'Address', 'Instructions', 'Items', 'Subtotal', 'Delivery', 'Discount', 'Total', 'Payment Method', 'Payment Status', 'TrxID']);
while ($o = $st->fetch()) {
    fputcsv($out, array_map($csvSafe, [
        $o['order_number'], $o['created_at'], $o['status'], $o['customer_name'], $o['customer_phone'], $o['district'], $o['area'],
        $o['address'], $o['delivery_instructions'], $o['items'], $o['subtotal'], $o['delivery_fee'], $o['discount'], $o['total'],
        $o['payment_method'], PAYMENT_STATUSES[$o['payment_status']] ?? $o['payment_status'], $o['payment_trx_id'],
    ]));
}
fclose($out);
