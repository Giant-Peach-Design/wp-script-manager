<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GP_Script_Manager_Conditions {

	/**
	 * Decide whether a script should render on the current request.
	 *
	 * Conditions array shape:
	 *   [
	 *     'page_types'  => ['front', 'single', 'page', 'archive', 'search', '404'],
	 *     'logged_in'   => 'any' | 'in' | 'out',
	 *     'include_ids' => [1, 2, 3],   // post/page IDs — if non-empty, must match one
	 *     'exclude_ids' => [4, 5],      // post/page IDs to exclude
	 *   ]
	 *
	 * Empty/missing keys mean "no restriction".
	 */
	public static function should_render( $script ) {
		$conditions = isset( $script['conditions'] ) && is_array( $script['conditions'] ) ? $script['conditions'] : array();

		if ( ! self::matches_logged_in( $conditions ) ) {
			return self::filter( false, $script );
		}

		if ( ! self::matches_page_type( $conditions ) ) {
			return self::filter( false, $script );
		}

		if ( ! self::matches_ids( $conditions ) ) {
			return self::filter( false, $script );
		}

		return self::filter( true, $script );
	}

	private static function filter( $should_render, $script ) {
		/**
		 * Filter whether a managed script should render.
		 *
		 * @param bool  $should_render
		 * @param array $script Hydrated script row.
		 */
		return (bool) apply_filters( 'gp_script_should_render', $should_render, $script );
	}

	private static function matches_logged_in( $conditions ) {
		$rule = $conditions['logged_in'] ?? 'any';
		if ( $rule === 'in' ) {
			return is_user_logged_in();
		}
		if ( $rule === 'out' ) {
			return ! is_user_logged_in();
		}
		return true;
	}

	private static function matches_page_type( $conditions ) {
		$types = $conditions['page_types'] ?? array();
		if ( empty( $types ) || ! is_array( $types ) ) {
			return true;
		}

		foreach ( $types as $type ) {
			if ( self::is_page_type( $type ) ) {
				return true;
			}
		}
		return false;
	}

	private static function is_page_type( $type ) {
		switch ( $type ) {
			case 'front':
				return is_front_page();
			case 'single':
				return is_single();
			case 'page':
				return is_page();
			case 'archive':
				return is_archive() || is_home();
			case 'search':
				return is_search();
			case '404':
				return is_404();
		}
		return false;
	}

	private static function matches_ids( $conditions ) {
		$current = get_queried_object_id();

		$exclude = $conditions['exclude_ids'] ?? array();
		if ( ! empty( $exclude ) && in_array( $current, array_map( 'intval', $exclude ), true ) ) {
			return false;
		}

		$include = $conditions['include_ids'] ?? array();
		if ( ! empty( $include ) && ! in_array( $current, array_map( 'intval', $include ), true ) ) {
			return false;
		}

		return true;
	}
}
