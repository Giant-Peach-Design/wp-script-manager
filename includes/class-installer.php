<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GP_Script_Manager_Installer {

	const DB_VERSION = '1.0.0';

	public static function activate() {
		self::install_table();
		update_option( 'gp_script_manager_db_version', self::DB_VERSION );
	}

	public static function deactivate() {
		// Intentionally empty — table is preserved on deactivate, dropped only on uninstall.
	}

	public static function maybe_upgrade() {
		if ( get_option( 'gp_script_manager_db_version' ) !== self::DB_VERSION ) {
			self::install_table();
			update_option( 'gp_script_manager_db_version', self::DB_VERSION );
		}
	}

	private static function install_table() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table           = $wpdb->prefix . GP_SCRIPT_MANAGER_TABLE;
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			name VARCHAR(191) NOT NULL DEFAULT '',
			type VARCHAR(20) NOT NULL DEFAULT 'inline',
			src TEXT NULL,
			content LONGTEXT NULL,
			position VARCHAR(20) NOT NULL DEFAULT 'wp_footer',
			strategy VARCHAR(20) NOT NULL DEFAULT 'defer',
			conditions LONGTEXT NULL,
			enabled TINYINT(1) NOT NULL DEFAULT 1,
			sort_order INT NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY enabled_position (enabled, position),
			KEY sort_order (sort_order)
		) {$charset_collate};";

		dbDelta( $sql );
	}
}
