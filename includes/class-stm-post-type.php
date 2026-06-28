<?php
/**
 * Custom Post Type: stm_task
 *
 * @package SmartTaskManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class STM_Post_Type {

	private static ?STM_Post_Type $instance = null;

	private function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ) );
	}

	public static function get_instance(): STM_Post_Type {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function register_post_type(): void {
		$labels = array(
			'name'               => _x( 'Tasks', 'post type general name', 'smart-task-manager' ),
			'singular_name'      => _x( 'Task', 'post type singular name', 'smart-task-manager' ),
			'add_new'            => __( 'Add New Task', 'smart-task-manager' ),
			'add_new_item'       => __( 'Add New Task', 'smart-task-manager' ),
			'edit_item'          => __( 'Edit Task', 'smart-task-manager' ),
			'new_item'           => __( 'New Task', 'smart-task-manager' ),
			'view_item'          => __( 'View Task', 'smart-task-manager' ),
			'search_items'       => __( 'Search Tasks', 'smart-task-manager' ),
			'not_found'          => __( 'No tasks found', 'smart-task-manager' ),
			'not_found_in_trash' => __( 'No tasks found in Trash', 'smart-task-manager' ),
		);

		$args = array(
			'labels'          => $labels,
			'public'          => false,
			'show_ui'         => false,
			'show_in_menu'    => false,
			'supports'        => array( 'title', 'custom-fields' ),
			'has_archive'     => false,
			'rewrite'         => false,
			'capability_type' => 'post',
			'map_meta_cap'    => true,
		);

		register_post_type( 'stm_task', $args );
	}
}
