<?php
if (!defined('ABSPATH'))
    exit;

class AI_SEO_Title_Admin
{

    public function __construct()
    {
        add_action('admin_enqueue_scripts', [$this, 'enqueue_scripts']);
        add_action('wp_ajax_generate_ai_seo_title', [$this, 'ajax_generate_seo_title']);
        add_action('wp_ajax_replace_yoast_title', [$this, 'ajax_replace_yoast_title']);
        add_action('wp_ajax_save_ai_title', [$this, 'ajax_save_ai_title']);
        add_action('wp_ajax_ai_seo_search', [$this, 'ajax_search_titles']);
        add_action('admin_menu', [$this, 'add_admin_page']);
    }

    public function add_admin_page()
    {
        add_menu_page(
            'AI SEO Titles',
            'AI SEO Titles',
            'manage_options',
            'ai-seo-titles',
            [$this, 'render_admin_page'],
            'dashicons-admin-generic',
            80
        );
    }

    public function render_admin_page()
    {
        echo '<div class="wrap"><h1>AI SEO Titles</h1>';
        echo '<div style="margin-bottom:15px;">
                <label>Search by Title: </label>
                <input type="text" id="ai-seo-title-search" placeholder="Enter title...">
              </div>';
        echo '<div id="ai-seo-title-results">';

        $this->render_posts_table(get_posts([
            'post_type' => ['post', 'page'],
            'posts_per_page' => 20,
            'offset' => 0
        ]));

        echo '</div></div>';
    }

    private function render_posts_table($posts)
    {
        echo '<table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr><th>Post ID</th><th>Title</th><th>Yoast SEO Title</th><th>AI Title</th><th>Actions</th></tr></thead><tbody>';

        foreach ($posts as $post) {
            $yoast_title = get_post_meta($post->ID, '_yoast_wpseo_title', true);
            echo '<tr data-post-id="' . $post->ID . '">';
            echo '<td>' . $post->ID . '</td>';
            echo '<td>' . $post->post_title . '</td>';
            echo '<td class="yoast-title">' . $yoast_title . '</td>';
            echo '<td class="ai-title"></td>';
            echo '<td>
                    <button class="button generate-title">Generate</button>
                    <button class="button replace-title">Replace Yoast</button>
                    <button class="button save-title">Save</button>
                    <label style="margin-left:5px;"><input type="checkbox" class="replace-post-title" /> Replace Post Title</label>
                  </td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
    }

    public function enqueue_scripts($hook)
    {
        if ($hook !== 'toplevel_page_ai-seo-titles')
            return;
        wp_enqueue_script('ai-seo-title-js', AI_SEO_TITLE_URL . 'assets/js/ai-seo-title.js', ['jquery'], '1.0', true);
        wp_localize_script('ai-seo-title-js', 'AI_SEO_Title', ['ajaxurl' => admin_url('admin-ajax.php')]);
    }

    public function ajax_generate_seo_title()
    {
        if (!isset($_POST['post_id']))
            wp_die('No post ID');
        $post_id = intval($_POST['post_id']);
        $generator = new AI_SEO_Title();
        echo $generator->generate_and_save($post_id);
        wp_die();
    }

    public function ajax_replace_yoast_title()
    {
        if (!isset($_POST['post_id'], $_POST['new_title']))
            wp_die('Invalid request');
        $post_id = intval($_POST['post_id']);
        $new_title = sanitize_text_field($_POST['new_title']);
        $old_title = get_post_meta($post_id, '_yoast_wpseo_title', true);
        update_post_meta($post_id, '_yoast_wpseo_title', $new_title);
        $generator = new AI_SEO_Title();
        $generator->save_history($post_id, $old_title, $new_title);
        echo 'success';
        wp_die();
    }

    public function ajax_save_ai_title()
    {
        if (!isset($_POST['post_id'], $_POST['new_title']))
            wp_die('Invalid request');
        $post_id = intval($_POST['post_id']);
        $new_title = sanitize_text_field($_POST['new_title']);
        $replace_post_title = isset($_POST['replace_post_title']) && $_POST['replace_post_title'] == 1;

        $old_yoast = get_post_meta($post_id, '_yoast_wpseo_title', true);
        update_post_meta($post_id, '_yoast_wpseo_title', $new_title);

        if ($replace_post_title) {
            wp_update_post(['ID' => $post_id, 'post_title' => $new_title]);
        }

        $generator = new AI_SEO_Title();
        $generator->save_history($post_id, $old_yoast, $new_title);

        echo 'success';
        wp_die();
    }

    public function ajax_search_titles()
    {
        if (!isset($_POST['search']))
            wp_die('No search term');
        $search = sanitize_text_field($_POST['search']);

        $posts = get_posts([
            'post_type' => ['post', 'page'],
            's' => $search,
            'posts_per_page' => 50
        ]);

        ob_start();
        $this->render_posts_table($posts);
        echo ob_get_clean();
        wp_die();
    }
}