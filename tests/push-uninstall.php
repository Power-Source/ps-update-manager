<?php
/** Run with: php tests/push-uninstall.php */
define( 'WP_UNINSTALL_PLUGIN', true );
class Push_Uninstall_DB {
	public $base_prefix = 'wp_';
	public $queries = array();
	public function query( $query ) { $this->queries[] = $query; return 1; }
}
function is_multisite() { return false; }
function get_option( $key ) { return $GLOBALS['options'][ $key ] ?? false; }
function get_site_option( $key ) { return get_option( $key ); }
function delete_option( $key ) { unset( $GLOBALS['options'][ $key ] ); }
function uninstall_check( $condition, $message ) { if ( ! $condition ) throw new RuntimeException( $message ); }
$GLOBALS['wpdb'] = new Push_Uninstall_DB();
$GLOBALS['options'] = array( 'ps_manager_push_schema' => '1', 'ps_manager_push_keys' => 'keys' );
include dirname( __DIR__ ) . '/uninstall.php';
uninstall_check( $GLOBALS['wpdb']->queries === array() && $GLOBALS['options']['ps_manager_push_keys'] === 'keys', 'Uninstall must retain push data by default.' );
$GLOBALS['options']['ps_manager_push_delete_on_uninstall'] = '1';
include dirname( __DIR__ ) . '/uninstall.php';
uninstall_check( count( $GLOBALS['wpdb']->queries ) === 3 && ! isset( $GLOBALS['options']['ps_manager_push_keys'] ), 'Explicit opt-in must remove push tables and keys.' );
echo "Push uninstall checks passed.\n";
