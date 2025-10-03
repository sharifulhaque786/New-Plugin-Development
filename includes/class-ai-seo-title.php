<?php
if (!defined('ABSPATH'))
    exit;

class AI_SEO_Title
{

    public function __construct()
    {
        register_activation_hook(__FILE__, [$this, 'create_history_table']);
        add_action('save_post', [$this, 'generate_ai_seo_title'], 20, 2);
    }

    public function create_history_table()
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ai_seo_title_history';
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id BIGINT(20) NOT NULL AUTO_INCREMENT,
            post_id BIGINT(20) NOT NULL,
            old_title TEXT,
            new_title TEXT,
            generated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    public function generate_ai_seo_title($post_id, $post)
    {
        if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id))
            return;
        $this->generate_and_save($post_id);
    }

    public function generate_and_save($post_id)
    {
        $post_title = get_the_title($post_id);
        $old_title = get_post_meta($post_id, '_yoast_wpseo_title', true);
        $new_title = $this->call_openai($post_title);

        if (empty($new_title))
            $new_title = $post_title . ' | ' . get_bloginfo('name');

        update_post_meta($post_id, '_yoast_wpseo_title', $new_title);
        $this->save_history($post_id, $old_title, $new_title);

        return $new_title;
    }

    public function save_history($post_id, $old, $new)
    {
        global $wpdb;
        $table = $wpdb->prefix . 'ai_seo_title_history';
        $wpdb->insert($table, [
            'post_id' => $post_id,
            'old_title' => $old,
            'new_title' => $new,
            'generated_at' => current_time('mysql')
        ]);
    }

    private function call_openai($post_title)
    {
        $api_key = 'YOUR_OPENAI_API_KEY'; // Replace with your OpenAI API key
        $prompt = "Generate a short, SEO-friendly title for this page: \"$post_title\"";

        $data = [
            'model' => 'gpt-4',
            'messages' => [
                ['role' => 'system', 'content' => 'You are a helpful SEO assistant.'],
                ['role' => 'user', 'content' => $prompt]
            ],
            'max_tokens' => 20
        ];

        $ch = curl_init('https://api.openai.com/v1/chat/completions');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $api_key
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        $response = curl_exec($ch);
        curl_close($ch);

        if ($response) {
            $result = json_decode($response, true);
            if (isset($result['choices'][0]['message']['content'])) {
                return trim($result['choices'][0]['message']['content']);
            }
        }

        return false;
    }
}