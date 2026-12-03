<?php
/** Run with: php tests/tool-overviews.php */
define( 'ABSPATH', __DIR__ . '/' );
define( 'PS_UPDATE_MANAGER_URL', 'https://example.test/' );
define( 'PS_UPDATE_MANAGER_VERSION', '1.4.1' );
class Tool_Test_Response extends Exception {
	public $data;
	public function __construct( $data ) { $this->data = $data; }
}
class Tool_Test_Theme {
	private $slug;
	public function __construct( $slug ) { $this->slug = $slug; }
	public function exists() { return isset( $GLOBALS['themes'][ $this->slug ] ); }
	public function get_stylesheet() { return $this->slug; }
	public function get( $field ) { return $this->slug; }
}
function __( $s, $domain = '' ) { return $s; }
function esc_html__( $s, $domain = '' ) { return $s; }
function esc_html_e( $s, $domain = '' ) { echo esc_html( $s ); }
function esc_attr_e( $s, $domain = '' ) { echo esc_attr( $s ); }
function esc_html( $s ) { return htmlspecialchars( $s, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $s ) { return esc_html( $s ); }
function esc_url( $s ) { return esc_attr( $s ); }
function esc_js( $s ) { return $s; }
function is_multisite() { return $GLOBALS['multisite']; }
function is_network_admin() { return $GLOBALS['network_admin']; }
function current_user_can( $cap ) { return $GLOBALS['allowed']; }
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function wp_enqueue_script( ...$args ) {}
function get_site_option( $key, $default = false ) { return $GLOBALS['options'][ $key ] ?? $default; }
function get_option( $key, $default = false ) { return $GLOBALS['options'][ $key ] ?? $default; }
function wp_get_themes() { return $GLOBALS['themes']; }
function wp_get_theme( $slug ) { return new Tool_Test_Theme( $slug ); }
function number_format_i18n( $number ) { return (string) $number; }
function wp_nonce_field( ...$args ) {}
function wp_referer_field() {}
function wp_editor( ...$args ) {}
function submit_button( ...$args ) {}
function selected( $a, $b, $echo = true ) { $result = $a == $b ? ' selected="selected"' : ''; if ( $echo ) echo $result; return $result; }
function checked( $a, $b = true ) { if ( $a == $b ) echo ' checked="checked"'; }
function get_current_network_id() { return 7; }
function get_sites( $args ) {
	$GLOBALS['last_query'] = $args;
	return array_slice( array_keys( $GLOBALS['site_privacy'] ), $args['offset'], $args['number'] );
}
function get_blog_option( $site, $key, $default ) { return $GLOBALS['site_privacy'][ $site ] ?? $default; }
function wp_unslash( $s ) { return $s; }
function check_ajax_referer( $action, $field ) {
	if ( $action !== 'ps_privacy_stats' || ( $_POST[ $field ] ?? '' ) !== 'valid' ) {
		throw new Tool_Test_Response( 'nonce' );
	}
}
function wp_send_json_error( $data, $status = null ) { throw new Tool_Test_Response( array( 'error', $status ) ); }
function wp_send_json_success( $data ) { throw new Tool_Test_Response( array( 'success', $data ) ); }
function tool_check( $test, $message ) { if ( ! $test ) throw new RuntimeException( $message ); }
function expect_tool_response( $callback, $expected, $message ) {
	try {
		$callback();
	} catch ( Tool_Test_Response $e ) {
		tool_check( $e->data === $expected, $message );
		return;
	}
	throw new RuntimeException( $message );
}

require dirname( __DIR__ ) . '/includes/tools/class-ps-tool.php';
require dirname( __DIR__ ) . '/includes/tools/class-default-theme-tool.php';
require dirname( __DIR__ ) . '/includes/tools/class-signup-tos-tool.php';
require dirname( __DIR__ ) . '/includes/tools/class-multisite-privacy-tool.php';

$GLOBALS['multisite'] = true;
$GLOBALS['network_admin'] = true;
$GLOBALS['allowed'] = true;
$GLOBALS['options'] = array();
$GLOBALS['themes'] = array(
	'ps-padma-child' => new Tool_Test_Theme( 'ps-padma-child' ),
	'upfront' => new Tool_Test_Theme( 'upfront' ),
);
$theme_tool = new PS_Manager_Default_Theme_Tool();
ob_start(); $theme_tool->render(); $html = ob_get_clean();
tool_check( strpos( $html, 'value="upfront" selected="selected"' ) !== false, 'Upfront must be suggested when no default is saved.' );
tool_check( strpos( $html, 'Nicht festgelegt' ) !== false, 'A suggestion must not be reported as a saved default.' );
tool_check( strpos( $html, 'Upfront – erste Empfehlung' ) < strpos( $html, 'PS Padma – zweite Empfehlung' ), 'Upfront must precede Padma.' );
tool_check( strpos( $html, 'data-repo="Power-Source/ps-padma"' ) !== false, 'Padma must remain installable.' );
$GLOBALS['options']['ps_manager_default_theme'] = 'ps-padma-child';
ob_start(); $theme_tool->render(); $html = ob_get_clean();
tool_check( strpos( $html, 'value="ps-padma-child" selected="selected"' ) !== false, 'An existing Padma selection must be preserved.' );
tool_check( strpos( $html, '<span>ps-padma-child</span>' ) !== false, 'The saved theme must appear in the overview.' );
unset( $GLOBALS['themes']['upfront'], $GLOBALS['options']['ps_manager_default_theme'] );
ob_start(); $theme_tool->render(); $html = ob_get_clean();
tool_check( strpos( $html, 'value="ps-padma-child" selected="selected"' ) !== false, 'Padma Child remains the fallback if Upfront is unavailable.' );
tool_check( strpos( $html, 'data-repo="Power-Source/upfront"' ) !== false, 'Upfront must be installable from its official repository.' );

$privacy = new PS_Manager_Multisite_Privacy_Tool();
$GLOBALS['site_privacy'] = array_fill( 1, 50, '-2' ) + array( 51 => '1', 52 => null, 53 => 'unexpected' );
$first = $privacy->get_privacy_stats_batch( 0 );
$second = $privacy->get_privacy_stats_batch( 50 );
tool_check( $first['processed'] === 50 && $first['more'] && $first['counts']['-2'] === 50, 'First batch must count fifty sites.' );
tool_check( $second['processed'] === 3 && ! $second['more'] && $second['counts']['1'] === 2 && $second['counts']['other'] === 1, 'Missing and unknown settings must be counted accurately.' );
tool_check( $GLOBALS['last_query']['network_id'] === 7 && $GLOBALS['last_query']['deleted'] === 0 && $GLOBALS['last_query']['archived'] === 0 && $GLOBALS['last_query']['spam'] === 0, 'Statistics must remain within the current network and exclude inactive sites.' );
$_POST = array( 'offset' => '0', 'nonce' => 'valid' );
$GLOBALS['allowed'] = false;
expect_tool_response( array( $privacy, 'ajax_privacy_stats_batch' ), array( 'error', 403 ), 'Statistics must require network administration.' );
$GLOBALS['allowed'] = true;
$_POST['nonce'] = 'invalid';
expect_tool_response( array( $privacy, 'ajax_privacy_stats_batch' ), 'nonce', 'Statistics must require a valid nonce.' );
$_POST = array( 'offset' => '-1', 'nonce' => 'valid' );
expect_tool_response( array( $privacy, 'ajax_privacy_stats_batch' ), array( 'error', 400 ), 'Invalid offsets must be rejected.' );
$_POST['offset'] = '50';
expect_tool_response( array( $privacy, 'ajax_privacy_stats_batch' ), array( 'success', $second ), 'Valid statistics requests must return the requested batch.' );

$GLOBALS['options'] = array( 'ps_manager_tos_mode' => 'per-site', 'ps_manager_tos_content' => 'Network terms', 'ps_manager_tos_required' => true );
$tos = new PS_Manager_Signup_TOS_Tool();
ob_start(); $tos->render(); $html = ob_get_clean();
tool_check( strpos( $html, 'Netzwerktext' ) !== false && strpos( $html, 'Einstellungen der jeweiligen Unterseite' ) !== false, 'Network overview must distinguish per-site settings.' );
tool_check( strpos( $html, 'keine dokumentierten Zustimmungen' ) !== false, 'Overview must not claim to record consent.' );
echo "Tool overview checks passed.\n";
