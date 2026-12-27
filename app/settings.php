<?php
/**
 * Database-driven store settings with sensible defaults.
 */
declare(strict_types=1);

function setting_defaults(): array
{
    return [
        'store_name' => 'CHINA STYLE',
        'store_tagline' => 'sourcing the finest',
        'logo' => '',
        'announcement' => 'Cash on Delivery across all 64 districts',
        'topbar_1_text' => 'ডিসকাউন্ট প্রোডাক্ট দেখতে ক্লিক করুন →',
        'topbar_1_link' => '/offers',
        'topbar_2_text' => 'Cash on Delivery across all 64 districts',
        'topbar_2_link' => '',
        'topbar_3_text' => '',
        'topbar_3_link' => '',
        'offer_rule_enabled' => '1',
        'offer_min_amount' => '',
        'offer_max_per_item' => '0',
        'offer_title' => 'Hot Deals',
        'offer_subtitle' => 'Special prices · Cash on Delivery',
        'offer_notice' => 'অফার প্রোডাক্ট অর্ডার করতে কমপক্ষে {min} এর কেনাকাটা করুন। রেগুলার প্রোডাক্টও এতে যোগ হবে।',
        'offer_cart_need' => 'আরও {need} এর প্রোডাক্ট যোগ করুন',
        'offer_cart_button' => 'Add {need} more to order',
        'offer_unlocked' => 'অফার আনলক হয়েছে! এখন অর্ডার করুন।',
        'hero_badge' => 'New Collection • Bangladesh',
        'hero_heading' => 'STYLE THAT SPEAKS.',
        'hero_text' => 'Discover your everyday statement pieces. Explore stylish sunglasses and watches designed to elevate your look.',
        'hero_image' => 'https://images.unsplash.com/photo-1511499767150-a48a237f0083?auto=format&fit=crop&w=1400&q=85',
        'promo_enabled' => '1',
        'promo_label' => 'The Philosophy',
        'promo_heading' => "A LITTLE DETAIL.\nA BIG DIFFERENCE.",
        'promo_text' => 'Complete your everyday look with accessories that reflect your personality. Designed for effortless pairings with both traditional kurtis and modern western silhouettes.',
        'promo_button' => 'DISCOVER YOUR STYLE',
        'promo_link' => 'shop',
        'promo_image' => 'https://images.unsplash.com/photo-1509967419530-da38b4704bc6?auto=format&fit=crop&w=1200&q=80',
        'fee_inside' => '70',
        'fee_outside' => '130',
        'free_delivery_min' => '0',
        'contact_phone' => '01794706173',
        'whatsapp' => '01794706173',
        'whatsapp_message' => 'Hello China Style, I would like to know more about your products.',
        'store_email' => 'admin@chinastylebd.com',
        'store_address' => 'Eastern Housing, Pallabi, Dhaka-1216, Bangladesh.',
        'support_hours' => '10:00 AM – 10:00 PM (Everyday)',
        'facebook_url' => 'https://www.facebook.com/chinastyle1',
        'instagram_url' => '',
        'tiktok_url' => '',
        'bkash_number' => '',
        'nagad_number' => '',
        'meta_pixel_id' => '',
        'ga4_id' => '',
        'meta_title' => 'China Style — Bags, Sunglasses & Watches | Cash on Delivery in Bangladesh',
        'meta_description' => "China Style — sourcing the finest fashion accessories: bags, sunglasses and watches. Cash on Delivery across all 64 districts of Bangladesh.",
        'policy_shipping' => "Inside Dhaka: delivered within 24–48 hours.\nOutside Dhaka (all 64 districts): delivered within 2–4 working days by courier.\nEvery order is confirmed by phone or WhatsApp before dispatch.",
        'policy_returns' => "Please check your product in front of the delivery rider.\nIf you receive a damaged item, the wrong variant or a manufacturing defect, you can return it to the rider at no cost or request an exchange within 72 hours.",
        'policy_privacy' => "We collect your name, phone number and delivery address only to process and deliver your order.\nWe never sell your personal information. We share your delivery details only with the courier that delivers your parcel.",
        'policy_terms' => "All prices are in Bangladeshi Taka (৳).\nCash on Delivery is available nationwide. Manual bKash and Nagad payments are verified against the Transaction ID before dispatch.\nWe may cancel an order if a product becomes unavailable; you will be informed by phone.",
    ];
}

function settings_all(bool $refresh = false): array
{
    static $cache = null;
    if ($cache !== null && !$refresh) {
        return $cache;
    }
    $cache = setting_defaults();
    try {
        foreach (db_all('SELECT skey, svalue FROM settings') as $row) {
            $cache[$row['skey']] = (string)$row['svalue'];
        }
    } catch (Throwable $ex) {
        error_log('settings load failed: ' . $ex->getMessage());
    }
    return $cache;
}

function setting(string $key, string $default = ''): string
{
    $all = settings_all();
    return array_key_exists($key, $all) ? (string)$all[$key] : $default;
}

function setting_save(array $pairs): void
{
    $st = db()->prepare('INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)');
    foreach ($pairs as $k => $v) {
        $st->execute([$k, (string)$v]);
    }
    settings_all(true);
}

function delivery_fee_for_zone(string $zone, int $subtotal = 0): int
{
    $min = (int)setting('free_delivery_min', '0');
    if ($min > 0 && $subtotal >= $min) {
        return 0;
    }
    return $zone === 'inside' ? (int)setting('fee_inside', '70') : (int)setting('fee_outside', '130');
}

function whatsapp_link(string $text = ''): string
{
    $num = preg_replace('/[^0-9]/', '', setting('whatsapp')) ?? '';
    if ($num === '') {
        return '';
    }
    if (strpos($num, '01') === 0) {
        $num = '88' . $num;
    }
    return 'https://wa.me/' . $num . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}
