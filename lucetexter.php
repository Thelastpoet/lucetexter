<?php
/*
Plugin Name: Lucetexter
Description: Auto-generates a TL;DR with OpenAI and inserts it into existing posts/products. Batch processing via cron or "Run Now".
Version: 1.0.0
Author: Emmanuel
*/

if ( ! defined('ABSPATH') ) exit;

define('LUCETEXTER_VERSION', '1.0.0');
define('LUCETEXTER_PATH', plugin_dir_path(__FILE__));
define('LUCETEXTER_URL', plugin_dir_url(__FILE__));
define('LUCETEXTER_OPTIONS_KEY', 'lucetexter_settings');
define('LUCETEXTER_DONE_META', '_lucetexter_done');          // boolean 1/0
define('LUCETEXTER_TLDR_META', '_lucetexter_tldr_html');     // stores last TL;DR html

require_once LUCETEXTER_PATH . 'includes/Helpers.php';
require_once LUCETEXTER_PATH . 'includes/Admin.php';
require_once LUCETEXTER_PATH . 'includes/Inserter.php';
require_once LUCETEXTER_PATH . 'includes/SummaryGenerator.php';
require_once LUCETEXTER_PATH . 'includes/Processor.php';

final class Lucetexter {
    public function __construct() {
        add_action('admin_menu', [Admin::class, 'register_menu']);
        add_action('admin_init', [Admin::class, 'register_settings']);
        add_action('admin_post_lucetexter_run_now', [Processor::class, 'handle_manual_run']);
        add_action('admin_notices', [Admin::class, 'maybe_admin_notice']);
        add_action('lucetexter_cron_event', [Processor::class, 'process_batch']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
    }

    public function enqueue_assets() {
        wp_enqueue_style('lucetexter-style', LUCETEXTER_URL . 'assets/style.css', [], LUCETEXTER_VERSION);
    }
}

new Lucetexter();

register_activation_hook(__FILE__, function() {
    if ( ! wp_next_scheduled('lucetexter_cron_event') ) {
        wp_schedule_event(time(), 'hourly', 'lucetexter_cron_event');
    }
});

register_deactivation_hook(__FILE__, function() {
    $ts = wp_next_scheduled('lucetexter_cron_event');
    if ($ts) wp_unschedule_event($ts, 'lucetexter_cron_event');
});
