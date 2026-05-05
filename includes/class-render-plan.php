<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pure render planner. Given a list of (already-enabled) scripts and a
 * request context, returns the scripts grouped by position plus a
 * needs_loader flag. No WP calls, no I/O — Renderer wires the request side.
 */
class GP_Script_Manager_Render_Plan {

	/**
	 * @param array $scripts Hydrated, enabled scripts in render order.
	 * @param array $context Request context bag — see Renderer::current_context().
	 * @return array{
	 *   wp_head: array, wp_body_open: array, wp_footer: array, needs_loader: bool
	 * }
	 */
	public static function build( array $scripts, array $context ) {
		$plan = array(
			'wp_head'      => array(),
			'wp_body_open' => array(),
			'wp_footer'    => array(),
			'needs_loader' => false,
		);

		foreach ( $scripts as $script ) {
			if ( ! GP_Script_Manager_Conditions::matches( $script, $context ) ) {
				continue;
			}

			$position = $script['position'] ?? '';
			if ( ! isset( $plan[ $position ] ) ) {
				continue;
			}

			$plan[ $position ][] = $script;

			if ( ( $script['strategy'] ?? '' ) === 'on-interaction' ) {
				$plan['needs_loader'] = true;
			}
		}

		return $plan;
	}
}
