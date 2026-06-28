<?php
/**
 * Dashboard Widget: Recent Tasks
 *
 * @package SmartTaskManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class STM_Dashboard_Widget {

	private static ?STM_Dashboard_Widget $instance = null;

	private function __construct() {
		add_action( 'wp_dashboard_setup', array( $this, 'register_widget' ) );
	}

	public static function get_instance(): STM_Dashboard_Widget {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function register_widget(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		wp_add_dashboard_widget(
			'stm_dashboard_widget',
			__( 'Task Manager – Overview', 'smart-task-manager' ),
			array( $this, 'render_widget' )
		);
	}

	public function render_widget(): void {
		$all_tasks = get_posts(
			array(
				'post_type'      => 'stm_task',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		$pending = get_posts(
			array(
				'post_type'      => 'stm_task',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array(
					array(
						'key'   => '_stm_status',
						'value' => 'pending',
					),
				),
			)
		);

		$completed_count = count( $all_tasks ) - count( $pending );

		// Recent 5 tasks.
		$recent = get_posts(
			array(
				'post_type'      => 'stm_task',
				'post_status'    => 'publish',
				'posts_per_page' => 5,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);

		$manage_url = admin_url( 'admin.php?page=smart-task-manager' );
		?>
		<div class="stm-widget">
			<!-- Summary row -->
			<div class="stm-widget-summary">
				<div class="stm-widget-stat">
					<span class="stm-widget-stat__number"><?php echo esc_html( count( $all_tasks ) ); ?></span>
					<span class="stm-widget-stat__label"><?php esc_html_e( 'Total', 'smart-task-manager' ); ?></span>
				</div>
				<div class="stm-widget-stat stm-widget-stat--pending">
					<span class="stm-widget-stat__number"><?php echo esc_html( count( $pending ) ); ?></span>
					<span class="stm-widget-stat__label"><?php esc_html_e( 'Pending', 'smart-task-manager' ); ?></span>
				</div>
				<div class="stm-widget-stat stm-widget-stat--completed">
					<span class="stm-widget-stat__number"><?php echo esc_html( $completed_count ); ?></span>
					<span class="stm-widget-stat__label"><?php esc_html_e( 'Completed', 'smart-task-manager' ); ?></span>
				</div>
			</div>

			<!-- Recent tasks list -->
			<?php if ( ! empty( $recent ) ) : ?>
				<ul class="stm-widget-list">
					<?php foreach ( $recent as $task ) :
						$status   = get_post_meta( $task->ID, '_stm_status', true );
						$status   = in_array( $status, array( 'pending', 'completed' ), true ) ? $status : 'pending';
						$priority = get_post_meta( $task->ID, '_stm_priority', true );
						$priority = in_array( $priority, array( 'high', 'medium', 'low' ), true ) ? $priority : 'medium';
					?>
					<li class="stm-widget-list__item stm-widget-list__item--<?php echo esc_attr( $status ); ?>">
						<span class="stm-widget-list__title"><?php echo esc_html( get_the_title( $task ) ); ?></span>
						<span class="stm-widget-badge stm-widget-badge--<?php echo esc_attr( $priority ); ?>">
							<?php echo esc_html( ucfirst( $priority ) ); ?>
						</span>
					</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p class="stm-widget-empty"><?php esc_html_e( 'No tasks yet.', 'smart-task-manager' ); ?></p>
			<?php endif; ?>

			<a href="<?php echo esc_url( $manage_url ); ?>" class="button button-primary stm-widget-cta">
				<?php esc_html_e( 'Manage Tasks', 'smart-task-manager' ); ?>
			</a>
		</div>
		<?php
	}
}
