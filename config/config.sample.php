<?php
/**
 * CHINA STYLE configuration example.
 * The installer (/install/) creates config/config.php for you automatically.
 * Only copy this file to config.php by hand if you install without the wizard.
 */
return [
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'cpaneluser_chinastyle',
        'user' => 'cpaneluser_csuser',
        'pass' => 'CHANGE-ME',
    ],
    // Full public address of the shop, without a trailing slash
    'site_url' => 'https://chinastylebd.com',
    // '' when installed in public_html; '/shop' when installed in public_html/shop
    'base_path' => '',
    'timezone' => 'Asia/Dhaka',
    // Never set to true on the live site
    'debug' => false,
];
