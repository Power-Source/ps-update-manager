<?php
/** Run with: php tests/push-framework.php */
define( 'ABSPATH', __DIR__ . '/' );
define( 'PS_UPDATE_MANAGER_BASENAME', 'ps-update-manager/ps-update-manager.php' );
class WP_Error {
	private $code;
	public function __construct( $code, $message = '' ) { $this->code = $code; }
	public function get_error_code() { return $this->code; }
}
class Push_Response extends Exception {
	public $data;
	public function __construct( $data ) { $this->data = $data; }
}
class PS_Manager_Push_Transport {
	public static function valid_endpoint( $url ) { return $url === 'https://fcm.googleapis.com/test'; }
	public static function send( $endpoint, $keys, $subject ) {
		$GLOBALS['deliveries'][] = array( $endpoint, $subject );
		if ( ! empty( $GLOBALS['transport_error'] ) ) {
			return new WP_Error( $GLOBALS['transport_error'] );
		}
		return array( 'success' => true, 'expired' => false );
	}
}
class Push_Test_DB {
	public $base_prefix = 'wp_';
	public $last_error = '';
	public $insert_id = 0;
	public $events = array();
	public function prepare( $query, ...$args ) { return array( $query, $args ); }
	public function get_col( $query ) { return strpos( $query[0], 'SELECT DISTINCT' ) !== false ? ( $GLOBALS['distinct_ids'] ?? array( '7', '8' ) ) : array( 9 ); }
	public function insert( $table, $row, $formats ) {
		$this->insert_id++;
		$this->events[ $this->insert_id ] = (object) array_merge( array( 'id' => $this->insert_id ), $row );
		return 1;
	}
	public function get_row( $query ) {
		$id = $query[1][0];
		if ( ! isset( $this->events[ $id ] ) ) return null;
		$row = clone $this->events[ $id ];
		$row->endpoint = 'https://fcm.googleapis.com/test';
		return $row;
	}
	public function get_results( $query ) {
		$rows = array();
		foreach ( $this->events as $event ) {
			if ( strpos( $query[0], 'e.device_id=%d' ) !== false && $event->device_id !== $query[1][0] ) continue;
			$row = clone $event;
			$row->endpoint = 'https://fcm.googleapis.com/test';
			$rows[] = $row;
		}
		return $rows;
	}
	public function delete( $table, $where, $formats ) {
		if ( isset( $where['id'] ) ) {
			if ( ! isset( $this->events[ $where['id'] ] ) ) return 0;
			unset( $this->events[ $where['id'] ] );
		}
		return 1;
	}
}
function __( $text, $domain = '' ) { return $text; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function is_multisite() { return $GLOBALS['multisite']; }
function get_site_option( $key, $default = false ) { return $GLOBALS['network_options'][ $key ] ?? $default; }
function get_option( $key, $default = false ) { return $GLOBALS['options'][ $key ] ?? $default; }
function update_option( $key, $value, $autoload = null ) { $GLOBALS['options'][ $key ] = $value; return true; }
function get_userdata( $user_id ) { return $user_id === 7 ? (object) array( 'ID' => 7 ) : false; }
function get_current_blog_id() { return $GLOBALS['blog']; }
function get_current_network_id() { return 1; }
function get_main_site_id( $network_id = null ) { return 1; }
function get_current_user_id() { return $GLOBALS['user']; }
function is_user_logged_in() { return $GLOBALS['user'] > 0; }
function is_ssl() { return true; }
function check_ajax_referer( $action, $field ) {}
function wp_json_encode( $value ) { return json_encode( $value ); }
function wp_parse_url( $url ) { return parse_url( $url ); }
function home_url( $path ) { return 'https://example.test' . $path; }
function wp_strip_all_tags( $value ) { return strip_tags( $value ); }
function wp_unslash( $value ) { return $value; }
function wp_next_scheduled( $hook, $args = array() ) {
	foreach ( $GLOBALS['scheduled'] as $job ) {
		if ( $job['hook'] === $hook && $job['args'] === $args ) return $job['time'];
	}
	return false;
}
function wp_schedule_single_event( $time, $hook, $args ) { $GLOBALS['scheduled'][] = array( 'hook' => $hook, 'args' => $args, 'time' => $time ); return true; }
function add_shortcode( $name, $callback ) { $GLOBALS['shortcodes'][] = $name; }
function add_action( $name, $callback ) {}
function add_filter( $name, $callback ) {}
function do_action( $action, ...$args ) {
	if ( $action === 'psource_push_management_resolve_channel' && $args[0] === 'dynamic' ) {
		psource_push_management_register_channel( 'dynamic', array(
			'label' => 'Dynamisch',
			'authorize' => function () { return true; },
			'render' => function () { return false; },
		) );
	}
	if ( $action === 'psource_push_management_resolve_channel' && $args[0] === 'psource-dynamic' ) {
		psource_push_management_register_channel( 'psource-dynamic', array(
			'label' => 'PSOURCE',
			'authorize' => function () { return true; },
			'render' => function () { return false; },
		) );
	}
}
function wp_send_json_success( $data = null ) { throw new Push_Response( array( 'success' => true, 'data' => $data ) ); }
function wp_send_json_error( $data = null, $status = null ) { throw new Push_Response( array( 'success' => false, 'data' => $data, 'status' => $status ) ); }
require dirname( __DIR__ ) . '/includes/class-push.php';
function push_check( $condition, $message ) { if ( ! $condition ) throw new RuntimeException( $message ); }

$GLOBALS['wpdb'] = new Push_Test_DB();
$GLOBALS['shortcodes'] = array();
PS_Manager_Push::boot();
push_check( $GLOBALS['shortcodes'] === array( 'psource_push_management_settings' ), 'Only the public PSOURCE Push Management shortcode should be registered.' );
$GLOBALS['multisite'] = false;
$GLOBALS['options'] = array( 'ps_manager_push_site' => 'enabled', 'ps_manager_push_preview' => 'enabled' );
$GLOBALS['network_options'] = array();
$GLOBALS['scheduled'] = array();
$GLOBALS['deliveries'] = array();
$GLOBALS['allowed'] = true;
$GLOBALS['user'] = 7;
$GLOBALS['blog'] = 1;
$GLOBALS['destination'] = 'https://example.test/chat';
$authorize = function ( $user, $context, $phase ) { return $GLOBALS['allowed'] && $user === 7; };
$render = function ( $user, $context ) { return array( 'title' => 'Chat', 'body' => '<b>Hallo</b>', 'url' => $GLOBALS['destination'] ); };
push_check( is_wp_error( psource_push_management_register_channel( 'invalid id', array() ) ), 'Invalid channel must be rejected.' );
push_check( is_wp_error( psource_push_management_register_channel( 'bad-scope', array( 'label' => 'Bad', 'authorize' => $authorize, 'render' => $render, 'scope' => 'invalid' ) ) ), 'Invalid channel scope must be rejected.' );
push_check( psource_push_management_register_channel( 'chat', array( 'label' => 'Chat', 'authorize' => $authorize, 'render' => $render ) ) === true, 'Channel should register.' );
push_check( is_wp_error( psource_push_management_register_channel( 'chat', array( 'label' => 'Chat', 'authorize' => $authorize, 'render' => $render ) ) ), 'Duplicate channel must fail.' );
push_check( psource_push_management_subscribers( 'dynamic' ) === array( 7, 8 ), 'Dynamic channels must resolve and return subscribed account IDs.' );
push_check( psource_push_management_subscribers( 'psource-dynamic' ) === array( 7, 8 ), 'PSOURCE Push Management must resolve its dynamic channels.' );
push_check( psource_push_management_send( 'psource-dynamic', 7, array() ) === 1, 'The public PSOURCE Push Management API must queue a notification.' );
$GLOBALS['wpdb']->events = array();
$GLOBALS['wpdb']->insert_id = 0;
$GLOBALS['scheduled'] = array();
push_check( psource_push_management_send( 'chat', 7, array( 'id' => 42 ) ) === 1, 'A subscribed device should get one queued event.' );
push_check( count( $GLOBALS['scheduled'] ) === 1 && $GLOBALS['scheduled'][0]['args'] === array( 9, 0 ), 'A device delivery job must be scheduled.' );
PS_Manager_Push::deliver_device( 9 );
push_check( count( $GLOBALS['deliveries'] ) === 1, 'The queued event should send a signal.' );
$_POST['endpoint'] = 'https://fcm.googleapis.com/test';
try { PS_Manager_Push::pending(); } catch ( Push_Response $response ) { $result = $response->data; }
push_check( $result['data']['notifications'][0]['body'] === 'Hallo', 'Authorized recipients get a plain-text preview.' );
push_check( $result['data']['notifications'][0]['url'] === 'https://example.test/chat', 'Authorized recipients get the intended URL.' );
push_check( $GLOBALS['wpdb']->events === array(), 'Read events should be removed.' );

psource_push_management_send( 'chat', 7, array( 'id' => 43 ) );
$GLOBALS['allowed'] = false;
try { PS_Manager_Push::pending(); } catch ( Push_Response $response ) { $result = $response->data; }
push_check( $result['data']['notifications'] === array(), 'Revoked access must suppress the preview and URL.' );
push_check( is_wp_error( psource_push_management_send( 'chat', 7, array() ) ), 'Unauthorized sending must fail.' );
$GLOBALS['allowed'] = true;
$before = count( $GLOBALS['deliveries'] );
psource_push_management_send( 'chat', 7, array( 'id' => 46 ) );
$GLOBALS['allowed'] = false;
PS_Manager_Push::deliver( 3 );
push_check( count( $GLOBALS['deliveries'] ) === $before, 'Revoked access must also suppress a scheduled signal.' );
$GLOBALS['scheduled'] = array();
$GLOBALS['wpdb']->events = array();
$GLOBALS['allowed'] = true;
$before = count( $GLOBALS['deliveries'] );
psource_push_management_send( 'chat', 7, array( 'id' => 47 ) );
psource_push_management_send( 'chat', 7, array( 'id' => 48 ) );
push_check( count( $GLOBALS['scheduled'] ) === 1, 'Events for one device must share a scheduled job.' );
PS_Manager_Push::deliver_device( 9 );
push_check( count( $GLOBALS['deliveries'] ) === $before + 1, 'A batch must send one signal.' );
$GLOBALS['scheduled'] = array();
$GLOBALS['transport_error'] = 'push_http_retry';
PS_Manager_Push::deliver_device( 9 );
push_check( count( $GLOBALS['scheduled'] ) === 1 && $GLOBALS['scheduled'][0]['args'] === array( 9, 1 ), 'Temporary failures must schedule a retry.' );
push_check( count( $GLOBALS['wpdb']->events ) === 2, 'Temporary failures must retain queued events.' );
$GLOBALS['scheduled'] = array();
PS_Manager_Push::deliver_device( 9, 3 );
push_check( $GLOBALS['scheduled'] === array() && $GLOBALS['wpdb']->events === array(), 'Retries must stop after the configured limit.' );
psource_push_management_send( 'chat', 7, array( 'id' => 49 ) );
$GLOBALS['transport_error'] = 'push_http_status';
PS_Manager_Push::deliver_device( 9 );
push_check( $GLOBALS['wpdb']->events === array(), 'Permanent failures must not be retried.' );
unset( $GLOBALS['transport_error'] );
$GLOBALS['allowed'] = true;
$GLOBALS['options']['ps_manager_push_preview'] = 'disabled';
psource_push_management_send( 'chat', 7, array( 'id' => 44 ) );
try { PS_Manager_Push::pending(); } catch ( Push_Response $response ) { $result = $response->data; }
push_check( $result['data']['notifications'][0]['body'] !== 'Hallo', 'Disabled previews must use neutral text.' );
$GLOBALS['destination'] = 'https://attacker.test/';
psource_push_management_send( 'chat', 7, array( 'id' => 45 ) );
try { PS_Manager_Push::pending(); } catch ( Push_Response $response ) { $result = $response->data; }
push_check( $result['data']['notifications'] === array(), 'Cross-origin notification URLs must be rejected.' );
$GLOBALS['options']['ps_manager_push_site'] = 'disabled';
push_check( is_wp_error( psource_push_management_send( 'chat', 7, array() ) ), 'Disabled push must not queue events.' );

$GLOBALS['options']['ps_manager_push_site'] = 'enabled';
$GLOBALS['options']['ps_manager_push_preview'] = 'enabled';
$GLOBALS['destination'] = 'https://example.test/chat';
$GLOBALS['wpdb']->events = array();
$GLOBALS['scheduled'] = array();
for ( $i = 0; $i < 20; $i++ ) {
	psource_push_management_send( 'chat', 7, array( 'id' => $i ) );
}
push_check( count( $GLOBALS['scheduled'] ) === 1, 'A burst should queue only one device job.' );
$GLOBALS['scheduled'] = array();
try { PS_Manager_Push::pending(); } catch ( Push_Response $response ) { $result = $response->data; }
push_check( count( $result['data']['notifications'] ) === 20, 'A full notification page must be returned.' );
push_check( count( $GLOBALS['scheduled'] ) === 1 && $GLOBALS['scheduled'][0]['args'] === array( 9, 0 ), 'A full page must schedule another device check.' );
$GLOBALS['scheduled'] = array();
for ( $i = 0; $i < 100; $i++ ) {
	psource_push_management_send( 'chat', 7, array( 'id' => $i ) );
}
$GLOBALS['scheduled'] = array();
$GLOBALS['allowed'] = false;
PS_Manager_Push::deliver_device( 9 );
push_check( count( $GLOBALS['scheduled'] ) === 1 && $GLOBALS['wpdb']->events === array(), 'A full page of unauthorized events must schedule a further check.' );
$GLOBALS['allowed'] = true;
$GLOBALS['blog'] = 2;
push_check( is_wp_error( psource_push_management_subscribers( 'chat' ) ), 'A channel registered on another site must not be reused after a site switch.' );
push_check( psource_push_management_register_channel( 'chat', array( 'label' => 'Anderer Chat', 'authorize' => $authorize, 'render' => $render ) ) === true, 'A different site may register its own channel with the same ID.' );
$GLOBALS['blog'] = 1;
$GLOBALS['multisite'] = true;
$GLOBALS['options']['ps_manager_push_site'] = 'disabled';
$GLOBALS['network_options'] = array(
	'active_sitewide_plugins' => array( PS_UPDATE_MANAGER_BASENAME => 1 ),
	'ps_manager_push_network' => array( 'enabled' => true, 'site_override' => false, 'preview' => false ),
);
push_check( psource_push_management_subscription_sites( 'chat' ) === array( 7, 8 ), 'Network channels can find their subscribed site IDs.' );
push_check( PS_Manager_Push::enabled(), 'Locked network settings must override site settings.' );
$GLOBALS['network_options']['ps_manager_push_network']['site_override'] = true;
push_check( ! PS_Manager_Push::enabled(), 'Permitted site disablement must apply.' );
$GLOBALS['options']['ps_manager_push_site'] = 'inherit';
push_check( PS_Manager_Push::enabled(), 'Sites can inherit enabled network push.' );
$GLOBALS['options']['ps_manager_push_preview'] = 'enabled';
push_check( PS_Manager_Push::previews_enabled(), 'Permitted site preview settings must apply.' );
$GLOBALS['network_options']['ps_manager_push_network']['site_override'] = false;
push_check( ! PS_Manager_Push::previews_enabled(), 'Locked network preview settings must apply.' );
$GLOBALS['network_options']['ps_manager_push_network']['enabled'] = false;
push_check( is_wp_error( psource_push_management_subscription_sites( 'chat' ) ), 'Disabled network push must not query subscriptions.' );
$GLOBALS['network_options']['ps_manager_push_network']['enabled'] = true;
$GLOBALS['network_options']['ps_manager_push_network']['network_channels'] = 'main_site';
$network_channel = array( 'label' => 'Network', 'authorize' => $authorize, 'render' => $render, 'scope' => 'network' );
push_check( psource_push_management_register_channel( 'network-chat', $network_channel ) === true, 'A network channel should register on the main site.' );
$GLOBALS['distinct_ids'] = array( '1', '2' );
push_check( psource_push_management_subscription_sites( 'network-chat' ) === array( 1 ), 'Central network channels must retain only main-site subscriptions.' );
unset( $GLOBALS['distinct_ids'] );
push_check( psource_push_management_send( 'network-chat', 7, array() ) === 1, 'Network channels remain available on the main site.' );
$GLOBALS['blog'] = 2;
push_check( psource_push_management_register_channel( 'network-chat', $network_channel ) === true, 'A network channel should register on a subsite.' );
push_check( is_wp_error( psource_push_management_send( 'network-chat', 7, array() ) ), 'Central network channels must reject subsite subscriptions.' );
$_POST = array( 'endpoint' => 'https://fcm.googleapis.com/test', 'channels' => array( 'network-chat' ) );
try { PS_Manager_Push::save_subscription(); } catch ( Push_Response $response ) { $result = $response->data; }
push_check( ! $result['success'] && $result['status'] === 403, 'A subsite must not accept a network channel subscription in central mode.' );
$GLOBALS['wpdb']->events = array();
$GLOBALS['wpdb']->insert( 'wp_ps_manager_push_events', array(
	'device_id' => 9, 'blog_id' => 2, 'user_id' => 7, 'channel' => 'network-chat', 'context' => '{}', 'expires' => time() + 300,
), array() );
try { PS_Manager_Push::pending(); } catch ( Push_Response $response ) { $result = $response->data; }
push_check( $result['data']['notifications'] === array(), 'Central mode must suppress queued network events on subsites.' );
push_check( psource_push_management_send( 'chat', 7, array() ) === 1, 'Site channels remain available on subsites.' );
$GLOBALS['network_options']['ps_manager_push_network']['network_channels'] = 'site';
push_check( psource_push_management_send( 'network-chat', 7, array() ) === 1, 'Per-site mode permits network channels on subsites.' );
echo "Push framework checks passed.\n";
