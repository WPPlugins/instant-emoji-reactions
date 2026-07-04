<?php
/**
 * Post type helpers — public-facing content only (aligned with Pro).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Core post types always offered when registered.
 *
 * @return array<int, string>
 */
function instant_emoji_reactions_core_post_types() {
	return array( 'post', 'page', 'product' );
}

/**
 * Post types excluded from reactions (no public-facing URLs).
 *
 * @return array<int, string>
 */
function instant_emoji_reactions_default_excluded_post_types() {
	return array(
		'attachment',
		'revision',
		'nav_menu_item',
		'custom_css',
		'customize_changeset',
		'oembed_cache',
		'user_request',
		'wp_block',
		'wp_template',
		'wp_template_part',
		'wp_navigation',
		'wp_global_styles',
		'elementor_library',
		'e-floating-buttons',
		'elementor_snippet',
		'elementor_font',
		'elementor_icons',
		'elementor-hf',
		'elementor-hf-template',
		'wpforms',
		'acf-field-group',
		'acf-field',
		'wpcf7_contact_form',
		'fl-builder-template',
		'seedprod',
		'cartflows_step',
		'cartflows_flow',
		'sureforms_form',
		'surecart_form',
		'wpforms-form',
		'gform_entry',
		'frm_form',
	);
}

/**
 * Post types excluded from automatic placement settings.
 *
 * @return array<int, string>
 */
function instant_emoji_reactions_get_excluded_post_types() {
	return apply_filters( 'instant_emoji_reactions_excluded_post_types', instant_emoji_reactions_default_excluded_post_types() );
}

/**
 * Detect plugin/builder post types that are not real public content.
 *
 * @param string $name Post type slug.
 * @return bool
 */
function instant_emoji_reactions_is_internal_plugin_post_type_name( $name ) {
	$patterns = array(
		'/_forms?$/i',
		'/_steps?$/i',
		'/_templates?$/i',
		'/_popups?$/i',
		'/_funnels?$/i',
		'/_layouts?$/i',
		'/_libraries$/i',
		'/_snippets?$/i',
		'/_patterns?$/i',
		'/_fields?$/i',
		'/_entries$/i',
		'/^cartflows_/i',
		'/^sureforms_/i',
		'/^surecart_/i',
		'/^wpforms[-_]/i',
		'/^elementor[-_]/i',
		'/^e-floating/i',
		'/^acf-/i',
		'/^wpcf7_/i',
		'/^gf_/i',
		'/^gform_/i',
		'/^frm_/i',
		'/^fl-builder/i',
		'/^seedprod/i',
	);

	foreach ( $patterns as $pattern ) {
		if ( preg_match( $pattern, $name ) ) {
			return true;
		}
	}

	return (bool) apply_filters( 'instant_emoji_reactions_is_internal_plugin_post_type', false, $name );
}

/**
 * Whether a post type represents public, visitor-facing content.
 *
 * @param string       $name   Post type slug.
 * @param WP_Post_Type $object Post type object.
 * @return bool
 */
function instant_emoji_reactions_is_public_content_post_type( $name, $object ) {
	if ( instant_emoji_reactions_is_internal_plugin_post_type_name( $name ) ) {
		return false;
	}

	if ( empty( $object->public ) ) {
		return false;
	}

	if ( empty( $object->publicly_queryable ) ) {
		return false;
	}

	if ( empty( $object->show_ui ) ) {
		return false;
	}

	return true;
}

/**
 * Post types eligible for display settings (public-facing content only).
 *
 * @return array<string, WP_Post_Type>
 */
function instant_emoji_reactions_get_public_post_types() {
	$all      = get_post_types( array( 'public' => true ), 'objects' );
	$excluded = instant_emoji_reactions_get_excluded_post_types();
	$core     = instant_emoji_reactions_core_post_types();
	$eligible = array();

	foreach ( $core as $core_name ) {
		if ( ! isset( $all[ $core_name ] ) || in_array( $core_name, $excluded, true ) ) {
			continue;
		}
		$eligible[ $core_name ] = $all[ $core_name ];
	}

	foreach ( $all as $name => $object ) {
		if ( isset( $eligible[ $name ] ) ) {
			continue;
		}
		if ( in_array( $name, $excluded, true ) ) {
			continue;
		}
		if ( in_array( $name, $core, true ) ) {
			continue;
		}
		if ( ! instant_emoji_reactions_is_public_content_post_type( $name, $object ) ) {
			continue;
		}
		$eligible[ $name ] = $object;
	}

	if ( count( $eligible ) > count( $core ) ) {
		$core_part   = array();
		$custom_part = array();

		foreach ( $core as $core_name ) {
			if ( isset( $eligible[ $core_name ] ) ) {
				$core_part[ $core_name ] = $eligible[ $core_name ];
			}
		}

		foreach ( $eligible as $name => $object ) {
			if ( ! isset( $core_part[ $name ] ) ) {
				$custom_part[ $name ] = $object;
			}
		}

		uasort(
			$custom_part,
			static function ( $a, $b ) {
				return strcasecmp( $a->labels->singular_name, $b->labels->singular_name );
			}
		);

		$eligible = array_merge( $core_part, $custom_part );
	}

	return apply_filters( 'instant_emoji_reactions_eligible_post_types', $eligible );
}

/**
 * Whether a post has a public-facing URL.
 *
 * @param int|WP_Post $post Post.
 * @return bool
 */
function instant_emoji_reactions_is_public_facing_post( $post ) {
	$post = get_post( $post );
	if ( ! $post || 'publish' !== $post->post_status ) {
		return false;
	}

	$excluded = instant_emoji_reactions_get_excluded_post_types();
	if ( in_array( $post->post_type, $excluded, true ) ) {
		return false;
	}

	if ( instant_emoji_reactions_is_internal_plugin_post_type_name( $post->post_type ) ) {
		return false;
	}

	$type = get_post_type_object( $post->post_type );
	if ( ! $type ) {
		return false;
	}

	if ( in_array( $post->post_type, instant_emoji_reactions_core_post_types(), true ) ) {
		return (bool) apply_filters( 'instant_emoji_reactions_is_public_facing_post', true, $post );
	}

	if ( empty( $type->public ) || empty( $type->publicly_queryable ) ) {
		return false;
	}

	return (bool) apply_filters( 'instant_emoji_reactions_is_public_facing_post', true, $post );
}
