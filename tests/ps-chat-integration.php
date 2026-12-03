<?php
/** Run with: php tests/ps-chat-integration.php */
$chat_dir = dirname( __DIR__, 2 ) . '/ps-chat';
if ( ! is_file( $chat_dir . '/includes/class-psource-chat-push.php' ) ) {
	echo "PS Chat integration skipped: PS Chat is not installed alongside the manager.\n";
	exit( 0 );
}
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
		$GLOBALS['signals'][] = $endpoint;
		return array( 'success' => true, 'expired' => false );
	}
}
class PSOURCE_Chat {
	public $_chat_options = array( 'site' => array( 'login_options' => array( 'subscriber' ) ) );
	public static function tablename( $name ) { return 'wp_chat_' . $name; }
	public function get_option( $key, $section ) { return 'enabled'; }
	public function chat_session_get_blocked_users( $session ) { return array(); }
	public function chat_session_user_allowed( $user_id ) { return false; }
	public function chat_session_get_blocked_user_rows( $session ) { return array(); }
	public function chat_session_get_blocked_ip_rows( $session ) { return array(); }
}
class PSource_Chat_Sanctions {
	public static function background_read_allowed() { return true; }
	public static function active( $user_id ) { return false; }
	public static function hidden_targets() { return array(); }
	public static function message_hidden( $row, $hidden ) { return false; }
}
class PSource_Chat_System {
	public static function is_system_session( $id ) { return false; }
}
class WP_User {
	public $roles;
	public function __construct( $id, $name, $blog ) { $this->roles = $GLOBALS['roles']; }
}
class Push_Chat_DB {
	public $base_prefix = 'wp_';
	public $last_error = '';
	public $insert_id = 0;
	public $events = array();
	public function prepare( $query, ...$args ) { return array( $query, $args ); }
	public function get_col( $prepared ) {
		return strpos( $prepared[0], 'SELECT DISTINCT s.user_id' ) !== false ? array( '7' ) : array( 9 );
	}
	public function insert( $table, $row, $formats ) {
		$this->insert_id++;
		$this->events[ $this->insert_id ] = (object) array_merge( array( 'id' => $this->insert_id ), $row );
		return 1;
	}
	public function get_row( $prepared ) {
		list( $query, $args ) = $prepared;
		if ( strpos( $query, 'SELECT message, archived, deleted FROM wp_chat_message' ) === 0 ) {
			return (object) array( 'message' => serialize( array( 'invite-status' => 'accepted' ) ), 'archived' => 'no', 'deleted' => 'no' );
		}
		if ( strpos( $query, 'SELECT * FROM wp_chat_message' ) === 0 ) {
			$row = $GLOBALS['messages'][ $args[0] ] ?? null;
			return $row && $row->blog_id === $args[1] && $row->chat_id === $args[2] && $row->session_type === $args[3] ? $row : null;
		}
		$row = $this->events[ $args[0] ] ?? null;
		if ( ! $row ) return null;
		$row = clone $row;
		$row->endpoint = 'https://fcm.googleapis.com/test';
		return $row;
	}
	public function get_results( $prepared ) {
		$rows = array();
		foreach ( $this->events as $event ) {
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
function add_action( $hook, $callback, $priority = 10, $args = 1 ) { $GLOBALS['actions'][ $hook ][] = $callback; }
function do_action( $hook, ...$args ) { foreach ( $GLOBALS['actions'][ $hook ] ?? array() as $callback ) call_user_func_array( $callback, $args ); }
function get_option( $key, $default = false ) { return $GLOBALS['options'][ $key ] ?? $default; }
function get_site_option( $key, $default = false ) { return $GLOBALS['network_options'][ $key ] ?? $default; }
function get_current_blog_id() { return $GLOBALS['blog']; }
function get_current_network_id() { return 1; }
function get_main_site_id( $network_id = null ) { return 1; }
function get_current_user_id() { return $GLOBALS['user']; }
function is_user_logged_in() { return $GLOBALS['user'] > 0; }
function get_userdata( $user ) { return $user > 0 ? (object) array( 'ID' => $user, 'user_email' => 'member@example.test' ) : false; }
function is_multisite() { return $GLOBALS['multisite']; }
function is_super_admin( $user ) { return false; }
function is_user_member_of_blog( $user, $blog ) { return true; }
function psource_chat_session_access( $session ) { return $GLOBALS['display_allowed']; }
function plugin_basename( $file ) { return 'ps-chat/psource-chat.php'; }
function wp_json_encode( $value ) { return json_encode( $value ); }
function wp_parse_url( $url ) { return parse_url( $url ); }
function home_url( $path ) { return 'https://example.test' . $path; }
function add_query_arg( $key, $value, $url ) { return $url . '?' . $key . '=' . rawurlencode( $value ); }
function wp_strip_all_tags( $value ) { return strip_tags( $value ); }
function apply_filters( $hook, $value, ...$args ) { return $value; }
function maybe_unserialize( $value ) { return unserialize( $value ); }
function wp_unslash( $value ) { return $value; }
function is_ssl() { return true; }
function wp_next_scheduled( $hook, $args = array() ) { return false; }
function wp_schedule_single_event( $time, $hook, $args ) { $GLOBALS['jobs'][] = array( $hook, $args ); return true; }
function wp_send_json_success( $data = null ) { throw new Push_Response( array( 'success' => true, 'data' => $data ) ); }
function wp_send_json_error( $data = null, $status = null ) { throw new Push_Response( array( 'success' => false, 'data' => $data ) ); }
require dirname( __DIR__ ) . '/includes/class-push.php';
require $chat_dir . '/includes/class-psource-chat-push-access.php';
require $chat_dir . '/includes/class-psource-chat-push.php';
function integration_check( $condition, $message ) { if ( ! $condition ) throw new RuntimeException( $message ); }
$GLOBALS['wpdb'] = new Push_Chat_DB();
$GLOBALS['psource_chat'] = new PSOURCE_Chat();
$GLOBALS['options'] = array(
	'ps_manager_push_site' => 'enabled',
	'ps_manager_push_preview' => 'enabled',
	'psource-chat-global' => array( 'push_site' => 'enabled', 'push_private' => 'enabled' ),
);
$GLOBALS['network_options'] = array();
$GLOBALS['multisite'] = false;
$GLOBALS['roles'] = array( 'subscriber' );
$GLOBALS['display_allowed'] = true;
$GLOBALS['user'] = 8;
$GLOBALS['blog'] = 1;
$GLOBALS['actions'] = array();
$GLOBALS['jobs'] = array();
$GLOBALS['signals'] = array();
$GLOBALS['messages'] = array(
	10 => (object) array( 'id' => 10, 'blog_id' => 1, 'chat_id' => 'bottom_corner', 'session_type' => 'site', 'deleted' => 'no', 'archived' => 'no', 'timestamp' => '2026-01-01 00:00:00', 'auth_hash' => md5( '8' ), 'user_type' => 'wordpress', 'message' => '<b>Hallo</b>' ),
	11 => (object) array( 'id' => 11, 'blog_id' => 0, 'chat_id' => 'private-123', 'session_type' => 'private', 'deleted' => 'no', 'archived' => 'no', 'timestamp' => '2026-01-01 00:00:00', 'auth_hash' => md5( '8' ), 'user_type' => 'wordpress', 'message' => 'Privat' ),
);
PSource_Chat_Push::boot();
do_action( 'init' );
do_action( 'psource_chat_message_saved', 10, array( 'id' => 'bottom_corner', 'session_type' => 'site', 'blog_id' => 1 ), md5( '8' ), 'wordpress', array( 'login_options' => array( 'subscriber' ) ) );
integration_check( count( $GLOBALS['wpdb']->events ) === 1 && count( $GLOBALS['jobs'] ) === 1, 'A saved site-chat message must reach the real manager queue.' );
PS_Manager_Push::deliver_device( 9 );
integration_check( count( $GLOBALS['signals'] ) === 1, 'The queued message must send a signal.' );
$GLOBALS['user'] = 7;
$_POST['endpoint'] = 'https://fcm.googleapis.com/test';
try { PS_Manager_Push::pending(); } catch ( Push_Response $response ) { $result = $response->data; }
integration_check( $result['data']['notifications'][0]['body'] === 'Hallo', 'An authorized recipient must receive the rendered chat message.' );
$GLOBALS['user'] = 8;
do_action( 'psource_chat_message_saved', 11, array( 'id' => 'private-123', 'session_type' => 'private', 'blog_id' => 0 ), md5( '8' ), 'wordpress', array() );
integration_check( count( $GLOBALS['wpdb']->events ) === 1, 'An accepted private chat must resolve its dynamic channel and queue a message.' );
$GLOBALS['user'] = 7;
$GLOBALS['display_allowed'] = false;
try { PS_Manager_Push::pending(); } catch ( Push_Response $response ) { $result = $response->data; }
integration_check( $result['data']['notifications'] === array(), 'Revoked chat access must suppress an already queued private notification.' );
$GLOBALS['display_allowed'] = true;
$GLOBALS['multisite'] = true;
$GLOBALS['network_options'] = array(
	'active_sitewide_plugins' => array( PS_UPDATE_MANAGER_BASENAME => 1, 'ps-chat/psource-chat.php' => 1 ),
	'ps_manager_push_network' => array( 'enabled' => true, 'site_override' => false, 'network_channels' => 'main_site' ),
	'psource-chat-global' => array( 'push_network' => 'enabled', 'push_site_override' => 'disabled', 'push_site' => 'enabled', 'push_private' => 'enabled' ),
);
$private_channel = PSource_Chat_Push::PRIVATE_PREFIX . bin2hex( 'private-123' );
$GLOBALS['blog'] = 2;
PSource_Chat_Push::register_fixed_channels();
integration_check( is_wp_error( psource_push_management_send( $private_channel, 7, array( 'id' => 11 ) ) ), 'Central mode must block shared private-chat subscriptions on subsites.' );
$GLOBALS['messages'][12] = (object) array( 'id' => 12, 'blog_id' => 2, 'chat_id' => 'bottom_corner', 'session_type' => 'site', 'deleted' => 'no', 'archived' => 'no', 'timestamp' => '2026-01-01 00:00:00', 'auth_hash' => md5( '8' ), 'user_type' => 'wordpress', 'message' => 'Blog' );
$context = array( 'id' => 12, 'policy' => hash( 'sha256', json_encode( array( 'subscriber' ) ) ) );
integration_check( psource_push_management_send( PSource_Chat_Push::SITE, 7, $context ) === 1, 'Central mode must retain local chat channels on a subsite.' );
$GLOBALS['blog'] = 1;
integration_check( psource_push_management_send( $private_channel, 7, array( 'id' => 11 ) ) === 1, 'Central mode must allow shared private chats on the main site.' );
$GLOBALS['blog'] = 2;
$GLOBALS['network_options']['ps_manager_push_network']['network_channels'] = 'site';
integration_check( psource_push_management_send( $private_channel, 7, array( 'id' => 11 ) ) === 1, 'Per-site mode must allow shared private chats on a subsite.' );
$GLOBALS['blog'] = 3;
unset( $GLOBALS['network_options']['active_sitewide_plugins']['ps-chat/psource-chat.php'] );
$GLOBALS['network_options']['ps_manager_push_network']['network_channels'] = 'main_site';
PSource_Chat_Push::register_fixed_channels();
integration_check( psource_push_management_send( $private_channel, 7, array( 'id' => 11 ) ) === 1, 'Site-activated PS Chat must keep its locally routed private channel on that site.' );
echo "PS Chat and manager integration checks passed.\n";
