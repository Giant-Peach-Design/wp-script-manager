<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GP_Script_Manager_Edit_Screen {

	public static function render( $script ) {
		$is_new = empty( $script );
		$script = wp_parse_args(
			$script ?: array(),
			array(
				'id'         => 0,
				'name'       => '',
				'type'       => 'inline',
				'src'        => '',
				'content'    => '',
				'position'   => 'wp_footer',
				'strategy'   => 'defer',
				'conditions' => array(),
				'enabled'    => true,
				'sort_order' => 0,
			)
		);

		$conditions = wp_parse_args(
			$script['conditions'],
			array(
				'page_types'  => array(),
				'logged_in'   => 'any',
				'include_ids' => array(),
				'exclude_ids' => array(),
			)
		);

		$back_url = add_query_arg(
			array( 'page' => GP_Script_Manager_Admin::MENU_SLUG ),
			admin_url( 'admin.php' )
		);

		$types = array(
			'external' => __( 'External (script with src URL)', 'gp-script-manager' ),
			'inline'   => __( 'Inline JS', 'gp-script-manager' ),
			'html'     => __( 'Raw HTML (e.g. GTM noscript, pixel)', 'gp-script-manager' ),
		);
		$positions = array(
			'wp_head'      => __( '<head>', 'gp-script-manager' ),
			'wp_body_open' => __( 'After <body> open', 'gp-script-manager' ),
			'wp_footer'    => __( 'Before </body>', 'gp-script-manager' ),
		);
		$strategies = array(
			'normal'         => __( 'Normal (blocking)', 'gp-script-manager' ),
			'defer'          => __( 'Defer', 'gp-script-manager' ),
			'async'          => __( 'Async', 'gp-script-manager' ),
			'on-interaction' => __( 'On first user interaction (best for performance)', 'gp-script-manager' ),
		);
		$page_types = array(
			'front'   => __( 'Front page', 'gp-script-manager' ),
			'single'  => __( 'Single posts', 'gp-script-manager' ),
			'page'    => __( 'Pages', 'gp-script-manager' ),
			'archive' => __( 'Archives & blog index', 'gp-script-manager' ),
			'search'  => __( 'Search results', 'gp-script-manager' ),
			'404'     => __( '404', 'gp-script-manager' ),
		);
		$logged_in_options = array(
			'any' => __( 'Any visitor', 'gp-script-manager' ),
			'in'  => __( 'Logged-in users only', 'gp-script-manager' ),
			'out' => __( 'Logged-out users only', 'gp-script-manager' ),
		);

		?>
		<div class="wrap gp-script-edit">
			<h1>
				<?php echo $is_new
					? esc_html__( 'Add Script', 'gp-script-manager' )
					: esc_html__( 'Edit Script', 'gp-script-manager' ); ?>
				<a href="<?php echo esc_url( $back_url ); ?>" class="page-title-action"><?php esc_html_e( 'Back to list', 'gp-script-manager' ); ?></a>
			</h1>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="gp_script_save">
				<input type="hidden" name="id" value="<?php echo (int) $script['id']; ?>">
				<?php wp_nonce_field( 'gp_script_save' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="gp-name"><?php esc_html_e( 'Name', 'gp-script-manager' ); ?></label></th>
						<td>
							<input type="text" id="gp-name" name="name" class="regular-text" value="<?php echo esc_attr( $script['name'] ); ?>" required>
							<p class="description"><?php esc_html_e( 'Internal label, e.g. "Google Analytics" or "Intercom".', 'gp-script-manager' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="gp-type"><?php esc_html_e( 'Type', 'gp-script-manager' ); ?></label></th>
						<td>
							<select id="gp-type" name="type" data-gp-type-select>
								<?php foreach ( $types as $value => $label ) : ?>
									<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $script['type'], $value ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>

					<tr data-gp-type-row="external">
						<th scope="row"><label for="gp-src"><?php esc_html_e( 'Script URL', 'gp-script-manager' ); ?></label></th>
						<td>
							<input type="url" id="gp-src" name="src" class="large-text" value="<?php echo esc_attr( $script['src'] ); ?>" placeholder="https://...">
						</td>
					</tr>

					<tr data-gp-type-row="inline,html">
						<th scope="row"><label for="gp-content"><?php esc_html_e( 'Code', 'gp-script-manager' ); ?></label></th>
						<td>
							<textarea id="gp-content" name="content" rows="10" class="large-text code" spellcheck="false"><?php echo esc_textarea( $script['content'] ); ?></textarea>
							<p class="description">
								<?php esc_html_e( 'For Inline JS, paste only the JS body (no <script> tags). For Raw HTML, paste the full markup.', 'gp-script-manager' ); ?>
							</p>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="gp-position"><?php esc_html_e( 'Position', 'gp-script-manager' ); ?></label></th>
						<td>
							<select id="gp-position" name="position">
								<?php foreach ( $positions as $value => $label ) : ?>
									<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $script['position'], $value ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="gp-strategy"><?php esc_html_e( 'Load strategy', 'gp-script-manager' ); ?></label></th>
						<td>
							<select id="gp-strategy" name="strategy">
								<?php foreach ( $strategies as $value => $label ) : ?>
									<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $script['strategy'], $value ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php esc_html_e( 'On-interaction delays loading until the user scrolls, clicks, or types — major performance win for analytics, chat widgets, and pixels.', 'gp-script-manager' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Page types', 'gp-script-manager' ); ?></th>
						<td>
							<fieldset>
								<?php foreach ( $page_types as $value => $label ) : ?>
									<label style="display:inline-block;margin-right:14px;">
										<input type="checkbox" name="conditions[page_types][]" value="<?php echo esc_attr( $value ); ?>" <?php checked( in_array( $value, $conditions['page_types'], true ) ); ?>>
										<?php echo esc_html( $label ); ?>
									</label>
								<?php endforeach; ?>
							</fieldset>
							<p class="description"><?php esc_html_e( 'Leave all unchecked to load on every page.', 'gp-script-manager' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="gp-logged-in"><?php esc_html_e( 'Visitor type', 'gp-script-manager' ); ?></label></th>
						<td>
							<select id="gp-logged-in" name="conditions[logged_in]">
								<?php foreach ( $logged_in_options as $value => $label ) : ?>
									<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $conditions['logged_in'], $value ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="gp-include-ids"><?php esc_html_e( 'Only on post/page IDs', 'gp-script-manager' ); ?></label></th>
						<td>
							<input type="text" id="gp-include-ids" name="conditions[include_ids]" class="regular-text" value="<?php echo esc_attr( implode( ', ', array_map( 'intval', $conditions['include_ids'] ) ) ); ?>" placeholder="e.g. 12, 45, 89">
							<p class="description"><?php esc_html_e( 'Comma-separated. Leave blank for no restriction.', 'gp-script-manager' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="gp-exclude-ids"><?php esc_html_e( 'Exclude post/page IDs', 'gp-script-manager' ); ?></label></th>
						<td>
							<input type="text" id="gp-exclude-ids" name="conditions[exclude_ids]" class="regular-text" value="<?php echo esc_attr( implode( ', ', array_map( 'intval', $conditions['exclude_ids'] ) ) ); ?>" placeholder="e.g. 7, 14">
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="gp-sort"><?php esc_html_e( 'Sort order', 'gp-script-manager' ); ?></label></th>
						<td>
							<input type="number" id="gp-sort" name="sort_order" value="<?php echo (int) $script['sort_order']; ?>" class="small-text">
							<p class="description"><?php esc_html_e( 'Lower numbers render first within the same position.', 'gp-script-manager' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Enabled', 'gp-script-manager' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="enabled" value="1" <?php checked( $script['enabled'] ); ?>>
								<?php esc_html_e( 'Output this script on the front end', 'gp-script-manager' ); ?>
							</label>
						</td>
					</tr>
				</table>

				<?php submit_button( $is_new ? __( 'Create Script', 'gp-script-manager' ) : __( 'Save Changes', 'gp-script-manager' ) ); ?>
			</form>
		</div>
		<?php
	}
}
