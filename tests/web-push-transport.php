<?php
/** Run with: php tests/web-push-transport.php */
define( 'ABSPATH', __DIR__ . '/' );
define( 'HOUR_IN_SECONDS', 3600 );
function __( $message, $domain = '' ) { return $message; }
function wp_parse_url( $url ) { return parse_url( $url ); }
function wp_json_encode( $value, $flags = 0 ) { return json_encode( $value, $flags ); }
class WP_Error {
	public $code;
	public function __construct( $code, $message = '' ) { $this->code = $code; }
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function wp_safe_remote_post( $endpoint, $args ) {
	$GLOBALS['push_request'] = array( $endpoint, $args );
	return $GLOBALS['push_response'];
}
function wp_remote_retrieve_response_code( $response ) { return $response['status']; }
require dirname( __DIR__ ) . '/includes/class-push-transport.php';

function check_push_transport( $condition, $message ) {
	if ( ! $condition ) throw new RuntimeException( $message );
}
function push_decode( $value ) {
	return base64_decode( strtr( $value, '-_', '+/' ), true );
}
function push_der_integer( $value ) {
	$value = ltrim( $value, "\0" );
	if ( $value === '' ) $value = "\0";
	if ( ord( $value[0] ) & 0x80 ) $value = "\0" . $value;
	return "\x02" . chr( strlen( $value ) ) . $value;
}

$valid = array(
	'https://fcm.googleapis.com/fcm/send/example',
	'https://updates.push.services.mozilla.com/wpush/v2/example',
	'https://web.push.apple.com/example',
	'https://abc.push.apple.com/example',
	'https://abc.notify.windows.com/example',
);
foreach ( $valid as $endpoint ) {
	check_push_transport( PS_Manager_Push_Transport::valid_endpoint( $endpoint ), 'A supported HTTPS endpoint must be accepted.' );
}
$invalid = array(
	'http://fcm.googleapis.com/example',
	'https://localhost/example',
	'https://127.0.0.1/example',
	'https://fcm.googleapis.com.example.test/example',
	'https://fcm.googleapis.com@localhost/example',
	'https://fcm.googleapis.com:444/example',
	'https://fcm.googleapis.com/example#fragment',
	"https://fcm.googleapis.com/example\r\n",
);
foreach ( $invalid as $endpoint ) {
	check_push_transport( ! PS_Manager_Push_Transport::valid_endpoint( $endpoint ), 'Unsafe endpoints must be rejected.' );
}

$keys = PS_Manager_Push_Transport::generate_keys();
check_push_transport( ! is_wp_error( $keys ), 'Generating P-256 keys must succeed.' );
$GLOBALS['push_response'] = array( 'status' => 201 );
$result = PS_Manager_Push_Transport::send( $valid[0], $keys, 'https://example.test/' );
check_push_transport( $result === array( 'success' => true, 'expired' => false ), 'A 201 response must succeed.' );
list( $endpoint, $request ) = $GLOBALS['push_request'];
check_push_transport( $endpoint === $valid[0] && $request['body'] === '' && $request['redirection'] === 0, 'The signal must be empty and redirects disabled.' );
check_push_transport( $request['headers']['TTL'] === '300' && $request['headers']['Content-Length'] === '0', 'The signal must have a finite TTL and no body.' );
check_push_transport( preg_match( '/^vapid t=([A-Za-z0-9._-]+), k=([A-Za-z0-9_-]+)$/D', $request['headers']['Authorization'], $matches ) === 1, 'The authorization must use VAPID.' );
$parts = explode( '.', $matches[1] );
check_push_transport( count( $parts ) === 3 && $matches[2] === $keys['public'], 'The JWT must carry the registered public key.' );
$claims = json_decode( push_decode( $parts[1] ), true );
check_push_transport( $claims['aud'] === 'https://fcm.googleapis.com' && $claims['sub'] === 'https://example.test/' && $claims['exp'] > time() && $claims['exp'] <= time() + HOUR_IN_SECONDS, 'VAPID claims must identify the push service and expire promptly.' );
$raw = push_decode( $parts[2] );
check_push_transport( strlen( $raw ) === 64, 'The ECDSA signature must use the JWT fixed-width format.' );
$der_body = push_der_integer( substr( $raw, 0, 32 ) ) . push_der_integer( substr( $raw, 32, 32 ) );
$der = "\x30" . chr( strlen( $der_body ) ) . $der_body;
$private = openssl_pkey_get_private( $keys['private'] );
$public = openssl_pkey_get_details( $private )['key'];
check_push_transport( openssl_verify( $parts[0] . '.' . $parts[1], $der, $public, OPENSSL_ALGO_SHA256 ) === 1, 'The VAPID JWT signature must verify.' );
$GLOBALS['push_response'] = array( 'status' => 410 );
check_push_transport( PS_Manager_Push_Transport::send( $valid[0], $keys, 'https://example.test/' )['expired'], 'A 410 response must mark a subscription expired.' );
$GLOBALS['push_response'] = array( 'status' => 302 );
check_push_transport( is_wp_error( PS_Manager_Push_Transport::send( $valid[0], $keys, 'https://example.test/' ) ), 'Redirects must not count as delivery.' );
$GLOBALS['push_response'] = array( 'status' => 429 );
check_push_transport( PS_Manager_Push_Transport::send( $valid[0], $keys, 'https://example.test/' )->code === 'push_http_retry', 'Rate limits must be retryable.' );
$GLOBALS['push_response'] = array( 'status' => 503 );
check_push_transport( PS_Manager_Push_Transport::send( $valid[0], $keys, 'https://example.test/' )->code === 'push_http_retry', 'Temporary service failures must be retryable.' );
$other = PS_Manager_Push_Transport::generate_keys();
$keys['public'] = $other['public'];
check_push_transport( is_wp_error( PS_Manager_Push_Transport::send( $valid[0], $keys, 'https://example.test/' ) ), 'Mismatched VAPID keys must fail.' );

echo "Web Push transport checks passed.\n";
