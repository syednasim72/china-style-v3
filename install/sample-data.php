<?php
/**
 * Optional sample catalogue (the 14 products from the original design).
 * Every sample product is flagged is_sample = 1 and shows a "Sample" label in the admin panel.
 * Remove them all from Admin → Products → "Delete all sample products".
 */
declare(strict_types=1);

function install_sample_data(PDO $pdo): int
{
    $u = fn(string $id) => 'https://images.unsplash.com/' . $id . '?auto=format&fit=crop&w=1000&q=80';
    $cat = [];
    foreach ($pdo->query('SELECT id, slug FROM categories') as $row) {
        $cat[$row['slug']] = (int)$row['id'];
    }
    // name, cat, sku, regular, sale, stock, featured, best, new, variants, image, gallery, description, details
    $items = [
        ['Classic Black Cat Eye', 'sunglasses', 'CS-SG-001', 1290, 890, 18, 1, 1, 1, ['Jet Black', 'Tortoise Brown'], 'photo-1511499767150-a48a237f0083', ['photo-1508296695146-257a814070b4'],
            'An angular, sculpted cat-eye silhouette that flatters cheekbones and adds instant editorial polish to both casual and festive outfits.',
            'Frame: lightweight polycarbonate • Lens: dark tinted fashion lens • Includes soft protective pouch & microfiber cloth.'],
        ['Retro Oval Sunglasses', 'sunglasses', 'CS-SG-002', 1190, 790, 14, 0, 0, 1, ['Espresso Dark', 'Warm Caramel'], 'photo-1572635196237-14b3f281503f', [],
            '90s-inspired slim oval profile with sleek temples. Lightweight enough for all-day campus wear and sunny rickshaw commutes.',
            'Frame width: 142mm • Bridge: 18mm • Comfort nose pads • Comes with pouch.'],
        ['Minimalist Square Frame', 'sunglasses', 'CS-SG-003', 1490, 990, 11, 0, 1, 0, ['Matte Charcoal', 'Champagne Sand'], 'photo-1508296695146-257a814070b4', [],
            'Clean architectural square lines inspired by contemporary studio eyewear. Balances round and oval face shapes effortlessly.',
            'Reinforced metal hinge • Fashion tint • Balanced temple weight.'],
        ['Vintage Brown Shades', 'sunglasses', 'CS-SG-004', 1290, 850, 9, 0, 0, 0, ['Warm Amber', 'Mocha Gradient'], 'photo-1473496169904-658ba7c44d8a', [],
            'Warm earth-toned frames paired with soft coffee-tinted lenses that complement golden hour photos and neutral wardrobes.',
            'Gradient fashion lens • Contoured ear rests • Protective sleeve included.'],
        ['Elegant Oversized Sunglasses', 'sunglasses', 'CS-SG-005', 1590, 1090, 7, 0, 1, 1, ['Obsidian Black', 'Havana Tortoise'], 'photo-1509967419530-da38b4704bc6', [],
            'Generous proportions offering maximum shade and unmistakable sophistication for Cox’s Bazar getaways or afternoon events.',
            'Oversized butterfly-square silhouette • High-gloss finish • Microfiber cloth included.'],
        ['Modern Rimless Sunglasses', 'sunglasses', 'CS-SG-006', 1390, 950, 12, 0, 0, 1, ['Smoke Grey / Gold', 'Tea Tint / Silver'], 'photo-1577803645773-f96470509666', [],
            'Frameless floating lenses accented with delicate metallic bridge hardware for an ultra-light, contemporary look.',
            'Frameless cut lens • Adjustable silicone nose pads • Featherlight feel.'],
        ['Everyday UV Style', 'sunglasses', 'CS-SG-007', 990, 690, 25, 0, 1, 0, ['Classic Black', 'Soft Taupe'], 'photo-1584036561566-baf8f5f1b144', [],
            'Your reliable daily bag essential. Clean, versatile proportions priced thoughtfully for students and daily commuters.',
            'Everyday classic fit • Durable hinges • Easy-clean lens surface.'],
        ['Korean Fashion Shades', 'sunglasses', 'CS-SG-008', 1490, 990, 6, 0, 1, 1, ['Glossy Black', 'Olive Crystal'], 'photo-1511499767150-a48a237f0083', [],
            'Inspired by Seoul street-style editorials with bold flat lenses and subtle metallic temple pins.',
            'Flat-front fashion profile • Comfortable bridge fit • Includes pouch.'],
        ['Minimalist Rose Gold Watch', 'watches', 'CS-WT-001', 1790, 1290, 14, 0, 1, 1, ['Rose Gold / Ivory Dial', 'Rose Gold / Blush'], 'photo-1524805444758-089113d48a6d', [],
            'Ultra-slim rose gold tone case with clean index markers. Designed to stack gracefully alongside bangles or stand alone at work.',
            'Case: 32mm • Quartz analog movement • Adjustable clasp • Presentation box included.'],
        ['Classic Silver Mesh Watch', 'watches', 'CS-WT-002', 1990, 1390, 10, 0, 1, 1, ['Polished Silver / White', 'Silver / Pearl'], 'photo-1523275335684-37898b6baf30', [],
            'Woven metallic mesh strap with a crisp minimalist dial that transitions effortlessly from university lectures to dinner.',
            'Case: 34mm • Breathable woven mesh band • Self-adjustable buckle.'],
        ['Elegant Black Dial Watch', 'watches', 'CS-WT-003', 1890, 1290, 8, 0, 0, 0, ['Black / Gold Accents', 'All Matte Black'], 'photo-1522335789203-aabd1fc54bc9', [],
            'Striking midnight-black dial contrasted with warm metallic hands for a refined evening aesthetic.',
            'Case: 32mm • Sunray dial • Quartz battery pre-installed.'],
        ['Korean Fashion Watch', 'watches', 'CS-WT-004', 1690, 1190, 13, 0, 0, 1, ['Warm Taupe Strap', 'Espresso Strap'], 'photo-1508685096489-7aacd43bd3b1', [],
            'Petite rectangular-oval dial paired with a soft neutral strap inspired by modern Korean café aesthetics.',
            'Petite 26mm case • Soft synthetic strap • Lightweight everyday comfort.'],
        ['Premium Gold Tone Watch', 'watches', 'CS-WT-005', 2190, 1590, 5, 1, 1, 1, ['Champagne Gold', 'Two-Tone Gold/Silver'], 'photo-1542496658-e33a6d0d50f6', [],
            'Lustrous gold-tone link bracelet silhouette crafted to elevate festive attire, weddings, and formal gatherings.',
            'Polished link bracelet • Fold-over clasp • Gift-ready watch box.'],
        ['Everyday Minimal Watch', 'watches', 'CS-WT-006', 1590, 1090, 19, 0, 0, 0, ['Sand Beige', 'Charcoal Grey'], 'photo-1539874754764-5a96559165b0', [],
            'Clean, uncluttered dial with slender hands—designed for effortless readability and understated daily elegance.',
            '30mm slim profile • Quartz movement • Soft matte strap.'],
    ];
    $insP = $pdo->prepare('INSERT INTO products (category_id, name, slug, sku, description, details, regular_price, sale_price, stock, stock_status, variant_label,
        main_image, is_published, is_featured, is_bestseller, is_new_arrival, is_sample, sort_order)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, \'in_stock\', ?, ?, 1, ?, ?, ?, 1, ?)');
    $insV = $pdo->prepare('INSERT INTO product_variants (product_id, name, sort_order) VALUES (?, ?, ?)');
    $insI = $pdo->prepare('INSERT INTO product_images (product_id, path, alt, sort_order) VALUES (?, ?, ?, ?)');
    $n = 0;
    foreach ($items as $i => $it) {
        [$name, $c, $sku, $reg, $sale, $stock, $feat, $best, $new, $variants, $img, $gallery, $desc, $details] = $it;
        if (!isset($cat[$c])) {
            continue;
        }
        $exists = $pdo->prepare('SELECT id FROM products WHERE sku = ?');
        $exists->execute([$sku]);
        if ($exists->fetchColumn()) {
            continue;
        }
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
        $insP->execute([$cat[$c], $name, $slug, $sku, $desc, $details, $reg, $sale, $stock, $c === 'watches' ? 'Finish' : 'Color', $u($img), $feat, $best, $new, $i]);
        $pid = (int)$pdo->lastInsertId();
        foreach ($variants as $k => $v) {
            $insV->execute([$pid, $v, $k]);
        }
        foreach ($gallery as $k => $g) {
            $insI->execute([$pid, $u($g), $name, $k]);
        }
        $n++;
    }
    return $n;
}
