<?php
if ( ! defined('ABSPATH') ) exit;

class SummaryGenerator {

    public static function summarize($post, $settings) {
        $api_key = $settings['openai_api_key'];
        if (empty($api_key)) return new WP_Error('no_api_key', 'OpenAI API key missing.');

        $model  = $settings['openai_model'];
        $sentences = (int)$settings['tldr_sentences'];

        // Prepare source text (strip tags but keep some punctuation; limit length to control tokens)
        $source = wp_strip_all_tags($post->post_content, true);
        $source = preg_replace('/\s+/', ' ', $source);
        $source = mb_substr($source, 0, 6000); // ~safe clamp

        $prompt = "You are a helpful copywriter. Produce a concise TL;DR of the following page content in {$sentences} sentence(s). 
- Be clear and direct.
- No markdown, no headings, no bullets.
- Avoid hype; focus on main value and key outcome.
- Keep it readable for skimmers.

CONTENT:
{$source}";

        $body = [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => 'You produce crisp, accurate TL;DR summaries.'],
                ['role' => 'user',   'content' => $prompt],
            ],
            'max_completion_tokens'  => 5000,
        ];

        $resp = wp_remote_post('https://api.openai.com/v1/chat/completions', [
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type'  => 'application/json',
            ],
            'body'    => wp_json_encode($body),
            'timeout' => 45,
        ]);

        if (is_wp_error($resp)) return $resp;

        $code = wp_remote_retrieve_response_code($resp);
        $data = json_decode(wp_remote_retrieve_body($resp), true);

        if ($code !== 200 || empty($data['choices'][0]['message']['content'])) {
            return new WP_Error('openai_failed', 'OpenAI response error.');
        }
        $summary = trim($data['choices'][0]['message']['content']);
        return $summary;
    }
}
