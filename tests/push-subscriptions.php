<?php
/** Run with: php tests/push-subscriptions.php */
define( 'ABSPATH', __DIR__ . '/' );
class WP_Error {
	public function __construct( $code, $message = '' ) {}
}
class Push_Response extends Exception {
	public $data;
	public function __construct( $data ) { $this->data = $data; }
}
class PS_Manager_Push_Transport {
	public static function valid_endpoint( $url ) { return $url === 'https://fcm.googleapis.com/test'; }
	public static function send( $endpoint, $keys, $subject ) {
		$GLOBALS['test_endpoints'][] = $endpoint;
		return array( 'success' => true, 'expired' => false );
	}
}
class Push_Subscription_DB {
	public $base_prefix = 'wp_';
	public $last_error = '';
	public $channels = array( 'chat' );
	public $events = array( 'chat' );
	public $fail_insert = false;
	public function prepare( $query, ...$args ) { return array( $query, $args ); }
	public function query( $prepared ) {
		list( $query, $args ) = $prepared;
		if ( strpos( $query, 'INSERT IGNORE' ) === 0 ) {
			if ( $this->fail_insert ) return false;
			$this->channels[] = $args[3];
		}
		return 1;
	}
	public function get_var( $prepared ) {
		return strpos( $prepared[0], 'COUNT' ) !== false ? count( $this->channels ) : 9;
	}
	public function get_col( $prepared ) { return $this->channels; }
	public function delete( $table, $where, $formats ) {
		if ( strpos( $table, 'subscriptions' ) !== false ) {
			$this->channels = array_values( array_diff( $this->channels, array( $where['channel'] ) ) );
		} elseif ( strpos( $table, 'events' ) !== false ) {
			$this->events = array_values( array_diff( $this->events, array( $where['channel'] ) ) );
		}
		return 1;
	}
}
function __( $text, $domain = '' ) { return $text; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function is_multisite() { return false; }
function get_option( $key, $default = false ) { return $key === 'ps_manager_push_site' ? 'enabled' : $default; }
function get_current_blog_id() { return 1; }
function get_current_user_id() { return 7; }
function is_user_logged_in() { return true; }
function is_ssl() { return true; }
function current_user_can( $capability ) { return $GLOBALS['can_test']; }
function home_url( $path ) { return 'https://example.test' . $path; }
function check_ajax_referer( $action, $field ) {}
function wp_unslash( $value ) { return $value; }
function do_action( $action, ...$args ) {}
function wp_send_json_success( $data = null ) { throw new Push_Response( array( 'success' => true, 'data' => $data ) ); }
function wp_send_json_error( $data = null, $status = null ) { throw new Push_Response( array( 'success' => false, 'data' => $data ) ); }
require dirname( __DIR__ ) . '/includes/class-push.php';
function check_subscription( $condition, $message ) { if ( ! $condition ) throw new RuntimeException( $message ); }
function save_channels( $channels ) {
	$_POST = array( 'endpoint' => 'https://fcm.googleapis.com/test', 'channels' => $channels );
	try { PS_Manager_Push::save_subscription(); } catch ( Push_Response $response ) { return $response->data; }
	throw new RuntimeException( 'No response.' );
}
$GLOBALS['wpdb'] = new Push_Subscription_DB();
foreach ( array( 'chat', 'news' ) as $id ) {
	psource_push_management_register_channel( $id, array(
		'label' => $id,
		'authorize' => function () { return true; },
		'render' => function () { return false; },
	) );
}
check_subscription( save_channels( array( 'chat' ) )['success'], 'Unchanged subscriptions must save.' );
check_subscription( $GLOBALS['wpdb']->events === array( 'chat' ), 'Saving an unchanged channel must retain its pending events.' );
$GLOBALS['wpdb']->fail_insert = true;
check_subscription( ! save_channels( array( 'news' ) )['success'], 'Failed additions must be reported.' );
check_subscription( $GLOBALS['wpdb']->channels === array( 'chat' ) && $GLOBALS['wpdb']->events === array( 'chat' ), 'Failed additions must not remove the previous subscription or its events.' );
$GLOBALS['wpdb']->fail_insert = false;
check_subscription( save_channels( array( 'news' ) )['success'], 'Changing the channel must succeed.' );
check_subscription( $GLOBALS['wpdb']->channels === array( 'news' ) && $GLOBALS['wpdb']->events === array(), 'Removed channels and their pending events must be removed.' );
$GLOBALS['test_endpoints'] = array();
$GLOBALS['can_test'] = false;
try { PS_Manager_Push::test_signal(); } catch ( Push_Response $response ) { $result = $response->data; }
check_subscription( ! $result['success'] && $GLOBALS['test_endpoints'] === array(), 'A non-administrator must not send a test signal.' );
$GLOBALS['can_test'] = true;
try { PS_Manager_Push::test_signal(); } catch ( Push_Response $response ) { $result = $response->data; }
check_subscription( $result['success'] && $GLOBALS['test_endpoints'] === array( 'https://fcm.googleapis.com/test' ), 'An administrator can test the subscribed browser.' );
echo "Push subscription checks passed.\n";
