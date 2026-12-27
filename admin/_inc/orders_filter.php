<?php
declare(strict_types=1);

/** Build WHERE clause for the order list and CSV export from GET parameters. */
function orders_filter_from_request(): array
{
    $where = [];
    $params = [];
    $q = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 80);
    if ($q !== '') {
        $where[] = '(o.order_number LIKE ? OR o.customer_name LIKE ? OR o.customer_phone LIKE ?)';
        $like = like_escape($q);
        array_push($params, $like, $like, $like);
    }
    $status = (string)($_GET['status'] ?? '');
    if (in_array($status, ORDER_STATUSES, true)) {
        $where[] = 'o.status = ?';
        $params[] = $status;
    }
    $payment = (string)($_GET['payment'] ?? '');
    if (array_key_exists($payment, PAYMENT_STATUSES)) {
        $where[] = 'o.payment_status = ?';
        $params[] = $payment;
    }
    $from = (string)($_GET['from'] ?? '');
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
        $where[] = 'o.created_at >= ?';
        $params[] = $from . ' 00:00:00';
    }
    $to = (string)($_GET['to'] ?? '');
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        $where[] = 'o.created_at <= ?';
        $params[] = $to . ' 23:59:59';
    }
    $cid = (int)($_GET['customer'] ?? 0);
    if ($cid) {
        $where[] = 'o.customer_id = ?';
        $params[] = $cid;
    }
    return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params, compact('q', 'status', 'payment', 'from', 'to', 'cid')];
}
