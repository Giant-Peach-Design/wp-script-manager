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
		return $row ? GP_Script_Manager_Script::from_row( $row ) : null;
	}

	public static function all_scripts() {
		global $wpdb;
		$rows = $wpdb->get_results(
			'SELECT * FROM ' . self::table() . ' ORDER BY sort_order ASC, id ASC', // phpcs:ignore
			ARRAY_A
		);
		return array_map( array( 'GP_Script_Manager_Script', 'from_row' ), $rows ?: array() );
	}

	public static function enabled_scripts() {
		global $wpdb;
		$rows = $wpdb->get_results(
			'SELECT * FROM ' . self::table() . ' WHERE enabled = 1 ORDER BY sort_order ASC, id ASC', // phpcs:ignore
			ARRAY_A
		);
		return array_map( array( 'GP_Script_Manager_Script', 'from_row' ), $rows ?: array() );
	}

	public static function save( $data, $id = 0 ) {
		global $wpdb;

		$now                  = current_time( 'mysql' );
		list( $row, $format ) = GP_Script_Manager_Script::to_row( $data );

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

}
