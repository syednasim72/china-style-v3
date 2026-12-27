<?php
/**
 * Product catalogue queries used by the storefront and the admin panel.
 */
declare(strict_types=1);

const PRICE_SQL = '(CASE WHEN p.sale_price IS NOT NULL AND p.sale_price > 0 AND p.sale_price < p.regular_price THEN p.sale_price ELSE p.regular_price END)';

function product_price(array $p): int
{
    $sale = (int)($p['sale_price'] ?? 0);
    $reg = (int)$p['regular_price'];
    return ($sale > 0 && $sale < $reg) ? $sale : $reg;
}

function product_discount_pct(array $p): int
{
    $reg = (int)$p['regular_price'];
    $price = product_price($p);
    return ($reg > 0 && $price < $reg) ? (int)round(($reg - $price) / $reg * 100) : 0;
}

function product_available_qty(array $p): int
{
    return ($p['stock_status'] ?? 'in_stock') === 'in_stock' ? max(0, (int)$p['stock']) : 0;
}

function product_url(array $p): string
{
    return url('product/' . $p['slug']);
}

function catalog_categories(bool $activeOnly = true): array
{
    $sql = 'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.is_published = 1) AS product_count
            FROM categories c ' . ($activeOnly ? 'WHERE c.is_active = 1 ' : '') . 'ORDER BY c.sort_order, c.name';
    return db_all($sql);
}

function category_by_slug(string $slug): ?array
{
    return db_one('SELECT * FROM categories WHERE slug = ? AND is_active = 1', [$slug]);
}

function like_escape(string $s): string
{
    return '%' . addcslashes($s, '%_\\') . '%';
}

/**
 * Filtered, paginated product list.
 * Filters: category_id, flag (new|best|featured), q, max_price, in_stock, sort, page, per_page, all (admin: include unpublished)
 */
function products_query(array $f): array
{
    $where = [];
    $params = [];
    if (empty($f['all'])) {
        $where[] = 'p.is_published = 1';
        $where[] = 'c.is_active = 1';
    }
    if (!empty($f['category_id'])) {
        $where[] = 'p.category_id = ?';
        $params[] = (int)$f['category_id'];
    }
    $flag = $f['flag'] ?? '';
    if ($flag === 'new') {
        $where[] = 'p.is_new_arrival = 1';
    } elseif ($flag === 'best') {
        $where[] = 'p.is_bestseller = 1';
    } elseif ($flag === 'offer') {
        $where[] = 'p.is_offer = 1';
    } elseif ($flag === 'featured') {
        $where[] = 'p.is_featured = 1';
    }
    $q = trim((string)($f['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(p.name LIKE ? OR p.sku LIKE ? OR p.description LIKE ? OR c.name LIKE ?)';
        $like = like_escape($q);
        array_push($params, $like, $like, $like, $like);
    }
    if (!empty($f['max_price'])) {
        $where[] = PRICE_SQL . ' <= ?';
        $params[] = (int)$f['max_price'];
    }
    if (!empty($f['in_stock'])) {
        $where[] = "p.stock_status = 'in_stock' AND p.stock > 0";
    }
    if (isset($f['published']) && $f['published'] !== '') {
        $where[] = 'p.is_published = ?';
        $params[] = (int)$f['published'];
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $sort = $f['sort'] ?? 'featured';
    $order = [
        'price-asc' => PRICE_SQL . ' ASC, p.id DESC',
        'price-desc' => PRICE_SQL . ' DESC, p.id DESC',
        'discount' => '((p.regular_price - ' . PRICE_SQL . ') / p.regular_price) DESC, p.id DESC',
        'newest' => 'p.created_at DESC, p.id DESC',
        'name' => 'p.name ASC',
    ][$sort] ?? 'p.is_featured DESC, p.sort_order ASC, p.id DESC';

    $perPage = max(1, min(100, (int)($f['per_page'] ?? 24)));
    $page = max(1, (int)($f['page'] ?? 1));

    $from = 'FROM products p JOIN categories c ON c.id = p.category_id ' . $whereSql;
    $total = (int)db_val('SELECT COUNT(*) ' . $from, $params);
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min($page, $pages);
    $offset = ($page - 1) * $perPage;

    $items = db_all(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                (SELECT COUNT(*) FROM product_variants v WHERE v.product_id = p.id AND v.is_active = 1) AS variant_count
         ' . $from . ' ORDER BY ' . $order . ' LIMIT ' . $perPage . ' OFFSET ' . $offset,
        $params
    );
    return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage];
}

function products_by_flag(string $flag, int $limit = 8): array
{
    return products_query(['flag' => $flag, 'per_page' => $limit])['items'];
}

function product_by_slug(string $slug, bool $allowUnpublished = false): ?array
{
    $p = db_one(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug, c.is_active AS category_active
         FROM products p JOIN categories c ON c.id = p.category_id WHERE p.slug = ?',
        [$slug]
    );
    if (!$p) {
        return null;
    }
    if (!$allowUnpublished && (!(int)$p['is_published'] || !(int)$p['category_active'])) {
        return null;
    }
    return $p;
}

function product_by_id(int $id): ?array
{
    return db_one(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ?',
        [$id]
    );
}

function product_images(int $productId): array
{
    return db_all('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order, id', [$productId]);
}

function product_variants(int $productId, bool $activeOnly = true): array
{
    return db_all(
        'SELECT * FROM product_variants WHERE product_id = ?' . ($activeOnly ? ' AND is_active = 1' : '') . ' ORDER BY sort_order, id',
        [$productId]
    );
}

function variant_available_qty(array $product, array $variant): int
{
    $base = product_available_qty($product);
    if ($variant['stock'] === null || $variant['stock'] === '') {
        return $base;
    }
    return min($base, max(0, (int)$variant['stock']));
}

function products_related(array $p, int $limit = 4): array
{
    return db_all(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                (SELECT COUNT(*) FROM product_variants v WHERE v.product_id = p.id AND v.is_active = 1) AS variant_count
         FROM products p JOIN categories c ON c.id = p.category_id
         WHERE p.is_published = 1 AND p.category_id = ? AND p.id <> ?
         ORDER BY p.is_bestseller DESC, p.id DESC LIMIT ' . (int)$limit,
        [(int)$p['category_id'], (int)$p['id']]
    );
}

function max_product_price(): int
{
    $v = (int)db_val('SELECT MAX(' . PRICE_SQL . ') FROM products p WHERE p.is_published = 1');
    return $v > 0 ? (int)(ceil($v / 100) * 100) : 5000;
}

function unique_product_slug(string $name, int $exceptId = 0): string
{
    $base = slugify($name);
    $slug = $base;
    $i = 2;
    while (db_val('SELECT id FROM products WHERE slug = ? AND id <> ?', [$slug, $exceptId])) {
        $slug = $base . '-' . $i++;
    }
    return $slug;
}

function published_reviews(int $limit = 6): array
{
    return db_all('SELECT * FROM reviews WHERE is_published = 1 ORDER BY sort_order, id DESC LIMIT ' . (int)$limit);
}

/* ---------- Per-colour photos ---------- */

/**
 * All photos of a product: main image first, then gallery images.
 * Each item: ['path' => ..., 'variant_id' => int|null]. Gallery images can belong to one colour/option.
 */
function product_gallery(array $p): array
{
    $out = [];
    if (!empty($p['main_image'])) {
        $out[] = ['path' => $p['main_image'], 'variant_id' => null];
    }
    foreach (product_images((int)$p['id']) as $img) {
        $out[] = ['path' => $img['path'], 'variant_id' => isset($img['variant_id']) && $img['variant_id'] !== null ? (int)$img['variant_id'] : null];
    }
    $seen = [];
    return array_values(array_filter($out, function ($i) use (&$seen) {
        if (isset($seen[$i['path']])) {
            return false;
        }
        return $seen[$i['path']] = true;
    }));
}

/** Photos to show for one option: its own photos if it has any, otherwise the general photos. */
function gallery_for_variant(array $gallery, ?int $variantId): array
{
    if ($variantId) {
        $own = array_values(array_filter($gallery, fn($i) => $i['variant_id'] === $variantId));
        if ($own) {
            return $own;
        }
    }
    $general = array_values(array_filter($gallery, fn($i) => $i['variant_id'] === null));
    return $general ?: $gallery;
}

/** First photo of an option (used for swatches, cart and order history). */
function variant_image(int $productId, int $variantId): ?string
{
    $v = db_val('SELECT path FROM product_images WHERE product_id = ? AND variant_id = ? ORDER BY sort_order, id LIMIT 1', [$productId, $variantId]);
    return $v ? (string)$v : null;
}

/* ---------- Recommendations ---------- */

function product_card_sql(): string
{
    return 'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                (SELECT COUNT(*) FROM product_variants v WHERE v.product_id = p.id AND v.is_active = 1) AS variant_count
            FROM products p JOIN categories c ON c.id = p.category_id';
}

/** Product IDs the admin picked as recommendations for a product. */
function product_recommendation_ids(int $productId): array
{
    return array_map('intval', array_column(db_all('SELECT recommended_id FROM product_recommendations WHERE product_id = ? ORDER BY sort_order, recommended_id', [$productId]), 'recommended_id'));
}

/**
 * "You May Also Like": products picked in the admin first, then the same category
 * (best sellers first), then best sellers from other categories. Never the current product.
 */
function products_recommended(array $p, int $limit = 8): array
{
    $pid = (int)$p['id'];
    $items = [];
    $taken = [$pid => true];
    $add = function (array $rows) use (&$items, &$taken, $limit) {
        foreach ($rows as $r) {
            if (count($items) >= $limit) {
                return;
            }
            if (!isset($taken[(int)$r['id']])) {
                $taken[(int)$r['id']] = true;
                $items[] = $r;
            }
        }
    };
    $manual = product_recommendation_ids($pid);
    if ($manual) {
        $in = implode(',', array_fill(0, count($manual), '?'));
        $rows = db_all(product_card_sql() . " WHERE p.is_published = 1 AND c.is_active = 1 AND p.id IN ($in)", $manual);
        usort($rows, fn($a, $b) => array_search((int)$a['id'], $manual, true) <=> array_search((int)$b['id'], $manual, true));
        $add($rows);
    }
    if (count($items) < $limit) {
        $add(db_all(product_card_sql() . ' WHERE p.is_published = 1 AND c.is_active = 1 AND p.category_id = ? AND p.id <> ?
            ORDER BY (p.stock_status = \'in_stock\' AND p.stock > 0) DESC, p.is_bestseller DESC, p.is_new_arrival DESC, p.id DESC LIMIT 12', [(int)$p['category_id'], $pid]));
    }
    if (count($items) < $limit) {
        $add(db_all(product_card_sql() . ' WHERE p.is_published = 1 AND c.is_active = 1 AND p.id <> ?
            ORDER BY (p.stock_status = \'in_stock\' AND p.stock > 0) DESC, p.is_bestseller DESC, p.is_featured DESC, p.id DESC LIMIT 16', [$pid]));
    }
    return $items;
}

/** "Complete Your Look": best pieces from OTHER categories, excluding products already shown. */
function products_complete_look(array $p, array $excludeIds, int $limit = 4): array
{
    $ex = array_map('intval', array_merge([(int)$p['id']], $excludeIds));
    $in = implode(',', array_fill(0, count($ex), '?'));
    return db_all(product_card_sql() . " WHERE p.is_published = 1 AND c.is_active = 1 AND p.category_id <> ? AND p.id NOT IN ($in)
        AND p.stock_status = 'in_stock' AND p.stock > 0
        ORDER BY p.is_bestseller DESC, p.is_featured DESC, p.id DESC LIMIT " . (int)$limit, array_merge([(int)$p['category_id']], $ex));
}
