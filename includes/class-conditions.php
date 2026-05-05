<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GP_Script_Manager_Conditions {

	/**
	 * Decide whether a script should render given a request context.
	 *
	 * Conditions array (in $script['conditions']):
	 *   page_types  => array of 'front'|'single'|'page'|'archive'|'search'|'404'
	 *   logged_in   => 'any'|'in'|'out'
	 *   include_ids => int[]   (when non-empty, queried_id must match one)
	 *   exclude_ids => int[]   (queried_id must not match any)
	 * Empty/missing keys mean "no restriction".
	 *
	 * Context bag (boolean answers to WP query questions):
	 *   logged_in, queried_id,
	 *   is_front_page, is_single, is_page, is_archive_or_home, is_search, is_404
	 */
	public static function matches( $script, $context ) {
		$conditions = isset( $script['conditions'] ) && is_array( $script['conditions'] )
			? $script['conditions']
			: array();

		$matched = self::matches_logged_in( $conditions, $context )
			&& self::matches_page_type( $conditions, $context )
			&& self::matches_ids( $conditions, $context );

		return self::filter( $matched, $script );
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

	private static function matches_logged_in( $conditions, $context ) {
		$rule = $conditions['logged_in'] ?? 'any';
		if ( $rule === 'in' ) {
			return ! empty( $context['logged_in'] );
		}
		if ( $rule === 'out' ) {
			return empty( $context['logged_in'] );
		}
		return true;
	}

	private static function matches_page_type( $conditions, $context ) {
		$types = $conditions['page_types'] ?? array();
		if ( empty( $types ) || ! is_array( $types ) ) {
			return true;
		}

		foreach ( $types as $type ) {
			if ( self::context_is_page_type( $context, $type ) ) {
				return true;
			}
		}
		return false;
	}

	private static function context_is_page_type( $context, $type ) {
		switch ( $type ) {
			case 'front':
				return ! empty( $context['is_front_page'] );
			case 'single':
				return ! empty( $context['is_single'] );
			case 'page':
				return ! empty( $context['is_page'] );
			case 'archive':
				return ! empty( $context['is_archive_or_home'] );
			case 'search':
				return ! empty( $context['is_search'] );
			case '404':
				return ! empty( $context['is_404'] );
		}
		return false;
	}

	private static function matches_ids( $conditions, $context ) {
		$current = isset( $context['queried_id'] ) ? (int) $context['queried_id'] : 0;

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
