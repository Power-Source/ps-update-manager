<?php
/**
 * Sends payload-free Web Push signals using WordPress HTTP and OpenSSL.
 */
defined( 'ABSPATH' ) || exit;

class PS_Manager_Push_Transport {
	private static function base64url( $value ) {
		return rtrim( strtr( base64_encode( $value ), '+/', '-_' ), '=' );
	}

	/**
	 * @param mixed $endpoint Browser-provided endpoint.
	 * @return bool
	 */
	public static function valid_endpoint( $endpoint ) {
		if ( ! is_string( $endpoint ) || strlen( $endpoint ) > 2048
			|| preg_match( '/[\x00-\x20\x7f]/', $endpoint )
			|| ! filter_var( $endpoint, FILTER_VALIDATE_URL ) ) {
			return false;
		}
		$url = wp_parse_url( $endpoint );
		if ( ! is_array( $url ) || ! isset( $url['scheme'], $url['host'], $url['path'] )
			|| strtolower( $url['scheme'] ) !== 'https'
			|| isset( $url['user'] ) || isset( $url['pass'] ) || isset( $url['fragment'] )
			|| ( isset( $url['port'] ) && $url['port'] !== 443 ) ) {
			return false;
		}
		$host = strtolower( $url['host'] );
		return $host === 'fcm.googleapis.com'
			|| $host === 'updates.push.services.mozilla.com'
			|| $host === 'web.push.apple.com'
			|| (bool) preg_match( '/^(?:[a-z0-9-]+\.)+push\.apple\.com$/D', $host )
			|| (bool) preg_match( '/^(?:[a-z0-9-]+\.)+notify\.windows\.com$/D', $host );
	}

	/**
	 * @return array|WP_Error VAPID public key and private PEM, or an error.
	 */
	public static function generate_keys() {
		if ( ! extension_loaded( 'openssl' ) ) {
			return new WP_Error( 'push_openssl_missing', __( 'Für Web-Push wird die PHP-Erweiterung OpenSSL benötigt.', 'ps-update-manager' ) );
		}
		$key = openssl_pkey_new( array( 'private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1' ) );
		if ( ! $key || ! openssl_pkey_export( $key, $private ) ) {
			return new WP_Error( 'push_key_generation', __( 'Der Web-Push-Schlüssel konnte nicht erstellt werden.', 'ps-update-manager' ) );
		}
		$details = openssl_pkey_get_details( $key );
		if ( ! is_array( $details ) || ! isset( $details['ec']['x'], $details['ec']['y'] )
			|| strlen( $details['ec']['x'] ) > 32 || strlen( $details['ec']['y'] ) > 32 ) {
			return new WP_Error( 'push_key_generation', __( 'Der Web-Push-Schlüssel konnte nicht überprüft werden.', 'ps-update-manager' ) );
		}
		$public = "\x04" . str_pad( $details['ec']['x'], 32, "\0", STR_PAD_LEFT )
			. str_pad( $details['ec']['y'], 32, "\0", STR_PAD_LEFT );
		return array( 'public' => self::base64url( $public ), 'private' => $private );
	}

	/**
	 * Convert an OpenSSL DER-encoded ECDSA signature to the fixed-width JWT format.
	 *
	 * @param string $der DER signature.
	 * @return string|false
	 */
	private static function jwt_signature( $der ) {
		$length = strlen( $der );
		if ( $length < 8 || $length > 72 || ord( $der[0] ) !== 0x30 || ord( $der[1] ) !== $length - 2 ) {
			return false;
		}
		$offset = 2;
		$raw = '';
		for ( $i = 0; $i < 2; $i++ ) {
			if ( $offset + 2 > $length || ord( $der[ $offset++ ] ) !== 0x02 ) {
				return false;
			}
			$size = ord( $der[ $offset++ ] );
			if ( $size < 1 || $size > 33 || $offset + $size > $length ) {
				return false;
			}
			$integer = substr( $der, $offset, $size );
			$offset += $size;
			if ( ord( $integer[0] ) & 0x80 ) {
				return false;
			}
			if ( $size > 1 && $integer[0] === "\0" ) {
				if ( ! ( ord( $integer[1] ) & 0x80 ) ) {
					return false;
				}
				$integer = substr( $integer, 1 );
			}
			if ( strlen( $integer ) > 32 ) {
				return false;
			}
			$raw .= str_pad( $integer, 32, "\0", STR_PAD_LEFT );
		}
		return $offset === $length ? $raw : false;
	}

	/**
	 * @param string $endpoint Browser push endpoint.
	 * @param array  $keys Persistent VAPID key pair.
	 * @param string $subject HTTPS site URL identifying the sender.
	 * @return array|WP_Error Success/expired status, or an explicit error.
	 */
	public static function send( $endpoint, $keys, $subject ) {
		if ( ! self::valid_endpoint( $endpoint ) ) {
			return new WP_Error( 'push_endpoint_invalid', __( 'Der Push-Endpunkt ist ungültig oder wird nicht unterstützt.', 'ps-update-manager' ) );
		}
		if ( ! extension_loaded( 'openssl' ) || ! isset( $keys['private'], $keys['public'] )
			|| ! is_string( $keys['private'] ) || ! is_string( $keys['public'] ) ) {
			return new WP_Error( 'push_keys_invalid', __( 'Die Web-Push-Schlüssel sind nicht verfügbar.', 'ps-update-manager' ) );
		}
		$subject_url = is_string( $subject ) ? wp_parse_url( $subject ) : false;
		if ( ! is_array( $subject_url ) || empty( $subject_url['host'] )
			|| ! isset( $subject_url['scheme'] ) || strtolower( $subject_url['scheme'] ) !== 'https'
			|| isset( $subject_url['user'] ) || isset( $subject_url['pass'] ) || isset( $subject_url['fragment'] ) ) {
			return new WP_Error( 'push_subject_invalid', __( 'Für Web-Push wird eine gültige HTTPS-Website-Adresse benötigt.', 'ps-update-manager' ) );
		}
		$key = openssl_pkey_get_private( $keys['private'] );
		$details = $key ? openssl_pkey_get_details( $key ) : false;
		if ( ! is_array( $details ) || ! isset( $details['ec']['curve_name'], $details['ec']['x'], $details['ec']['y'] )
			|| $details['ec']['curve_name'] !== 'prime256v1'
			|| strlen( $details['ec']['x'] ) > 32 || strlen( $details['ec']['y'] ) > 32
			|| ! hash_equals( self::base64url( "\x04" . str_pad( $details['ec']['x'], 32, "\0", STR_PAD_LEFT ) . str_pad( $details['ec']['y'], 32, "\0", STR_PAD_LEFT ) ), $keys['public'] ) ) {
			return new WP_Error( 'push_keys_invalid', __( 'Die Web-Push-Schlüssel sind ungültig.', 'ps-update-manager' ) );
		}
		$url = wp_parse_url( $endpoint );
		$header = self::base64url( '{"typ":"JWT","alg":"ES256"}' );
		$claims = wp_json_encode( array(
			'aud' => 'https://' . strtolower( $url['host'] ),
			'exp' => time() + HOUR_IN_SECONDS,
			'sub' => $subject,
		), JSON_UNESCAPED_SLASHES );
		if ( ! is_string( $claims ) ) {
			return new WP_Error( 'push_signing_failed', __( 'Die Push-Anfrage konnte nicht erstellt werden.', 'ps-update-manager' ) );
		}
		$unsigned = $header . '.' . self::base64url( $claims );
		if ( ! openssl_sign( $unsigned, $signature, $key, OPENSSL_ALGO_SHA256 ) ) {
			return new WP_Error( 'push_signing_failed', __( 'Die Push-Anfrage konnte nicht signiert werden.', 'ps-update-manager' ) );
		}
		$signature = self::jwt_signature( $signature );
		if ( $signature === false ) {
			return new WP_Error( 'push_signing_failed', __( 'Die Signatur der Push-Anfrage ist ungültig.', 'ps-update-manager' ) );
		}
		$response = wp_safe_remote_post( $endpoint, array(
			'timeout'     => 10,
			'redirection' => 0,
			'sslverify'   => true,
			'headers'     => array(
				'Authorization'  => 'vapid t=' . $unsigned . '.' . self::base64url( $signature ) . ', k=' . $keys['public'],
				'TTL'            => '300',
				'Content-Length' => '0',
			),
			'body' => '',
		) );
		if ( is_wp_error( $response ) ) {
			error_log( 'PS Manager: Web Push HTTP request failed.' );
			return new WP_Error( 'push_http_retry', __( 'Der Push-Dienst ist nicht erreichbar.', 'ps-update-manager' ) );
		}
		$status = (int) wp_remote_retrieve_response_code( $response );
		if ( $status === 404 || $status === 410 ) {
			return array( 'success' => false, 'expired' => true );
		}
		if ( $status < 200 || $status >= 300 ) {
			error_log( 'PS Manager: Web Push service returned HTTP ' . $status . '.' );
			if ( $status === 429 || $status >= 500 ) {
				return new WP_Error( 'push_http_retry', __( 'Der Push-Dienst ist vorübergehend nicht verfügbar.', 'ps-update-manager' ) );
			}
			return new WP_Error( 'push_http_status', __( 'Der Push-Dienst hat die Anfrage abgelehnt.', 'ps-update-manager' ) );
		}
		return array( 'success' => true, 'expired' => false );
	}
}
