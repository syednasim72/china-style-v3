<?php
/** GET ?q= → top 6 matching published products for the live search box. */
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

$q = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 80);
if (mb_strlen($q) < 2) {
    json_out(['ok' => true, 'results' => []]);
}
$res = products_query(['q' => $q, 'per_page' => 6]);
json_out(['ok' => true, 'total' => $res['total'], 'results' => array_map(fn($p) => [
    'name' => $p['name'],
    'category' => $p['category_name'],
    'price' => product_price($p),
    'url' => product_url($p),
    'image' => img_url($p['main_image'], 'sm'),
], $res['items'])]);
