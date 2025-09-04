<?php
if ( ! defined('ABSPATH') ) exit;

class Inserter {

    /**
     * Build the TL;DR HTML box (simple, theme-friendly).
     */
    public static function build_tldr_html($summary_text, $settings) {
        $label = esc_html($settings['label_text'] ?? 'TL;DR');

        return '
        <div class="lucetexter-tldr" role="note">
            <h2 class="lucetexter-heading">' . $label . '</h2>
            <p class="lucetexter-summary">' . esc_html($summary_text) . '</p>
        </div>';
    }


    /**
     * Prepend the TL;DR box to post content if not already present, or replace if allowed.
     */
    public static function insert_at_top($content, $tldr_html, $replace_existing, $existing_tldr_html = null) {
        if ($existing_tldr_html && ! $replace_existing) {
            // TL;DR already stored; do not change content
            return $content;
        }

        // If there was an old TL;DR and we're replacing, strip it first.
        if ($existing_tldr_html && $replace_existing) {
            $content = str_replace($existing_tldr_html, '', $content);
        }

        // Prepend TL;DR before first paragraph block safely
        return $tldr_html . "\n\n" . $content;
    }
}
