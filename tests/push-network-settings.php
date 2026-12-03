<?php
/** Run with: php tests/push-network-settings.php */
define( 'ABSPATH', __DIR__ . '/' );
define( 'PS_UPDATE_MANAGER_DIR', dirname( __DIR__ ) . '/' );
define( 'PS_UPDATE_MANAGER_URL', 'https://example.test/ps-update-manager/' );
define( 'PS_UPDATE_MANAGER_VERSION', '1.4.1' );
class WP_Error {}
class PS_Manager_Push {
	public static function network_active() { return $GLOBALS['network_active']; }
	public static function ensure_keys() { return true; }
	public static function install() { return true; }
}
class Push_Settings_Error extends Exception {}
function __( $text, $domain = '' ) { return $text; }
function esc_html__( $text, $domain = '' ) { return $text; }
function esc_html_e( $text, $domain = '' ) { echo $text; }
function esc_html( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function is_multisite() { return $GLOBALS['multisite']; }
function is_network_admin() { return $GLOBALS['network_admin']; }
function current_user_can( $capability ) { return $GLOBALS['can_manage']; }
function add_action( $hook, $callback ) { $GLOBALS['actions'][ $hook ][] = $callback; }
function add_options_page( $title, $menu, $capability, $slug, $callback ) {
	$GLOBALS['site_menu'] = compact( 'title', 'menu', 'capability', 'slug', 'callback' );
}
function wp_enqueue_style( $handle, $src, $deps, $version ) { $GLOBALS['styles'][ $handle ] = $src; }
function get_site_option( $key, $default = false ) { return $GLOBALS['network_options'][ $key ] ?? $default; }
function update_site_option( $key, $value ) { $GLOBALS['network_options'][ $key ] = $value; return true; }
function get_option( $key, $default = false ) { return $GLOBALS['site_options'][ $key ] ?? $default; }
function update_option( $key, $value ) { $GLOBALS['site_options'][ $key ] = $value; return true; }
function is_ssl() { return true; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function wp_unslash( $value ) { return $value; }
function sanitize_text_field( $value ) { return $value; }
function sanitize_key( $value ) { return $value; }
function wp_verify_nonce( $nonce, $action ) { return $nonce === 'valid' && $action === 'ps_manager_tool_save'; }
function wp_sanitize_redirect( $url ) { return $url; }
function wp_safe_redirect( $url ) { $GLOBALS['redirect'] = $url; }
function wp_die( $message ) { throw new Push_Settings_Error( $message ); }
function wp_nonce_field( $action, $name ) { echo '<input name="' . $name . '">'; }
function wp_referer_field() {}
function checked( $value, $expected = true ) { if ( $value == $expected ) echo ' checked="checked"'; }
function selected( $value, $expected = true ) { if ( $value == $expected ) echo ' selected="selected"'; }
function submit_button() {}
require dirname( __DIR__ ) . '/includes/tools/class-ps-tool.php';
require dirname( __DIR__ ) . '/includes/tools/class-push-tool.php';
function settings_check( $condition, $message ) { if ( ! $condition ) throw new RuntimeException( $message ); }
$GLOBALS['network_options'] = array();
$GLOBALS['site_options'] = array();
$GLOBALS['network_active'] = true;
$GLOBALS['multisite'] = true;
$GLOBALS['network_admin'] = true;
$GLOBALS['can_manage'] = true;
$GLOBALS['actions'] = array();
$GLOBALS['site_menu'] = null;
$GLOBALS['styles'] = array();
$tool = new PS_Manager_Push_Tool();
settings_check( isset( $GLOBALS['actions']['admin_menu'][0] ), 'Site menu must be registered on the admin menu hook.' );
settings_check( isset( $GLOBALS['actions']['admin_enqueue_scripts'][0] ), 'Site stylesheet must be registered on the admin assets hook.' );
$tool->enqueue_site_assets( 'settings_page_other' );
settings_check( $GLOBALS['styles'] === array(), 'Push styles must not be loaded on unrelated settings pages.' );
$tool->enqueue_site_assets( 'settings_page_ps-manager-push-site-settings' );
settings_check( isset( $GLOBALS['styles']['ps-settings'] ), 'The site settings page must load the manager settings stylesheet.' );
$tool->add_site_settings_menu();
settings_check( $GLOBALS['site_menu'] === null, 'Site menu must not be added in network admin.' );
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

$GLOBALS['network_admin'] = false;
$tool->add_site_settings_menu();
settings_check( $GLOBALS['site_menu']['slug'] === 'ps-manager-push-site-settings', 'Network-activated manager must expose site settings.' );
settings_check( $GLOBALS['site_menu']['capability'] === 'manage_options', 'Site settings must require site administration.' );
ob_start();
$tool->render_site_settings();
$html = ob_get_clean();
settings_check( strpos( $html, 'Die Netzwerkverwaltung steuert diese Einstellung zentral.' ) !== false, 'A locked site must explain network control.' );
settings_check( strpos( $html, '<form' ) === false, 'A locked site must not show an editable form.' );
$_POST = array( 'push_site' => 'disabled', 'push_preview' => 'enabled' );
try { $tool->save_settings(); throw new RuntimeException( 'A site override was accepted without network permission.' ); } catch ( Push_Settings_Error $error ) {}
settings_check( $GLOBALS['site_options'] === array(), 'A denied override must not change site settings.' );

$GLOBALS['network_options']['ps_manager_push_network']['site_override'] = true;
ob_start();
$tool->render_site_settings();
$html = ob_get_clean();
settings_check( strpos( $html, 'name="ps_manager_tool_nonce"' ) !== false && strpos( $html, 'name="tool_id" value="push"' ) !== false, 'Site form must use the existing nonce-protected tool handler.' );
settings_check( strpos( $html, 'name="push_site"' ) !== false && strpos( $html, 'name="push_preview"' ) !== false, 'Permitted overrides must be editable.' );
settings_check( $tool->save_settings(), 'Permitted site settings must save.' );
settings_check( $GLOBALS['site_options']['ps_manager_push_site'] === 'disabled' && $GLOBALS['site_options']['ps_manager_push_preview'] === 'enabled', 'Site settings must be stored for the current site.' );
$_POST = array( 'push_site' => 'inherit', 'push_preview' => 'inherit' );
settings_check( $tool->save_settings(), 'Site settings must be able to return to inherited values.' );
$_POST['push_site'] = 'enabled';
try { $tool->save_settings(); throw new RuntimeException( 'A site could enable push independently of the network.' ); } catch ( Push_Settings_Error $error ) {}
settings_check( $GLOBALS['site_options']['ps_manager_push_site'] === 'inherit', 'Invalid site settings must not be persisted.' );
$_POST = array( 'push_site' => 'disabled', 'push_preview' => 'invalid' );
try { $tool->save_settings(); throw new RuntimeException( 'An invalid preview setting was accepted.' ); } catch ( Push_Settings_Error $error ) {}
settings_check( $GLOBALS['site_options']['ps_manager_push_site'] === 'inherit', 'Invalid preview settings must not partially save the site setting.' );
$GLOBALS['network_options']['ps_manager_push_network']['enabled'] = false;
$_POST = array( 'push_site' => 'disabled', 'push_preview' => 'inherit' );
try { $tool->save_settings(); throw new RuntimeException( 'A site override was accepted with network push disabled.' ); } catch ( Push_Settings_Error $error ) {}
$GLOBALS['can_manage'] = false;
try { $tool->render_site_settings(); throw new RuntimeException( 'A user without site administration could access the page.' ); } catch ( Push_Settings_Error $error ) {}
try { $tool->save_settings(); throw new RuntimeException( 'A user without site administration could save settings.' ); } catch ( Push_Settings_Error $error ) {}
$GLOBALS['can_manage'] = true;
$GLOBALS['network_active'] = false;
$GLOBALS['site_menu'] = null;
$tool->add_site_settings_menu();
settings_check( $GLOBALS['site_menu'] === null, 'Site menu must not be added when the manager is not network-active.' );

require dirname( __DIR__ ) . '/includes/class-tool-manager.php';
$manager = ( new ReflectionClass( 'PS_Manager_Tool_Manager' ) )->newInstanceWithoutConstructor();
$tools = new ReflectionProperty( 'PS_Manager_Tool_Manager', 'tools' );
if ( PHP_VERSION_ID < 80100 ) {
	$tools->setAccessible( true );
}
$tools->setValue( $manager, array( 'push' => $tool ) );
$GLOBALS['network_active'] = true;
$GLOBALS['network_options']['ps_manager_push_network']['enabled'] = true;
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = array(
	'ps_manager_tool_nonce' => 'invalid',
	'tool_id' => 'push',
	'push_site' => 'disabled',
	'push_preview' => 'disabled',
	'_wp_http_referer' => '/wp-admin/options-general.php?page=ps-manager-push-site-settings',
);
$manager->handle_save();
settings_check( $GLOBALS['site_options']['ps_manager_push_site'] === 'inherit', 'An invalid nonce must not save site settings.' );
$_POST['ps_manager_tool_nonce'] = 'valid';
register_shutdown_function( function () {
	if ( $GLOBALS['site_options']['ps_manager_push_site'] !== 'disabled'
		|| $GLOBALS['site_options']['ps_manager_push_preview'] !== 'disabled'
		|| ( $GLOBALS['redirect'] ?? '' ) !== '/wp-admin/options-general.php?page=ps-manager-push-site-settings' ) {
		fwrite( STDERR, "Site form save or redirect failed.\n" );
		exit( 1 );
	}
	echo "Push network and site settings checks passed.\n";
} );
$manager->handle_save();
throw new RuntimeException( 'A valid form submission must redirect and exit.' );
