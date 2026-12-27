<?php
/**
 * Automatic, safe database upgrades.
 * Runs once on the first page load after new code is uploaded. It only ADDS columns/tables
 * and never deletes products, customers or orders. Each step checks first, so running twice is harmless.
 */
declare(strict_types=1);

const DB_VERSION = 3;

function db_column_exists(string $table, string $column): bool
{
    return (bool)db_val(
        'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
        [$table, $column]
    );
}

function db_table_exists(string $table): bool
{
    return (bool)db_val('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$table]);
}

function db_constraint_exists(string $table, string $name): bool
{
    return (bool)db_val(
        'SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?',
        [$table, $name]
    );
}

function migrate_if_needed(): void
{
    $current = (int)(db_val("SELECT svalue FROM settings WHERE skey = 'db_version'") ?? 1);
    if ($current >= DB_VERSION) {
        return;
    }
    // Only one request performs the upgrade
    if ((int)db_val("SELECT GET_LOCK('cs_migrate', 10)") !== 1) {
        return;
    }
    try {
        $current = (int)(db_val("SELECT svalue FROM settings WHERE skey = 'db_version'") ?? 1);
        if ($current < 2) {
            migrate_to_2();
        }
        if ($current < 3) {
            migrate_to_3();
        }
        db_exec("INSERT INTO settings (skey, svalue) VALUES ('db_version', ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)", [(string)DB_VERSION]);
    } catch (Throwable $ex) {
        error_log('Database upgrade failed: ' . $ex->getMessage());
    } finally {
        db_val("SELECT RELEASE_LOCK('cs_migrate')");
    }
}

/** v3: Hot Deals offer products + linked top-bar messages. */
function migrate_to_3(): void
{
    if (!db_column_exists('products', 'is_offer')) {
        db()->exec('ALTER TABLE products ADD COLUMN is_offer TINYINT(1) NOT NULL DEFAULT 0 AFTER is_bestseller, ADD KEY idx_product_offer (is_offer)');
    }
    // Keep the store's own announcement text as the second top-bar message
    $old = db_val("SELECT svalue FROM settings WHERE skey = 'announcement'");
    $has2 = db_val("SELECT COUNT(*) FROM settings WHERE skey = 'topbar_2_text'");
    if ($old !== null && trim((string)$old) !== '' && !(int)$has2) {
        $text = trim(str_replace('| Shop the Latest Collection', '', (string)$old));
        db_exec("INSERT INTO settings (skey, svalue) VALUES ('topbar_2_text', ?)", [$text]);
    }
}

/** v2: per-colour photos, option SKU, recommended products, official contact details. */
function migrate_to_2(): void
{
    if (!db_column_exists('product_images', 'variant_id')) {
        db()->exec('ALTER TABLE product_images ADD COLUMN variant_id INT UNSIGNED NULL AFTER product_id, ADD KEY idx_pimg_variant (variant_id)');
    }
    if (!db_constraint_exists('product_images', 'fk_pimg_variant')) {
        db()->exec('ALTER TABLE product_images ADD CONSTRAINT fk_pimg_variant FOREIGN KEY (variant_id) REFERENCES product_variants (id) ON DELETE SET NULL');
    }
    if (!db_column_exists('product_variants', 'sku')) {
        db()->exec('ALTER TABLE product_variants ADD COLUMN sku VARCHAR(40) NULL AFTER name');
    }
    if (!db_table_exists('product_recommendations')) {
        db()->exec('CREATE TABLE product_recommendations (
            product_id INT UNSIGNED NOT NULL,
            recommended_id INT UNSIGNED NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            PRIMARY KEY (product_id, recommended_id),
            KEY idx_rec_recommended (recommended_id),
            CONSTRAINT fk_rec_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE,
            CONSTRAINT fk_rec_recommended FOREIGN KEY (recommended_id) REFERENCES products (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }
    // Fill in the official contact details only where nothing has been entered yet
    $contact = [
        'whatsapp' => '01794706173',
        'contact_phone' => '01794706173',
        'store_email' => 'admin@chinastylebd.com',
        'store_address' => 'Eastern Housing, Pallabi, Dhaka-1216, Bangladesh.',
        'facebook_url' => 'https://www.facebook.com/chinastyle1',
        'store_tagline' => 'sourcing the finest',
    ];
    foreach ($contact as $k => $v) {
        $cur = db_val('SELECT svalue FROM settings WHERE skey = ?', [$k]);
        $isOldDefault = $k === 'store_address' && $cur === 'Dhaka, Bangladesh';
        $isOldTagline = $k === 'store_tagline' && $cur === 'DHAKA • BANGLADESH';
        if ($cur === null || trim((string)$cur) === '' || $isOldDefault || $isOldTagline) {
            db_exec('INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)', [$k, $v]);
        }
    }
}
