<?php
if ( ! defined('ABSPATH') ) exit;

class Processor {

    public static function handle_manual_run() {
        if ( ! current_user_can('manage_options') ) wp_die('Unauthorized');
        check_admin_referer('lucetexter_run_now_nonce');

        self::process_batch();
        wp_redirect(admin_url('options-general.php?page=lucetexter&lucetexter_run=1'));
        exit;
    }

    public static function process_batch() {
        $s = Lucetexter_Helpers::get_settings();

        $types = array_filter($s['post_types'], function($t) use ($s) {
            return Lucetexter_Helpers::can_process_type($t, $s);
        });
        if (empty($types)) return;

        $q = new WP_Query([
            'post_type'      => $types,
            'posts_per_page' => (int)$s['batch'],
            'post_status'    => 'publish',
            'orderby'        => 'date',
            'order'          => 'DESC',
            'meta_query'     => [
                [
                    'key'     => LUCETEXTER_DONE_META,
                    'compare' => 'NOT EXISTS',
                ],
            ],
            'fields'         => 'ids',
            'no_found_rows'  => true,
        ]);

        if (empty($q->posts)) return;

        foreach ($q->posts as $post_id) {
            $post = get_post($post_id);

            // If we already have a stored TL;DR and not replacing, mark done & skip.
            $existing_tldr_html = get_post_meta($post_id, LUCETEXTER_TLDR_META, true);
            if ($existing_tldr_html && ! $s['replace_if_exists']) {
                update_post_meta($post_id, LUCETEXTER_DONE_META, 1);
                continue;
            }

            // Generate summary (TL;DR)
            $summary = SummaryGenerator::summarize($post, $s);
            if (is_wp_error($summary)) {
                // Don't mark as done; try again next run.
                continue;
            }

            $tldr_html = Inserter::build_tldr_html($summary, $s);
            $new = Inserter::insert_at_top($post->post_content, $tldr_html, (bool)$s['replace_if_exists'], $existing_tldr_html);

            // Update the post + modified timestamps
            wp_update_post([
                'ID'                => $post_id,
                'post_content'      => $new,
                'post_modified'     => current_time('mysql'),
                'post_modified_gmt' => current_time('mysql', 1),
            ]);

            // Save latest TL;DR HTML for detection/replacement later
            update_post_meta($post_id, LUCETEXTER_TLDR_META, $tldr_html);
            update_post_meta($post_id, LUCETEXTER_DONE_META, 1);
        }
    }
}
