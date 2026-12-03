<?php
/**
 * Administration for the optional Web Push framework.
 */
defined( 'ABSPATH' ) || exit;

class PS_Manager_Push_Tool extends PS_Manager_Tool {
	public $id = 'push';
	public $icon = 'bell';

	public function init() {
		$this->name = __( 'Web-Push', 'ps-update-manager' );
		$this->description = __( 'Zentrale Browser-Benachrichtigungen für unterstützte Plugins.', 'ps-update-manager' );
	}

	public function is_available() {
		if ( is_multisite() && is_network_admin() ) {
			return current_user_can( 'manage_network_options' );
		}
		return current_user_can( 'manage_options' );
	}

	private function save_option( $name, $value, $network = false ) {
		if ( $network ) {
			$saved = update_site_option( $name, $value );
			$current = get_site_option( $name );
		} else {
			$saved = update_option( $name, $value );
			$current = get_option( $name );
		}
		if ( ! $saved && $current !== $value ) {
			error_log( 'PS Manager: Web Push settings could not be saved.' );
			wp_die( esc_html__( 'Die Push-Einstellungen konnten nicht gespeichert werden.', 'ps-update-manager' ) );
		}
	}

	public function render() {
		$network = PS_Manager_Push::network_active();
		$network_admin = $network && is_network_admin();
		$network_options = $network ? get_site_option( 'ps_manager_push_network', array() ) : array();
		$site_setting = get_option( 'ps_manager_push_site', $network ? 'inherit' : 'disabled' );
		$preview = get_option( 'ps_manager_push_preview', $network ? 'inherit' : 'disabled' );
		$delete_on_uninstall = $network_admin ? get_site_option( 'ps_manager_push_delete_on_uninstall', false ) : get_option( 'ps_manager_push_delete_on_uninstall', false );
		?>
		<div class="ps-manager-tool-settings">
			<p><?php esc_html_e( 'Verwalte Browser-Benachrichtigungen für Plugins, die das Push-Framework unterstützen. Für die Zustellung werden die Push-Dienste der Browser verwendet.', 'ps-update-manager' ); ?></p>
			<p><?php esc_html_e( 'Web-Push benötigt HTTPS, OpenSSL und einen funktionierenden Cron-Dienst.', 'ps-update-manager' ); ?></p>
			<p><?php esc_html_e( 'Mit dem Shortcode [psource_push_management_settings] können angemeldete Mitglieder ihre Kanäle auf einer Seite verwalten.', 'ps-update-manager' ); ?></p>
			<p><?php esc_html_e( 'Administratoren können nach dem Abonnieren eines Kanals auf der Shortcode-Seite ein Testsignal an ihren aktuellen Browser senden.', 'ps-update-manager' ); ?></p>
			<p>
				<?php
				printf(
					/* translators: 1: HTTPS status, 2: OpenSSL status, 3: cron status. */
					esc_html__( 'Status: HTTPS %1$s, OpenSSL %2$s, WP-Cron %3$s.', 'ps-update-manager' ),
					is_ssl() ? esc_html__( 'verfügbar', 'ps-update-manager' ) : esc_html__( 'nicht verfügbar', 'ps-update-manager' ),
					extension_loaded( 'openssl' ) ? esc_html__( 'verfügbar', 'ps-update-manager' ) : esc_html__( 'nicht verfügbar', 'ps-update-manager' ),
					defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ? esc_html__( 'deaktiviert; externen Cron prüfen', 'ps-update-manager' ) : esc_html__( 'aktiviert; Ausführung prüfen', 'ps-update-manager' )
				);
				?>
			</p>
			<?php $last_error = get_option( 'ps_manager_push_last_error' ); ?>
			<?php if ( is_array( $last_error ) && ! empty( $last_error['code'] ) && ! empty( $last_error['time'] ) ) : ?>
				<p><?php echo esc_html( sprintf( __( 'Letzter Zustellfehler: %1$s (%2$s).', 'ps-update-manager' ), $last_error['code'], date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $last_error['time'] ) ) ); ?></p>
			<?php endif; ?>
			<?php if ( $network && ! $network_admin && ( empty( $network_options['enabled'] ) || empty( $network_options['site_override'] ) ) ) : ?>
				<p><?php esc_html_e( 'Die Netzwerkverwaltung steuert diese Einstellung zentral.', 'ps-update-manager' ); ?></p>
			<?php else : ?>
				<form method="post" class="ps-manager-tool-form">
					<?php wp_nonce_field( 'ps_manager_tool_save', 'ps_manager_tool_nonce' ); ?>
					<?php wp_referer_field(); ?>
					<input type="hidden" name="tool_id" value="push">
					<?php if ( $network_admin ) : ?>
						<p><label><input type="checkbox" name="push_enabled" value="1" <?php checked( ! empty( $network_options['enabled'] ) ); ?>> <?php esc_html_e( 'Web-Push im Netzwerk aktivieren', 'ps-update-manager' ); ?></label></p>
						<p><label><input type="checkbox" name="push_site_override" value="1" <?php checked( ! empty( $network_options['site_override'] ) ); ?>> <?php esc_html_e( 'Unterseiten dürfen diese Einstellungen überschreiben', 'ps-update-manager' ); ?></label></p>
						<p><label><input type="checkbox" name="push_preview" value="enabled" <?php checked( ! empty( $network_options['preview'] ) ); ?>> <?php esc_html_e( 'Vorschauen in Benachrichtigungen erlauben', 'ps-update-manager' ); ?></label></p>
						<p><label for="ps-push-network-channels"><?php esc_html_e( 'Netzwerkweite Kanäle abonnieren', 'ps-update-manager' ); ?></label>
							<select id="ps-push-network-channels" name="push_network_channels">
								<option value="site" <?php selected( isset( $network_options['network_channels'] ) ? $network_options['network_channels'] : 'site', 'site' ); ?>><?php esc_html_e( 'Auf jeder Website', 'ps-update-manager' ); ?></option>
								<option value="main_site" <?php selected( isset( $network_options['network_channels'] ) ? $network_options['network_channels'] : 'site', 'main_site' ); ?>><?php esc_html_e( 'Nur auf der Netzwerk-Hauptseite', 'ps-update-manager' ); ?></option>
							</select>
						</p>
						<p class="description"><?php esc_html_e( 'Website-Kanäle bleiben auf ihrer jeweiligen Website. Die Browserfreigabe gilt weiterhin pro Domain.', 'ps-update-manager' ); ?></p>
					<?php elseif ( $network ) : ?>
						<p><label for="ps-push-site"><?php esc_html_e( 'Web-Push für diese Website', 'ps-update-manager' ); ?></label>
							<select id="ps-push-site" name="push_site">
								<option value="inherit" <?php selected( $site_setting, 'inherit' ); ?>><?php esc_html_e( 'Netzwerkeinstellung verwenden', 'ps-update-manager' ); ?></option>
								<option value="disabled" <?php selected( $site_setting, 'disabled' ); ?>><?php esc_html_e( 'Deaktiviert', 'ps-update-manager' ); ?></option>
							</select>
						</p>
						<p><label for="ps-push-preview"><?php esc_html_e( 'Vorschauen', 'ps-update-manager' ); ?></label>
							<select id="ps-push-preview" name="push_preview">
								<option value="inherit" <?php selected( $preview, 'inherit' ); ?>><?php esc_html_e( 'Netzwerkeinstellung verwenden', 'ps-update-manager' ); ?></option>
								<option value="enabled" <?php selected( $preview, 'enabled' ); ?>><?php esc_html_e( 'Aktiviert', 'ps-update-manager' ); ?></option>
								<option value="disabled" <?php selected( $preview, 'disabled' ); ?>><?php esc_html_e( 'Deaktiviert', 'ps-update-manager' ); ?></option>
							</select>
						</p>
					<?php else : ?>
						<p><label><input type="checkbox" name="push_enabled" value="1" <?php checked( $site_setting, 'enabled' ); ?>> <?php esc_html_e( 'Web-Push aktivieren', 'ps-update-manager' ); ?></label></p>
						<p><label><input type="checkbox" name="push_preview" value="enabled" <?php checked( $preview, 'enabled' ); ?>> <?php esc_html_e( 'Vorschauen in Benachrichtigungen erlauben', 'ps-update-manager' ); ?></label></p>
					<?php endif; ?>
					<?php if ( $network_admin || ! is_multisite() ) : ?>
						<p><label><input type="checkbox" name="push_delete_on_uninstall" value="1" <?php checked( $delete_on_uninstall, '1' ); ?>> <?php esc_html_e( 'Push-Daten und Schlüssel bei der Deinstallation endgültig löschen', 'ps-update-manager' ); ?></label></p>
					<?php endif; ?>
					<p class="description"><?php esc_html_e( 'Vorschauen können auf dem Sperrbildschirm sichtbar sein. Ohne Vorschau erscheint ein neutraler Hinweis.', 'ps-update-manager' ); ?></p>
					<?php submit_button(); ?>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	public function save_settings() {
		if ( ! $this->is_available() ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'ps-update-manager' ) );
		}
		$network = PS_Manager_Push::network_active();
		$network_admin = $network && is_network_admin();
		if ( $network && ! $network_admin ) {
			$options = get_site_option( 'ps_manager_push_network', array() );
			if ( empty( $options['enabled'] ) || empty( $options['site_override'] ) ) {
				wp_die( esc_html__( 'Die Netzwerkverwaltung erlaubt diese Änderung nicht.', 'ps-update-manager' ) );
			}
			$value = isset( $_POST['push_site'] ) && is_string( $_POST['push_site'] ) ? wp_unslash( $_POST['push_site'] ) : '';
			if ( ! in_array( $value, array( 'inherit', 'disabled' ), true ) ) {
				wp_die( esc_html__( 'Ungültige Push-Einstellung.', 'ps-update-manager' ) );
			}
			$preview = isset( $_POST['push_preview'] ) && is_string( $_POST['push_preview'] ) ? wp_unslash( $_POST['push_preview'] ) : '';
			if ( ! in_array( $preview, array( 'inherit', 'enabled', 'disabled' ), true ) ) {
				wp_die( esc_html__( 'Ungültige Vorschau-Einstellung.', 'ps-update-manager' ) );
			}
			$this->save_option( 'ps_manager_push_site', $value );
			$this->save_option( 'ps_manager_push_preview', $preview );
			return true;
		}
		foreach ( array( 'push_enabled' => '1', 'push_site_override' => '1', 'push_preview' => 'enabled', 'push_delete_on_uninstall' => '1' ) as $key => $expected ) {
			if ( isset( $_POST[ $key ] ) && $_POST[ $key ] !== $expected ) {
				wp_die( esc_html__( 'Ungültige Push-Einstellung.', 'ps-update-manager' ) );
			}
		}
		$enabled = isset( $_POST['push_enabled'] );
		if ( $network_admin ) {
			$channel_scope = isset( $_POST['push_network_channels'] ) && is_string( $_POST['push_network_channels'] ) ? wp_unslash( $_POST['push_network_channels'] ) : '';
			if ( ! in_array( $channel_scope, array( 'site', 'main_site' ), true ) ) {
				wp_die( esc_html__( 'Ungültige Einstellung für netzwerkweite Kanäle.', 'ps-update-manager' ) );
			}
		}
		if ( $enabled ) {
			$result = PS_Manager_Push::ensure_keys();
			if ( ! is_wp_error( $result ) ) {
				$result = PS_Manager_Push::install();
			}
			if ( is_wp_error( $result ) ) {
				wp_die( esc_html( $result->get_error_message() ) );
			}
		}
		if ( $network_admin ) {
			$this->save_option( 'ps_manager_push_network', array(
				'enabled' => $enabled,
				'site_override' => isset( $_POST['push_site_override'] ) && $_POST['push_site_override'] === '1',
				'preview' => isset( $_POST['push_preview'] ) && $_POST['push_preview'] === 'enabled',
				'network_channels' => $channel_scope,
			), true );
			$this->save_option( 'ps_manager_push_delete_on_uninstall', isset( $_POST['push_delete_on_uninstall'] ) ? '1' : '0', true );
		} else {
			$this->save_option( 'ps_manager_push_site', $enabled ? 'enabled' : 'disabled' );
			$this->save_option( 'ps_manager_push_preview', isset( $_POST['push_preview'] ) && $_POST['push_preview'] === 'enabled' ? 'enabled' : 'disabled' );
			if ( ! is_multisite() ) {
				$this->save_option( 'ps_manager_push_delete_on_uninstall', isset( $_POST['push_delete_on_uninstall'] ) ? '1' : '0' );
			}
		}
		return true;
	}
}
