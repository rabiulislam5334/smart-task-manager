<?php
/**
 * Uninstall – runs when the plugin is deleted from the Dashboard.
 * Removes all stm_task posts, their meta, and any plugin options.
 *
 * @package SmartTaskManager
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Delete all stm_task posts and their post-meta in one pass.
$tasks = get_posts(
	array(
		'post_type'      => 'stm_task',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	)
);

foreach ( $tasks as $task_id ) {
	wp_delete_post( $task_id, true ); // true = bypass trash, force delete.
}

// Remove any transients the plugin may have left behind.
delete_transient( 'stm_notice' );
