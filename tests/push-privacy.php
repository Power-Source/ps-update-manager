<?php
/** Run with: php tests/push-privacy.php */
define( 'ABSPATH', __DIR__ . '/' );
class WP_Error {
	public function __construct( $code, $message = '' ) {}
}
class Push_Privacy_DB {
	public $base_prefix = 'wp_';
	public $last_error = '';
	public $subscriptions = array(
		array( 'device_id' => 9, 'user_id' => 7, 'blog_id' => 1 ),
		array( 'device_id' => 9, 'user_id' => 7, 'blog_id' => 2 ),
	);
	public $events = array(
		array( 'device_id' => 9, 'user_id' => 7, 'blog_id' => 1 ),
		array( 'device_id' => 9, 'user_id' => 7, 'blog_id' => 2 ),
	);
	public $devices = array( 9 );
	public function prepare( $query, ...$args ) { return array( $query, $args ); }
	public function get_col( $query ) {
		$ids = array();
		foreach ( array_merge( $this->subscriptions, $this->events ) as $row ) {
			if ( $row['user_id'] === $query[1][0] && $row['blog_id'] === $query[1][1] ) $ids[] = $row['device_id'];
		}
		return array_values( array_unique( $ids ) );
	}
	public function get_results( $query ) {
		return array(
			(object) array( 'id' => 9, 'endpoint' => 'https://fcm.googleapis.com/test', 'channel' => 'chat', 'kind' => 'subscription', 'context' => '', 'expires' => 0 ),
			(object) array( 'id' => 10, 'endpoint' => 'https://fcm.googleapis.com/test', 'channel' => 'chat', 'kind' => 'event', 'context' => '{"id":42}', 'expires' => 100 ),
		);
	}
	public function delete( $table, $where, $formats ) {
		$key = strpos( $table, 'subscriptions' ) !== false ? 'subscriptions' : 'events';
		$this->$key = array_values( array_filter( $this->$key, function ( $row ) use ( $where ) { return $row !== $where; } ) );
		return 1;
	}
	public function query( $prepared ) {
		$id = (int) $prepared[1][0];
		foreach ( array_merge( $this->subscriptions, $this->events ) as $row ) {
			if ( $row['device_id'] === $id ) return 0;
		}
		$this->devices = array_values( array_diff( $this->devices, array( $id ) ) );
		return 1;
	}
}
function __( $text, $domain = '' ) { return $text; }
function get_user_by( $field, $email ) { return $email === 'member@example.test' ? (object) array( 'ID' => 7 ) : false; }
function get_site_option( $key ) { return $key === 'ps_manager_push_schema' ? '1' : false; }
function get_current_blog_id() { return $GLOBALS['blog']; }
require dirname( __DIR__ ) . '/includes/class-push.php';
function privacy_check( $condition, $message ) { if ( ! $condition ) throw new RuntimeException( $message ); }
$GLOBALS['wpdb'] = new Push_Privacy_DB();
$GLOBALS['blog'] = 1;
$export = PS_Manager_Push::export_personal_data( 'member@example.test' );
privacy_check( count( $export['data'] ) === 2 && count( $export['data'][1]['data'] ) === 4, 'Export must include subscriptions and pending event data.' );
$result = PS_Manager_Push::erase_personal_data( 'member@example.test' );
privacy_check( $result['items_removed'] && $result['done'], 'Site data should be erased.' );
privacy_check( count( $GLOBALS['wpdb']->subscriptions ) === 1 && count( $GLOBALS['wpdb']->events ) === 1 && $GLOBALS['wpdb']->devices === array( 9 ), 'Data and the shared device on another site must remain.' );
$GLOBALS['blog'] = 2;
PS_Manager_Push::erase_personal_data( 'member@example.test' );
privacy_check( $GLOBALS['wpdb']->devices === array(), 'The device should be removed after its last site data is erased.' );
echo "Push privacy checks passed.\n";
