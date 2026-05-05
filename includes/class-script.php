<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Script schema: defaults, enum allow-lists + labels, and the
 * transformations between the in-memory shape, the DB row, and POST input.
 *
 * Single source of truth for the shape of a script. Repository, Admin,
 * Edit_Screen, and List_Table delegate sanitize/hydrate/labels here.
 *
 * Wire format (in-memory) is an associative array:
 *   id, name, type, src, content, position, strategy, conditions,
 *   enabled (bool), sort_order, plus created_at/updated_at when from DB.
 */
class GP_Script_Manager_Script {

	public static function defaults() {
		return array(
			'id'         => 0,
			'name'       => '',
			'type'       => 'inline',
			'src'        => '',
			'content'    => '',
			'position'   => 'wp_footer',
			'strategy'   => 'defer',
			'conditions' => self::default_conditions(),
			'enabled'    => true,
			'sort_order' => 0,
		);
	}

	public static function default_conditions() {
		return array(
			'page_types'  => array(),
			'logged_in'   => 'any',
			'include_ids' => array(),
			'exclude_ids' => array(),
		);
	}

	/** Short canonical labels — used by List_Table and as the allow-list for sanitize. */
	public static function types() {
		return array(
			'external' => __( 'External', 'gp-script-manager' ),
			'inline'   => __( 'Inline JS', 'gp-script-manager' ),
			'html'     => __( 'Raw HTML', 'gp-script-manager' ),
		);
	}

	public static function positions() {
		return array(
			'wp_head'      => __( 'Head', 'gp-script-manager' ),
			'wp_body_open' => __( 'Body open', 'gp-script-manager' ),
			'wp_footer'    => __( 'Footer', 'gp-script-manager' ),
		);
	}

	public static function strategies() {
		return array(
			'normal'         => __( 'Normal', 'gp-script-manager' ),
			'defer'          => __( 'Defer', 'gp-script-manager' ),
			'async'          => __( 'Async', 'gp-script-manager' ),
			'on-interaction' => __( 'On interaction', 'gp-script-manager' ),
		);
	}

	/** Long descriptive labels for the edit form's selects. */
	public static function type_options() {
		return array(
			'external' => __( 'External (script with src URL)', 'gp-script-manager' ),
			'inline'   => __( 'Inline JS', 'gp-script-manager' ),
			'html'     => __( 'Raw HTML (e.g. GTM noscript, pixel)', 'gp-script-manager' ),
		);
	}

	public static function position_options() {
		return array(
			'wp_head'      => __( '<head>', 'gp-script-manager' ),
			'wp_body_open' => __( 'After <body> open', 'gp-script-manager' ),
			'wp_footer'    => __( 'Before </body>', 'gp-script-manager' ),
		);
	}

	public static function strategy_options() {
		return array(
			'normal'         => __( 'Normal (blocking)', 'gp-script-manager' ),
			'defer'          => __( 'Defer', 'gp-script-manager' ),
			'async'          => __( 'Async', 'gp-script-manager' ),
			'on-interaction' => __( 'On first user interaction (best for performance)', 'gp-script-manager' ),
		);
	}

	public static function page_types() {
		return array(
			'front'   => __( 'Front page', 'gp-script-manager' ),
			'single'  => __( 'Single posts', 'gp-script-manager' ),
			'page'    => __( 'Pages', 'gp-script-manager' ),
			'archive' => __( 'Archives & blog index', 'gp-script-manager' ),
			'search'  => __( 'Search results', 'gp-script-manager' ),
			'404'     => __( '404', 'gp-script-manager' ),
		);
	}

	public static function logged_in_options() {
		return array(
			'any' => __( 'Any visitor', 'gp-script-manager' ),
			'in'  => __( 'Logged-in users only', 'gp-script-manager' ),
			'out' => __( 'Logged-out users only', 'gp-script-manager' ),
		);
	}

	/** Hydrate a DB row into the in-memory script shape. */
	public static function from_row( $row ) {
		$row['enabled']    = (int) $row['enabled'] === 1;
		$row['sort_order'] = (int) $row['sort_order'];
		$row['conditions'] = ! empty( $row['conditions'] ) ? json_decode( $row['conditions'], true ) : array();
		if ( ! is_array( $row['conditions'] ) ) {
			$row['conditions'] = array();
		}
		return $row;
	}

	/**
	 * Convert an in-memory script into a DB row plus its $wpdb format spec.
	 *
	 * @return array{0: array, 1: array} [$row, $format]
	 */
	public static function to_row( $script ) {
		$conditions = isset( $script['conditions'] ) && is_array( $script['conditions'] )
			? wp_json_encode( $script['conditions'] )
			: '';

		$row = array(
			'name'       => isset( $script['name'] ) ? sanitize_text_field( $script['name'] ) : '',
			'type'       => self::sanitize_enum( $script['type'] ?? 'inline', array_keys( self::types() ), 'inline' ),
			'src'        => isset( $script['src'] ) ? esc_url_raw( $script['src'] ) : '',
			'content'    => isset( $script['content'] ) ? (string) $script['content'] : '',
			'position'   => self::sanitize_enum( $script['position'] ?? 'wp_footer', array_keys( self::positions() ), 'wp_footer' ),
			'strategy'   => self::sanitize_enum( $script['strategy'] ?? 'defer', array_keys( self::strategies() ), 'defer' ),
			'conditions' => $conditions,
			'enabled'    => ! empty( $script['enabled'] ) ? 1 : 0,
			'sort_order' => isset( $script['sort_order'] ) ? (int) $script['sort_order'] : 0,
		);

		$format = array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d' );

		return array( $row, $format );
	}

	/**
	 * Build the in-memory script shape from raw $_POST. The caller is
	 * responsible for capability/nonce checks; this only sanitizes shape.
	 */
	public static function from_post( $post ) {
		$conditions = array(
			'page_types'  => isset( $post['conditions']['page_types'] ) && is_array( $post['conditions']['page_types'] )
				? array_map( 'sanitize_key', wp_unslash( $post['conditions']['page_types'] ) )
				: array(),
			'logged_in'   => isset( $post['conditions']['logged_in'] )
				? sanitize_key( wp_unslash( $post['conditions']['logged_in'] ) )
				: 'any',
			'include_ids' => self::parse_id_list( $post['conditions']['include_ids'] ?? '' ),
			'exclude_ids' => self::parse_id_list( $post['conditions']['exclude_ids'] ?? '' ),
		);

		// Content is raw script/HTML — wp_unslash but no kses; the manage_options gate is the protection.
		return array(
			'name'       => isset( $post['name'] ) ? wp_unslash( $post['name'] ) : '',
			'type'       => isset( $post['type'] ) ? sanitize_key( wp_unslash( $post['type'] ) ) : 'inline',
			'src'        => isset( $post['src'] ) ? wp_unslash( $post['src'] ) : '',
			'content'    => isset( $post['content'] ) ? wp_unslash( $post['content'] ) : '',
			'position'   => isset( $post['position'] ) ? sanitize_key( wp_unslash( $post['position'] ) ) : 'wp_footer',
			'strategy'   => isset( $post['strategy'] ) ? sanitize_key( wp_unslash( $post['strategy'] ) ) : 'defer',
			'conditions' => $conditions,
			'enabled'    => ! empty( $post['enabled'] ),
			'sort_order' => isset( $post['sort_order'] ) ? (int) $post['sort_order'] : 0,
		);
	}

	public static function parse_id_list( $raw ) {
		$raw = is_string( $raw ) ? wp_unslash( $raw ) : '';
		if ( $raw === '' ) {
			return array();
		}
		$parts = preg_split( '/[\s,]+/', $raw );
		$ids   = array();
		foreach ( $parts as $part ) {
			$id = (int) $part;
			if ( $id > 0 ) {
				$ids[] = $id;
			}
		}
		return array_values( array_unique( $ids ) );
	}

	private static function sanitize_enum( $value, $allowed, $default ) {
		return in_array( $value, $allowed, true ) ? $value : $default;
	}
}
