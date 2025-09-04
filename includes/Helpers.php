<?php
if ( ! defined('ABSPATH') ) exit;

class Lucetexter_Helpers {
    public static function get_settings() {
        $defaults = [
            'openai_api_key' => '',
            'openai_model'   => 'gpt-5-mini',
            'tldr_sentences' => 2,       // 2-3 recommended
            'batch'          => 5,
            'post_types'     => ['post'],// optionally include 'product' if WooCommerce
            'replace_if_exists' => 0,    // 0 append if none; if exists do nothing unless this is 1
            'label_text'     => 'TL;DR',
            'add_label'      => 1,
        ];
        $opts = get_option(LUCETEXTER_OPTIONS_KEY, []);
        return wp_parse_args($opts, $defaults);
    }

    public static function is_woocommerce_active() {
        return class_exists('WooCommerce');
    }

    public static function sanitize_model($model) {
        $model = trim($model);
        return $model ?: 'gpt-5-mini';
    }

    public static function can_process_type($type, $settings) {
        if ($type === 'product' && ! self::is_woocommerce_active()) return false;
        return in_array($type, (array)$settings['post_types'], true);
    }
}
