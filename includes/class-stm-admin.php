<?php
/**
 * Admin UI: menu page, form processing, task table.
 *
 * @package SmartTaskManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class STM_Admin {

	private static ?STM_Admin $instance = null;

	private const STATUSES   = array( 'pending', 'completed' );
	private const PRIORITIES = array( 'high', 'medium', 'low' );

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_post_stm_add_task', array( $this, 'handle_add_task' ) );
		add_action( 'admin_post_stm_edit_task', array( $this, 'handle_edit_task' ) );
		add_action( 'admin_post_stm_delete_task', array( $this, 'handle_delete_task' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public static function get_instance(): STM_Admin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	// ── Menu ──────────────────────────────────────────────────────────────────

	public function register_menu(): void {
		add_menu_page(
			__( 'Task Manager', 'smart-task-manager' ),
			__( 'Task Manager', 'smart-task-manager' ),
			'manage_options',
			'smart-task-manager',
			array( $this, 'render_page' ),
			'dashicons-clipboard',
			25
		);
	}

	// ── Assets ────────────────────────────────────────────────────────────────

	public function enqueue_assets( string $hook ): void {
		if ( 'toplevel_page_smart-task-manager' !== $hook ) {
			return;
		}
		wp_enqueue_style(
			'stm-admin',
			STM_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			STM_VERSION
		);
		wp_enqueue_script(
			'stm-admin',
			STM_PLUGIN_URL . 'assets/js/admin.js',
			array(),
			STM_VERSION,
			true
		);
	}

	// ── Render Page ───────────────────────────────────────────────────────────

	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'smart-task-manager' ) );
		}

		// Edit mode.
		$edit_id   = isset( $_GET['stm_edit'] ) ? absint( $_GET['stm_edit'] ) : 0;
		$edit_task = null;
		if ( $edit_id ) {
			$p = get_post( $edit_id );
			if ( $p && 'stm_task' === $p->post_type ) {
				$edit_task = $p;
			}
		}

		// Filter.
		$filter_status = isset( $_GET['stm_filter'] ) ? sanitize_key( $_GET['stm_filter'] ) : '';
		if ( ! in_array( $filter_status, self::STATUSES, true ) ) {
			$filter_status = '';
		}

		// Fetch all tasks once, derive counts from single query.
		$all_tasks       = $this->get_tasks( '' );
		$pending_count   = 0;
		$completed_count = 0;
		foreach ( $all_tasks as $t ) {
			$s = get_post_meta( $t->ID, '_stm_status', true );
			if ( 'completed' === $s ) {
				++$completed_count;
			} else {
				++$pending_count;
			}
		}
		$all_count = count( $all_tasks );

		// Apply filter for display.
		if ( '' !== $filter_status ) {
			$tasks = array_filter(
				$all_tasks,
				static function ( $t ) use ( $filter_status ) {
					$s = get_post_meta( $t->ID, '_stm_status', true );
					return $s === $filter_status;
				}
			);
			$tasks = array_values( $tasks );
		} else {
			$tasks = $all_tasks;
		}

		// Transient-based notice.
		$notice = $this->get_notice();
		?>
		<div class="wrap stm-wrap">
			<h1 class="wp-heading-inline">
				<?php esc_html_e( 'Smart Task Manager', 'smart-task-manager' ); ?>
			</h1>

			<?php if ( $notice ) : ?>
				<div class="stm-notice stm-notice--<?php echo esc_attr( $notice['type'] ); ?>">
					<span class="stm-notice__icon">
						<?php echo 'success' === $notice['type'] ? '✓' : '✕'; ?>
					</span>
					<span class="stm-notice__message"><?php echo esc_html( $notice['message'] ); ?></span>
				</div>
			<?php endif; ?>

			<!-- ── Add / Edit Form ── -->
			<div class="stm-card">
				<h2>
					<?php if ( $edit_task ) : ?>
						<?php esc_html_e( 'Edit Task', 'smart-task-manager' ); ?>
					<?php else : ?>
						<?php esc_html_e( 'Add New Task', 'smart-task-manager' ); ?>
					<?php endif; ?>
				</h2>

				<?php if ( $edit_task ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'stm_edit_task_' . $edit_task->ID, 'stm_nonce' ); ?>
						<input type="hidden" name="action" value="stm_edit_task">
						<input type="hidden" name="stm_task_id" value="<?php echo esc_attr( $edit_task->ID ); ?>">
						<?php $this->render_form_fields( $edit_task ); ?>
						<div class="stm-form-actions">
							<?php submit_button( __( 'Update Task', 'smart-task-manager' ), 'primary', 'stm_submit', false ); ?>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=smart-task-manager' ) ); ?>" class="button">
								<?php esc_html_e( 'Cancel', 'smart-task-manager' ); ?>
							</a>
						</div>
					</form>
				<?php else : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'stm_add_task', 'stm_nonce' ); ?>
						<input type="hidden" name="action" value="stm_add_task">
						<?php $this->render_form_fields(); ?>
						<?php submit_button( __( 'Add Task', 'smart-task-manager' ), 'primary', 'stm_submit' ); ?>
					</form>
				<?php endif; ?>
			</div>

			<!-- ── Task Table ── -->
			<div class="stm-card">
				<div class="stm-table-header">
					<h2>
						<?php
						printf(
							/* translators: %d: number of tasks */
							esc_html__( 'All Tasks (%d)', 'smart-task-manager' ),
							$all_count
						);
						?>
					</h2>

					<!-- Filter tabs -->
					<ul class="stm-filter-tabs">
						<li>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=smart-task-manager' ) ); ?>"
							   class="<?php echo '' === $filter_status ? 'current' : ''; ?>">
								<?php printf( esc_html__( 'All (%d)', 'smart-task-manager' ), $all_count ); ?>
							</a>
						</li>
						<li>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=smart-task-manager&stm_filter=pending' ) ); ?>"
							   class="<?php echo 'pending' === $filter_status ? 'current' : ''; ?>">
								<?php printf( esc_html__( 'Pending (%d)', 'smart-task-manager' ), $pending_count ); ?>
							</a>
						</li>
						<li>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=smart-task-manager&stm_filter=completed' ) ); ?>"
							   class="<?php echo 'completed' === $filter_status ? 'current' : ''; ?>">
								<?php printf( esc_html__( 'Completed (%d)', 'smart-task-manager' ), $completed_count ); ?>
							</a>
						</li>
					</ul>
				</div>

				<?php if ( empty( $tasks ) ) : ?>
					<p class="stm-empty">
						<?php esc_html_e( 'No tasks found. Add your first task above!', 'smart-task-manager' ); ?>
					</p>
				<?php else : ?>
					<table class="wp-list-table widefat fixed striped stm-table">
						<thead>
							<tr>
								<th scope="col" style="width:40px"><?php esc_html_e( '#', 'smart-task-manager' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Task Title', 'smart-task-manager' ); ?></th>
								<th scope="col" style="width:120px"><?php esc_html_e( 'Status', 'smart-task-manager' ); ?></th>
								<th scope="col" style="width:100px"><?php esc_html_e( 'Priority', 'smart-task-manager' ); ?></th>
								<th scope="col" style="width:130px"><?php esc_html_e( 'Due Date', 'smart-task-manager' ); ?></th>
								<th scope="col" style="width:140px"><?php esc_html_e( 'Created', 'smart-task-manager' ); ?></th>
								<th scope="col" style="width:140px"><?php esc_html_e( 'Actions', 'smart-task-manager' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $tasks as $i => $task ) :
								$status   = get_post_meta( $task->ID, '_stm_status', true );
								$status   = in_array( $status, self::STATUSES, true ) ? $status : 'pending';
								$priority = get_post_meta( $task->ID, '_stm_priority', true );
								$priority = in_array( $priority, self::PRIORITIES, true ) ? $priority : 'medium';
								$due_date = get_post_meta( $task->ID, '_stm_due_date', true );

								$status_label   = 'completed' === $status
									? __( 'Completed', 'smart-task-manager' )
									: __( 'Pending', 'smart-task-manager' );
								$priority_label = ucfirst( $priority );

								$edit_url = admin_url( 'admin.php?page=smart-task-manager&stm_edit=' . $task->ID );
								$delete_url = wp_nonce_url(
									admin_url( 'admin-post.php?action=stm_delete_task&task_id=' . $task->ID ),
									'stm_delete_task_' . $task->ID
								);

								// Overdue check.
								$is_overdue = ( $due_date && 'pending' === $status && strtotime( $due_date ) < strtotime( 'today' ) );
							?>
							<tr class="stm-row stm-row--<?php echo esc_attr( $status ); ?><?php echo $is_overdue ? ' stm-row--overdue' : ''; ?>">
								<td><?php echo esc_html( $i + 1 ); ?></td>
								<td class="stm-task-title">
									<?php echo esc_html( get_the_title( $task ) ); ?>
									<?php if ( $is_overdue ) : ?>
										<span class="stm-overdue-badge"><?php esc_html_e( 'Overdue', 'smart-task-manager' ); ?></span>
									<?php endif; ?>
								</td>
								<td>
									<span class="stm-status stm-status--<?php echo esc_attr( $status ); ?>">
										<?php echo esc_html( $status_label ); ?>
									</span>
								</td>
								<td>
									<span class="stm-priority stm-priority--<?php echo esc_attr( $priority ); ?>">
										<?php echo esc_html( $priority_label ); ?>
									</span>
								</td>
								<td>
									<?php echo $due_date ? esc_html( wp_date( get_option( 'date_format' ), strtotime( $due_date ) ) ) : '—'; ?>
								</td>
								<td>
									<?php
									echo esc_html(
										wp_date(
											get_option( 'date_format' ),
											strtotime( $task->post_date )
										)
									);
									?>
								</td>
								<td class="stm-actions">
									<a href="<?php echo esc_url( $edit_url ); ?>" class="stm-edit button button-small">
										<?php esc_html_e( 'Edit', 'smart-task-manager' ); ?>
									</a>
									<a
										href="<?php echo esc_url( $delete_url ); ?>"
										class="stm-delete button button-small"
										onclick="return confirm('<?php echo esc_js( __( 'Delete this task?', 'smart-task-manager' ) ); ?>');"
									>
										<?php esc_html_e( 'Delete', 'smart-task-manager' ); ?>
									</a>
								</td>
							</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	// ── Form Fields (shared between add & edit) ────────────────────────────

	private function render_form_fields( ?WP_Post $task = null ): void {
		$title    = $task ? get_the_title( $task ) : '';
		$status   = $task ? get_post_meta( $task->ID, '_stm_status', true ) : 'pending';
		$priority = $task ? get_post_meta( $task->ID, '_stm_priority', true ) : 'medium';
		$due_date = $task ? get_post_meta( $task->ID, '_stm_due_date', true ) : '';

		$status   = in_array( $status, self::STATUSES, true ) ? $status : 'pending';
		$priority = in_array( $priority, self::PRIORITIES, true ) ? $priority : 'medium';
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="stm_task_title">
						<?php esc_html_e( 'Task Title', 'smart-task-manager' ); ?>
						<span class="required">*</span>
					</label>
				</th>
				<td>
					<input
						type="text"
						id="stm_task_title"
						name="stm_task_title"
						class="regular-text"
						required
						maxlength="200"
						value="<?php echo esc_attr( $title ); ?>"
						placeholder="<?php esc_attr_e( 'Enter task title…', 'smart-task-manager' ); ?>"
					>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="stm_task_status"><?php esc_html_e( 'Status', 'smart-task-manager' ); ?></label>
				</th>
				<td>
					<select id="stm_task_status" name="stm_task_status">
						<option value="pending" <?php selected( $status, 'pending' ); ?>>
							<?php esc_html_e( 'Pending', 'smart-task-manager' ); ?>
						</option>
						<option value="completed" <?php selected( $status, 'completed' ); ?>>
							<?php esc_html_e( 'Completed', 'smart-task-manager' ); ?>
						</option>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="stm_task_priority"><?php esc_html_e( 'Priority', 'smart-task-manager' ); ?></label>
				</th>
				<td>
					<select id="stm_task_priority" name="stm_task_priority">
						<option value="high" <?php selected( $priority, 'high' ); ?>>
							<?php esc_html_e( 'High', 'smart-task-manager' ); ?>
						</option>
						<option value="medium" <?php selected( $priority, 'medium' ); ?>>
							<?php esc_html_e( 'Medium', 'smart-task-manager' ); ?>
						</option>
						<option value="low" <?php selected( $priority, 'low' ); ?>>
							<?php esc_html_e( 'Low', 'smart-task-manager' ); ?>
						</option>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="stm_due_date"><?php esc_html_e( 'Due Date', 'smart-task-manager' ); ?></label>
				</th>
				<td>
					<input
						type="date"
						id="stm_due_date"
						name="stm_due_date"
						value="<?php echo esc_attr( $due_date ); ?>"
					>
					<p class="description"><?php esc_html_e( 'Optional. Overdue pending tasks will be highlighted.', 'smart-task-manager' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	// ── Form Handlers ─────────────────────────────────────────────────────────

	public function handle_add_task(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'smart-task-manager' ) );
		}

		check_admin_referer( 'stm_add_task', 'stm_nonce' );

		$title    = isset( $_POST['stm_task_title'] ) ? sanitize_text_field( wp_unslash( $_POST['stm_task_title'] ) ) : '';
		$status   = isset( $_POST['stm_task_status'] ) ? sanitize_key( wp_unslash( $_POST['stm_task_status'] ) ) : 'pending';
		$priority = isset( $_POST['stm_task_priority'] ) ? sanitize_key( wp_unslash( $_POST['stm_task_priority'] ) ) : 'medium';
		$due_date = isset( $_POST['stm_due_date'] ) ? sanitize_text_field( wp_unslash( $_POST['stm_due_date'] ) ) : '';

		if ( empty( $title ) ) {
			$this->redirect_with_notice( 'error', __( 'Task title cannot be empty.', 'smart-task-manager' ) );
			return;
		}

		if ( ! in_array( $status, self::STATUSES, true ) )   { $status   = 'pending'; }
		if ( ! in_array( $priority, self::PRIORITIES, true ) ) { $priority = 'medium'; }

		// Validate date format.
		if ( $due_date && ! $this->is_valid_date( $due_date ) ) {
			$due_date = '';
		}

		$post_id = wp_insert_post(
			array(
				'post_type'   => 'stm_task',
				'post_title'  => $title,
				'post_status' => 'publish',
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			$this->redirect_with_notice( 'error', $post_id->get_error_message() );
			return;
		}

		update_post_meta( $post_id, '_stm_status', $status );
		update_post_meta( $post_id, '_stm_priority', $priority );
		if ( $due_date ) {
			update_post_meta( $post_id, '_stm_due_date', $due_date );
		}

		$this->redirect_with_notice( 'success', __( 'Task added successfully.', 'smart-task-manager' ) );
	}

	public function handle_edit_task(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'smart-task-manager' ) );
		}

		$task_id = isset( $_POST['stm_task_id'] ) ? absint( $_POST['stm_task_id'] ) : 0;
		check_admin_referer( 'stm_edit_task_' . $task_id, 'stm_nonce' );

		$post = get_post( $task_id );
		if ( ! $post || 'stm_task' !== $post->post_type ) {
			$this->redirect_with_notice( 'error', __( 'Task not found.', 'smart-task-manager' ) );
			return;
		}

		$title    = isset( $_POST['stm_task_title'] ) ? sanitize_text_field( wp_unslash( $_POST['stm_task_title'] ) ) : '';
		$status   = isset( $_POST['stm_task_status'] ) ? sanitize_key( wp_unslash( $_POST['stm_task_status'] ) ) : 'pending';
		$priority = isset( $_POST['stm_task_priority'] ) ? sanitize_key( wp_unslash( $_POST['stm_task_priority'] ) ) : 'medium';
		$due_date = isset( $_POST['stm_due_date'] ) ? sanitize_text_field( wp_unslash( $_POST['stm_due_date'] ) ) : '';

		if ( empty( $title ) ) {
			$this->redirect_with_notice( 'error', __( 'Task title cannot be empty.', 'smart-task-manager' ) );
			return;
		}

		if ( ! in_array( $status, self::STATUSES, true ) )   { $status   = 'pending'; }
		if ( ! in_array( $priority, self::PRIORITIES, true ) ) { $priority = 'medium'; }
		if ( $due_date && ! $this->is_valid_date( $due_date ) ) { $due_date = ''; }

		$result = wp_update_post(
			array(
				'ID'         => $task_id,
				'post_title' => $title,
			),
			true
		);

		if ( is_wp_error( $result ) ) {
			$this->redirect_with_notice( 'error', $result->get_error_message() );
			return;
		}

		update_post_meta( $task_id, '_stm_status', $status );
		update_post_meta( $task_id, '_stm_priority', $priority );
		if ( $due_date ) {
			update_post_meta( $task_id, '_stm_due_date', $due_date );
		} else {
			delete_post_meta( $task_id, '_stm_due_date' );
		}

		$this->redirect_with_notice( 'success', __( 'Task updated successfully.', 'smart-task-manager' ) );
	}

	public function handle_delete_task(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'smart-task-manager' ) );
		}

		$task_id = isset( $_GET['task_id'] ) ? absint( $_GET['task_id'] ) : 0;
		check_admin_referer( 'stm_delete_task_' . $task_id );

		$post = get_post( $task_id );
		if ( ! $post || 'stm_task' !== $post->post_type ) {
			$this->redirect_with_notice( 'error', __( 'Task not found.', 'smart-task-manager' ) );
			return;
		}

		wp_delete_post( $task_id, true );
		$this->redirect_with_notice( 'success', __( 'Task deleted.', 'smart-task-manager' ) );
	}

	// ── Helpers ───────────────────────────────────────────────────────────────

	/**
	 * Retrieve all tasks ordered by date DESC.
	 *
	 * @return WP_Post[]
	 */
	private function get_tasks(): array {
		return get_posts(
			array(
				'post_type'      => 'stm_task',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);
	}

	/**
	 * Store notice in a transient, redirect to plugin page.
	 */
	private function redirect_with_notice( string $type, string $message ): void {
		set_transient( 'stm_notice_' . get_current_user_id(), array( 'type' => $type, 'message' => $message ), 60 );
		wp_safe_redirect( admin_url( 'admin.php?page=smart-task-manager' ) );
		exit;
	}

	/**
	 * Retrieve and delete the one-time notice transient.
	 *
	 * @return array{type:string,message:string}|null
	 */
	private function get_notice(): ?array {
		$uid    = get_current_user_id();
		$notice = get_transient( 'stm_notice_' . $uid );
		if ( $notice ) {
			delete_transient( 'stm_notice_' . $uid );
			return $notice;
		}
		return null;
	}

	/**
	 * Validate a YYYY-MM-DD date string.
	 */
	private function is_valid_date( string $date ): bool {
		$d = DateTime::createFromFormat( 'Y-m-d', $date );
		return $d && $d->format( 'Y-m-d' ) === $date;
	}
}
