<?php
/*
Plugin Name: Instant Emoji Reactions
Plugin URI: https://profiles.wordpress.org/usamakhalid14/
Description: Add emoji reactions to posts, WooCommerce products, and custom post types with built-in analytics for reaction trends and top-performing content.
Version: 1.2.0
Requires at least: 5.0
Requires PHP: 7.4
Author: Usama Khalid
Author URI: https://www.linkedin.com/in/usama-khalid-84677720b/
License: GPL-2.0+
License URI: https://opensource.org/licenses/GPL-2.0
Text Domain: instant-emoji-reactions
*/

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('INSTANT_EMOJI_REACTIONS_VERSION', '1.2.0');

// Enqueue scripts for AJAX
add_action('wp_enqueue_scripts', 'instant_emoji_reactions_enqueue_assets');
function instant_emoji_reactions_enqueue_assets() {
    wp_enqueue_script('emoji-reactions-js', plugin_dir_url(__FILE__) . 'js/emoji-reactions.js', ['jquery'], INSTANT_EMOJI_REACTIONS_VERSION, true);

    // Localize the script with the guest ID if the user is logged out
    wp_localize_script('emoji-reactions-js', 'emojiReactions', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('instant_emoji_reaction_nonce'),
        'guest_id' => instant_emoji_reactions_generate_guest_id()  // Pass the guest ID to the JS script
    ]);

    wp_enqueue_style('emoji-reactions-css', plugin_dir_url(__FILE__) . 'css/emoji-reactions.css', [], INSTANT_EMOJI_REACTIONS_VERSION);
}

// Shortcode to display emoji reactions
function instant_emoji_reactions_shortcode($atts) {
    $post_id = get_the_ID();  // Get the current post ID
    $user_id = is_user_logged_in() ? get_current_user_id() : (isset($_COOKIE['guest_id']) ? sanitize_text_field(wp_unslash($_COOKIE['guest_id'])) : instant_emoji_reactions_generate_guest_id());

    $reactions = get_option('instant_emoji_reactions', ['😀', '😍', '😢', '😡', '👍', '👎']);  // Get the emoji options

    // Get all reactions for this post
    $reaction_meta = get_post_meta($post_id, '_emoji_reactions', true);
    $reaction_counts = [];

    // Initialize reaction counts
    foreach ($reactions as $index => $emoji) {
        $reaction_counts[$index + 1] = 0;
    }

    // Count reactions
    if (is_array($reaction_meta)) {
        foreach ($reaction_meta as $user => $reaction_id) {
            if (isset($reaction_counts[$reaction_id])) {
                $reaction_counts[$reaction_id]++;
            }
        }
    }

    // Get the current user's reaction
    $user_reaction = isset($reaction_meta[$user_id]) ? $reaction_meta[$user_id] : null;

    ob_start();
    echo '<div class="emoji-reactions-container">';
    foreach ($reactions as $index => $emoji) {
        $reaction_id = $index + 1;
        $class = 'emoji-reaction' . ($user_reaction == $reaction_id ? ' active' : ' inactive');
        echo '<span class="' . esc_attr($class) . '" data-post-id="' . esc_attr($post_id) . '" data-reaction-id="' . esc_attr($reaction_id) . '">';
        echo '<span class="emoji">' . esc_html($emoji) . '</span>';
        echo '<div class="reaction-count">' . esc_html($reaction_counts[$reaction_id] ?? 0) . '</div>';
        echo '</span>';
    }
    echo '</div>';
    return ob_get_clean();
}
add_shortcode('instant_emoji_reactions', 'instant_emoji_reactions_shortcode');

// AJAX handler to store emoji reaction
add_action('wp_ajax_store_instant_emoji_reaction', 'instant_emoji_reactions_store_reaction');
add_action('wp_ajax_nopriv_store_instant_emoji_reaction', 'instant_emoji_reactions_store_reaction');

function instant_emoji_reactions_store_reaction() {
    // Verify the nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'instant_emoji_reaction_nonce')) {
        wp_send_json_error('Invalid nonce.');
        return;
    }

    $post_id = isset($_POST['post_id']) ? intval(wp_unslash($_POST['post_id'])) : 0;
    $reaction_id = isset($_POST['reaction_id']) ? sanitize_text_field(wp_unslash($_POST['reaction_id'])) : '';
    $user_id = is_user_logged_in() 
        ? get_current_user_id() 
        : (isset($_COOKIE['guest_id']) ? sanitize_text_field(wp_unslash($_COOKIE['guest_id'])) : instant_emoji_reactions_generate_guest_id());

    if (!$post_id || !$reaction_id) {
        wp_send_json_error('Invalid post or reaction ID.');
        return;
    }

    // Get existing reactions
    $reaction_meta = get_post_meta($post_id, '_emoji_reactions', true);
    if (!is_array($reaction_meta)) {
        $reaction_meta = [];
    }

    // Update or add the user's reaction
    $reaction_meta[$user_id] = $reaction_id;
    update_post_meta($post_id, '_emoji_reactions', $reaction_meta);

    // Clear cached analytics transient so admin counts update quickly
    delete_transient('ier_posts_data');

    // Calculate reaction counts
    $reactions = get_option('instant_emoji_reactions', ['😀', '😍', '😢', '😡', '👍', '👎']);
    $reaction_counts = [];

    foreach ($reactions as $index => $emoji) {
        $reaction_counts[$index + 1] = 0;
    }

    foreach ($reaction_meta as $user => $reaction) {
        if (isset($reaction_counts[$reaction])) {
            $reaction_counts[$reaction]++;
        }
    }

    wp_send_json_success([
        'message' => 'Reaction saved.',
        'reaction_counts' => $reaction_counts
    ]);
}

// Add settings menu for Instant Emoji Reactions in the WordPress dashboard
add_action('admin_menu', 'instant_emoji_reactions_menu');
function instant_emoji_reactions_menu() {
    add_menu_page(
        'Instant Emoji Reactions Settings',
        'Instant Emoji Reactions',
        'manage_options',
        'instant-emoji-reaction-settings',
        'instant_emoji_reactions_settings_page',
        'dashicons-smiley',
        20
    );
    // Analytics submenu (free limited analytics)
    add_submenu_page(
        'instant-emoji-reaction-settings',
        'Emoji Reactions Analytics',
        'Reactions Analytics',
        'manage_options',
        'instant-emoji-reaction-analytics',
        'instant_emoji_reactions_analytics_page'
    );
}

// Add plugin action links (Settings + Rate Us)
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'instant_emoji_reactions_add_action_links');
function instant_emoji_reactions_add_action_links($links) {
    $settings_link = '<a href="admin.php?page=instant-emoji-reaction-settings">Settings</a>';
    $rate_us_link = '<a href="https://wordpress.org/support/plugin/instant-emoji-reactions/reviews/#new-post" target="_blank" rel="noopener noreferrer">Rate Us</a>';

    array_unshift($links, $rate_us_link, $settings_link);

    return $links;
}

// Settings page callback with emoji dropdown
function instant_emoji_reactions_settings_page() {
    if (isset($_POST['instant_emoji_reactions'])) {
        $nonce = isset($_POST['instant_emoji_reactions_nonce']) ? sanitize_text_field(wp_unslash($_POST['instant_emoji_reactions_nonce'])) : '';
        if (empty($nonce) || !wp_verify_nonce($nonce, 'instant_emoji_reactions_nonce_action')) {
            die('Nonce verification failed');
        }

        $instant_emoji_reactions = isset($_POST['instant_emoji_reactions']) ? array_map('sanitize_text_field', wp_unslash($_POST['instant_emoji_reactions'])) : [];
        update_option('instant_emoji_reactions', $instant_emoji_reactions);

        echo '<div class="updated"><p>Emojis updated successfully!</p></div>';
    }

    $reaction_options = ['😀', '😍', '😢', '😡', '👍', '👎', '😊', '😄', '😆', '🤔', '🎉', '🙏', '❤️', '💯', '🙌', '😎', '🤩', '😇', '😮', '🥳', '🤗', '💕', '🔥', '👏', '🥰', '🤝', '😂', '✨', '🎈', '🌟'];
    $reactions = get_option('instant_emoji_reactions', ['😀', '😍', '😢', '😡', '👍', '👎']);

    ?>
    <div class="wrap">
        <h1>Emoji Reactions Settings</h1>
        <form method="post" action="">
            <?php wp_nonce_field('instant_emoji_reactions_nonce_action', 'instant_emoji_reactions_nonce'); ?>
            <table class="form-table">
                <?php foreach ($reactions as $index => $emoji) : ?>
                    <tr>
                        <th scope="row">Emoji <?php echo esc_html($index + 1); ?></th>
                        <td>
                            <select name="instant_emoji_reactions[]">
                                <?php foreach ($reaction_options as $option) : ?>
                                    <option value="<?php echo esc_attr($option); ?>" <?php selected($emoji, $option); ?>>
                                        <?php echo esc_html($option); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
            <?php submit_button('Save Emojis'); ?>
        </form>

        <!-- Instructions for using the shortcode -->
        <div class="emoji-reactions-instructions">
            <h2>How to Use Emoji Reactions on Your Website</h2>
            <p>To display emoji reactions on any post, WooCommerce product, or custom post type, simply add the following shortcode to the content of your post, page, product description, or widget:</p>
            <pre>[instant_emoji_reactions]</pre>
            <p>This shortcode will display the emoji reactions at the location you choose, allowing both logged-in users and guests to react.</p>
        </div>

        <!-- Video Tutorial Section -->
        <div class="emoji-reactions-video-tutorial">
            <h2>Video Tutorial</h2>
            <p>If you're unsure about how to use emoji reactions on your site, please watch the tutorial video below:</p>
            <video width="600" controls>
                <source src="<?php echo esc_url(plugin_dir_url(__FILE__)); ?>video/tutorial.mp4" type="video/mp4">
                Your browser does not support the video tag.
            </video>
        </div>
    </div>
    <?php
}

// Function to generate a random guest ID and store it in a cookie
function instant_emoji_reactions_generate_guest_id() {
    if (!is_user_logged_in()) {
        if (!isset($_COOKIE['guest_id'])) {
            $guest_id = 'guest' . wp_rand(1000000000000, 9999999999999);
            setcookie('guest_id', $guest_id, time() + (365 * DAY_IN_SECONDS), COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true);
            $_COOKIE['guest_id'] = $guest_id;
            return $guest_id;
        } else {
            return sanitize_text_field(wp_unslash($_COOKIE['guest_id']));
        }
    }
    return null;
}

/* ========================================
   WRITE REVIEW ADMIN NOTICE SECTION
   ========================================
   Displays a dismissible admin notice on the plugin settings page
   asking users to write a review on WordPress.org. The notice will
   reappear every 30 days if dismissed, helping to encourage ongoing
   user support and plugin visibility.
   ======================================== */
function instant_emoji_reactions_is_allowed_notice_page() {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
    $screen_id = $screen ? $screen->id : '';

    $allowed_pages = [
        'instant-emoji-reaction-settings',
        'instant-emoji-reaction-analytics',
    ];

    $allowed_screen_ids = [
        'toplevel_page_instant-emoji-reaction-settings',
        'instant-emoji-reaction-settings_page_instant-emoji-reaction-analytics',
    ];

    return in_array($page, $allowed_pages, true) || in_array($screen_id, $allowed_screen_ids, true);
}

// Display the review notice on the plugin settings page
add_action('admin_notices', 'instant_emoji_reactions_write_review_notice');
function instant_emoji_reactions_write_review_notice() {
    // Check if user has dismissed this notice
    $last_dismissed = get_user_meta(get_current_user_id(), 'instant_emoji_reactions_review_notice_dismissed', true);
    
    if ($last_dismissed) {
        // If dismissed, check if 15 days have passed
        $days_passed = (time() - intval($last_dismissed)) / (60 * 60 * 24);
        if ($days_passed < 15) {
            return; // Less than 15 days have passed, don't show
        }
        // 15 days have passed, show the notice again
    }

    if (!instant_emoji_reactions_is_allowed_notice_page()) {
        return;
    }

    ?>
    <div class="notice notice-info is-dismissible instant-emoji-reactions-notice" data-notice="review">
        <p>
            <strong>Help Us Grow! 🚀</strong><br>
            If you're enjoying the <strong>Instant Emoji Reactions</strong> plugin, we'd love your support! 
            <a href="https://wordpress.org/support/plugin/instant-emoji-reactions/reviews/#new-post" target="_blank" rel="noopener noreferrer">Write a review</a> 
            on WordPress.org to help other users discover this amazing plugin.
        </p>
    </div>
    <?php
}

// Enqueue script and admin styles for dismissing the notice
add_action('admin_enqueue_scripts', 'instant_emoji_reactions_admin_enqueue');
function instant_emoji_reactions_admin_enqueue() {
    if (!instant_emoji_reactions_is_allowed_notice_page()) {
        return;
    }

    wp_enqueue_style('instant-emoji-reactions-admin', plugin_dir_url(__FILE__) . 'css/admin-notice.css', [], INSTANT_EMOJI_REACTIONS_VERSION);
    wp_enqueue_script('instant-emoji-reactions-admin', plugin_dir_url(__FILE__) . 'js/admin-notice.js', ['jquery'], INSTANT_EMOJI_REACTIONS_VERSION, true);
    wp_localize_script('instant-emoji-reactions-admin', 'instantEmojiAdmin', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('instant_emoji_reactions_admin_nonce')
    ]);
}

// AJAX handler to dismiss the review notice
add_action('wp_ajax_dismiss_instant_emoji_reactions_notice', 'instant_emoji_reactions_dismiss_notice');
function instant_emoji_reactions_dismiss_notice() {
    // Verify nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'instant_emoji_reactions_admin_nonce')) {
        wp_send_json_error('Invalid nonce');
        return;
    }

    // Store the dismissal timestamp in user meta
    update_user_meta(get_current_user_id(), 'instant_emoji_reactions_review_notice_dismissed', time());
    wp_send_json_success('Notice dismissed');
}

// Analytics admin page (free, limited)
function instant_emoji_reactions_analytics_page() {
    $posts_data = instant_emoji_reactions_get_posts_data();

    // Per-post totals ordered by post ID descending, with a maximum of 10 rows.
    usort($posts_data, function($a, $b) {
        return $b['id'] - $a['id'];
    });
    $per_post_rows = array_slice($posts_data, 0, 10);

    // Top posts ordered by total reactions descending, with a maximum of 5 rows.
    $top_posts = $posts_data;
    usort($top_posts, function($a, $b) {
        return $b['total'] - $a['total'];
    });
    $top_posts = array_slice($top_posts, 0, 5);

    $site_total = 0;
    $emoji_site_counts = [];
    foreach ($posts_data as $p) {
        $site_total += $p['total'];
        foreach ($p['breakdown'] as $rid => $c) {
            if (! isset($emoji_site_counts[$rid])) $emoji_site_counts[$rid] = 0;
            $emoji_site_counts[$rid] += $c;
        }
    }

    ?>
    <div class="wrap">
        <h1 class="wp-heading-inline">Emoji Reactions Analytics</h1>
        <a href="https://wordpress.org/support/plugin/instant-emoji-reactions/reviews/#new-post"
            target="_blank"
            rel="noopener noreferrer"
            class="page-title-action">
                ⭐ Leave a Review
        </a>
        <hr class="wp-header-end">

        <h2>Summary</h2>
        <div style="display:flex;gap:20px;margin-bottom:12px;">
            <div style="border:1px solid #ddd;background:#fff;padding: 15px 20px;border-radius: 20px;text-align: center;">
                <h3>Total Reactions</h3>
                <p style="font-size:20px;"><strong><?php echo intval($site_total); ?></strong></p>
                <p>Across the entire website</p>
            </div>
            <div style="border:1px solid #ddd;background:#fff;padding: 15px 20px;border-radius: 20px;text-align: center;">
                <h3>Tracked Posts</h3>
                <p style="font-size:20px;"><strong><?php echo intval(count($posts_data)); ?></strong></p>
                <p>Across the entire website</p>
            </div>
        </div>

        <h2 style="margin-top:24px;">Popular Items <span style=" font-size: 10px; color: gray; ">(Limited to 5 items on Free plan)</span></h2>
        <table class="widefat" style="margin-top:12px;" id="ier_top_posts_table">
            <thead>
                <tr>
                    <th>Post Title</th>
                    <th>Post URL</th>
                    <th style="width:120px;text-align:right;">Reactions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($top_posts as $index => $p) : ?>
                    <tr style="background-color: <?php echo $index % 2 === 0 ? '#f9f9f9' : '#ffffff'; ?>;">
                        <td><?php echo esc_html($p['title']); ?></td>
                        <td><a href="<?php echo esc_url($p['permalink']); ?>" target="_blank"><?php echo esc_html($p['permalink']); ?></a></td>
                        <td style="text-align:right;"><?php echo intval($p['total']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h2 style="margin-top:24px;">Recent Item Reactions <span style=" font-size: 10px; color: gray; ">(Limited to 10 items on Free plan)</span></h2>
        <table class="widefat" style="margin-top:12px;">
            <thead>
                <tr>
                    <th>Post Title</th>
                    <th>Post URL</th>
                    <th style="width:120px;text-align:right;">Reactions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($per_post_rows as $index => $p) : ?>
                    <tr style="background-color: <?php echo $index % 2 === 0 ? '#f9f9f9' : '#ffffff'; ?>;">
                        <td><?php echo esc_html($p['title']); ?></td>
                        <td><a href="<?php echo esc_url($p['permalink']); ?>" target="_blank"><?php echo esc_html($p['permalink']); ?></a></td>
                        <td style="text-align:right;"><?php echo intval($p['total']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    </div>

    <?php
}

// Helper: gather posts data with totals and breakdowns
function instant_emoji_reactions_get_posts_data() {
    // Use a short transient cache to avoid heavy repeated queries on large sites
    $cached = get_transient('ier_posts_data');
    if ($cached !== false) {
        return $cached;
    }

    $posts = get_posts([
        'post_type' => 'any',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'meta_key' => '_emoji_reactions'
    ]);

    $reaction_options = get_option('instant_emoji_reactions', ['😀', '😍', '😢', '😡', '👍', '👎']);
    $posts_data = [];

    foreach ($posts as $post) {
        $meta = get_post_meta($post->ID, '_emoji_reactions', true);
        if (!is_array($meta)) continue;
        $counts = [];
        $total = 0;
        foreach ($meta as $user => $reaction) {
            // Support both scalar and array entry formats
            if (is_array($reaction)) {
                $rid = isset($reaction['reaction']) ? $reaction['reaction'] : (is_numeric($reaction[0]) ? $reaction[0] : null);
            } else {
                $rid = $reaction;
            }
            if (!$rid) continue;
            if (!isset($counts[$rid])) $counts[$rid] = 0;
            $counts[$rid]++;
            $total++;
        }

        $posts_data[] = [
            'id' => $post->ID,
            'title' => get_the_title($post),
            'permalink' => get_permalink($post),
            'total' => $total,
            'breakdown' => $counts
        ];
    }

    // Cache results for 5 minutes
    set_transient('ier_posts_data', $posts_data, 5 * MINUTE_IN_SECONDS);
    return $posts_data;
}
