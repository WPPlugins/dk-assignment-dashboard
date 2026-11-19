<?php
/**
 * Dashboard widget UI.
 *
 * @package DKAssignmentDashboard
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and renders the dashboard widget.
 */
class DKNM_ADB_Dashboard {

	/**
	 * Hook registration.
	 */
	public function __construct() {
		add_action( 'wp_dashboard_setup', array( $this, 'register_widget' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Add the widget for users who can edit posts.
	 */
	public function register_widget() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'dknm_adb_widget',
			__( 'Assignments', 'dk-assignment-dashboard' ),
			array( $this, 'render' )
		);
	}

	/**
	 * Enqueue assets on the dashboard only.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_assets( $hook ) {
		if ( 'index.php' !== $hook || ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		wp_enqueue_style(
			'dknm-adb-dashboard',
			DKNM_ADB_URL . 'assets/css/dashboard.css',
			array(),
			DKNM_ADB_VERSION
		);

		wp_enqueue_script( 'jquery-ui-dialog' );
		wp_enqueue_script( 'jquery-ui-autocomplete' );
		wp_enqueue_style( 'wp-jquery-ui-dialog' );

		wp_enqueue_script(
			'dknm-adb-dashboard',
			DKNM_ADB_URL . 'assets/js/dashboard.js',
			array( 'jquery', 'jquery-ui-dialog', 'jquery-ui-autocomplete' ),
			DKNM_ADB_VERSION,
			true
		);

		wp_localize_script(
			'dknm-adb-dashboard',
			'DKNMADB',
			array(
				'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
				'nonce'         => wp_create_nonce( 'dknm_adb_nonce' ),
				'currentUserId' => get_current_user_id(),
				'i18n'          => array(
					'noTasks'       => __( 'No to-dos found.', 'dk-assignment-dashboard' ),
					'add'           => __( 'Add To-Do', 'dk-assignment-dashboard' ),
					'update'        => __( 'Update To-Do', 'dk-assignment-dashboard' ),
					'edit'          => __( 'Edit To-Do', 'dk-assignment-dashboard' ),
					'view'          => __( 'View To-Do', 'dk-assignment-dashboard' ),
					'delete'        => __( 'Delete To-Do', 'dk-assignment-dashboard' ),
					'confirmDelete' => __( 'Delete this to-do permanently?', 'dk-assignment-dashboard' ),
					'cancel'        => __( 'Cancel', 'dk-assignment-dashboard' ),
					'close'         => __( 'Close', 'dk-assignment-dashboard' ),
					'yes'           => __( 'Yes', 'dk-assignment-dashboard' ),
					'no'            => __( 'No', 'dk-assignment-dashboard' ),
				),
			)
		);
	}

	/**
	 * Widget markup.
	 */
	public function render() {
		$users = get_users(
			array(
				'role__in' => array( 'administrator', 'editor', 'author', 'contributor' ),
				'orderby'  => 'display_name',
				'order'    => 'ASC',
			)
		);
		?>
		<div id="dknm-adb-widget">
			<div class="dknm-adb-toolbar">
				<div class="dknm-adb-toolbar-left">
					<button class="button button-primary" id="dknm-adb-add" type="button"><?php esc_html_e( 'Add To-Do', 'dk-assignment-dashboard' ); ?></button>
				</div>
				<div class="dknm-adb-toolbar-right">
					<label class="dknm-adb-view-completed">
						<input type="checkbox" id="dknm-adb-view-completed">
						<?php esc_html_e( 'View Completed', 'dk-assignment-dashboard' ); ?>
					</label>
				</div>
			</div>

			<table class="widefat striped" id="dknm-adb-table">
				<thead>
					<tr>
						<th class="dknm-adb-sort" data-sort="title"><?php esc_html_e( 'To-Do', 'dk-assignment-dashboard' ); ?><span class="dknm-adb-sort-icon"></span></th>
						<th class="dknm-adb-sort" data-sort="assigned_name"><?php esc_html_e( 'Assigned', 'dk-assignment-dashboard' ); ?><span class="dknm-adb-sort-icon"></span></th>
						<th class="dknm-adb-sort" data-sort="due_date"><?php esc_html_e( 'Due', 'dk-assignment-dashboard' ); ?><span class="dknm-adb-sort-icon"></span></th>
						<th class="dknm-adb-sort" data-sort="priority"><?php esc_html_e( 'Priority', 'dk-assignment-dashboard' ); ?><span class="dknm-adb-sort-icon"></span></th>
					</tr>
				</thead>
				<tbody id="dknm-adb-body">
					<tr><td colspan="4"><?php esc_html_e( 'Loading…', 'dk-assignment-dashboard' ); ?></td></tr>
				</tbody>
			</table>
		</div>

		<div id="dknm-adb-view-modal" style="display:none;">
			<input type="hidden" id="dknm-adb-view-task-id" />
			<div class="dknm-adb-view-line"><strong><?php esc_html_e( 'Title:', 'dk-assignment-dashboard' ); ?></strong> <span id="dknm-adb-view-title"></span></div>
			<div class="dknm-adb-view-line"><strong><?php esc_html_e( 'Description:', 'dk-assignment-dashboard' ); ?></strong> <span id="dknm-adb-view-description"></span></div>
			<div class="dknm-adb-view-line" id="dknm-adb-view-related-row" style="display:none;">
				<strong><?php esc_html_e( 'Related:', 'dk-assignment-dashboard' ); ?></strong>
				<a href="#" target="_blank" rel="noopener noreferrer" id="dknm-adb-view-related-link"></a>
			</div>
			<div class="dknm-adb-view-line"><strong><?php esc_html_e( 'Assigned:', 'dk-assignment-dashboard' ); ?></strong> <span id="dknm-adb-view-assigned"></span></div>
			<div class="dknm-adb-view-line"><strong><?php esc_html_e( 'Due:', 'dk-assignment-dashboard' ); ?></strong> <span id="dknm-adb-view-due"></span></div>
			<div class="dknm-adb-view-line"><strong><?php esc_html_e( 'Priority:', 'dk-assignment-dashboard' ); ?></strong> <span id="dknm-adb-view-priority"></span></div>
			<div class="dknm-adb-view-line"><strong><?php esc_html_e( 'Completed:', 'dk-assignment-dashboard' ); ?></strong> <span id="dknm-adb-view-completed-text"></span></div>
		</div>

		<div id="dknm-adb-modal" style="display:none;">
			<input type="hidden" id="dknm-adb-task-id" />
			<input type="hidden" id="dknm-adb-related-id" />

			<label for="dknm-adb-title"><?php esc_html_e( 'Title', 'dk-assignment-dashboard' ); ?></label>
			<input type="text" id="dknm-adb-title" />

			<label for="dknm-adb-description"><?php esc_html_e( 'Description', 'dk-assignment-dashboard' ); ?></label>
			<textarea id="dknm-adb-description"></textarea>

			<label for="dknm-adb-related-search"><?php esc_html_e( 'Related page or post', 'dk-assignment-dashboard' ); ?></label>
			<input type="text" id="dknm-adb-related-search" placeholder="<?php esc_attr_e( 'Search posts or pages…', 'dk-assignment-dashboard' ); ?>" />

			<label for="dknm-adb-assigned-user"><?php esc_html_e( 'Assigned user', 'dk-assignment-dashboard' ); ?></label>
			<select id="dknm-adb-assigned-user">
				<?php foreach ( $users as $user ) : ?>
					<option value="<?php echo esc_attr( $user->ID ); ?>">
						<?php echo esc_html( $user->display_name ); ?>
					</option>
				<?php endforeach; ?>
			</select>

			<label for="dknm-adb-due-date"><?php esc_html_e( 'Due date', 'dk-assignment-dashboard' ); ?></label>
			<input type="date" id="dknm-adb-due-date" />

			<label for="dknm-adb-priority"><?php esc_html_e( 'Priority', 'dk-assignment-dashboard' ); ?></label>
			<select id="dknm-adb-priority">
				<option value="1"><?php esc_html_e( '1 (Highest)', 'dk-assignment-dashboard' ); ?></option>
				<option value="2">2</option>
				<option value="3" selected>3</option>
				<option value="4">4</option>
				<option value="5"><?php esc_html_e( '5 (Lowest)', 'dk-assignment-dashboard' ); ?></option>
			</select>

			<div class="dknm-adb-checkbox-row">
				<input type="checkbox" id="dknm-adb-completed" />
				<label for="dknm-adb-completed"><?php esc_html_e( 'Completed', 'dk-assignment-dashboard' ); ?></label>
			</div>
		</div>
		<?php
	}
}
