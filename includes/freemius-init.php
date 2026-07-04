<?php
/**
 * Freemius hooks for the free (wp.org) plugin.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'instant_emoji_reactions_fs' ) ) {
	return;
}

$instant_emoji_reactions_fs = instant_emoji_reactions_fs();

if ( ! $instant_emoji_reactions_fs ) {
	return;
}

$instant_emoji_reactions_fs->add_filter(
	'pricing/css_path',
	function () {
		return plugin_dir_path( dirname( __FILE__ ) ) . 'css/freemius-pricing.css';
	}
);

$instant_emoji_reactions_fs->add_filter(
	'plugin_icon',
	function () {
		return plugin_dir_path( dirname( __FILE__ ) ) . 'vendor/freemius/assets/img/instant-emoji-reactions.png';
	}
);

/**
 * Pricing / upgrade URL for in-plugin CTAs.
 *
 * @return string
 */
function instant_emoji_reactions_get_upgrade_url() {
	if ( function_exists( 'instant_emoji_reactions_fs' ) ) {
		$fs = instant_emoji_reactions_fs();
		if ( $fs && method_exists( $fs, 'pricing_url' ) ) {
			return $fs->pricing_url();
		}
	}

	return admin_url( 'admin.php?page=instant-emoji-reaction-settings-pricing' );
}

/**
 * Pro plugin basename (installed zip from Freemius checkout).
 */
function instant_emoji_reactions_pro_plugin_basename() {
	return 'instant-emoji-reactions-pro/instant-emoji-reactions-pro.php';
}

/**
 * Whether the Pro plugin files exist but Pro is not active.
 *
 * @return bool
 */
function instant_emoji_reactions_is_pro_installed_but_inactive() {
	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	$pro_basename = instant_emoji_reactions_pro_plugin_basename();

	if ( ! file_exists( WP_PLUGIN_DIR . '/' . $pro_basename ) ) {
		return false;
	}

	return ! is_plugin_active( $pro_basename );
}

/**
 * Prompt admins to activate Pro after they have installed the zip.
 */
function instant_emoji_reactions_pro_installed_admin_notice() {
	if ( ! is_admin() || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	if ( ! instant_emoji_reactions_is_pro_installed_but_inactive() ) {
		return;
	}

	$activate_url = wp_nonce_url(
		admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( instant_emoji_reactions_pro_plugin_basename() ) ),
		'activate-plugin_' . instant_emoji_reactions_pro_plugin_basename()
	);
	?>
	<div class="notice notice-info is-dismissible">
		<p>
			<?php esc_html_e( 'Instant Emoji Reactions Pro is installed but not active.', 'instant-emoji-reactions' ); ?>
			<a href="<?php echo esc_url( $activate_url ); ?>"><?php esc_html_e( 'Activate Pro', 'instant-emoji-reactions' ); ?></a>
			<?php esc_html_e( ' to unlock premium features. Your free reactions data will migrate automatically.', 'instant-emoji-reactions' ); ?>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'instant_emoji_reactions_pro_installed_admin_notice' );
