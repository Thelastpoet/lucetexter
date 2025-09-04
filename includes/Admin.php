<?php
if ( ! defined('ABSPATH') ) exit;

class Admin {

    public static function register_menu() {
        add_options_page('Lucetexter', 'Lucetexter', 'manage_options', 'lucetexter', [self::class, 'render_page']);
    }

    public static function register_settings() {
        register_setting('lucetexter_group', LUCETEXTER_OPTIONS_KEY, [
            'type' => 'array',
            'sanitize_callback' => [self::class, 'sanitize'],
        ]);
    }

    public static function sanitize($input) {
        $out = Lucetexter_Helpers::get_settings(); // defaults
        $out['openai_api_key']   = isset($input['openai_api_key']) ? trim($input['openai_api_key']) : '';
        $out['openai_model']     = Lucetexter_Helpers::sanitize_model($input['openai_model'] ?? '');
        $out['tldr_sentences']   = max(1, (int)($input['tldr_sentences'] ?? 3));
        $out['batch']            = max(1, (int)($input['batch'] ?? 5));
        $out['label_text']       = sanitize_text_field($input['label_text'] ?? 'TL;DR');
        $out['add_label']        = !empty($input['add_label']) ? 1 : 0;
        $out['replace_if_exists']= !empty($input['replace_if_exists']) ? 1 : 0;

        $selected_types = array_map('sanitize_key', (array)($input['post_types'] ?? []));
        $allowed = ['post', 'product'];
        $out['post_types'] = array_values(array_intersect($selected_types, $allowed));
        if (empty($out['post_types'])) $out['post_types'] = ['post'];
        return $out;
    }

    public static function render_page() {
        if ( ! current_user_can('manage_options')) return;
        $s = Lucetexter_Helpers::get_settings();
        ?>
        <div class="wrap">
            <h1>Lucetexter</h1>
            <form method="post" action="options.php">
                <?php settings_fields('lucetexter_group'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row">OpenAI API Key</th>
                        <td>
                            <input type="password" name="<?php echo esc_attr(LUCETEXTER_OPTIONS_KEY); ?>[openai_api_key]" value="<?php echo esc_attr($s['openai_api_key']); ?>" class="regular-text" />
                            <p class="description">Stored in your database; used server-side via WP HTTP API.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Model</th>
                        <td>
                            <input type="text" name="<?php echo esc_attr(LUCETEXTER_OPTIONS_KEY); ?>[openai_model]" value="<?php echo esc_attr($s['openai_model']); ?>" class="regular-text" />
                            <p class="description">e.g., gpt-5-mini</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">TL;DR Length (sentences)</th>
                        <td><input type="number" min="1" max="6" name="<?php echo esc_attr(LUCETEXTER_OPTIONS_KEY); ?>[tldr_sentences]" value="<?php echo (int)$s['tldr_sentences']; ?>" /></td>
                    </tr>
                    <tr>
                        <th scope="row">Batch Size (per run)</th>
                        <td><input type="number" min="1" name="<?php echo esc_attr(LUCETEXTER_OPTIONS_KEY); ?>[batch]" value="<?php echo (int)$s['batch']; ?>" /></td>
                    </tr>
                    <tr>
                        <th scope="row">Target Post Types</th>
                        <td>
                            <label><input type="checkbox" name="<?php echo esc_attr(LUCETEXTER_OPTIONS_KEY); ?>[post_types][]" value="post" <?php checked(in_array('post', $s['post_types'], true)); ?> /> Posts</label><br>
                            <label><input type="checkbox" name="<?php echo esc_attr(LUCETEXTER_OPTIONS_KEY); ?>[post_types][]" value="product" <?php checked(in_array('product', $s['post_types'], true)); ?> /> Products (WooCommerce)</label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Label &amp; Style</th>
                        <td>
                            <label><input type="checkbox" name="<?php echo esc_attr(LUCETEXTER_OPTIONS_KEY); ?>[add_label]" value="1" <?php checked($s['add_label']); ?> /> Add label</label>
                            <input type="text" name="<?php echo esc_attr(LUCETEXTER_OPTIONS_KEY); ?>[label_text]" value="<?php echo esc_attr($s['label_text']); ?>" />
                            <p class="description">Label appears at the start of the TL;DR box.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Regenerate if TL;DR exists</th>
                        <td>
                            <label><input type="checkbox" name="<?php echo esc_attr(LUCETEXTER_OPTIONS_KEY); ?>[replace_if_exists]" value="1" <?php checked($s['replace_if_exists']); ?> /> Replace existing TL;DR</label>
                        </td>
                    </tr>
                </table>
                <?php submit_button('Save Settings'); ?>
            </form>

            <hr>
            <h2>Manual Run</h2>
            <p>Process one batch immediately using your settings.</p>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="lucetexter_run_now" />
                <?php wp_nonce_field('lucetexter_run_now_nonce'); ?>
                <?php submit_button('Run Now', 'primary'); ?>
            </form>
        </div>
        <?php
    }

    public static function maybe_admin_notice() {
        if (isset($_GET['lucetexter_run']) && (int)$_GET['lucetexter_run'] === 1) {
            echo '<div class="notice notice-success is-dismissible"><p>Lucetexter processed a batch.</p></div>';
        }
    }
}
