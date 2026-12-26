<?php
/**
 * Limited-time offer promo on the Freemius Pricing / Upgrade page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Coupon code shown and pre-applied at checkout. */
define( 'IER_FS_PROMO_COUPON', 'WELCOME60' );

/** Discount percentage for display math / messaging. */
define( 'IER_FS_PROMO_PERCENT', 60 );

/**
 * Whether the current admin screen is the Freemius pricing page.
 *
 * @return bool
 */
function instant_emoji_reactions_is_fs_pricing_page() {
	if ( ! is_admin() ) {
		return false;
	}

	$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';

	return ( '' !== $page && false !== strpos( $page, 'instant-emoji-reaction' ) && false !== strpos( $page, 'pricing' ) );
}

/**
 * Ensure the pricing page URL carries the coupon so Freemius.pricing config inherits it.
 */
function instant_emoji_reactions_fs_pricing_coupon_redirect() {
	if ( ! instant_emoji_reactions_is_fs_pricing_page() ) {
		return;
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	if ( ! empty( $_GET['coupon'] ) ) {
		return;
	}

	$args = array_merge( wp_unslash( $_GET ), array( 'coupon' => IER_FS_PROMO_COUPON ) );
	wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
	exit;
}
add_action( 'admin_init', 'instant_emoji_reactions_fs_pricing_coupon_redirect', 1 );

/**
 * Prefill coupon when Freemius opens checkout.
 *
 * Note: older SDK allowlists may strip unknown keys; pricing-page ?coupon=
 * and Freemius.pricing config injection remain the primary path.
 *
 * @param array $params Checkout parameters.
 * @return array
 */
function instant_emoji_reactions_fs_checkout_parameters( $params ) {
	if ( ! is_array( $params ) ) {
		$params = array();
	}

	$params['coupon'] = IER_FS_PROMO_COUPON;

	return $params;
}

/**
 * Inject coupon into Freemius.pricing.new({...}) config and prepend promo HTML.
 *
 * @param string $html Pricing template HTML.
 * @return string
 */
function instant_emoji_reactions_fs_pricing_template( $html ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}

	$coupon = IER_FS_PROMO_COUPON;

	// Ensure pricing JS receives the coupon even if the redirect was skipped.
	if ( false !== strpos( $html, 'Freemius.pricing.new(' ) && false === strpos( $html, '"coupon"' ) ) {
		$html = preg_replace(
			'/Freemius\.pricing\.new\(\s*\{/',
			'Freemius.pricing.new( {"coupon":' . wp_json_encode( $coupon ) . ',"hide_coupon":false,',
			$html,
			1
		);
	}

	return instant_emoji_reactions_render_fs_pricing_promo() . $html;
}

/**
 * Markup for the launch-offer promo above Freemius pricing cards.
 *
 * @return string
 */
function instant_emoji_reactions_render_fs_pricing_promo() {
	$coupon  = IER_FS_PROMO_COUPON;
	$percent = (int) IER_FS_PROMO_PERCENT;

	ob_start();
	?>
	<div class="ier-fs-promo" id="ier-fs-promo">
		<div class="ier-fs-offer-bar" role="region" aria-label="<?php esc_attr_e( 'Limited time offer', 'instant-emoji-reactions' ); ?>">
			<div class="ier-fs-offer-bar-inner">
				<p class="ier-fs-offer-text">
					<?php
					printf(
						/* translators: %s: discount percentage */
						esc_html__( '🔥 Limited-time offer — %s%% OFF with code', 'instant-emoji-reactions' ),
						esc_html( (string) $percent )
					);
					?>
				</p>
				<span class="ier-fs-coupon-code"><span class="ier-fs-coupon-text"><?php echo esc_html( $coupon ); ?></span></span>
				<div class="ier-fs-countdown" data-ier-countdown aria-live="polite">
					<div class="ier-fs-cd-unit"><span class="ier-fs-cd-num" data-cd="days">3</span><span class="ier-fs-cd-label"><?php esc_html_e( 'Days', 'instant-emoji-reactions' ); ?></span></div>
					<span class="ier-fs-cd-sep">:</span>
					<div class="ier-fs-cd-unit"><span class="ier-fs-cd-num" data-cd="hours">05</span><span class="ier-fs-cd-label"><?php esc_html_e( 'Hrs', 'instant-emoji-reactions' ); ?></span></div>
					<span class="ier-fs-cd-sep">:</span>
					<div class="ier-fs-cd-unit"><span class="ier-fs-cd-num" data-cd="minutes">00</span><span class="ier-fs-cd-label"><?php esc_html_e( 'Min', 'instant-emoji-reactions' ); ?></span></div>
					<span class="ier-fs-cd-sep">:</span>
					<div class="ier-fs-cd-unit"><span class="ier-fs-cd-num" data-cd="seconds">00</span><span class="ier-fs-cd-label"><?php esc_html_e( 'Sec', 'instant-emoji-reactions' ); ?></span></div>
				</div>
			</div>
		</div>

		<div class="ier-fs-offer-banner">
			<h2>
				<?php
				printf(
					/* translators: %s: discount percentage */
					esc_html__( '⏰ Limited-Time Offer — Save %s%% on Any Pro Plan', 'instant-emoji-reactions' ),
					esc_html( (string) $percent )
				);
				?>
			</h2>
			<p>
				<?php
				printf(
					wp_kses(
						/* translators: 1: discount percentage, 2: bold coupon code HTML */
						__( 'Unlock all premium features with %1$s%% OFF using coupon %2$s. This limited-time offer won\'t last forever. Once the countdown ends, the discount expires and standard pricing will apply.', 'instant-emoji-reactions' ),
						array( 'strong' => array() )
					),
					esc_html( (string) $percent ),
					'<strong>' . esc_html( $coupon ) . '</strong>'
				);
				?>
			</p>
			<div class="ier-fs-offer-row">
				<span class="ier-fs-coupon-code ier-fs-coupon-code--dark"><span class="ier-fs-coupon-text"><?php echo esc_html( $coupon ); ?></span></span>
			</div>
		</div>

		<p class="ier-fs-promo-note">
			<?php
			printf(
				wp_kses(
					/* translators: 1: bold coupon code HTML */
					__( 'This limited-time offer won\'t be repeated. Your coupon, %1$s, is already applied at checkout, so you can claim your savings instantly. Freemius cards may still show list prices until the coupon is applied at checkout.', 'instant-emoji-reactions' ),
					array( 'strong' => array() )
				),
				'<strong>' . esc_html( $coupon ) . '</strong>'
			);
			?>
		</p>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Enqueue countdown + Freemius price decoration on the pricing page.
 *
 * @param string $hook Current admin page hook.
 */
function instant_emoji_reactions_fs_pricing_promo_assets( $hook ) {
	if ( ! instant_emoji_reactions_is_fs_pricing_page() ) {
		return;
	}

	$base = plugin_dir_url( dirname( __FILE__ ) );
	$ver  = defined( 'INSTANT_EMOJI_REACTIONS_VERSION' ) ? INSTANT_EMOJI_REACTIONS_VERSION : '1.4.3';

	// Ensure promo styles load even if Freemius enqueues its CSS later/earlier.
	wp_enqueue_style(
		'ier-freemius-pricing-promo',
		$base . 'css/freemius-pricing.css',
		array(),
		$ver
	);

	wp_enqueue_script(
		'ier-freemius-pricing-promo',
		$base . 'js/freemius-pricing-promo.js',
		array(),
		$ver,
		true
	);

	wp_localize_script(
		'ier-freemius-pricing-promo',
		'ierFsPromo',
		array(
			'coupon'  => IER_FS_PROMO_COUPON,
			'percent' => (int) IER_FS_PROMO_PERCENT,
			/* translators: %s: discount percentage */
			'saleLabel' => sprintf( __( 'Limited-Time: %s%% OFF', 'instant-emoji-reactions' ), (string) IER_FS_PROMO_PERCENT ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'instant_emoji_reactions_fs_pricing_promo_assets', 20 );

/**
 * Shared offer countdown markup (same reset logic as the public Pro landing page).
 *
 * @param string $extra_class Optional extra CSS class on the root element.
 * @return string
 */
function instant_emoji_reactions_render_offer_countdown( $extra_class = '' ) {
	$classes = trim( 'ier-offer-countdown ' . $extra_class );

	ob_start();
	?>
	<div class="<?php echo esc_attr( $classes ); ?>" data-ier-countdown aria-live="polite">
		<div class="ier-offer-cd-unit"><span class="ier-offer-cd-num" data-cd="days">3</span><span class="ier-offer-cd-label"><?php esc_html_e( 'Days', 'instant-emoji-reactions' ); ?></span></div>
		<span class="ier-offer-cd-sep">:</span>
		<div class="ier-offer-cd-unit"><span class="ier-offer-cd-num" data-cd="hours">05</span><span class="ier-offer-cd-label"><?php esc_html_e( 'Hrs', 'instant-emoji-reactions' ); ?></span></div>
		<span class="ier-offer-cd-sep">:</span>
		<div class="ier-offer-cd-unit"><span class="ier-offer-cd-num" data-cd="minutes">00</span><span class="ier-offer-cd-label"><?php esc_html_e( 'Min', 'instant-emoji-reactions' ); ?></span></div>
		<span class="ier-offer-cd-sep">:</span>
		<div class="ier-offer-cd-unit"><span class="ier-offer-cd-num" data-cd="seconds">00</span><span class="ier-offer-cd-label"><?php esc_html_e( 'Sec', 'instant-emoji-reactions' ); ?></span></div>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Screens where the Pro offer notice should appear.
 *
 * Dashboard, Plugins, Posts, Pages, plus plugin Settings & Analytics.
 *
 * @param string $hook Current admin page hook (from admin_enqueue_scripts).
 * @return bool
 */
function instant_emoji_reactions_is_offer_notice_page( $hook = '' ) {
	if ( ! is_admin() ) {
		return false;
	}

	// Do not show on the Upgrade page — it already has the full offer UI.
	if ( function_exists( 'instant_emoji_reactions_is_fs_pricing_page' ) && instant_emoji_reactions_is_fs_pricing_page() ) {
		return false;
	}

	global $pagenow;

	$pagenow = is_string( $pagenow ) ? $pagenow : '';

	// Dashboard.
	if ( in_array( $pagenow, array( 'index.php' ), true ) ) {
		return true;
	}

	// Plugins list.
	if ( 'plugins.php' === $pagenow ) {
		return true;
	}

	// Posts & Pages lists (and other public post type lists use edit.php).
	if ( 'edit.php' === $pagenow ) {
		$post_type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : 'post';
		if ( in_array( $post_type, array( 'post', 'page' ), true ) ) {
			return true;
		}
	}

	// Plugin Settings & Analytics.
	if ( function_exists( 'instant_emoji_reactions_is_allowed_notice_page' ) && instant_emoji_reactions_is_allowed_notice_page() ) {
		return true;
	}

	// Hook-based fallback (e.g. dashboard / plugins when $pagenow is delayed).
	if ( is_string( $hook ) && '' !== $hook ) {
		if ( in_array( $hook, array( 'index.php', 'plugins.php', 'edit.php', 'edit-page' ), true ) ) {
			return true;
		}
		if ( false !== strpos( $hook, 'instant-emoji-reaction-settings' ) || false !== strpos( $hook, 'instant-emoji-reaction-analytics' ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Dismissible Pro offer notice (reappears after 15 days).
 */
function instant_emoji_reactions_offer_admin_notice() {
	if ( ! instant_emoji_reactions_is_offer_notice_page() ) {
		return;
	}

	$user_id        = get_current_user_id();
	$last_dismissed = get_user_meta( $user_id, 'instant_emoji_reactions_offer_notice_dismissed', true );

	if ( $last_dismissed ) {
		$days_passed = ( time() - (int) $last_dismissed ) / DAY_IN_SECONDS;
		if ( $days_passed < 15 ) {
			return;
		}
	}

	$coupon  = defined( 'IER_FS_PROMO_COUPON' ) ? IER_FS_PROMO_COUPON : 'WELCOME60';
	$percent = defined( 'IER_FS_PROMO_PERCENT' ) ? (int) IER_FS_PROMO_PERCENT : 60;
	$upgrade = function_exists( 'instant_emoji_reactions_get_upgrade_url' )
		? instant_emoji_reactions_get_upgrade_url()
		: admin_url( 'admin.php?page=instant-emoji-reaction-settings-pricing' );
	?>
	<div class="notice is-dismissible instant-emoji-reactions-notice ier-offer-notice" data-notice="offer">
		<div class="ier-offer-notice-inner">
			<div class="ier-offer-brand">
				<span class="ier-offer-plugin-title"><?php esc_html_e( 'Instant Emoji Reactions', 'instant-emoji-reactions' ); ?></span>
				<span class="ier-offer-badge">
					<?php
					printf(
						/* translators: %s: discount percentage */
						esc_html__( 'Limited-Time: %s%% OFF', 'instant-emoji-reactions' ),
						esc_html( (string) $percent )
					);
					?>
				</span>
			</div>
			<div class="ier-offer-copy">
				<p style="margin:0;">
					<?php
					printf(
						/* translators: %s: discount percentage */
						esc_html__( 'One-time offer — save %s%% today', 'instant-emoji-reactions' ),
						esc_html( (string) $percent )
					);
					?>
				</p>
				<span class="ier-offer-meta">
					<?php
					printf(
						wp_kses(
							/* translators: 1: bold product name HTML, 2: discount percentage, 3: bold coupon code HTML */
							__( 'This exclusive offer is available for a limited time only. Unlock %1$s with %2$s%% OFF using the coupon %3$s. Once the countdown ends, this discount expires and regular pricing will apply.', 'instant-emoji-reactions' ),
							array( 'strong' => array( 'class' => true ) )
						),
						'<strong>' . esc_html__( 'Instant Emoji Reactions Pro', 'instant-emoji-reactions' ) . '</strong>',
						esc_html( (string) $percent ),
						'<strong class="ier-offer-coupon">' . esc_html( $coupon ) . '</strong>'
					);
					?>
				</span>
			</div>
			<div class="ier-offer-actions">
				<?php echo instant_emoji_reactions_render_offer_countdown( 'ier-offer-countdown--notice' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<a class="ier-offer-cta" href="<?php echo esc_url( $upgrade ); ?>">
					<span class="dashicons dashicons-awards" aria-hidden="true" style="font-size:16px;width:16px;height:16px;line-height:1.1;"></span>
					<?php
					printf(
						/* translators: %s: discount percentage */
						esc_html__( 'Save %s%% Now', 'instant-emoji-reactions' ),
						esc_html( (string) $percent )
					);
					?>
				</a>
			</div>
		</div>
	</div>
	<?php
}
add_action( 'admin_notices', 'instant_emoji_reactions_offer_admin_notice' );

/**
 * Register a permanent dashboard offer widget (not tied to alert dismiss).
 */
function instant_emoji_reactions_register_offer_dashboard_widget() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$percent = defined( 'IER_FS_PROMO_PERCENT' ) ? (int) IER_FS_PROMO_PERCENT : 60;

	wp_add_dashboard_widget(
		'ier_pro_offer_dashboard_widget',
		sprintf(
			/* translators: %s: discount percentage */
			__( 'Limited-Time Offer — Save %s%% on Pro', 'instant-emoji-reactions' ),
			(string) $percent
		),
		'instant_emoji_reactions_render_offer_dashboard_widget'
	);

	// Move the widget to the top of the normal column for visibility.
	global $wp_meta_boxes;

	if ( empty( $wp_meta_boxes['dashboard']['normal']['core']['ier_pro_offer_dashboard_widget'] ) ) {
		return;
	}

	$widget = array(
		'ier_pro_offer_dashboard_widget' => $wp_meta_boxes['dashboard']['normal']['core']['ier_pro_offer_dashboard_widget'],
	);
	unset( $wp_meta_boxes['dashboard']['normal']['core']['ier_pro_offer_dashboard_widget'] );
	$wp_meta_boxes['dashboard']['normal']['core'] = $widget + $wp_meta_boxes['dashboard']['normal']['core'];
}
add_action( 'wp_dashboard_setup', 'instant_emoji_reactions_register_offer_dashboard_widget' );

/**
 * Permanent dashboard widget content for the Pro welcome offer.
 */
function instant_emoji_reactions_render_offer_dashboard_widget() {
	$coupon  = defined( 'IER_FS_PROMO_COUPON' ) ? IER_FS_PROMO_COUPON : 'WELCOME60';
	$percent = defined( 'IER_FS_PROMO_PERCENT' ) ? (int) IER_FS_PROMO_PERCENT : 60;
	$upgrade = function_exists( 'instant_emoji_reactions_get_upgrade_url' )
		? instant_emoji_reactions_get_upgrade_url()
		: admin_url( 'admin.php?page=instant-emoji-reaction-settings-pricing' );
	?>
	<div class="ier-offer-dashboard-widget">
		<div class="ier-offer-dashboard-widget__header">
			<span class="ier-offer-plugin-title"><?php esc_html_e( 'Instant Emoji Reactions', 'instant-emoji-reactions' ); ?></span>
			<span class="ier-offer-dashboard-widget__badge">
				<?php
				printf(
					/* translators: %s: discount percentage */
					esc_html__( 'Limited-Time: %s%% OFF', 'instant-emoji-reactions' ),
					esc_html( (string) $percent )
				);
				?>
			</span>
		</div>

		<p class="ier-offer-dashboard-widget__lead">
			<?php
			printf(
				/* translators: %s: discount percentage */
				esc_html__( 'One-time offer — save %s%% today', 'instant-emoji-reactions' ),
				esc_html( (string) $percent )
			);
			?>
		</p>

		<p class="ier-offer-dashboard-widget__meta">
			<?php
			printf(
				wp_kses(
					/* translators: 1: bold product name HTML, 2: discount percentage, 3: bold coupon code HTML */
					__( 'This exclusive offer is available for a limited time only. Unlock %1$s with %2$s%% OFF using the coupon %3$s. Once the countdown ends, this discount expires and regular pricing will apply.', 'instant-emoji-reactions' ),
					array( 'strong' => array( 'class' => true ) )
				),
				'<strong>' . esc_html__( 'Instant Emoji Reactions Pro', 'instant-emoji-reactions' ) . '</strong>',
				esc_html( (string) $percent ),
				'<strong class="ier-offer-coupon">' . esc_html( $coupon ) . '</strong>'
			);
			?>
		</p>

		<div class="ier-offer-dashboard-widget__coupon-row">
			<span class="ier-offer-coupon ier-offer-coupon--block"><?php echo esc_html( $coupon ); ?></span>
			<?php echo instant_emoji_reactions_render_offer_countdown( 'ier-offer-countdown--widget' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>

		<p class="ier-offer-dashboard-widget__actions">
			<a class="ier-offer-cta" href="<?php echo esc_url( $upgrade ); ?>">
				<span class="dashicons dashicons-awards" aria-hidden="true"></span>
				<?php
				printf(
					/* translators: %s: discount percentage */
					esc_html__( 'Claim %s%% Off', 'instant-emoji-reactions' ),
					esc_html( (string) $percent )
				);
				?>
			</a>
		</p>
	</div>
	<?php
}
