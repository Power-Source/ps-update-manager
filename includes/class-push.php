<?php
/**
 * Central, payload-free Web Push API.
 */
defined( 'ABSPATH' ) || exit;

class PS_Manager_Push {
	const JOB = 'ps_manager_push_deliver';
	const DEVICE_JOB = 'ps_manager_push_deliver_device';
	const CLEANUP = 'ps_manager_push_cleanup';
	const SCHEMA = '1';
	private static $channels = array();

	public static function boot() {
		add_shortcode( 'psource_push_management_settings', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_ajax_ps_manager_push_save', array( __CLASS__, 'save_subscription' ) );
		add_action( 'wp_ajax_ps_manager_push_status', array( __CLASS__, 'subscription_status' ) );
		add_action( 'wp_ajax_ps_manager_push_pending', array( __CLASS__, 'pending' ) );
		add_action( 'wp_ajax_ps_manager_push_test', array( __CLASS__, 'test_signal' ) );
		add_action( self::JOB, array( __CLASS__, 'deliver' ), 10, 2 );
		add_action( self::DEVICE_JOB, array( __CLASS__, 'deliver_device' ), 10, 2 );
		add_action( 'init', array( __CLASS__, 'schedule_cleanup' ) );
		add_action( self::CLEANUP, array( __CLASS__, 'cleanup' ) );
		add_action( 'delete_user', array( __CLASS__, 'delete_user' ) );
		add_action( 'wpmu_delete_user', array( __CLASS__, 'delete_user' ) );
		add_action( 'admin_init', array( __CLASS__, 'privacy_policy' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'privacy_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'privacy_eraser' ) );
	}

	public static function privacy_exporter( $exporters ) {
		$exporters['ps-manager-push'] = array(
			'exporter_friendly_name' => __( 'PSOURCE Web-Push', 'ps-update-manager' ),
			'callback' => array( __CLASS__, 'export_personal_data' ),
		);
		return $exporters;
	}

	public static function privacy_eraser( $erasers ) {
		$erasers['ps-manager-push'] = array(
			'eraser_friendly_name' => __( 'PSOURCE Web-Push', 'ps-update-manager' ),
			'callback' => array( __CLASS__, 'erase_personal_data' ),
		);
		return $erasers;
	}

	public static function export_personal_data( $email, $page = 1 ) {
		global $wpdb;
		$user = get_user_by( 'email', $email );
		if ( ! $user || get_site_option( 'ps_manager_push_schema' ) !== self::SCHEMA ) {
			return array( 'data' => array(), 'done' => true );
		}
		$devices = self::table( 'devices' );
		$subscriptions = self::table( 'subscriptions' );
		$events = self::table( 'events' );
		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT d.id,d.endpoint,s.channel,'subscription' AS kind,'' AS context,0 AS expires FROM $devices d INNER JOIN $subscriptions s ON s.device_id=d.id AND s.user_id=d.user_id WHERE s.user_id=%d AND s.blog_id=%d
			 UNION ALL SELECT e.id,d.endpoint,e.channel,'event' AS kind,e.context,e.expires FROM $events e INNER JOIN $devices d ON d.id=e.device_id AND d.user_id=e.user_id WHERE e.user_id=%d AND e.blog_id=%d
			 ORDER BY kind,id,channel LIMIT 50 OFFSET %d",
			$user->ID, get_current_blog_id(), $user->ID, get_current_blog_id(), ( max( 1, (int) $page ) - 1 ) * 50
		) );
		if ( $wpdb->last_error || ! is_array( $rows ) ) {
			error_log( 'PS Manager: Web Push personal data export failed.' );
			return new WP_Error( 'push_database', __( 'Die Push-Daten konnten nicht exportiert werden.', 'ps-update-manager' ) );
		}
		$data = array();
		foreach ( $rows as $row ) {
			$data[] = array(
				'group_id' => 'ps-manager-push',
				'group_label' => __( 'Browser-Benachrichtigungen', 'ps-update-manager' ),
				'item_id' => 'push-' . $row->kind . '-' . $row->id . '-' . $row->channel,
				'data' => array(
					array( 'name' => __( 'Push-Endpunkt', 'ps-update-manager' ), 'value' => $row->endpoint ),
					array( 'name' => __( 'Kanal', 'ps-update-manager' ), 'value' => $row->channel ),
				),
			);
			if ( $row->kind === 'event' ) {
				$data[ count( $data ) - 1 ]['data'][] = array( 'name' => __( 'Ereignisdaten', 'ps-update-manager' ), 'value' => $row->context );
				$data[ count( $data ) - 1 ]['data'][] = array( 'name' => __( 'Ablaufzeit (Unix)', 'ps-update-manager' ), 'value' => $row->expires );
			}
		}
		return array( 'data' => $data, 'done' => count( $rows ) < 50 );
	}

	public static function erase_personal_data( $email, $page = 1 ) {
		global $wpdb;
		$user = get_user_by( 'email', $email );
		if ( ! $user || get_site_option( 'ps_manager_push_schema' ) !== self::SCHEMA ) {
			return array( 'items_removed' => false, 'items_retained' => false, 'messages' => array(), 'done' => true );
		}
		$devices = self::table( 'devices' );
		$subscriptions = self::table( 'subscriptions' );
		$events = self::table( 'events' );
		$ids = $wpdb->get_col( $wpdb->prepare(
			"SELECT device_id FROM $subscriptions WHERE user_id=%d AND blog_id=%d UNION SELECT device_id FROM $events WHERE user_id=%d AND blog_id=%d LIMIT 50",
			$user->ID, get_current_blog_id(), $user->ID, get_current_blog_id()
		) );
		if ( $wpdb->last_error || ! is_array( $ids ) ) {
			error_log( 'PS Manager: Web Push personal data lookup failed.' );
			return new WP_Error( 'push_database', __( 'Die Push-Daten konnten nicht gelöscht werden.', 'ps-update-manager' ) );
		}
		foreach ( $ids as $id ) {
			$where = array( 'device_id' => (int) $id, 'user_id' => (int) $user->ID, 'blog_id' => get_current_blog_id() );
			if ( false === $wpdb->delete( $events, $where, array( '%d', '%d', '%d' ) )
				|| false === $wpdb->delete( $subscriptions, $where, array( '%d', '%d', '%d' ) )
				|| false === $wpdb->query( $wpdb->prepare(
					"DELETE FROM $devices WHERE id=%d AND NOT EXISTS (SELECT 1 FROM $subscriptions WHERE device_id=%d) AND NOT EXISTS (SELECT 1 FROM $events WHERE device_id=%d)",
					$id, $id, $id
				) ) ) {
				error_log( 'PS Manager: Web Push personal data removal failed.' );
				return new WP_Error( 'push_database', __( 'Die Push-Daten konnten nicht vollständig gelöscht werden.', 'ps-update-manager' ) );
			}
		}
		return array( 'items_removed' => ! empty( $ids ), 'items_retained' => false, 'messages' => array(), 'done' => count( $ids ) < 50 );
	}

	public static function privacy_policy() {
		if ( self::enabled() && function_exists( 'wp_add_privacy_policy_content' ) ) {
			$content = '<p>' . esc_html__( 'Bei aktivierten Browser-Benachrichtigungen speichern wir den Push-Endpunkt des Browsers und die gewählten Benachrichtigungskanäle. Für die Zustellung werden die Push-Dienste des Browserherstellers verwendet. Mitglieder können Kanäle auf der Einstellungsseite abwählen oder die Browserberechtigung widerrufen.', 'ps-update-manager' ) . '</p>';
			$content .= '<p>' . esc_html__( 'Anstehende Ereignisse verfallen nach fünf Minuten und werden regelmäßig gelöscht. Vorschauen können auf Sperrbildschirmen sichtbar sein, wenn sie in den Einstellungen aktiviert sind. Bitte ergänze Verantwortlichen, Zweck und Rechtsgrundlage für deine Website.', 'ps-update-manager' ) . '</p>';
			wp_add_privacy_policy_content( 'PSOURCE Manager', $content );
		}
	}

	public static function schedule_cleanup() {
		if ( self::enabled() && ! wp_next_scheduled( self::CLEANUP )
			&& ! wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CLEANUP ) ) {
			error_log( 'PS Manager: Web Push cleanup could not be scheduled.' );
		}
	}

	public static function cleanup() {
		global $wpdb;
		if ( false === $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::table( 'events' ) . ' WHERE expires<%d', time() ) ) ) {
			error_log( 'PS Manager: expired Web Push events could not be removed.' );
		}
	}

	public static function network_active() {
		if ( ! is_multisite() ) {
			return false;
		}
		$active = get_site_option( 'active_sitewide_plugins', array() );
		return is_array( $active ) && isset( $active[ PS_UPDATE_MANAGER_BASENAME ] );
	}

	public static function enabled() {
		if ( self::network_active() ) {
			$network = get_site_option( 'ps_manager_push_network', array() );
			if ( ! is_array( $network ) || empty( $network['enabled'] ) ) {
				return false;
			}
			return empty( $network['site_override'] ) || in_array( get_option( 'ps_manager_push_site', 'inherit' ), array( 'inherit', 'enabled' ), true );
		}
		return get_option( 'ps_manager_push_site', 'disabled' ) === 'enabled';
	}

	public static function previews_enabled() {
		if ( self::network_active() ) {
			$network = get_site_option( 'ps_manager_push_network', array() );
			if ( ! is_array( $network ) ) {
				return false;
			}
			if ( ! empty( $network['site_override'] ) ) {
				$site = get_option( 'ps_manager_push_preview', 'inherit' );
				if ( $site === 'enabled' || $site === 'disabled' ) {
					return $site === 'enabled';
				}
				if ( $site !== 'inherit' ) {
					return false;
				}
			}
			return ! empty( $network['preview'] );
		}
		return get_option( 'ps_manager_push_preview', 'disabled' ) === 'enabled';
	}

	private static function same_origin_url( $url ) {
		$target = is_string( $url ) ? wp_parse_url( $url ) : false;
		$home = wp_parse_url( home_url( '/' ) );
		if ( ! is_array( $target ) || ! is_array( $home ) || empty( $target['scheme'] ) || empty( $target['host'] )
			|| empty( $home['scheme'] ) || empty( $home['host'] ) || isset( $target['user'] ) || isset( $target['pass'] ) ) {
			return false;
		}
		$scheme = strtolower( $target['scheme'] );
		$home_scheme = strtolower( $home['scheme'] );
		$port = isset( $target['port'] ) ? $target['port'] : ( $scheme === 'https' ? 443 : 80 );
		$home_port = isset( $home['port'] ) ? $home['port'] : ( $home_scheme === 'https' ? 443 : 80 );
		return in_array( $scheme, array( 'https', 'http' ), true ) && $scheme === $home_scheme
			&& strtolower( $target['host'] ) === strtolower( $home['host'] ) && $port === $home_port;
	}

	private static function table( $suffix ) {
		global $wpdb;
		return $wpdb->base_prefix . 'ps_manager_push_' . $suffix;
	}

	private static function record_delivery_error( $code ) {
		$error = array( 'code' => $code, 'time' => time() );
		if ( ! update_option( 'ps_manager_push_last_error', $error, false ) && get_option( 'ps_manager_push_last_error' ) !== $error ) {
			error_log( 'PS Manager: Web Push delivery error status could not be saved.' );
		}
	}

	/**
	 * Create the network-wide storage before enabling the tool.
	 *
	 * @return true|WP_Error
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$devices = self::table( 'devices' );
		$subscriptions = self::table( 'subscriptions' );
		$events = self::table( 'events' );
		dbDelta( "CREATE TABLE $devices (
			id bigint unsigned NOT NULL AUTO_INCREMENT,
			endpoint_hash char(64) NOT NULL,
			endpoint text NOT NULL,
			user_id bigint unsigned NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY endpoint_hash (endpoint_hash),
			KEY user_id (user_id)
		) $charset;" );
		dbDelta( "CREATE TABLE $subscriptions (
			device_id bigint unsigned NOT NULL,
			blog_id bigint unsigned NOT NULL,
			user_id bigint unsigned NOT NULL,
			channel varchar(120) NOT NULL,
			PRIMARY KEY  (device_id,blog_id,user_id,channel),
			KEY recipient (blog_id,user_id,channel)
		) $charset;" );
		dbDelta( "CREATE TABLE $events (
			id bigint unsigned NOT NULL AUTO_INCREMENT,
			device_id bigint unsigned NOT NULL,
			blog_id bigint unsigned NOT NULL,
			user_id bigint unsigned NOT NULL,
			channel varchar(120) NOT NULL,
			context text NOT NULL,
			expires bigint unsigned NOT NULL,
			PRIMARY KEY  (id),
			KEY device (device_id,blog_id,user_id),
			KEY expires (expires)
		) $charset;" );
		$required_columns = array(
			$devices => array( 'id', 'endpoint_hash', 'endpoint', 'user_id' ),
			$subscriptions => array( 'device_id', 'blog_id', 'user_id', 'channel' ),
			$events => array( 'id', 'device_id', 'blog_id', 'user_id', 'channel', 'context', 'expires' ),
		);
		foreach ( $required_columns as $table => $columns ) {
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) !== $table ) {
				error_log( 'PS Manager: Web Push database tables could not be installed.' );
				return new WP_Error( 'push_database', __( 'Die Push-Datenbanktabellen konnten nicht erstellt werden.', 'ps-update-manager' ) );
			}
			$actual = $wpdb->get_col( "SHOW COLUMNS FROM `$table`" );
			if ( $wpdb->last_error || ! is_array( $actual ) || array_diff( $columns, $actual ) ) {
				error_log( 'PS Manager: Web Push database columns could not be installed.' );
				return new WP_Error( 'push_database', __( 'Die Push-Datenbanktabellen sind unvollständig.', 'ps-update-manager' ) );
			}
		}
		$index = $wpdb->get_row( "SHOW INDEX FROM `$devices` WHERE Key_name='endpoint_hash' AND Non_unique=0" );
		if ( $wpdb->last_error || ! $index ) {
			error_log( 'PS Manager: Web Push endpoint index could not be installed.' );
			return new WP_Error( 'push_database', __( 'Der Push-Datenbankindex ist nicht verfügbar.', 'ps-update-manager' ) );
		}
		if ( ! update_site_option( 'ps_manager_push_schema', self::SCHEMA ) && get_site_option( 'ps_manager_push_schema' ) !== self::SCHEMA ) {
			error_log( 'PS Manager: Web Push schema version could not be saved.' );
			return new WP_Error( 'push_database', __( 'Die Push-Datenbankversion konnte nicht gespeichert werden.', 'ps-update-manager' ) );
		}
		return true;
	}

	public static function keys() {
		return is_multisite() ? get_site_option( 'ps_manager_push_keys' ) : get_option( 'ps_manager_push_keys' );
	}

	public static function ensure_keys() {
		$keys = self::keys();
		if ( is_array( $keys ) && ! empty( $keys['public'] ) && ! empty( $keys['private'] ) ) {
			return true;
		}
		$keys = PS_Manager_Push_Transport::generate_keys();
		if ( is_wp_error( $keys ) ) {
			return $keys;
		}
		if ( is_multisite() ) {
			add_site_option( 'ps_manager_push_keys', $keys );
		} else {
			add_option( 'ps_manager_push_keys', $keys, '', 'no' );
		}
		$saved = self::keys();
		if ( ! is_array( $saved ) || empty( $saved['public'] ) || empty( $saved['private'] ) ) {
			return new WP_Error( 'push_keys', __( 'Die Push-Schlüssel konnten nicht gespeichert werden.', 'ps-update-manager' ) );
		}
		return true;
	}

	/**
	 * Register a channel for this site and request.
	 *
	 * The authorize callback receives user ID, event context and phase.
	 * The render callback receives user ID and event context.
	 *
	 * @param string $id Channel identifier.
	 * @param array  $args label, authorize, render and optional scope (site or network).
	 * @return true|WP_Error
	 */
	public static function register_channel( $id, $args ) {
		$blog_id = get_current_blog_id();
		if ( ! is_string( $id ) || ! preg_match( '/^[a-z0-9][a-z0-9_-]{0,119}$/D', $id )
			|| ! is_array( $args ) || empty( $args['label'] ) || ! is_string( $args['label'] )
			|| empty( $args['authorize'] ) || ! is_callable( $args['authorize'] )
			|| empty( $args['render'] ) || ! is_callable( $args['render'] )
			|| ( isset( $args['scope'] ) && ! in_array( $args['scope'], array( 'site', 'network' ), true ) )
			|| isset( self::$channels[ $blog_id ][ $id ] ) ) {
			return new WP_Error( 'push_channel_invalid', __( 'Der Push-Kanal ist ungültig oder bereits registriert.', 'ps-update-manager' ) );
		}
		self::$channels[ $blog_id ][ $id ] = $args;
		return true;
	}

	private static function authorized( $channel, $user_id, $context, $phase ) {
		if ( ! self::resolve_channel( $channel ) ) {
			return false;
		}
		$definition = self::$channels[ get_current_blog_id() ][ $channel ];
		if ( isset( $definition['scope'] ) && $definition['scope'] === 'network' && self::network_active() ) {
			$network = get_site_option( 'ps_manager_push_network', array() );
			if ( is_array( $network ) && isset( $network['network_channels'] ) && $network['network_channels'] === 'main_site'
				&& get_current_blog_id() !== (int) get_main_site_id( get_current_network_id() ) ) {
				return false;
			}
		}
		$result = call_user_func( $definition['authorize'], $user_id, $context, $phase );
		if ( is_wp_error( $result ) || ! is_bool( $result ) ) {
			error_log( 'PS Manager: a Web Push provider returned an invalid authorization result.' );
			return false;
		}
		return $result;
	}

	private static function resolve_channel( $channel ) {
		if ( ! is_string( $channel ) || ! preg_match( '/^[a-z0-9][a-z0-9_-]{0,119}$/D', $channel ) ) {
			return false;
		}
		$blog_id = get_current_blog_id();
		if ( ! isset( self::$channels[ $blog_id ][ $channel ] ) ) {
			do_action( 'psource_push_management_resolve_channel', $channel );
		}
		return isset( self::$channels[ $blog_id ][ $channel ] );
	}

	/**
	 * Find accounts subscribed to a channel on the current site.
	 *
	 * @param string $channel Registered channel.
	 * @return int[]|WP_Error
	 */
	public static function subscribers( $channel ) {
		global $wpdb;
		if ( ! self::enabled() ) {
			return new WP_Error( 'push_disabled', __( 'Web-Push ist nicht aktiviert.', 'ps-update-manager' ) );
		}
		if ( ! self::resolve_channel( $channel ) ) {
			return new WP_Error( 'push_channel_invalid', __( 'Der Push-Kanal ist nicht verfügbar.', 'ps-update-manager' ) );
		}
		$devices = self::table( 'devices' );
		$subscriptions = self::table( 'subscriptions' );
		$ids = $wpdb->get_col( $wpdb->prepare(
			"SELECT DISTINCT s.user_id FROM $subscriptions s INNER JOIN $devices d ON d.id=s.device_id AND d.user_id=s.user_id WHERE s.blog_id=%d AND s.channel=%s",
			get_current_blog_id(), $channel
		) );
		if ( $wpdb->last_error || ! is_array( $ids ) ) {
			error_log( 'PS Manager: Web Push recipient lookup failed.' );
			return new WP_Error( 'push_database', __( 'Die Push-Empfänger konnten nicht abgerufen werden.', 'ps-update-manager' ) );
		}
		return array_map( 'intval', $ids );
	}

	/**
	 * Find sites with subscribers to a network-wide channel.
	 *
	 * @param string $channel Channel identifier.
	 * @return int[]|WP_Error
	 */
	public static function subscription_sites( $channel ) {
		global $wpdb;
		if ( ! self::network_active() || ! is_string( $channel ) || ! preg_match( '/^[a-z0-9][a-z0-9_-]{0,119}$/D', $channel ) ) {
			return new WP_Error( 'push_invalid_channel', __( 'Der netzwerkweite Push-Kanal ist ungültig.', 'ps-update-manager' ) );
		}
		$settings = get_site_option( 'ps_manager_push_network', array() );
		if ( ! is_array( $settings ) || empty( $settings['enabled'] ) ) {
			return new WP_Error( 'push_disabled', __( 'Web-Push ist nicht aktiviert.', 'ps-update-manager' ) );
		}
		$devices = self::table( 'devices' );
		$subscriptions = self::table( 'subscriptions' );
		$ids = $wpdb->get_col( $wpdb->prepare(
			"SELECT DISTINCT s.blog_id FROM $subscriptions s INNER JOIN $devices d ON d.id=s.device_id AND d.user_id=s.user_id WHERE s.channel=%s",
			$channel
		) );
		if ( $wpdb->last_error || ! is_array( $ids ) ) {
			error_log( 'PS Manager: Web Push subscription site lookup failed.' );
			return new WP_Error( 'push_database', __( 'Die Push-Websites konnten nicht abgerufen werden.', 'ps-update-manager' ) );
		}
		$ids = array_map( 'intval', $ids );
		if ( isset( $settings['network_channels'] ) && $settings['network_channels'] === 'main_site'
			&& self::resolve_channel( $channel ) ) {
			$definition = self::$channels[ get_current_blog_id() ][ $channel ];
			if ( isset( $definition['scope'] ) && $definition['scope'] === 'network' ) {
				$main_site = (int) get_main_site_id( get_current_network_id() );
				$ids = array_values( array_filter( $ids, function ( $id ) use ( $main_site ) { return $id === $main_site; } ) );
			}
		}
		return $ids;
	}

	/**
	 * Queue a notification for an account's subscribed devices.
	 *
	 * @param string $channel Registered channel.
	 * @param int    $user_id Recipient.
	 * @param array  $context Non-secret identifiers needed to recheck and render the event.
	 * @return int|WP_Error Number queued or an error.
	 */
	public static function send( $channel, $user_id, $context ) {
		global $wpdb;
		if ( ! self::enabled() ) {
			return new WP_Error( 'push_disabled', __( 'Web-Push ist nicht aktiviert.', 'ps-update-manager' ) );
		}
		if ( ! self::resolve_channel( $channel ) || ! is_int( $user_id ) || $user_id < 1
			|| ! get_userdata( $user_id ) || ! is_array( $context ) ) {
			return new WP_Error( 'push_invalid_event', __( 'Das Push-Ereignis ist ungültig.', 'ps-update-manager' ) );
		}
		$json = wp_json_encode( $context );
		if ( ! is_string( $json ) || strlen( $json ) > 2048 ) {
			return new WP_Error( 'push_invalid_event', __( 'Die Push-Ereignisdaten sind ungültig oder zu groß.', 'ps-update-manager' ) );
		}
		if ( ! self::authorized( $channel, $user_id, $context, 'send' ) ) {
			return new WP_Error( 'push_forbidden', __( 'Der Empfänger ist für diese Benachrichtigung nicht berechtigt.', 'ps-update-manager' ) );
		}
		$devices = self::table( 'devices' );
		$subscriptions = self::table( 'subscriptions' );
		$ids = $wpdb->get_col( $wpdb->prepare(
			"SELECT d.id FROM $devices d INNER JOIN $subscriptions s ON s.device_id=d.id AND s.user_id=d.user_id WHERE s.blog_id=%d AND s.user_id=%d AND s.channel=%s",
			get_current_blog_id(), $user_id, $channel
		) );
		if ( $wpdb->last_error ) {
			error_log( 'PS Manager: Web Push subscription lookup failed.' );
			return new WP_Error( 'push_database', __( 'Die Push-Abonnements konnten nicht abgerufen werden.', 'ps-update-manager' ) );
		}
		$count = 0;
		foreach ( $ids as $device_id ) {
			$result = $wpdb->insert( self::table( 'events' ), array(
				'device_id' => (int) $device_id, 'blog_id' => get_current_blog_id(), 'user_id' => $user_id,
				'channel' => $channel, 'context' => $json, 'expires' => time() + 300,
			), array( '%d', '%d', '%d', '%s', '%s', '%d' ) );
			if ( ! $result ) {
				error_log( 'PS Manager: Web Push event could not be saved.' );
				return new WP_Error( 'push_database', __( 'Das Push-Ereignis konnte nicht gespeichert werden.', 'ps-update-manager' ) );
			}
			$id = (int) $wpdb->insert_id;
			$scheduled = false;
			for ( $attempt = 0; $attempt <= 3; $attempt++ ) {
				if ( wp_next_scheduled( self::DEVICE_JOB, array( (int) $device_id, $attempt ) ) ) {
					$scheduled = true;
					break;
				}
			}
			if ( ! $scheduled && ! wp_schedule_single_event( time(), self::DEVICE_JOB, array( (int) $device_id, 0 ) ) ) {
				if ( false === $wpdb->delete( self::table( 'events' ), array( 'id' => $id ), array( '%d' ) ) ) {
					error_log( 'PS Manager: unscheduled Web Push event could not be removed.' );
				}
				error_log( 'PS Manager: Web Push event could not be scheduled.' );
				return new WP_Error( 'push_schedule', __( 'Der Push-Versand konnte nicht eingeplant werden.', 'ps-update-manager' ) );
			}
			$count++;
		}
		if ( $count && function_exists( 'spawn_cron' ) && ! spawn_cron( time() ) ) {
			error_log( 'PS Manager: Web Push cron was not started; delivery depends on the next cron run.' );
		}
		return $count;
	}

	public static function deliver_device( $device_id, $attempt = 0 ) {
		global $wpdb;
		$events = self::table( 'events' );
		$devices = self::table( 'devices' );
		$subscriptions = self::table( 'subscriptions' );
		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT e.*, d.endpoint FROM $events e INNER JOIN $devices d ON d.id=e.device_id AND d.user_id=e.user_id INNER JOIN $subscriptions s ON s.device_id=e.device_id AND s.blog_id=e.blog_id AND s.user_id=e.user_id AND s.channel=e.channel WHERE e.device_id=%d AND e.blog_id=%d ORDER BY e.id ASC LIMIT 100",
			$device_id, get_current_blog_id()
		) );
		if ( $wpdb->last_error || ! is_array( $rows ) ) {
			error_log( 'PS Manager: Web Push delivery lookup failed.' );
			return;
		}
		$valid = array();
		foreach ( $rows as $row ) {
			$context = json_decode( $row->context, true );
			if ( ! self::enabled() || (int) $row->expires < time() || ! is_array( $context )
				|| ! get_userdata( (int) $row->user_id ) || ! self::authorized( $row->channel, (int) $row->user_id, $context, 'send' ) ) {
				if ( false === $wpdb->delete( $events, array( 'id' => (int) $row->id ), array( '%d' ) ) ) {
					error_log( 'PS Manager: invalid Web Push event could not be removed.' );
				}
				continue;
			}
			$valid[] = $row;
		}
		if ( ! $valid ) {
			if ( count( $rows ) === 100 && ! wp_next_scheduled( self::DEVICE_JOB, array( (int) $device_id, 0 ) )
				&& ! wp_schedule_single_event( time() + 10, self::DEVICE_JOB, array( (int) $device_id, 0 ) ) ) {
				error_log( 'PS Manager: remaining Web Push events could not be scheduled.' );
			}
			return;
		}
		$result = PS_Manager_Push_Transport::send( $valid[0]->endpoint, self::keys(), home_url( '/' ) );
		if ( ! is_wp_error( $result ) ) {
			if ( ! empty( $result['expired'] ) ) {
				self::remove_device( (int) $device_id );
			}
			return;
		}
		error_log( 'PS Manager: Web Push delivery failed: ' . $result->get_error_code() );
		self::record_delivery_error( $result->get_error_code() );
		$delay = 15 * ( 2 ** (int) $attempt );
		$latest_expiry = max( array_map( function ( $row ) { return (int) $row->expires; }, $valid ) );
		if ( $result->get_error_code() === 'push_http_retry' && $attempt < 3 && time() + $delay < $latest_expiry ) {
			$args = array( (int) $device_id, (int) $attempt + 1 );
			if ( wp_next_scheduled( self::DEVICE_JOB, $args ) || wp_schedule_single_event( time() + $delay, self::DEVICE_JOB, $args ) ) {
				return;
			}
			error_log( 'PS Manager: Web Push retry could not be scheduled.' );
		}
		foreach ( $valid as $row ) {
			if ( false === $wpdb->delete( $events, array( 'id' => (int) $row->id ), array( '%d' ) ) ) {
				error_log( 'PS Manager: failed Web Push event could not be removed.' );
			}
		}
	}

	public static function deliver( $id, $attempt = 0 ) {
		global $wpdb;
		$events = self::table( 'events' );
		$devices = self::table( 'devices' );
		$subscriptions = self::table( 'subscriptions' );
		$row = $wpdb->get_row( $wpdb->prepare(
			"SELECT e.*, d.endpoint FROM $events e INNER JOIN $devices d ON d.id=e.device_id AND d.user_id=e.user_id INNER JOIN $subscriptions s ON s.device_id=e.device_id AND s.blog_id=e.blog_id AND s.user_id=e.user_id AND s.channel=e.channel WHERE e.id=%d AND e.blog_id=%d",
			$id, get_current_blog_id()
		) );
		if ( $wpdb->last_error ) {
			error_log( 'PS Manager: Web Push delivery lookup failed.' );
			return;
		}
		if ( ! $row ) {
			return;
		}
		$context = json_decode( $row->context, true );
		if ( ! self::enabled() || (int) $row->expires < time() || ! is_array( $context )
			|| ! get_userdata( (int) $row->user_id ) || ! self::authorized( $row->channel, (int) $row->user_id, $context, 'send' ) ) {
			if ( false === $wpdb->delete( $events, array( 'id' => (int) $id ), array( '%d' ) ) ) {
				error_log( 'PS Manager: invalid Web Push event could not be removed.' );
			}
			return;
		}
		$result = PS_Manager_Push_Transport::send( $row->endpoint, self::keys(), home_url( '/' ) );
		if ( is_wp_error( $result ) ) {
			error_log( 'PS Manager: Web Push delivery failed: ' . $result->get_error_code() );
			self::record_delivery_error( $result->get_error_code() );
			$delay = 15 * ( 2 ** (int) $attempt );
			if ( $result->get_error_code() === 'push_http_retry' && $attempt < 3 && time() + $delay < (int) $row->expires ) {
				$args = array( (int) $id, (int) $attempt + 1 );
				if ( wp_next_scheduled( self::JOB, $args ) || wp_schedule_single_event( time() + $delay, self::JOB, $args ) ) {
					return;
				}
				error_log( 'PS Manager: Web Push retry could not be scheduled.' );
			}
			if ( false === $wpdb->delete( $events, array( 'id' => (int) $id ), array( '%d' ) ) ) {
				error_log( 'PS Manager: failed Web Push event could not be removed.' );
			}
		} elseif ( ! empty( $result['expired'] ) ) {
			self::remove_device( (int) $row->device_id );
		}
	}

	private static function remove_device( $device_id ) {
		global $wpdb;
		$success = true;
		foreach ( array( 'events', 'subscriptions' ) as $table ) {
			if ( false === $wpdb->delete( self::table( $table ), array( 'device_id' => $device_id ), array( '%d' ) ) ) {
				error_log( 'PS Manager: Web Push device data could not be deleted.' );
				$success = false;
			}
		}
		if ( false === $wpdb->delete( self::table( 'devices' ), array( 'id' => $device_id ), array( '%d' ) ) ) {
			error_log( 'PS Manager: Web Push device could not be deleted.' );
			$success = false;
		}
		return $success;
	}

	public static function delete_user( $user_id ) {
		global $wpdb;
		if ( get_site_option( 'ps_manager_push_schema' ) !== self::SCHEMA ) {
			return;
		}
		$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . self::table( 'devices' ) . ' WHERE user_id=%d', $user_id ) );
		if ( $wpdb->last_error ) {
			error_log( 'PS Manager: Web Push user deletion lookup failed.' );
			return;
		}
		foreach ( $ids as $id ) {
			self::remove_device( (int) $id );
		}
	}

	private static function endpoint() {
		$endpoint = isset( $_POST['endpoint'] ) && is_string( $_POST['endpoint'] ) ? wp_unslash( $_POST['endpoint'] ) : '';
		if ( ! PS_Manager_Push_Transport::valid_endpoint( $endpoint ) ) {
			wp_send_json_error( array( 'message' => __( 'Ungültiges Browser-Abonnement.', 'ps-update-manager' ) ), 400 );
		}
		return $endpoint;
	}

	private static function require_request() {
		if ( ! is_user_logged_in() || ! is_ssl() ) {
			wp_send_json_error( array( 'message' => __( 'Web-Push ist nicht verfügbar.', 'ps-update-manager' ) ), 403 );
		}
		check_ajax_referer( 'ps_manager_push', 'nonce' );
	}

	public static function test_signal() {
		global $wpdb;
		self::require_request();
		if ( ! current_user_can( 'manage_options' ) || ! self::enabled() ) {
			wp_send_json_error( array( 'message' => __( 'Keine Berechtigung für den Push-Test.', 'ps-update-manager' ) ), 403 );
		}
		$endpoint = self::endpoint();
		$devices = self::table( 'devices' );
		$subscriptions = self::table( 'subscriptions' );
		$id = $wpdb->get_var( $wpdb->prepare(
			"SELECT d.id FROM $devices d INNER JOIN $subscriptions s ON s.device_id=d.id AND s.user_id=d.user_id WHERE d.endpoint_hash=%s AND s.blog_id=%d AND s.user_id=%d LIMIT 1",
			hash( 'sha256', $endpoint ), get_current_blog_id(), get_current_user_id()
		) );
		if ( $wpdb->last_error ) {
			error_log( 'PS Manager: Web Push test subscription lookup failed.' );
			wp_send_json_error( array( 'message' => __( 'Das Browser-Abonnement konnte nicht geprüft werden.', 'ps-update-manager' ) ), 500 );
		}
		if ( ! $id ) {
			wp_send_json_error( array( 'message' => __( 'Abonniere zuerst einen Kanal in diesem Browser.', 'ps-update-manager' ) ), 400 );
		}
		$result = PS_Manager_Push_Transport::send( $endpoint, self::keys(), home_url( '/' ) );
		if ( is_wp_error( $result ) ) {
			self::record_delivery_error( $result->get_error_code() );
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 502 );
		}
		if ( ! empty( $result['expired'] ) ) {
			self::remove_device( (int) $id );
			wp_send_json_error( array( 'message' => __( 'Das Browser-Abonnement ist abgelaufen. Bitte abonniere erneut.', 'ps-update-manager' ) ), 410 );
		}
		wp_send_json_success();
	}

	public static function subscription_status() {
		global $wpdb;
		self::require_request();
		$endpoint = self::endpoint();
		$devices = self::table( 'devices' );
		$subscriptions = self::table( 'subscriptions' );
		$channels = $wpdb->get_col( $wpdb->prepare(
			"SELECT s.channel FROM $subscriptions s INNER JOIN $devices d ON d.id=s.device_id AND d.user_id=s.user_id WHERE d.endpoint_hash=%s AND s.blog_id=%d AND s.user_id=%d",
			hash( 'sha256', $endpoint ), get_current_blog_id(), get_current_user_id()
		) );
		if ( $wpdb->last_error ) {
			wp_send_json_error( array( 'message' => __( 'Die Abonnements konnten nicht geladen werden.', 'ps-update-manager' ) ), 500 );
		}
		wp_send_json_success( array( 'channels' => $channels ) );
	}

	public static function save_subscription() {
		global $wpdb;
		self::require_request();
		$endpoint = self::endpoint();
		$channels = isset( $_POST['channels'] ) && is_array( $_POST['channels'] ) ? wp_unslash( $_POST['channels'] ) : array();
		if ( count( array_filter( $channels, 'is_string' ) ) !== count( $channels ) ) {
			wp_send_json_error( array( 'message' => __( 'Ungültige Push-Kanäle.', 'ps-update-manager' ) ), 400 );
		}
		$channels = array_unique( $channels );
		if ( $channels && ! self::enabled() ) {
			wp_send_json_error( array( 'message' => __( 'Web-Push ist nicht aktiviert.', 'ps-update-manager' ) ), 403 );
		}
		$user_id = get_current_user_id();
		foreach ( $channels as $channel ) {
			if ( ! is_string( $channel ) || ! self::authorized( $channel, $user_id, array(), 'subscribe' ) ) {
				wp_send_json_error( array( 'message' => __( 'Ein ausgewählter Push-Kanal ist nicht verfügbar.', 'ps-update-manager' ) ), 403 );
			}
		}
		$devices = self::table( 'devices' );
		$hash = hash( 'sha256', $endpoint );
		$result = $wpdb->query( $wpdb->prepare(
			"INSERT INTO $devices (endpoint_hash,endpoint,user_id) VALUES (%s,%s,%d) ON DUPLICATE KEY UPDATE endpoint=VALUES(endpoint), user_id=VALUES(user_id)",
			$hash, $endpoint, $user_id
		) );
		$device_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $devices WHERE endpoint_hash=%s AND user_id=%d", $hash, $user_id ) );
		if ( false === $result || ! $device_id ) {
			error_log( 'PS Manager: Web Push device could not be saved.' );
			wp_send_json_error( array( 'message' => __( 'Das Browser-Abonnement konnte nicht gespeichert werden.', 'ps-update-manager' ) ), 500 );
		}
		$subscriptions = self::table( 'subscriptions' );
		$events = self::table( 'events' );
		if ( false === $wpdb->query( $wpdb->prepare( "DELETE FROM $events WHERE device_id=%d AND user_id<>%d", $device_id, $user_id ) ) ) {
			error_log( 'PS Manager: Web Push events could not be removed.' );
			wp_send_json_error( array( 'message' => __( 'Die bisherigen Benachrichtigungen konnten nicht entfernt werden.', 'ps-update-manager' ) ), 500 );
		}
		if ( false === $wpdb->query( $wpdb->prepare( "DELETE FROM $subscriptions WHERE device_id=%d AND user_id<>%d", $device_id, $user_id ) ) ) {
			error_log( 'PS Manager: Web Push subscriptions could not be replaced.' );
			wp_send_json_error( array( 'message' => __( 'Die Abonnements konnten nicht gespeichert werden.', 'ps-update-manager' ) ), 500 );
		}
		$existing = $wpdb->get_col( $wpdb->prepare( "SELECT channel FROM $subscriptions WHERE device_id=%d AND blog_id=%d AND user_id=%d", $device_id, get_current_blog_id(), $user_id ) );
		if ( $wpdb->last_error || ! is_array( $existing ) ) {
			error_log( 'PS Manager: Web Push subscriptions could not be loaded.' );
			wp_send_json_error( array( 'message' => __( 'Die Abonnements konnten nicht geladen werden.', 'ps-update-manager' ) ), 500 );
		}
		foreach ( array_diff( $channels, $existing ) as $channel ) {
			$result = $wpdb->query( $wpdb->prepare(
				"INSERT IGNORE INTO $subscriptions (device_id,blog_id,user_id,channel) VALUES (%d,%d,%d,%s)",
				$device_id, get_current_blog_id(), $user_id, $channel
			) );
			if ( false === $result ) {
				error_log( 'PS Manager: Web Push subscription could not be saved.' );
				wp_send_json_error( array( 'message' => __( 'Die Abonnements konnten nicht vollständig gespeichert werden.', 'ps-update-manager' ) ), 500 );
			}
		}
		foreach ( array_diff( $existing, $channels ) as $channel ) {
			if ( false === $wpdb->delete( $events, array( 'device_id' => $device_id, 'blog_id' => get_current_blog_id(), 'user_id' => $user_id, 'channel' => $channel ), array( '%d', '%d', '%d', '%s' ) )
				|| false === $wpdb->delete( $subscriptions, array( 'device_id' => $device_id, 'blog_id' => get_current_blog_id(), 'user_id' => $user_id, 'channel' => $channel ), array( '%d', '%d', '%d', '%s' ) ) ) {
				error_log( 'PS Manager: Web Push subscription could not be removed.' );
				wp_send_json_error( array( 'message' => __( 'Die Abonnements konnten nicht vollständig gespeichert werden.', 'ps-update-manager' ) ), 500 );
			}
		}
		$count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $subscriptions WHERE device_id=%d AND user_id=%d", $device_id, $user_id ) );
		if ( $wpdb->last_error ) {
			error_log( 'PS Manager: Web Push device status lookup failed.' );
			wp_send_json_error( array( 'message' => __( 'Der Abonnementstatus konnte nicht geprüft werden.', 'ps-update-manager' ) ), 500 );
		}
		$active = (int) $count > 0;
		if ( ! $active && ! self::remove_device( $device_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Das Browser-Abonnement konnte nicht entfernt werden.', 'ps-update-manager' ) ), 500 );
		}
		wp_send_json_success( array( 'device_active' => $active ) );
	}

	public static function pending() {
		global $wpdb;
		if ( ! is_user_logged_in() || ! self::enabled() || ! is_ssl() ) {
			wp_send_json_error( array( 'message' => __( 'Web-Push ist nicht verfügbar.', 'ps-update-manager' ) ), 403 );
		}
		$endpoint = self::endpoint();
		$events = self::table( 'events' );
		$devices = self::table( 'devices' );
		$subscriptions = self::table( 'subscriptions' );
		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT e.* FROM $events e INNER JOIN $devices d ON d.id=e.device_id AND d.user_id=e.user_id INNER JOIN $subscriptions s ON s.device_id=e.device_id AND s.blog_id=e.blog_id AND s.user_id=e.user_id AND s.channel=e.channel WHERE d.endpoint_hash=%s AND e.blog_id=%d AND e.user_id=%d ORDER BY e.id ASC LIMIT 20",
			hash( 'sha256', $endpoint ), get_current_blog_id(), get_current_user_id()
		) );
		if ( $wpdb->last_error ) {
			error_log( 'PS Manager: Web Push notification lookup failed.' );
			wp_send_json_error( array( 'message' => __( 'Benachrichtigungen konnten nicht abgerufen werden.', 'ps-update-manager' ) ), 500 );
		}
		$notifications = array();
		foreach ( $rows as $row ) {
			$removed = $wpdb->delete( $events, array( 'id' => (int) $row->id, 'user_id' => get_current_user_id() ), array( '%d', '%d' ) );
			if ( false === $removed ) {
				error_log( 'PS Manager: Web Push event could not be removed.' );
				wp_send_json_error( array( 'message' => __( 'Die Benachrichtigung konnte nicht verarbeitet werden.', 'ps-update-manager' ) ), 500 );
			}
			if ( $removed === 0 ) {
				continue;
			}
			$context = json_decode( $row->context, true );
			if ( (int) $row->expires >= time() && is_array( $context ) && self::authorized( $row->channel, get_current_user_id(), $context, 'display' ) ) {
				$item = call_user_func( self::$channels[ get_current_blog_id() ][ $row->channel ]['render'], get_current_user_id(), $context );
				if ( is_array( $item ) && isset( $item['title'], $item['body'], $item['url'] )
					&& is_string( $item['title'] ) && is_string( $item['body'] ) && self::same_origin_url( $item['url'] ) ) {
					$notifications[] = array(
						'title' => self::previews_enabled() ? wp_strip_all_tags( $item['title'] ) : __( 'Neue Benachrichtigung', 'ps-update-manager' ),
						'body' => self::previews_enabled() ? wp_strip_all_tags( $item['body'] ) : __( 'Öffne die Website, um sie anzusehen.', 'ps-update-manager' ),
						'url' => $item['url'],
					);
				} elseif ( $item !== false ) {
					error_log( 'PS Manager: a Web Push provider returned an invalid notification.' );
				}
			}
		}
		if ( count( $rows ) === 20 ) {
			$device_id = (int) $rows[0]->device_id;
			$scheduled = false;
			for ( $attempt = 0; $attempt <= 3; $attempt++ ) {
				if ( wp_next_scheduled( self::DEVICE_JOB, array( $device_id, $attempt ) ) ) {
					$scheduled = true;
					break;
				}
			}
			if ( ! $scheduled && ! wp_schedule_single_event( time() + 10, self::DEVICE_JOB, array( $device_id, 0 ) ) ) {
				error_log( 'PS Manager: remaining Web Push events could not be scheduled.' );
			}
		}
		wp_send_json_success( array( 'notifications' => $notifications ) );
	}

	public static function shortcode() {
		if ( ! is_user_logged_in() ) {
			return '';
		}
		if ( ! is_ssl() ) {
			return '<p>' . esc_html__( 'Web-Push benötigt eine sichere HTTPS-Verbindung.', 'ps-update-manager' ) . '</p>';
		}
		$keys = self::keys();
		if ( ! is_array( $keys ) || empty( $keys['public'] ) ) {
			return '<p>' . esc_html__( 'Web-Push ist nicht korrekt eingerichtet.', 'ps-update-manager' ) . '</p>';
		}
		$channels = array();
		do_action( 'psource_push_management_discover_channels', get_current_user_id() );
		foreach ( isset( self::$channels[ get_current_blog_id() ] ) ? self::$channels[ get_current_blog_id() ] : array() as $id => $channel ) {
			if ( self::enabled() && self::authorized( $id, get_current_user_id(), array(), 'subscribe' ) ) {
				$channels[ $id ] = $channel['label'];
			}
		}
		wp_enqueue_script( 'ps-manager-push', PS_UPDATE_MANAGER_URL . 'assets/js/push.js', array(), PS_UPDATE_MANAGER_VERSION, true );
		$config = array(
			'ajax' => admin_url( 'admin-ajax.php' ), 'worker' => PS_UPDATE_MANAGER_URL . 'assets/js/push-worker.js',
			'home' => home_url( '/' ), 'key' => $keys['public'], 'nonce' => wp_create_nonce( 'ps_manager_push' ),
			'channels' => $channels,
			'canTest' => self::enabled() && current_user_can( 'manage_options' ),
			'labels' => array(
				'save' => __( 'Benachrichtigungen speichern', 'ps-update-manager' ),
				'saved' => __( 'Benachrichtigungen gespeichert.', 'ps-update-manager' ),
				'error' => __( 'Die Push-Einstellungen konnten nicht gespeichert werden.', 'ps-update-manager' ),
				'unsupported' => __( 'Dieser Browser unterstützt Web-Push nicht.', 'ps-update-manager' ),
				'permissionDenied' => __( 'Die Browser-Berechtigung für Benachrichtigungen wurde nicht erteilt.', 'ps-update-manager' ),
				'unsubscribeError' => __( 'Das Browser-Abonnement konnte nicht aufgehoben werden.', 'ps-update-manager' ),
				'fallbackTitle' => __( 'Neue Benachrichtigung', 'ps-update-manager' ),
				'fallbackBody' => __( 'Öffne die Website, um sie anzusehen.', 'ps-update-manager' ),
				'multiple' => __( 'Du hast mehrere neue Benachrichtigungen. Öffne die Website, um sie anzusehen.', 'ps-update-manager' ),
				'test' => __( 'Testsignal senden', 'ps-update-manager' ),
				'testSent' => __( 'Das Testsignal wurde vom Push-Dienst angenommen. Die Anzeige im Browser ist nicht garantiert.', 'ps-update-manager' ),
				'testSubscribe' => __( 'Abonniere zuerst einen Kanal in diesem Browser.', 'ps-update-manager' ),
			),
		);
		return '<div class="ps-manager-push-settings" data-config="' . esc_attr( wp_json_encode( $config ) ) . '"></div>';
	}
}

function psource_push_management_register_channel( $id, $args ) {
	return PS_Manager_Push::register_channel( $id, $args );
}

function psource_push_management_send( $channel, $user_id, $context ) {
	return PS_Manager_Push::send( $channel, $user_id, $context );
}

function psource_push_management_subscribers( $channel ) {
	return PS_Manager_Push::subscribers( $channel );
}

function psource_push_management_subscription_sites( $channel ) {
	return PS_Manager_Push::subscription_sites( $channel );
}

