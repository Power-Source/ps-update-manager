<?php
/** Run with: php tests/push-network-settings.php */
define( 'ABSPATH', __DIR__ . '/' );
class WP_Error {}
class PS_Manager_Push {
	public static function network_active() { return true; }
	public static function ensure_keys() { return true; }
	public static function install() { return true; }
}
class Push_Settings_Error extends Exception {}
function __( $text, $domain = '' ) { return $text; }
function esc_html__( $text, $domain = '' ) { return $text; }
function esc_html_e( $text, $domain = '' ) { echo $text; }
function esc_html( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function is_multisite() { return true; }
function is_network_admin() { return true; }
function current_user_can( $capability ) { return true; }
function get_site_option( $key, $default = false ) { return $GLOBALS['network_options'][ $key ] ?? $default; }
function update_site_option( $key, $value ) { $GLOBALS['network_options'][ $key ] = $value; return true; }
function get_option( $key, $default = false ) { return $default; }
function is_ssl() { return true; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function wp_unslash( $value ) { return $value; }
function wp_die( $message ) { throw new Push_Settings_Error( $message ); }
function wp_nonce_field( $action, $name ) {}
function wp_referer_field() {}
function checked( $value, $expected = true ) { if ( $value == $expected ) echo ' checked="checked"'; }
function selected( $value, $expected = true ) { if ( $value == $expected ) echo ' selected="selected"'; }
function submit_button() {}
require dirname( __DIR__ ) . '/includes/tools/class-ps-tool.php';
require dirname( __DIR__ ) . '/includes/tools/class-push-tool.php';
function settings_check( $condition, $message ) { if ( ! $condition ) throw new RuntimeException( $message ); }
$GLOBALS['network_options'] = array();
$tool = new PS_Manager_Push_Tool();
ob_start();
$tool->render();
$html = ob_get_clean();
settings_check( strpos( $html, '<form' ) < strpos( $html, 'name="push_network_channels"' ), 'Network channel mode must be inside the settings form.' );
settings_check( strpos( $html, 'value="site"  selected="selected"' ) !== false, 'The existing per-site behavior must remain the default.' );
$_POST = array( 'push_enabled' => '1', 'push_network_channels' => 'main_site' );
settings_check( $tool->save_settings(), 'Central mode must save.' );
settings_check( $GLOBALS['network_options']['ps_manager_push_network']['network_channels'] === 'main_site', 'Central mode must be persisted.' );
$_POST['push_network_channels'] = 'invalid';
try { $tool->save_settings(); throw new RuntimeException( 'Invalid mode was accepted.' ); } catch ( Push_Settings_Error $error ) {}
settings_check( $GLOBALS['network_options']['ps_manager_push_network']['network_channels'] === 'main_site', 'An invalid mode must not overwrite settings.' );
echo "Push network settings checks passed.\n";
