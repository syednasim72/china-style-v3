<?php
header('Content-Type: application/xml; charset=utf-8');
$urls = [[abs_url(), null, '1.0'], [abs_url('shop'), null, '0.8'], [abs_url('new-arrivals'), null, '0.7'], [abs_url('best-sellers'), null, '0.7'], [abs_url('offers'), null, '0.8']];
foreach (catalog_categories() as $c) {
    $urls[] = [abs_url('category/' . $c['slug']), null, '0.8'];
}
foreach (db_all('SELECT p.slug, p.updated_at FROM products p JOIN categories c ON c.id = p.category_id WHERE p.is_published = 1 AND c.is_active = 1 ORDER BY p.id') as $p) {
    $urls[] = [abs_url('product/' . $p['slug']), date('Y-m-d', strtotime($p['updated_at'])), '0.9'];
}
foreach (['shipping', 'returns', 'privacy', 'terms'] as $pg) {
    $urls[] = [abs_url('page/' . $pg), null, '0.3'];
}
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as [$loc, $mod, $prio]) {
    echo '  <url><loc>' . e($loc) . '</loc>' . ($mod ? '<lastmod>' . $mod . '</lastmod>' : '') . '<priority>' . $prio . '</priority></url>' . "\n";
}
echo '</urlset>' . "\n";
