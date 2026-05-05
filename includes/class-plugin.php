<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GP_Script_Manager_Plugin {

	private static $instance = null;

	public static function instance() {
		if ( self::$instance === null ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		GP_Script_Manager_Installer::maybe_upgrade();

		if ( is_admin() ) {
			GP_Script_Manager_Admin::register();
		}

		GP_Script_Manager_Renderer::register();
	}
}
