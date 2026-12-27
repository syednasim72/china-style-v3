<?php
/**
 * CHINA STYLE — storefront router. Clean URLs are sent here by .htaccess.
 */
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

$path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$base = base_path();
if ($base !== '' && strpos($path, $base) === 0) {
    $path = substr($path, strlen($base));
}
$path = trim(rawurldecode($path), '/');
if ($path === 'index.php') {
    $path = '';
}
$seg = $path === '' ? [] : explode('/', $path);

function not_found(): void
{
    http_response_code(404);
    view('404');
    exit;
}

switch ($seg[0] ?? '') {
    case '':
        view('home');
        break;

    case 'shop':
        view('shop', ['mode' => 'all']);
        break;

    case 'category':
        $cat = isset($seg[1]) ? category_by_slug($seg[1]) : null;
        if (!$cat || count($seg) > 2) {
            not_found();
        }
        view('shop', ['mode' => 'category', 'category' => $cat]);
        break;

    case 'new-arrivals':
        view('shop', ['mode' => 'new']);
        break;

    case 'offers':
    case 'hot-deals':
        $dealCat = null;
        if (!empty($_GET['cat']) && is_string($_GET['cat'])) {
            $dealCat = category_by_slug($_GET['cat']);
        }
        view('shop', ['mode' => 'offers', 'category' => $dealCat]);
        break;

    case 'best-sellers':
        view('shop', ['mode' => 'best']);
        break;

    case 'product':
        $isAdmin = current_admin() !== null;
        $product = isset($seg[1]) ? product_by_slug($seg[1], $isAdmin) : null;
        if (!$product || count($seg) > 2) {
            not_found();
        }
        view('product', ['product' => $product, 'isPreview' => !(int)$product['is_published']]);
        break;

    case 'checkout':
        view('checkout');
        break;

    case 'order':
        $order = null;
        if (isset($seg[1])) {
            $order = db_one('SELECT * FROM orders WHERE order_number = ?', [strtoupper($seg[1])]);
            $token = (string)($_GET['t'] ?? '');
            if ($order && !hash_equals($order['access_token'], $token)) {
                $order = null;
            }
        }
        if (!$order) {
            not_found();
        }
        view('confirmation', ['order' => $order]);
        break;

    case 'track':
        view('track');
        break;

    case 'page':
        $pages = ['shipping' => 'Shipping & Delivery Policy', 'returns' => 'Return & Exchange Policy', 'privacy' => 'Privacy Policy', 'terms' => 'Terms & Conditions'];
        $slug = $seg[1] ?? '';
        if (!isset($pages[$slug])) {
            not_found();
        }
        view('page', ['title' => $pages[$slug], 'body' => setting('policy_' . $slug), 'slug' => $slug]);
        break;

    case 'sitemap.xml':
        view('sitemap');
        break;

    case 'robots.txt':
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\nDisallow: " . url('admin/') . "\nDisallow: " . url('install/') . "\nDisallow: " . url('checkout') . "\nDisallow: " . url('order/') . "\nDisallow: " . url('api/') . "\n\nSitemap: " . abs_url('sitemap.xml') . "\n";
        break;

    default:
        not_found();
}
