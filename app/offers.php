<?php
/**
 * Hot Deals: offer products, the minimum-order rule, editable messages and top-bar links.
 *
 * Rule: when the bag contains at least one offer product, the product total (not delivery) must reach
 * the minimum set in Admin → Settings → Offer rules. Regular products count toward it.
 * A minimum of 0 or empty switches the rule off.
 */
declare(strict_types=1);

function offer_rule(): array
{
    $S = settings_all();
    $min = max(0, (int)preg_replace('/[^0-9]/', '', (string)$S['offer_min_amount']));
    $on = ($S['offer_rule_enabled'] ?? '1') === '1' && $min > 0;
    return [
        'active' => $on,
        'min' => $on ? $min : 0,
        'max_per_item' => max(0, (int)$S['offer_max_per_item']),
    ];
}

/** English digits → Bangla digits. */
function bn_digits(string $s): string
{
    return strtr($s, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
}

function has_bangla(string $s): bool
{
    return (bool)preg_match('/[\x{0980}-\x{09FF}]/u', $s);
}

/**
 * Fill {min} / {need} in an admin-written message. Amounts are written in Bangla digits when the
 * message itself is in Bangla.
 */
function offer_text(string $key, array $vars = []): string
{
    $tpl = trim((string)setting($key));
    if ($tpl === '') {
        $tpl = (string)(setting_defaults()[$key] ?? '');
    }
    $bn = has_bangla($tpl);
    $rep = [];
    foreach ($vars as $k => $amount) {
        $m = money((int)$amount);
        $rep['{' . $k . '}'] = $bn ? bn_digits($m) : $m;
    }
    return strtr($tpl, $rep);
}

/** Offer status for a priced cart (lines from cart_quote). */
function offer_status(array $lines, int $subtotal): array
{
    $rule = offer_rule();
    $hasOffer = false;
    foreach ($lines as $l) {
        if (!empty($l['is_offer']) && (int)$l['qty'] > 0) {
            $hasOffer = true;
            break;
        }
    }
    $applies = $rule['active'] && $hasOffer;
    $need = $applies ? max(0, $rule['min'] - $subtotal) : 0;
    return [
        'applies' => $applies,
        'min' => $rule['min'],
        'need' => $need,
        'met' => !$applies || $need === 0,
        'percent' => $applies ? min(100, (int)floor($subtotal * 100 / max(1, $rule['min']))) : 100,
        'max_per_item' => $rule['max_per_item'],
        'msg_need' => $applies && $need > 0 ? offer_text('offer_cart_need', ['need' => $need, 'min' => $rule['min']]) : '',
        'msg_button' => $applies && $need > 0 ? offer_text('offer_cart_button', ['need' => $need, 'min' => $rule['min']]) : '',
        'msg_unlocked' => $applies && $need === 0 ? offer_text('offer_unlocked', ['min' => $rule['min']]) : '',
        'progress_from' => $applies ? offer_amount($subtotal) : '',
        'progress_to' => $applies ? offer_amount($rule['min']) : '',
    ];
}

/** Amount written in the same digits as the cart message (Bangla digits for a Bangla message). */
function offer_amount(int $amount): string
{
    return has_bangla(offer_text('offer_cart_need')) ? bn_digits(money($amount)) : money($amount);
}

/** Regular (non-offer) in-stock products to suggest in the bag when the minimum isn't met. */
/** Products that reach the minimum in one tap come first (cheapest of those), then the closest ones. */
function offer_suggestions(array $excludeIds, int $limit = 4, int $need = 0): array
{
    $ex = array_map('intval', $excludeIds ?: [0]);
    $in = implode(',', array_fill(0, count($ex), '?'));
    $rows = db_all("SELECT p.* FROM products p JOIN categories c ON c.id = p.category_id
        WHERE p.is_published = 1 AND c.is_active = 1 AND p.is_offer = 0 AND p.stock_status = 'in_stock' AND p.stock > 0 AND p.id NOT IN ($in)
        AND NOT EXISTS (SELECT 1 FROM product_variants v WHERE v.product_id = p.id AND v.is_active = 1)
        ORDER BY (" . PRICE_SQL . " >= ?) DESC, ABS(" . PRICE_SQL . " - ?) ASC, p.is_bestseller DESC, p.id DESC LIMIT " . (int)$limit, array_merge($ex, [$need, $need]));
    return array_map(fn($p) => [
        'id' => (int)$p['id'],
        'name' => $p['name'],
        'price' => product_price($p),
        'image' => img_url($p['main_image'], 'sm'),
        'url' => product_url($p),
    ], $rows);
}

/* ---------- Top bar messages ---------- */

/** Turn an admin-entered link into a safe href ("/offers", "offers", "https://…"); '' when none/invalid. */
function safe_link(string $link): string
{
    $link = trim($link);
    if ($link === '') {
        return '';
    }
    if (preg_match('#^https?://[^\s"\'<>]+$#i', $link)) {
        return $link;
    }
    if (preg_match('#^/?[A-Za-z0-9/_\-.?=&%]*$#', $link)) {
        return url(ltrim($link, '/'));
    }
    return '';
}

/** Up to 3 top-bar messages, each with an optional link. */
function topbar_messages(): array
{
    $out = [];
    for ($i = 1; $i <= 3; $i++) {
        $text = trim((string)setting('topbar_' . $i . '_text'));
        if ($text !== '') {
            $out[] = ['text' => $text, 'href' => safe_link((string)setting('topbar_' . $i . '_link'))];
        }
    }
    if (!$out && trim((string)setting('announcement')) !== '') {
        $out[] = ['text' => (string)setting('announcement'), 'href' => ''];
    }
    return $out;
}

/** Number of published offer products (Hot Deals shows in menus only when there are some). */
function offer_product_count(): int
{
    static $n = null;
    if ($n === null) {
        $n = (int)db_val('SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id WHERE p.is_published = 1 AND c.is_active = 1 AND p.is_offer = 1');
    }
    return $n;
}

function offer_max_discount(): int
{
    $max = 0;
    foreach (db_all('SELECT regular_price, sale_price FROM products WHERE is_published = 1 AND is_offer = 1') as $r) {
        $max = max($max, product_discount_pct($r));
    }
    return $max;
}
