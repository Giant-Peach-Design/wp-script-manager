<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class GP_Script_Manager_List_Table extends WP_List_Table {

	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'script',
				'plural'   => 'scripts',
				'ajax'     => false,
			)
		);
	}

	public function get_columns() {
		return array(
			'name'     => __( 'Name', 'gp-script-manager' ),
			'type'     => __( 'Type', 'gp-script-manager' ),
			'position' => __( 'Position', 'gp-script-manager' ),
			'strategy' => __( 'Strategy', 'gp-script-manager' ),
			'enabled'  => __( 'Enabled', 'gp-script-manager' ),
		);
	}

	public function prepare_items() {
		$this->_column_headers = array( $this->get_columns(), array(), array() );
		$this->items           = GP_Script_Manager_Repository::all();
	}

	public function no_items() {
		esc_html_e( 'No scripts yet.', 'gp-script-manager' );
	}

	public function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'type':
				return esc_html( $this->label_for( $item['type'], array(
					'external' => __( 'External', 'gp-script-manager' ),
					'inline'   => __( 'Inline JS', 'gp-script-manager' ),
					'html'     => __( 'Raw HTML', 'gp-script-manager' ),
				) ) );
			case 'position':
				return esc_html( $this->label_for( $item['position'], array(
					'wp_head'      => __( 'Head', 'gp-script-manager' ),
					'wp_body_open' => __( 'Body open', 'gp-script-manager' ),
					'wp_footer'    => __( 'Footer', 'gp-script-manager' ),
				) ) );
			case 'strategy':
				return esc_html( $this->label_for( $item['strategy'], array(
					'normal'         => __( 'Normal', 'gp-script-manager' ),
					'defer'          => __( 'Defer', 'gp-script-manager' ),
					'async'          => __( 'Async', 'gp-script-manager' ),
					'on-interaction' => __( 'On interaction', 'gp-script-manager' ),
				) ) );
			case 'enabled':
				return $item['enabled']
					? '<span class="gp-pill gp-pill-on">' . esc_html__( 'On', 'gp-script-manager' ) . '</span>'
					: '<span class="gp-pill gp-pill-off">' . esc_html__( 'Off', 'gp-script-manager' ) . '</span>';
		}
		return '';
	}

	public function column_name( $item ) {
		$edit_url   = add_query_arg(
			array(
				'page'   => GP_Script_Manager_Admin::MENU_SLUG,
				'action' => 'edit',
				'id'     => $item['id'],
			),
			admin_url( 'admin.php' )
		);
		$toggle_url = wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'gp_script_toggle',
					'id'     => $item['id'],
				),
				admin_url( 'admin-post.php' )
			),
			'gp_script_toggle_' . $item['id']
		);
		$delete_url = wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'gp_script_delete',
					'id'     => $item['id'],
				),
				admin_url( 'admin-post.php' )
			),
			'gp_script_delete_' . $item['id']
		);

		$actions = array(
			'edit'   => '<a href="' . esc_url( $edit_url ) . '">' . esc_html__( 'Edit', 'gp-script-manager' ) . '</a>',
			'toggle' => '<a href="' . esc_url( $toggle_url ) . '">'
				. ( $item['enabled'] ? esc_html__( 'Disable', 'gp-script-manager' ) : esc_html__( 'Enable', 'gp-script-manager' ) )
				. '</a>',
			'delete' => '<a href="' . esc_url( $delete_url ) . '" onclick="return confirm(\'' . esc_js( __( 'Delete this script?', 'gp-script-manager' ) ) . '\');" style="color:#a00;">'
				. esc_html__( 'Delete', 'gp-script-manager' ) . '</a>',
		);

		$name = $item['name'] !== '' ? $item['name'] : __( '(untitled)', 'gp-script-manager' );

		return '<strong><a href="' . esc_url( $edit_url ) . '">' . esc_html( $name ) . '</a></strong>'
			. $this->row_actions( $actions );
	}

	private function label_for( $key, $map ) {
		return $map[ $key ] ?? $key;
	}
}
