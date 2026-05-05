<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GP_Script_Manager_Repository {

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . GP_SCRIPT_MANAGER_TABLE;
	}

	public static function find( $id ) {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ), // phpcs:ignore
			ARRAY_A
		);
		return $row ? self::hydrate( $row ) : null;
	}

	public static function all( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'enabled_only' => false,
			'position'     => null,
			'orderby'      => 'sort_order',
			'order'        => 'ASC',
		);
		$args = wp_parse_args( $args, $defaults );

		$where  = array( '1=1' );
		$params = array();

		if ( $args['enabled_only'] ) {
			$where[] = 'enabled = 1';
		}

		if ( $args['position'] ) {
			$where[]  = 'position = %s';
			$params[] = $args['position'];
		}

		$orderby = in_array( $args['orderby'], array( 'sort_order', 'name', 'id', 'updated_at' ), true )
			? $args['orderby']
			: 'sort_order';
		$order   = strtoupper( $args['order'] ) === 'DESC' ? 'DESC' : 'ASC';

		$sql = 'SELECT * FROM ' . self::table() . ' WHERE ' . implode( ' AND ', $where ) . " ORDER BY {$orderby} {$order}, id ASC";

		if ( ! empty( $params ) ) {
			$sql = $wpdb->prepare( $sql, $params ); // phpcs:ignore
		}

		$rows = $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore

		return array_map( array( __CLASS__, 'hydrate' ), $rows ?: array() );
	}

	public static function save( $data, $id = 0 ) {
		global $wpdb;

		$now    = current_time( 'mysql' );
		$row    = self::prepare_row( $data );
		$format = self::row_format();

		if ( $id ) {
			$row['updated_at'] = $now;
			$format[]          = '%s';
			$wpdb->update( self::table(), $row, array( 'id' => $id ), $format, array( '%d' ) );
			return (int) $id;
		}

		$row['created_at'] = $now;
		$row['updated_at'] = $now;
		$format[]          = '%s';
		$format[]          = '%s';

		$wpdb->insert( self::table(), $row, $format );
		return (int) $wpdb->insert_id;
	}

	public static function delete( $id ) {
		global $wpdb;
		return (bool) $wpdb->delete( self::table(), array( 'id' => $id ), array( '%d' ) );
	}

	public static function set_enabled( $id, $enabled ) {
		global $wpdb;
		return (bool) $wpdb->update(
			self::table(),
			array(
				'enabled'    => $enabled ? 1 : 0,
				'updated_at' => current_time( 'mysql' ),
			),
			array( 'id' => $id ),
			array( '%d', '%s' ),
			array( '%d' )
		);
	}

	private static function prepare_row( $data ) {
		$conditions = isset( $data['conditions'] ) && is_array( $data['conditions'] )
			? wp_json_encode( $data['conditions'] )
			: '';

		return array(
			'name'       => isset( $data['name'] ) ? sanitize_text_field( $data['name'] ) : '',
			'type'       => self::sanitize_enum( $data['type'] ?? 'inline', array( 'external', 'inline', 'html' ), 'inline' ),
			'src'        => isset( $data['src'] ) ? esc_url_raw( $data['src'] ) : '',
			'content'    => isset( $data['content'] ) ? (string) $data['content'] : '',
			'position'   => self::sanitize_enum( $data['position'] ?? 'wp_footer', array( 'wp_head', 'wp_body_open', 'wp_footer' ), 'wp_footer' ),
			'strategy'   => self::sanitize_enum( $data['strategy'] ?? 'defer', array( 'normal', 'defer', 'async', 'on-interaction' ), 'defer' ),
			'conditions' => $conditions,
			'enabled'    => ! empty( $data['enabled'] ) ? 1 : 0,
			'sort_order' => isset( $data['sort_order'] ) ? (int) $data['sort_order'] : 0,
		);
	}

	private static function row_format() {
		return array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d' );
	}

	private static function sanitize_enum( $value, $allowed, $default ) {
		return in_array( $value, $allowed, true ) ? $value : $default;
	}

	private static function hydrate( $row ) {
		$row['enabled']    = (int) $row['enabled'] === 1;
		$row['sort_order'] = (int) $row['sort_order'];
		$row['conditions'] = ! empty( $row['conditions'] ) ? json_decode( $row['conditions'], true ) : array();
		if ( ! is_array( $row['conditions'] ) ) {
			$row['conditions'] = array();
		}
		return $row;
	}
}
