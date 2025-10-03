<?php
if (!defined('WP_UNINSTALL_PLUGIN'))
    exit;

global $wpdb;
$table = $wpdb->prefix . 'ai_seo_title_history';
$wpdb->query("DROP TABLE IF EXISTS $table");