<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GP_Script_Manager_Admin {

	const MENU_SLUG = 'gp-script-manager';
	const CAPABILITY = 'manage_options';

	public static function register() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_post_gp_script_save', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_gp_script_delete', array( __CLASS__, 'handle_delete' ) );
		add_action( 'admin_post_gp_script_toggle', array( __CLASS__, 'handle_toggle' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	public static function add_menu() {
		add_menu_page(
			__( 'Script Manager', 'gp-script-manager' ),
			__( 'Script Manager', 'gp-script-manager' ),
			self::CAPABILITY,
			self::MENU_SLUG,
			array( __CLASS__, 'render_page' ),
			'dashicons-editor-code',
			80
		);
	}

	public static function enqueue_assets( $hook ) {
		if ( strpos( $hook, self::MENU_SLUG ) === false ) {
			return;
		}
		wp_enqueue_style(
			'gp-script-manager-admin',
			GP_SCRIPT_MANAGER_URL . 'assets/admin.css',
			array(),
			GP_SCRIPT_MANAGER_VERSION
		);
		wp_enqueue_script(
			'gp-script-manager-admin',
			GP_SCRIPT_MANAGER_URL . 'assets/admin.js',
			array(),
			GP_SCRIPT_MANAGER_VERSION,
			true
		);
	}

	public static function render_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'gp-script-manager' ) );
		}

		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';

		if ( $action === 'edit' || $action === 'new' ) {
			$id     = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
			$script = $id ? GP_Script_Manager_Repository::find( $id ) : null;
			GP_Script_Manager_Edit_Screen::render( $script );
			return;
		}

		self::render_list();
	}

	private static function render_list() {
		$list = new GP_Script_Manager_List_Table();
		$list->prepare_items();

		$add_url = add_query_arg(
			array(
				'page'   => self::MENU_SLUG,
				'action' => 'new',
			),
			admin_url( 'admin.php' )
		);

		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Script Manager', 'gp-script-manager' ); ?></h1>
			<a href="<?php echo esc_url( $add_url ); ?>" class="page-title-action"><?php esc_html_e( 'Add New', 'gp-script-manager' ); ?></a>
			<hr class="wp-header-end">
			<?php self::render_notices(); ?>
			<form method="get">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::MENU_SLUG ); ?>">
				<?php $list->display(); ?>
			</form>
		</div>
		<?php
	}

	private static function render_notices() {
		if ( empty( $_GET['gp_msg'] ) ) {
			return;
		}
		$messages = array(
			'saved'   => __( 'Script saved.', 'gp-script-manager' ),
			'deleted' => __( 'Script deleted.', 'gp-script-manager' ),
			'toggled' => __( 'Script updated.', 'gp-script-manager' ),
		);
		$key      = sanitize_key( wp_unslash( $_GET['gp_msg'] ) );
		if ( isset( $messages[ $key ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $messages[ $key ] ) . '</p></div>';
		}
	}

	public static function handle_save() {
		self::verify( 'gp_script_save' );

		$id   = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$data = GP_Script_Manager_Script::from_post( $_POST );

		GP_Script_Manager_Repository::save( $data, $id );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => self::MENU_SLUG,
					'gp_msg' => 'saved',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	public static function handle_delete() {
		$id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
		self::verify( 'gp_script_delete_' . $id, 'GET' );

		if ( $id ) {
			GP_Script_Manager_Repository::delete( $id );
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => self::MENU_SLUG,
					'gp_msg' => 'deleted',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	public static function handle_toggle() {
		$id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
		self::verify( 'gp_script_toggle_' . $id, 'GET' );

		if ( $id ) {
			$script = GP_Script_Manager_Repository::find( $id );
			if ( $script ) {
				GP_Script_Manager_Repository::set_enabled( $id, ! $script['enabled'] );
			}
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => self::MENU_SLUG,
					'gp_msg' => 'toggled',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	private static function verify( $action, $method = 'POST' ) {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Permission denied.', 'gp-script-manager' ) );
		}
		$nonce = $method === 'POST'
			? ( $_POST['_wpnonce'] ?? '' )
			: ( $_GET['_wpnonce'] ?? '' );
		if ( ! wp_verify_nonce( $nonce, $action ) ) {
			wp_die( esc_html__( 'Security check failed.', 'gp-script-manager' ) );
		}
	}

}
