<?php
/*
Plugin Name: Instant Emoji Reactions
Plugin URI: https://profiles.wordpress.org/usamakhalid14/
Description: Add emoji reactions to posts, WooCommerce products, and custom post types with built-in analytics for reaction trends and top-performing content.
Version: 1.4.2
Requires at least: 5.0
Requires PHP: 7.4
Author: Usama Khalid
Author URI: https://www.linkedin.com/in/usama-khalid-84677720b/
License: GPL-2.0+
License URI: https://opensource.org/licenses/GPL-2.0
Text Domain: instant-emoji-reactions
*/

if ( ! function_exists( 'instant_emoji_reactions_fs' ) ) {
	/**
	 * Freemius SDK helper (free wp.org plugin).
	 *
	 * @return Freemius
	 */
	function instant_emoji_reactions_fs() {
		global $instant_emoji_reactions_fs;

		if ( ! isset( $instant_emoji_reactions_fs ) ) {
			require_once dirname( __FILE__ ) . '/vendor/freemius/start.php';

			$instant_emoji_reactions_fs = fs_dynamic_init(
				array(
					'id'                  => '32816',
					'slug'                => 'instant-emoji-reactions',
					'premium_slug'        => 'instant-emoji-reactions-pro',
					'type'                => 'plugin',
					'public_key'          => 'pk_0cdc615551b9561667bee672d5d2c',
					'is_premium'          => false,
					'has_premium_version' => true,
					'has_addons'          => false,
					'has_paid_plans'      => true,
					'is_org_compliant'    => true,
					// Skip the Allow/Skip opt-in screen; keep pricing, checkout, and upgrades.
					'anonymous_mode'      => true,
					'parallel_activation' => array(
						'enabled'                  => true,
						'premium_version_basename' => 'instant-emoji-reactions-pro/instant-emoji-reactions-pro.php',
					),
					'menu'                => array(
						'slug'       => 'instant-emoji-reaction-settings',
						'first-path' => 'admin.php?page=instant-emoji-reaction-settings',
						'contact'    => false,
						'support'    => false,
					),
				)
			);
		}

		return $instant_emoji_reactions_fs;
	}

	instant_emoji_reactions_fs();
	do_action( 'instant_emoji_reactions_fs_loaded' );
}

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once plugin_dir_path( __FILE__ ) . 'includes/freemius-init.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/post-type-helpers.php';

// Define plugin constants
define('INSTANT_EMOJI_REACTIONS_VERSION', '1.4.2');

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

/**
 * Check whether a post already has a manually placed reactions shortcode.
 *
 * Uses raw post content so detection still works after do_shortcode runs.
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function instant_emoji_reactions_post_has_manual_shortcode($post_id = 0) {
    if (!$post_id) {
        $post_id = get_the_ID();
    }

    if (!$post_id) {
        return false;
    }

    $post_content = get_post_field('post_content', $post_id);

    if (!is_string($post_content) || '' === $post_content) {
        return false;
    }

    if (has_shortcode($post_content, 'instant_emoji_reactions')) {
        return true;
    }

    // Gutenberg shortcode block and other block-editor variations.
    if (false !== strpos($post_content, '[instant_emoji_reactions')) {
        return true;
    }

    return false;
}

/**
 * Check whether reactions output is already present in filtered content.
 *
 * @param string $content Filtered post content.
 * @return bool
 */
function instant_emoji_reactions_content_has_reactions($content) {
    if (!is_string($content) || '' === $content) {
        return false;
    }

    if (has_shortcode($content, 'instant_emoji_reactions')) {
        return true;
    }

    return false !== strpos($content, 'emoji-reactions-container');
}

/**
 * Automatically append emoji reactions to post content when enabled.
 *
 * @param string $content Post content.
 * @return string Filtered content with reactions appended or prepended.
 */
function instant_emoji_reactions_auto_append_content($content) {
    if (is_admin()) {
        return $content;
    }

    if (!get_option('instant_emoji_reactions_auto_display', false)) {
        return $content;
    }

    if (!is_singular() || !in_the_loop() || !is_main_query()) {
        return $content;
    }

    if (!instant_emoji_reactions_is_public_facing_post(get_queried_object_id())) {
        return $content;
    }

    $post_types = get_option('instant_emoji_reactions_auto_post_types', array('post'));
    if (!is_array($post_types) || empty($post_types)) {
        return $content;
    }

    $current_type = get_post_type();
    if (!in_array($current_type, $post_types, true)) {
        return $content;
    }

    // Manual shortcode in the editor takes priority over automatic placement.
    if (instant_emoji_reactions_post_has_manual_shortcode() || instant_emoji_reactions_content_has_reactions($content)) {
        return $content;
    }

    $reactions_html = instant_emoji_reactions_shortcode(array());
    $position = get_option('instant_emoji_reactions_auto_position', 'after');

    if ('before' === $position) {
        return $reactions_html . $content;
    }

    return $content . $reactions_html;
}
add_filter('the_content', 'instant_emoji_reactions_auto_append_content', 99);

// AJAX handler to store emoji reaction
add_action('wp_ajax_store_instant_emoji_reaction', 'instant_emoji_reactions_store_reaction');
add_action('wp_ajax_nopriv_store_instant_emoji_reaction', 'instant_emoji_reactions_store_reaction');

// Fresh reaction state for cached pages (counts, user vote, nonce).
add_action('wp_ajax_get_instant_emoji_reactions_state', 'instant_emoji_reactions_get_state');
add_action('wp_ajax_nopriv_get_instant_emoji_reactions_state', 'instant_emoji_reactions_get_state');

/**
 * Return live reaction counts / user vote / fresh nonce after page load.
 *
 * Read-only and intentionally nonce-free: pages served from a static cache
 * may carry an expired nonce, so this endpoint also returns a fresh one
 * for subsequent reaction submissions.
 */
function instant_emoji_reactions_get_state() {
    $raw_ids = isset($_POST['post_ids']) ? sanitize_text_field(wp_unslash($_POST['post_ids'])) : '';
    $ids     = array_filter(array_map('absint', explode(',', $raw_ids)));
    $ids     = array_slice(array_unique($ids), 0, 20);

    if (empty($ids)) {
        wp_send_json_error('Invalid request.');
        return;
    }

    $user_id = is_user_logged_in()
        ? get_current_user_id()
        : (isset($_COOKIE['guest_id']) ? sanitize_text_field(wp_unslash($_COOKIE['guest_id'])) : instant_emoji_reactions_generate_guest_id());

    $reactions = get_option('instant_emoji_reactions', ['😀', '😍', '😢', '😡', '👍', '👎']);
    $items     = [];

    foreach ($ids as $post_id) {
        if (!$post_id || !get_post($post_id)) {
            continue;
        }

        $reaction_meta = get_post_meta($post_id, '_emoji_reactions', true);
        if (!is_array($reaction_meta)) {
            $reaction_meta = [];
        }

        $reaction_counts = [];
        foreach ($reactions as $index => $emoji) {
            $reaction_counts[$index + 1] = 0;
        }

        foreach ($reaction_meta as $user => $reaction_id) {
            if (isset($reaction_counts[$reaction_id])) {
                $reaction_counts[$reaction_id]++;
            }
        }

        $user_reaction = isset($reaction_meta[$user_id]) ? (int) $reaction_meta[$user_id] : null;
        if ($user_reaction && !isset($reaction_counts[$user_reaction])) {
            $user_reaction = null;
        }

        $items[$post_id] = [
            'user_reaction'   => $user_reaction,
            'reaction_counts' => $reaction_counts,
        ];
    }

    wp_send_json_success([
        'items' => $items,
        'nonce' => wp_create_nonce('instant_emoji_reaction_nonce'),
    ]);
}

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
    $rate_us_link  = '<a href="https://wordpress.org/support/plugin/instant-emoji-reactions/reviews/#new-post" target="_blank" rel="noopener noreferrer">Rate Us</a>';

    array_unshift($links, $rate_us_link, $settings_link);

    return $links;
}

/**
 * Register Display Settings via the WordPress Settings API.
 */
add_action('admin_init', 'instant_emoji_reactions_register_display_settings');
function instant_emoji_reactions_register_display_settings() {
    register_setting(
        'instant_emoji_reactions_display_settings',
        'instant_emoji_reactions_auto_display',
        array(
            'type'              => 'boolean',
            'default'           => false,
            'sanitize_callback' => 'instant_emoji_reactions_sanitize_auto_display',
        )
    );

    register_setting(
        'instant_emoji_reactions_display_settings',
        'instant_emoji_reactions_auto_post_types',
        array(
            'type'              => 'array',
            'default'           => array('post'),
            'sanitize_callback' => 'instant_emoji_reactions_sanitize_auto_post_types',
        )
    );

    register_setting(
        'instant_emoji_reactions_display_settings',
        'instant_emoji_reactions_auto_position',
        array(
            'type'              => 'string',
            'default'           => 'after',
            'sanitize_callback' => 'instant_emoji_reactions_sanitize_auto_position',
        )
    );

    add_settings_section(
        'instant_emoji_reactions_display_section',
        __('Display Settings', 'instant-emoji-reactions'),
        'instant_emoji_reactions_display_section_callback',
        'instant-emoji-reaction-settings'
    );

    add_settings_field(
        'instant_emoji_reactions_auto_display',
        __('Automatically display reactions', 'instant-emoji-reactions'),
        'instant_emoji_reactions_auto_display_field_callback',
        'instant-emoji-reaction-settings',
        'instant_emoji_reactions_display_section'
    );

    add_settings_field(
        'instant_emoji_reactions_auto_post_types',
        __('Post types', 'instant-emoji-reactions'),
        'instant_emoji_reactions_auto_post_types_field_callback',
        'instant-emoji-reaction-settings',
        'instant_emoji_reactions_display_section'
    );

    add_settings_field(
        'instant_emoji_reactions_auto_position',
        __('Position', 'instant-emoji-reactions'),
        'instant_emoji_reactions_auto_position_field_callback',
        'instant-emoji-reaction-settings',
        'instant_emoji_reactions_display_section'
    );
}

/**
 * Sanitize the auto-display enabled setting.
 *
 * @param mixed $value Submitted value.
 * @return bool
 */
function instant_emoji_reactions_sanitize_auto_display($value) {
    return (bool) $value;
}

/**
 * Sanitize selected post types against public post types.
 *
 * @param mixed $value Submitted post type slugs.
 * @return array
 */
function instant_emoji_reactions_sanitize_auto_post_types($value) {
    if (!is_array($value)) {
        $value = array();
    }

    $public_types = array_keys(instant_emoji_reactions_get_public_post_types());
    $sanitized    = array();

    foreach ($value as $type) {
        $type = sanitize_key($type);
        if (in_array($type, $public_types, true)) {
            $sanitized[] = $type;
        }
    }

    $sanitized = array_unique($sanitized);

    // When auto-display is enabled but no post types were selected, default to posts.
    if (empty($sanitized) && !empty($_POST['instant_emoji_reactions_auto_display'])) {
        $sanitized = array('post');
    }

    return $sanitized;
}

/**
 * Sanitize the reactions position setting.
 *
 * @param mixed $value Submitted position value.
 * @return string
 */
function instant_emoji_reactions_sanitize_auto_position($value) {
    $allowed = array('before', 'after');
    $value   = sanitize_key($value);

    return in_array($value, $allowed, true) ? $value : 'after';
}

/**
 * Display Settings section description.
 */
function instant_emoji_reactions_display_section_callback() {
    echo '<p>' . esc_html__(
        'Choose where emoji reactions appear automatically. You can still use the shortcode for manual placement. If a post already contains the shortcode, automatic placement is skipped for that post.',
        'instant-emoji-reactions'
    ) . '</p>';
}

/**
 * Render the auto-display checkbox field.
 */
function instant_emoji_reactions_auto_display_field_callback() {
    $enabled = (bool) get_option('instant_emoji_reactions_auto_display', false);
    ?>
    <input type="hidden" name="instant_emoji_reactions_auto_display" value="0" />
    <label for="instant_emoji_reactions_auto_display">
        <input
            type="checkbox"
            name="instant_emoji_reactions_auto_display"
            id="instant_emoji_reactions_auto_display"
            value="1"
            <?php checked($enabled); ?>
        />
        <?php esc_html_e('Automatically display reactions on selected post types', 'instant-emoji-reactions'); ?>
    </label>
    <p class="description">
        <?php esc_html_e('When enabled, reactions are added without using the shortcode.', 'instant-emoji-reactions'); ?>
    </p>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var toggle = document.getElementById('instant_emoji_reactions_auto_display');
        if (!toggle) {
            return;
        }

        function getDependentRows() {
            var rows = [];
            document.querySelectorAll('.ier-auto-display-option').forEach(function (el) {
                var row = el.closest('tr');
                if (row) {
                    rows.push(row);
                }
            });
            return rows;
        }

        function updateVisibility() {
            getDependentRows().forEach(function (row) {
                row.style.display = toggle.checked ? '' : 'none';
            });
        }

        function setPostTypeDefaults() {
            if (!toggle.checked) {
                return;
            }

            var wrapper = document.getElementById('instant_emoji_reactions_post_types_wrapper');
            if (!wrapper) {
                return;
            }

            var checkboxes = wrapper.querySelectorAll('input[type="checkbox"]');
            var hasSelection = false;

            checkboxes.forEach(function (checkbox) {
                if (checkbox.checked) {
                    hasSelection = true;
                }
            });

            if (!hasSelection) {
                checkboxes.forEach(function (checkbox) {
                    if (checkbox.value === 'post') {
                        checkbox.checked = true;
                    }
                });
            }
        }

        toggle.addEventListener('change', function () {
            updateVisibility();
            setPostTypeDefaults();
        });

        updateVisibility();
    });
    </script>
    <?php
}

/**
 * Render post type checkboxes for automatic placement.
 */
function instant_emoji_reactions_auto_post_types_field_callback() {
    $enabled        = (bool) get_option('instant_emoji_reactions_auto_display', false);
    $selected_types = get_option('instant_emoji_reactions_auto_post_types', array('post'));

    if (!is_array($selected_types)) {
        $selected_types = array();
    }

    if ($enabled && empty($selected_types)) {
        $selected_types = array('post');
    }

    $post_types = instant_emoji_reactions_get_public_post_types();
    ?>
    <fieldset id="instant_emoji_reactions_post_types_wrapper" class="ier-auto-display-option">
        <legend class="screen-reader-text">
            <?php esc_html_e('Post types', 'instant-emoji-reactions'); ?>
        </legend>
        <?php if (empty($post_types)) : ?>
            <p><?php esc_html_e('No public post types found.', 'instant-emoji-reactions'); ?></p>
        <?php else : ?>
            <div class="ier-post-type-list">
            <?php foreach ($post_types as $post_type) : ?>
                <label class="ier-checkbox-label">
                    <input
                        type="checkbox"
                        name="instant_emoji_reactions_auto_post_types[]"
                        value="<?php echo esc_attr($post_type->name); ?>"
                        <?php checked(in_array($post_type->name, $selected_types, true)); ?>
                    />
                    <?php echo esc_html($post_type->labels->singular_name); ?>
                    <span class="description">(<?php echo esc_html($post_type->name); ?>)</span>
                </label>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <p class="description">
            <?php esc_html_e('Only public-facing content types are listed. Builder templates, forms, and similar internal types are excluded.', 'instant-emoji-reactions'); ?>
        </p>
    </fieldset>
    <?php
}

/**
 * Render the reactions position field.
 */
function instant_emoji_reactions_auto_position_field_callback() {
    $position = get_option('instant_emoji_reactions_auto_position', 'after');
    ?>
    <fieldset class="ier-auto-display-option ier-position-options">
        <legend class="screen-reader-text">
            <?php esc_html_e('Position', 'instant-emoji-reactions'); ?>
        </legend>
        <label class="ier-radio-label">
            <input
                type="radio"
                name="instant_emoji_reactions_auto_position"
                value="before"
                <?php checked($position, 'before'); ?>
            />
            <?php esc_html_e('Before Content', 'instant-emoji-reactions'); ?>
        </label>
        <label class="ier-radio-label">
            <input
                type="radio"
                name="instant_emoji_reactions_auto_position"
                value="after"
                <?php checked($position, 'after'); ?>
            />
            <?php esc_html_e('After Content', 'instant-emoji-reactions'); ?>
        </label>
    </fieldset>
    <?php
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

        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Emojis updated successfully!', 'instant-emoji-reactions') . '</p></div>';
    }

    if (
        current_user_can('manage_options')
        && isset($_GET['settings-updated'])
        && 'true' === sanitize_text_field(wp_unslash($_GET['settings-updated']))
    ) {
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Display settings updated successfully!', 'instant-emoji-reactions') . '</p></div>';
    }

    $reaction_options = ['😀', '😍', '😢', '😡', '👍', '👎', '😊', '😄', '😆', '🤔', '🎉', '🙏', '❤️', '💯', '🙌', '😎', '🤩', '😇', '😮', '🥳', '🤗', '💕', '🔥', '👏', '🥰', '🤝', '😂', '✨', '🎈', '🌟'];
    $reactions = get_option('instant_emoji_reactions', ['😀', '😍', '😢', '😡', '👍', '👎']);

    ?>
    <div class="wrap ier-admin-wrap">
        <div class="ier-admin-header">
            <h1 class="wp-heading-inline"><?php esc_html_e('Emoji Reactions Settings', 'instant-emoji-reactions'); ?></h1>
            <span class="ier-admin-header-actions">
                <a class="page-title-action" href="<?php echo esc_url( instant_emoji_reactions_get_upgrade_url() ); ?>">
                    <span class="dashicons dashicons-awards" aria-hidden="true"></span>
                    <?php esc_html_e('Upgrade to Pro', 'instant-emoji-reactions'); ?>
                </a>
            </span>
            <hr class="wp-header-end">
            <p class="ier-admin-subtitle">
                <?php esc_html_e('Configure your reaction emojis, automatic placement, and display options.', 'instant-emoji-reactions'); ?>
            </p>
        </div>

        <div class="ier-admin-section">
            <div class="ier-admin-section__header">
                <h2><?php esc_html_e('Emoji Configuration', 'instant-emoji-reactions'); ?></h2>
                <p><?php esc_html_e('Choose which emojis visitors can use when reacting to your content.', 'instant-emoji-reactions'); ?></p>
            </div>
            <div class="ier-admin-section__body">
                <form method="post" action="">
                    <?php wp_nonce_field('instant_emoji_reactions_nonce_action', 'instant_emoji_reactions_nonce'); ?>
                    <div class="ier-emoji-grid">
                        <?php foreach ($reactions as $index => $emoji) : ?>
                            <div class="ier-emoji-grid__item">
                                <label for="ier-emoji-<?php echo esc_attr($index); ?>">
                                    <?php
                                    printf(
                                        /* translators: %d: emoji slot number */
                                        esc_html__('Emoji %d', 'instant-emoji-reactions'),
                                        intval($index + 1)
                                    );
                                    ?>
                                </label>
                                <select name="instant_emoji_reactions[]" id="ier-emoji-<?php echo esc_attr($index); ?>">
                                    <?php foreach ($reaction_options as $option) : ?>
                                        <option value="<?php echo esc_attr($option); ?>" <?php selected($emoji, $option); ?>>
                                            <?php echo esc_html($option); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php submit_button(__('Save Emojis', 'instant-emoji-reactions')); ?>
                </form>
            </div>
        </div>

        <div class="ier-admin-section">
            <div class="ier-admin-section__header">
                <h2><?php esc_html_e('Display Settings', 'instant-emoji-reactions'); ?></h2>
                <p><?php esc_html_e('Choose where emoji reactions appear automatically. You can still use the shortcode for manual placement. If a post already contains the shortcode, automatic placement is skipped for that post.', 'instant-emoji-reactions'); ?></p>
            </div>
            <div class="ier-admin-section__body">
                <form method="post" action="options.php" class="ier-display-settings-form">
                    <?php
                    settings_fields('instant_emoji_reactions_display_settings');
                    do_settings_sections('instant-emoji-reaction-settings');
                    submit_button(__('Save Display Settings', 'instant-emoji-reactions'));
                    ?>
                </form>
            </div>
        </div>

        <div class="ier-admin-section ier-admin-section--help">
            <div class="ier-admin-section__header">
                <h2><?php esc_html_e('How to Use Emoji Reactions', 'instant-emoji-reactions'); ?></h2>
                <p><?php esc_html_e('Display reactions automatically or place them manually with a shortcode.', 'instant-emoji-reactions'); ?></p>
            </div>
            <div class="ier-admin-section__body">
                <p><?php esc_html_e('To display emoji reactions on any post, WooCommerce product, or custom post type, you can either:', 'instant-emoji-reactions'); ?></p>
                <ul>
                    <li><?php esc_html_e('Enable automatic display in the Display Settings section above and choose your post types.', 'instant-emoji-reactions'); ?></li>
                    <li><?php esc_html_e('Manually add the shortcode below to any post, page, product description, or widget.', 'instant-emoji-reactions'); ?></li>
                </ul>
                <code class="ier-shortcode-box">[instant_emoji_reactions]</code>
                <p><?php esc_html_e('This shortcode displays emoji reactions at the location you choose, allowing both logged-in users and guests to react.', 'instant-emoji-reactions'); ?></p>
            </div>
        </div>

        <div class="ier-admin-section ier-admin-section--video">
            <div class="ier-admin-section__header">
                <h2><?php esc_html_e('Video Tutorial', 'instant-emoji-reactions'); ?></h2>
                <p><?php esc_html_e('Watch a quick walkthrough of how to set up emoji reactions on your site.', 'instant-emoji-reactions'); ?></p>
            </div>
            <div class="ier-admin-section__body">
                <video class="ier-admin-video" controls>
                    <source src="<?php echo esc_url(plugin_dir_url(__FILE__)); ?>video/tutorial.mp4" type="video/mp4">
                    <?php esc_html_e('Your browser does not support the video tag.', 'instant-emoji-reactions'); ?>
                </video>
            </div>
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

// Enqueue script and admin styles for dismissing notices / plugin admin pages
add_action('admin_enqueue_scripts', 'instant_emoji_reactions_admin_enqueue');
function instant_emoji_reactions_admin_enqueue($hook = '') {
    $is_plugin_page = instant_emoji_reactions_is_allowed_notice_page();
    $is_offer_page  = function_exists('instant_emoji_reactions_is_offer_notice_page')
        ? instant_emoji_reactions_is_offer_notice_page($hook)
        : false;

    if (!$is_plugin_page && !$is_offer_page) {
        return;
    }

    wp_enqueue_style('dashicons');

    // Full admin page styles only on plugin Settings / Analytics.
    if ($is_plugin_page) {
        wp_enqueue_style('instant-emoji-reactions-admin-pages', plugin_dir_url(__FILE__) . 'css/admin.css', array('dashicons'), INSTANT_EMOJI_REACTIONS_VERSION);
    }

    wp_enqueue_style('instant-emoji-reactions-admin', plugin_dir_url(__FILE__) . 'css/admin-notice.css', [], INSTANT_EMOJI_REACTIONS_VERSION);
    wp_enqueue_script('instant-emoji-reactions-admin', plugin_dir_url(__FILE__) . 'js/admin-notice.js', ['jquery'], INSTANT_EMOJI_REACTIONS_VERSION, true);
    wp_localize_script('instant-emoji-reactions-admin', 'instantEmojiAdmin', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('instant_emoji_reactions_admin_nonce')
    ]);
}

// AJAX handler to dismiss admin notices (review / limited-time offer)
add_action('wp_ajax_dismiss_instant_emoji_reactions_notice', 'instant_emoji_reactions_dismiss_notice');
function instant_emoji_reactions_dismiss_notice() {
    // Verify nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'instant_emoji_reactions_admin_nonce')) {
        wp_send_json_error('Invalid nonce');
        return;
    }

    $notice = isset($_POST['notice']) ? sanitize_key(wp_unslash($_POST['notice'])) : 'review';
    $meta_keys = array(
        'review' => 'instant_emoji_reactions_review_notice_dismissed',
        'offer'  => 'instant_emoji_reactions_offer_notice_dismissed',
    );

    if (!isset($meta_keys[$notice])) {
        wp_send_json_error('Invalid notice');
        return;
    }

    // Store the dismissal timestamp in user meta (notice reappears after the cool-down).
    update_user_meta(get_current_user_id(), $meta_keys[$notice], time());
    wp_send_json_success('Notice dismissed');
}

// Analytics admin page (free, limited)
function instant_emoji_reactions_analytics_page() {
    $posts_data = instant_emoji_reactions_get_posts_data();

    // Top posts ordered by total reactions descending, with a maximum of 15 rows.
    $top_posts = $posts_data;
    usort($top_posts, function($a, $b) {
        return $b['total'] - $a['total'];
    });
    $top_posts = array_slice($top_posts, 0, 15);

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
    <div class="wrap ier-admin-wrap ier-admin-wrap--analytics">
        <div class="ier-admin-header">
            <h1 class="wp-heading-inline"><?php esc_html_e('Emoji Reactions Analytics', 'instant-emoji-reactions'); ?></h1>
            <span class="ier-admin-header-actions">
                <a href="<?php echo esc_url( instant_emoji_reactions_get_upgrade_url() ); ?>"
                    class="page-title-action">
                    <span class="dashicons dashicons-awards" aria-hidden="true"></span>
                    <?php esc_html_e('Upgrade to Pro', 'instant-emoji-reactions'); ?>
                </a>
                <a href="https://wordpress.org/support/plugin/instant-emoji-reactions/reviews/#new-post"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="page-title-action">
                    <span class="dashicons dashicons-star-filled" aria-hidden="true"></span>
                    <?php esc_html_e('Leave a Review', 'instant-emoji-reactions'); ?>
                </a>
            </span>
            <hr class="wp-header-end">
            <p class="ier-admin-subtitle">
                <?php esc_html_e('Track reaction totals and see which content performs best across your site.', 'instant-emoji-reactions'); ?>
            </p>
        </div>

        <div class="ier-admin-section">
            <div class="ier-admin-section__header">
                <h2><?php esc_html_e('Summary', 'instant-emoji-reactions'); ?></h2>
            </div>
            <div class="ier-admin-section__body">
                <div class="ier-admin-cards-grid">
                    <div class="ier-admin-card">
                        <p class="ier-admin-card__label"><?php esc_html_e('Total Reactions', 'instant-emoji-reactions'); ?></p>
                        <p class="ier-admin-card__value"><?php echo intval($site_total); ?></p>
                        <p class="ier-admin-card__meta"><?php esc_html_e('Across the entire website', 'instant-emoji-reactions'); ?></p>
                    </div>
                    <div class="ier-admin-card">
                        <p class="ier-admin-card__label"><?php esc_html_e('Tracked Posts', 'instant-emoji-reactions'); ?></p>
                        <p class="ier-admin-card__value"><?php echo intval(count($posts_data)); ?></p>
                        <p class="ier-admin-card__meta"><?php esc_html_e('Posts with at least one reaction', 'instant-emoji-reactions'); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="ier-admin-section">
            <div class="ier-admin-section__header">
                <h2>
                    <?php esc_html_e('Popular Items', 'instant-emoji-reactions'); ?>
                    <span class="ier-admin-badge"><?php esc_html_e('Limited to 15 items on Free plan', 'instant-emoji-reactions'); ?></span>
                </h2>
                <p>
                    <?php esc_html_e('Upgrade to Pro for unlimited analytics, date filters, CSV export, and per-emoji breakdowns.', 'instant-emoji-reactions'); ?>
                    <a href="<?php echo esc_url( instant_emoji_reactions_get_upgrade_url() ); ?>"><?php esc_html_e('View Pro plans', 'instant-emoji-reactions'); ?></a>
                </p>
            </div>
            <div class="ier-admin-section__body">
                <div class="ier-admin-table-wrap">
                    <table class="widefat striped" id="ier_top_posts_table">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('Post Title', 'instant-emoji-reactions'); ?></th>
                                <th><?php esc_html_e('Post URL', 'instant-emoji-reactions'); ?></th>
                                <th class="column-reactions"><?php esc_html_e('Reactions', 'instant-emoji-reactions'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($top_posts)) : ?>
                                <tr>
                                    <td colspan="3"><p class="ier-admin-empty"><?php esc_html_e('No reaction data yet.', 'instant-emoji-reactions'); ?></p></td>
                                </tr>
                            <?php else : ?>
                                <?php foreach ($top_posts as $p) : ?>
                                    <tr>
                                        <td><?php echo esc_html($p['title']); ?></td>
                                        <td><a href="<?php echo esc_url($p['permalink']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($p['permalink']); ?></a></td>
                                        <td class="column-reactions"><?php echo intval($p['total']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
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
