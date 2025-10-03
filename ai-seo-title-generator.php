<?php
/*
Plugin Name: AI SEO Title Generator
Description: Generate AI-based SEO titles automatically or manually, update Yoast SEO, log history, with admin search and management.
Version: 1.0
Author: Shariful Hauqe
Text Domain: ai-seo-title-generator
*/

if (!defined('ABSPATH'))
    exit;

define('AI_SEO_TITLE_PATH', plugin_dir_path(__FILE__));
define('AI_SEO_TITLE_URL', plugin_dir_url(__FILE__));

require_once AI_SEO_TITLE_PATH . 'includes/class-ai-seo-title.php';
require_once AI_SEO_TITLE_PATH . 'includes/class-ai-seo-title-admin.php';

function ai_seo_title_init()
{
    new AI_SEO_Title();
    new AI_SEO_Title_Admin();
}
add_action('plugins_loaded', 'ai_seo_title_init');