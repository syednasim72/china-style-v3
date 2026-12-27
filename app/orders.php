<?php
/**
 * Cart pricing, order creation and order status changes.
 * All prices are calculated on the server from the database — browser prices are never trusted.
 */
declare(strict_types=1);

const ORDER_STATUSES = ['Pending', 'Confirmed', 'Processing', 'Packed', 'Shipped', 'Delivered', 'Cancelled', 'Returned'];
const RESTOCK_STATUSES = ['Cancelled', 'Returned'];
const PAYMENT_STATUSES = ['unpaid' => 'Unpaid', 'pending_verification' => 'Pending verification', 'paid' => 'Paid', 'refunded' => 'Refunded'];
const MAX_QTY_PER_LINE = 20;
const MAX_CART_LINES = 30;

function status_badge_class(string $status): string
{
    return [
        'Pending' => 'bg-amber-100 text-amber-900',
        'Confirmed' => 'bg-blue-100 text-blue-900',
        'Processing' => 'bg-purple-100 text-purple-900',
        'Packed' => 'bg-indigo-100 text-indigo-900',
        'Shipped' => 'bg-sky-100 text-sky-900',
        'Delivered' => 'bg-emerald-100 text-emerald-900',
        'Cancelled' => 'bg-rose-100 text-rose-900',
        'Returned' => 'bg-stone-200 text-stone-800',
    ][$status] ?? 'bg-stone-100 text-stone-800';
}

function enabled_payment_methods(): array
{
    $m = ['COD' => 'Cash on Delivery'];
    if (trim(setting('bkash_number')) !== '') {
        $m['bKash'] = 'bKash (Send Money)';
    }
    if (trim(setting('nagad_number')) !== '') {
        $m['Nagad'] = 'Nagad (Send Money)';
    }
    return $m;
}

/** Normalise raw cart input into [ "pid:vid" => [pid, vid, qty] ]. */
function cart_normalize($raw): array
{
    $out = [];
    if (!is_array($raw)) {
        return $out;
    }
    foreach (array_slice($raw, 0, MAX_CART_LINES) as $item) {
        if (!is_array($item)) {
            continue;
        }
        $pid = (int)($item['product_id'] ?? 0);
        $vid = (int)($item['variant_id'] ?? 0);
        $qty = (int)($item['qty'] ?? 0);
        if ($pid <= 0 || $qty <= 0) {
            continue;
        }
        $key = $pid . ':' . $vid;
        $out[$key] = [$pid, $vid, min(MAX_QTY_PER_LINE, ($out[$key][2] ?? 0) + $qty)];
    }
    return $out;
}

/**
 * Price a cart for display (drawer, checkout summary). Lines with problems are returned with a message
 * and a corrected quantity, so the browser can update its stored cart.
 */
function cart_quote($raw, string $zone = ''): array
{
    $lines = [];
    $subtotal = 0;
    $usedPerProduct = [];
    foreach (cart_normalize($raw) as [$pid, $vid, $qty]) {
        $p = db_one('SELECT * FROM products WHERE id = ? AND is_published = 1', [$pid]);
        if (!$p) {
            $lines[] = ['product_id' => $pid, 'variant_id' => $vid ?: null, 'qty' => 0, 'removed' => true, 'message' => 'A product in your bag is no longer available and was removed.'];
            continue;
        }
        $variants = product_variants($pid);
        $variant = null;
        if ($variants) {
            foreach ($variants as $v) {
                if ((int)$v['id'] === $vid) {
                    $variant = $v;
                }
            }
            if (!$variant) {
                $variant = $variants[0];
            }
        }
        $avail = $variant ? variant_available_qty($p, $variant) : product_available_qty($p);
        $avail -= $usedPerProduct[$pid] ?? 0;
        $message = '';
        if ($avail <= 0) {
            $qty = 0;
            $message = $p['name'] . ' is out of stock.';
        } elseif ($qty > $avail) {
            $qty = $avail;
            $message = 'Only ' . $avail . ' left of ' . $p['name'] . '. Quantity updated.';
        }
        $maxOffer = (int)($p['is_offer'] ?? 0) === 1 ? offer_rule()['max_per_item'] : 0;
        if ($maxOffer > 0 && $qty > $maxOffer) {
            $qty = $maxOffer;
            $message = 'Offer limit: maximum ' . $maxOffer . ' of ' . $p['name'] . ' per order.';
        }
        if ($maxOffer > 0) {
            $avail = min($avail, $maxOffer);
        }
        $usedPerProduct[$pid] = ($usedPerProduct[$pid] ?? 0) + $qty;
        $unit = max(0, product_price($p) + (int)($variant['price_adjust'] ?? 0));
        $line = $unit * $qty;
        $subtotal += $line;
        $lines[] = [
            'product_id' => (int)$p['id'],
            'variant_id' => $variant ? (int)$variant['id'] : null,
            'name' => $p['name'],
            'variant_name' => $variant['name'] ?? null,
            'variant_label' => $p['variant_label'],
            'url' => product_url($p),
            'image' => img_url(($variant ? variant_image((int)$p['id'], (int)$variant['id']) : null) ?: $p['main_image'], 'sm'),
            'sku' => ($variant['sku'] ?? '') ?: $p['sku'],
            'unit_price' => $unit,
            'qty' => $qty,
            'max_qty' => max(0, min(MAX_QTY_PER_LINE, $avail)),
            'line_total' => $line,
            'is_offer' => (int)($p['is_offer'] ?? 0) === 1,
            'removed' => $qty === 0,
            'message' => $message,
        ];
    }
    if (!in_array($zone, ['inside', 'outside'], true)) {
        $zone = '';
    }
    $offer = offer_status($lines, $subtotal);
    if ($offer['applies'] && !$offer['met']) {
        $offer['suggestions'] = offer_suggestions(array_column($lines, 'product_id'), 4, $offer['need']);
    }
    return [
        'lines' => $lines,
        'offer' => $offer,
        'subtotal' => $subtotal,
        'item_count' => array_sum(array_column($lines, 'qty')),
        'zone' => $zone,
        'delivery_fee' => $zone ? delivery_fee_for_zone($zone, $subtotal) : null,
        'fee_inside' => delivery_fee_for_zone('inside', $subtotal),
        'fee_outside' => delivery_fee_for_zone('outside', $subtotal),
    ];
}

/** Validate checkout input. Returns [clean data, errors]. */
function checkout_validate(array $in): array
{
    $e = [];
    $d = [];
    $d['name'] = trim(mb_substr((string)($in['name'] ?? ''), 0, 120));
    if (mb_strlen($d['name']) < 2) {
        $e['name'] = 'Please enter your full name.';
    }
    $d['phone'] = normalize_bd_phone((string)($in['phone'] ?? ''));
    if ($d['phone'] === '') {
        $e['phone'] = 'Enter a valid 11-digit mobile number (01XXXXXXXXX).';
    }
    // Inside / Outside Dhaka sets the delivery charge (district & thana are no longer asked)
    $zone = (string)($in['zone'] ?? '');
    if ($zone === '' && in_array((string)($in['district'] ?? ''), bd_district_list(), true)) {
        $zone = delivery_zone_for_district((string)$in['district']);   // older cached checkout pages
    }
    $areas = delivery_area_options();
    if (!isset($areas[$zone])) {
        $e['zone'] = 'Please choose Inside Dhaka or Outside Dhaka.';
    }
    $d['zone'] = $zone;
    $d['district'] = $areas[$zone] ?? '';
    $d['area'] = trim(mb_substr((string)($in['area'] ?? ''), 0, 120));
    $d['address'] = trim(mb_substr((string)($in['address'] ?? ''), 0, 500));
    if (mb_strlen($d['address']) < 5) {
        $e['address'] = 'Please enter your full delivery address.';
    }
    $d['instructions'] = trim(mb_substr((string)($in['instructions'] ?? ''), 0, 500));
    $d['payment_method'] = (string)($in['payment_method'] ?? 'COD');
    if (!array_key_exists($d['payment_method'], enabled_payment_methods())) {
        $e['payment_method'] = 'Please choose a payment method.';
    }
    $d['payment_sender'] = '';
    $d['payment_trx_id'] = '';
    if ($d['payment_method'] !== 'COD') {
        $trx = strtoupper(preg_replace('/\s+/', '', (string)($in['payment_trx_id'] ?? '')) ?? '');
        if ($trx !== '' && !preg_match('/^[A-Z0-9]{6,30}$/', $trx)) {
            $e['payment_trx_id'] = 'Transaction ID should be 6–30 letters or numbers.';
        }
        $d['payment_trx_id'] = $trx;
        $sender = trim((string)($in['payment_sender'] ?? ''));
        if ($sender !== '') {
            $d['payment_sender'] = normalize_bd_phone($sender);
            if ($d['payment_sender'] === '') {
                $e['payment_sender'] = 'Enter the 11-digit number you paid from.';
            }
        }
    }
    $idem = (string)($in['idempotency_key'] ?? '');
    $d['idempotency_key'] = preg_match('/^[A-Za-z0-9-]{16,64}$/', $idem) ? $idem : null;
    return [$d, $e];
}

function order_existing_by_idem(?string $key): ?array
{
    if (!$key) {
        return null;
    }
    return db_one('SELECT id, order_number, access_token FROM orders WHERE idempotency_key = ?', [$key]);
}

/**
 * Create an order inside a transaction with row locks so stock can never go below zero.
 * Returns ['ok' => true, 'order' => [...]] or ['ok' => false, 'errors' => [...], 'error' => '...']
 */
function order_create(array $in): array
{
    [$d, $errors] = checkout_validate($in);
    $wanted = cart_normalize($in['items'] ?? []);
    if (!$wanted) {
        $errors['items'] = 'Your shopping bag is empty.';
    }
    if ($errors) {
        return ['ok' => false, 'errors' => $errors, 'error' => 'Please check the highlighted fields.'];
    }
    if ($existing = order_existing_by_idem($d['idempotency_key'])) {
        return ['ok' => true, 'order' => $existing, 'duplicate' => true];
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $lines = [];
        $productQty = [];
        $products = [];
        $stockErrors = [];
        foreach ($wanted as [$pid, $vid, $qty]) {
            $p = db_one('SELECT * FROM products WHERE id = ? FOR UPDATE', [$pid]);
            if (!$p || !(int)$p['is_published']) {
                $stockErrors[] = 'A product in your bag is no longer available. Please review your bag.';
                continue;
            }
            $products[$pid] = $p;
            $hasVariants = (int)db_val('SELECT COUNT(*) FROM product_variants WHERE product_id = ? AND is_active = 1', [$pid]) > 0;
            $variant = null;
            if ($hasVariants) {
                $variant = $vid ? db_one('SELECT * FROM product_variants WHERE id = ? AND product_id = ? AND is_active = 1 FOR UPDATE', [$vid, $pid]) : null;
                if (!$variant) {
                    $stockErrors[] = 'Please choose a ' . strtolower($p['variant_label']) . ' for ' . $p['name'] . '.';
                    continue;
                }
                if ($variant['stock'] !== null && (int)$variant['stock'] < $qty) {
                    $left = max(0, (int)$variant['stock']);
                    $stockErrors[] = $left > 0
                        ? 'Only ' . $left . ' left of ' . $p['name'] . ' (' . $variant['name'] . ').'
                        : $p['name'] . ' (' . $variant['name'] . ') is out of stock.';
                    continue;
                }
            } elseif ($vid) {
                $stockErrors[] = 'Invalid option selected for ' . $p['name'] . '.';
                continue;
            }
            $productQty[$pid] = ($productQty[$pid] ?? 0) + $qty;
            $unit = max(0, product_price($p) + (int)($variant['price_adjust'] ?? 0));
            $lines[] = [
                'product_id' => $pid,
                'variant_id' => $variant ? (int)$variant['id'] : null,
                'product_name' => $p['name'],
                'sku' => ($variant['sku'] ?? '') ?: $p['sku'],
                'variant_name' => $variant['name'] ?? null,
                'image' => ($variant ? variant_image($pid, (int)$variant['id']) : null) ?: $p['main_image'],
                'unit_price' => $unit,
                'quantity' => $qty,
                'line_total' => $unit * $qty,
            ];
        }
        foreach ($productQty as $pid => $q) {
            $avail = product_available_qty($products[$pid]);
            if ($avail < $q) {
                $stockErrors[] = $avail > 0
                    ? 'Only ' . $avail . ' left of ' . $products[$pid]['name'] . '.'
                    : $products[$pid]['name'] . ' is out of stock.';
            }
        }
        if ($stockErrors || !$lines) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['items' => implode(' ', array_unique($stockErrors)) ?: 'Your shopping bag is empty.'], 'error' => implode(' ', array_unique($stockErrors)) ?: 'Your shopping bag is empty.', 'refresh_cart' => true];
        }

        $subtotal = array_sum(array_column($lines, 'line_total'));
        // Hot Deals rule: offer products need the minimum product total; optional limit per offer item
        $rule = offer_rule();
        if ($rule['active']) {
            $offerQty = [];
            foreach ($lines as $l) {
                if ((int)($products[$l['product_id']]['is_offer'] ?? 0) === 1) {
                    $offerQty[$l['product_id']] = ($offerQty[$l['product_id']] ?? 0) + $l['quantity'];
                }
            }
            if ($offerQty && $subtotal < $rule['min']) {
                $pdo->rollBack();
                $msg = offer_text('offer_cart_need', ['need' => $rule['min'] - $subtotal, 'min' => $rule['min']]);
                return ['ok' => false, 'errors' => ['items' => $msg], 'error' => $msg, 'offer_min' => true];
            }
            if ($rule['max_per_item'] > 0) {
                foreach ($offerQty as $opid => $oq) {
                    if ($oq > $rule['max_per_item']) {
                        $pdo->rollBack();
                        $msg = 'Offer limit: maximum ' . $rule['max_per_item'] . ' of ' . $products[$opid]['name'] . ' per order.';
                        return ['ok' => false, 'errors' => ['items' => $msg], 'error' => $msg, 'refresh_cart' => true];
                    }
                }
            }
        }
        $zone = $d['zone'];
        $fee = delivery_fee_for_zone($zone, $subtotal);
        $discount = 0;
        $total = max(0, $subtotal + $fee - $discount);

        db_exec(
            'INSERT INTO customers (name, phone, district, area, address) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id), name = VALUES(name), district = VALUES(district), area = VALUES(area), address = VALUES(address)',
            [$d['name'], $d['phone'], $d['district'], $d['area'], $d['address']]
        );
        $customerId = (int)$pdo->lastInsertId();

        $paymentStatus = 'unpaid';
        if ($d['payment_method'] !== 'COD' && $d['payment_trx_id'] !== '') {
            $paymentStatus = 'pending_verification';
        }
        $token = bin2hex(random_bytes(16));
        db_exec(
            'INSERT INTO orders (access_token, idempotency_key, customer_id, customer_name, customer_phone, district, area, address,
                delivery_instructions, delivery_zone, subtotal, delivery_fee, discount, total, payment_method, payment_status,
                payment_sender, payment_trx_id, status, ip_address, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $token, $d['idempotency_key'], $customerId, $d['name'], $d['phone'], $d['district'], $d['area'], $d['address'],
                $d['instructions'] !== '' ? $d['instructions'] : null, $zone, $subtotal, $fee, $discount, $total,
                $d['payment_method'], $paymentStatus, $d['payment_sender'] ?: null, $d['payment_trx_id'] ?: null, 'Pending',
                client_ip(), substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]
        );
        $orderId = (int)$pdo->lastInsertId();
        $orderNumber = 'CS' . date('y') . '-' . str_pad((string)$orderId, 5, '0', STR_PAD_LEFT);
        db_exec('UPDATE orders SET order_number = ? WHERE id = ?', [$orderNumber, $orderId]);

        $ins = $pdo->prepare('INSERT INTO order_items (order_id, product_id, variant_id, product_name, sku, variant_name, image, unit_price, quantity, line_total)
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($lines as $l) {
            $ins->execute([$orderId, $l['product_id'], $l['variant_id'], $l['product_name'], $l['sku'], $l['variant_name'], $l['image'], $l['unit_price'], $l['quantity'], $l['line_total']]);
            if ($l['variant_id']) {
                db_exec('UPDATE product_variants SET stock = stock - ? WHERE id = ? AND stock IS NOT NULL', [$l['quantity'], $l['variant_id']]);
            }
        }
        foreach ($productQty as $pid => $q) {
            db_exec('UPDATE products SET stock = stock - ? WHERE id = ?', [$q, $pid]);
        }
        db_exec('INSERT INTO order_status_history (order_id, from_status, to_status, note) VALUES (?, NULL, ?, ?)', [$orderId, 'Pending', 'Order placed on website']);
        $pdo->commit();
        return ['ok' => true, 'order' => ['id' => $orderId, 'order_number' => $orderNumber, 'access_token' => $token, 'total' => $total]];
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($ex instanceof PDOException && $ex->getCode() === '23000' && ($existing = order_existing_by_idem($d['idempotency_key']))) {
            return ['ok' => true, 'order' => $existing, 'duplicate' => true];
        }
        error_log('order_create failed: ' . $ex->getMessage());
        return ['ok' => false, 'error' => 'We could not place your order right now. Please try again or contact us on WhatsApp.'];
    }
}

/**
 * Change order status. Cancelling/returning puts the stock back once; re-activating takes it again.
 */
function order_change_status(int $orderId, string $new, ?int $adminId, string $note = ''): array
{
    if (!in_array($new, ORDER_STATUSES, true)) {
        return ['ok' => false, 'error' => 'Unknown status.'];
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $o = db_one('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderId]);
        if (!$o) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Order not found.'];
        }
        $old = $o['status'];
        if ($old === $new) {
            $pdo->rollBack();
            return ['ok' => true, 'unchanged' => true];
        }
        $items = db_all('SELECT * FROM order_items WHERE order_id = ?', [$orderId]);
        $toRestock = in_array($new, RESTOCK_STATUSES, true);
        if ($toRestock && !(int)$o['stock_restored']) {
            foreach ($items as $it) {
                if ($it['product_id']) {
                    db_exec('UPDATE products SET stock = stock + ? WHERE id = ?', [$it['quantity'], $it['product_id']]);
                }
                if ($it['variant_id']) {
                    db_exec('UPDATE product_variants SET stock = stock + ? WHERE id = ? AND stock IS NOT NULL', [$it['quantity'], $it['variant_id']]);
                }
            }
            db_exec('UPDATE orders SET stock_restored = 1 WHERE id = ?', [$orderId]);
            $note = trim($note . ' (stock returned to inventory)');
        } elseif (!$toRestock && (int)$o['stock_restored']) {
            $need = [];
            foreach ($items as $it) {
                if ($it['product_id']) {
                    $need[(int)$it['product_id']] = ($need[(int)$it['product_id']] ?? 0) + (int)$it['quantity'];
                }
            }
            foreach ($need as $pid => $q) {
                $stock = (int)db_val('SELECT stock FROM products WHERE id = ? FOR UPDATE', [$pid]);
                if ($stock < $q) {
                    $pdo->rollBack();
                    return ['ok' => false, 'error' => 'Not enough stock to re-open this order (product #' . $pid . ' has ' . $stock . ' left).'];
                }
            }
            foreach ($items as $it) {
                if ($it['product_id']) {
                    db_exec('UPDATE products SET stock = stock - ? WHERE id = ?', [$it['quantity'], $it['product_id']]);
                }
                if ($it['variant_id']) {
                    db_exec('UPDATE product_variants SET stock = stock - ? WHERE id = ? AND stock IS NOT NULL', [$it['quantity'], $it['variant_id']]);
                }
            }
            db_exec('UPDATE orders SET stock_restored = 0 WHERE id = ?', [$orderId]);
            $note = trim($note . ' (stock taken from inventory again)');
        }
        db_exec('UPDATE orders SET status = ? WHERE id = ?', [$new, $orderId]);
        if ($new === 'Delivered' && $o['payment_method'] === 'COD' && $o['payment_status'] === 'unpaid') {
            db_exec("UPDATE orders SET payment_status = 'paid' WHERE id = ?", [$orderId]);
        }
        db_exec(
            'INSERT INTO order_status_history (order_id, from_status, to_status, note, admin_id) VALUES (?, ?, ?, ?, ?)',
            [$orderId, $old, $new, $note !== '' ? mb_substr($note, 0, 255) : null, $adminId]
        );
        $pdo->commit();
        return ['ok' => true];
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('order_change_status failed: ' . $ex->getMessage());
        return ['ok' => false, 'error' => 'Could not update the order status.'];
    }
}

function order_items(int $orderId): array
{
    return db_all('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$orderId]);
}

function order_history(int $orderId): array
{
    return db_all(
        'SELECT h.*, a.name AS admin_name, a.username AS admin_username FROM order_status_history h
         LEFT JOIN admins a ON a.id = h.admin_id WHERE h.order_id = ? ORDER BY h.id',
        [$orderId]
    );
}

function order_for_tracking(string $number, string $phone): ?array
{
    $phone = normalize_bd_phone($phone);
    $number = strtoupper(trim($number));
    if ($phone === '' || $number === '') {
        return null;
    }
    return db_one('SELECT * FROM orders WHERE order_number = ? AND customer_phone = ?', [$number, $phone]);
}
