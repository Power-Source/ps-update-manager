<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

$network = is_multisite();
$delete = $network ? get_site_option( 'ps_manager_push_delete_on_uninstall' ) : get_option( 'ps_manager_push_delete_on_uninstall' );
if ( $delete !== '1' ) {
	return;
}

$devices = $wpdb->base_prefix . 'ps_manager_push_devices';
$subscriptions = $wpdb->base_prefix . 'ps_manager_push_subscriptions';
$events = $wpdb->base_prefix . 'ps_manager_push_events';

if ( get_site_option( 'ps_manager_push_schema' ) === '1' ) {
	if ( $network ) {
		$network_id = get_current_network_id();
		$ids = $wpdb->get_col( $wpdb->prepare(
			"SELECT s.device_id FROM $subscriptions s INNER JOIN $wpdb->blogs b ON b.blog_id=s.blog_id WHERE b.site_id=%d
			 UNION SELECT e.device_id FROM $events e INNER JOIN $wpdb->blogs b ON b.blog_id=e.blog_id WHERE b.site_id=%d",
			$network_id, $network_id
		) );
		if ( $wpdb->last_error || ! is_array( $ids )
			|| false === $wpdb->query( $wpdb->prepare( "DELETE e FROM $events e INNER JOIN $wpdb->blogs b ON b.blog_id=e.blog_id WHERE b.site_id=%d", $network_id ) )
			|| false === $wpdb->query( $wpdb->prepare( "DELETE s FROM $subscriptions s INNER JOIN $wpdb->blogs b ON b.blog_id=s.blog_id WHERE b.site_id=%d", $network_id ) ) ) {
			error_log( 'PS Manager: Web Push uninstall cleanup failed.' );
			return;
		}
		foreach ( $ids as $id ) {
			if ( false === $wpdb->query( $wpdb->prepare(
				"DELETE FROM $devices WHERE id=%d AND NOT EXISTS (SELECT 1 FROM $subscriptions WHERE device_id=%d) AND NOT EXISTS (SELECT 1 FROM $events WHERE device_id=%d)",
				$id, $id, $id
			) ) ) {
				error_log( 'PS Manager: Web Push device cleanup failed during uninstall.' );
				return;
			}
		}
	} else {
		foreach ( array( $events, $subscriptions, $devices ) as $table ) {
			if ( false === $wpdb->query( "DROP TABLE IF EXISTS `$table`" ) ) {
				error_log( 'PS Manager: Web Push table cleanup failed during uninstall.' );
				return;
			}
		}
	}
}

if ( $network ) {
	$sites = get_sites( array( 'network_id' => get_current_network_id(), 'fields' => 'ids', 'number' => 0 ) );
	foreach ( $sites as $site ) {
		delete_blog_option( $site, 'ps_manager_push_site' );
		delete_blog_option( $site, 'ps_manager_push_preview' );
		delete_blog_option( $site, 'ps_manager_push_last_error' );
	}
	delete_site_option( 'ps_manager_push_network' );
	delete_site_option( 'ps_manager_push_keys' );
	delete_site_option( 'ps_manager_push_schema' );
	delete_site_option( 'ps_manager_push_delete_on_uninstall' );
} else {
	foreach ( array( 'ps_manager_push_site', 'ps_manager_push_preview', 'ps_manager_push_last_error', 'ps_manager_push_keys', 'ps_manager_push_schema', 'ps_manager_push_delete_on_uninstall' ) as $option ) {
		delete_option( $option );
	}
}
