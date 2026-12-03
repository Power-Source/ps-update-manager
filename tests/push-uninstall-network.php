<?php
/** Run with: php tests/push-uninstall-network.php */
define( 'WP_UNINSTALL_PLUGIN', true );
class Push_Network_Uninstall_DB {
	public $base_prefix = 'wp_';
	public $blogs = 'wp_blogs';
	public $last_error = '';
	public $queries = array();
	public function prepare( $query, ...$args ) { return array( $query, $args ); }
	public function get_col( $query ) {
		if ( $query[1] !== array( 1, 1 ) || strpos( $query[0], 'b.site_id=%d' ) === false ) throw new RuntimeException( 'Device lookup must be scoped to the current network.' );
		return array( 9 );
	}
	public function query( $query ) { $this->queries[] = $query; return 1; }
}
function is_multisite() { return true; }
function get_current_network_id() { return 1; }
function get_site_option( $key ) { return in_array( $key, array( 'ps_manager_push_schema', 'ps_manager_push_delete_on_uninstall' ), true ) ? '1' : false; }
function get_sites( $args ) {
	if ( $args['network_id'] !== 1 ) throw new RuntimeException( 'Site cleanup must be scoped to the current network.' );
	return array( 11, 12 );
}
function delete_blog_option( $site, $key ) { $GLOBALS['site_options'][] = array( $site, $key ); }
function delete_site_option( $key ) { $GLOBALS['network_options'][] = $key; }
$GLOBALS['wpdb'] = new Push_Network_Uninstall_DB();
$GLOBALS['site_options'] = array();
$GLOBALS['network_options'] = array();
include dirname( __DIR__ ) . '/uninstall.php';
foreach ( array_slice( $GLOBALS['wpdb']->queries, 0, 2 ) as $query ) {
	if ( strpos( $query[0], 'b.site_id=%d' ) === false || $query[1] !== array( 1 ) ) throw new RuntimeException( 'Network data deletion must be scoped.' );
}
if ( strpos( $GLOBALS['wpdb']->queries[2][0], 'NOT EXISTS' ) === false ) throw new RuntimeException( 'Shared devices must be kept while still referenced.' );
if ( count( $GLOBALS['site_options'] ) !== 6 || ! in_array( 'ps_manager_push_keys', $GLOBALS['network_options'], true ) ) throw new RuntimeException( 'Network settings should be removed after cleanup.' );
echo "Push network uninstall checks passed.\n";
