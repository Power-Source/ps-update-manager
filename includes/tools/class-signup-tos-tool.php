<?php
/**
 * Signup TOS (Terms of Service) Tool for PS Manager
 * 
 * Allows configuring Terms of Service for user registration.
 * Can be global (network-level) with per-site overrides, or per-site only.
 * Universal tool (works with and without multisite).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class PS_Manager_Signup_TOS_Tool extends PS_Manager_Tool {

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->id          = 'signup-tos';
		$this->name        = __( 'Nutzungsbedingungen (TOS)', 'ps-update-manager' );
		$this->description = __( 'Nutzungsbedingungen für Registrierung konfigurieren', 'ps-update-manager' );
		$this->icon        = 'admin-page';
		$this->type        = 'universal'; // Works in both network and single-site admin
		$this->capability  = is_multisite() ? 'manage_network' : 'manage_options';

		parent::__construct();
	}

	/**
	 * Initialize hooks
	 */
	public function init() {
		// Add TOS to registration form
		add_action( 'register_form', array( $this, 'show_tos_checkbox' ) );
		
		// Validate TOS acceptance
		add_filter( 'wpmu_validate_user_signup', array( $this, 'validate_tos_acceptance' ), 10, 1 );
		add_filter( 'register_post', array( $this, 'validate_tos_acceptance_single_site' ), 10, 3 );

		// Add site-level settings menu (for per-site overrides) - Hook it later to ensure proper context
		add_action( 'admin_menu', array( $this, 'maybe_add_site_settings_menu' ), 20 );
	}

	/**
	 * Render tool interface
	 */
	public function render() {
		$mode = $this->get_tos_mode();
		$tos_content = $this->get_tos_content();
		$mode_labels = array(
			'global'               => __( 'Global (Netzwerkweit)', 'ps-update-manager' ),
			'global-with-override' => __( 'Global mit Unterseiten-Überschreibung', 'ps-update-manager' ),
			'per-site'             => __( 'Pro Unterseite', 'ps-update-manager' ),
		);

		?>
		<div class="ps-manager-tool-settings ps-tool-overview">
			<div class="ps-tool-hero">
				<span class="dashicons dashicons-admin-page ps-tool-hero-icon" aria-hidden="true"></span>
				<div>
					<h2><?php esc_html_e( 'Nutzungsbedingungen', 'ps-update-manager' ); ?></h2>
					<p><?php echo is_multisite() ? esc_html__( 'Konfiguriere Nutzungsbedingungen für dein Netzwerk.', 'ps-update-manager' ) : esc_html__( 'Konfiguriere Nutzungsbedingungen für deine Website.', 'ps-update-manager' ); ?></p>
				</div>
			</div>
			<div class="ps-tool-layout">
			<section class="ps-tool-card">
			<h2><?php esc_html_e( 'Einstellungen', 'ps-update-manager' ); ?></h2>
			<form method="post" action="" class="ps-manager-tool-form">
				<?php wp_nonce_field( 'ps_manager_tool_save', 'ps_manager_tool_nonce' ); ?>
				<?php wp_referer_field(); ?>
				<input type="hidden" name="action" value="ps_manager_tool_save" />
				<input type="hidden" name="tool_id" value="<?php echo esc_attr( $this->id ); ?>">

				<table class="form-table">
					<?php if ( is_multisite() ) : ?>
						<tr>
							<th scope="row">
								<label for="tos_mode">
									<?php esc_html_e( 'Modus', 'ps-update-manager' ); ?>
								</label>
							</th>
							<td>
								<select id="tos_mode" name="tos_mode" class="regular-text">
									<option value="global" <?php selected( $mode, 'global' ); ?>>
										<?php esc_html_e( 'Global (Netzwerkweit)', 'ps-update-manager' ); ?>
									</option>
									<option value="global-with-override" <?php selected( $mode, 'global-with-override' ); ?>>
										<?php esc_html_e( 'Global mit Unterseiten-Überschreibung', 'ps-update-manager' ); ?>
									</option>
									<option value="per-site" <?php selected( $mode, 'per-site' ); ?>>
										<?php esc_html_e( 'Pro Unterseite', 'ps-update-manager' ); ?>
									</option>
								</select>
								<p class="description">
									<?php esc_html_e( 'Bestimme, wie die TOS verwaltet werden.', 'ps-update-manager' ); ?>
								</p>
							</td>
						</tr>
					<?php endif; ?>

					<tr>
						<th scope="row">
							<label for="tos_content">
								<?php esc_html_e( 'Nutzungsbedingungen', 'ps-update-manager' ); ?>
							</label>
						</th>
						<td>
							<?php
							wp_editor(
								$tos_content,
								'tos_content',
								array(
									'textarea_rows' => 10,
									'media_buttons' => false,
									'teeny'         => false,
									'tinymce'       => array(
										'toolbar1' => 'formatselect,bold,italic,underline,strikethrough,blockquote,bullist,numlist,hr',
										'toolbar2' => 'link,unlink,wp_help',
									),
								)
							);
							?>
							<p class="description">
								<?php esc_html_e( 'Gib die Nutzungsbedingungen ein, die bei der Registrierung angezeigt werden.', 'ps-update-manager' ); ?>
							</p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label>
								<input type="checkbox" name="tos_required" value="1" <?php checked( $this->tos_required() ); ?> />
								<?php esc_html_e( 'Akzeptanz erforderlich', 'ps-update-manager' ); ?>
							</label>
						</th>
						<td>
							<p class="description">
								<?php esc_html_e( 'Nutzer müssen den TOS zustimmen, um sich registrieren zu können.', 'ps-update-manager' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<?php submit_button( __( 'Speichern', 'ps-update-manager' ), 'primary', 'submit', false ); ?>
			</form>
			</section>
			<aside class="ps-tool-sidebar">
				<section class="ps-tool-card">
					<h2><?php esc_html_e( 'Konfigurationsstatus', 'ps-update-manager' ); ?></h2>
					<ul class="ps-tool-status">
						<?php if ( is_multisite() ) : ?>
						<li><strong><?php esc_html_e( 'Geltungsbereich', 'ps-update-manager' ); ?></strong><span><?php echo esc_html( isset( $mode_labels[ $mode ] ) ? $mode_labels[ $mode ] : $mode ); ?></span></li>
						<?php endif; ?>
						<li><strong><?php echo is_multisite() ? esc_html__( 'Netzwerktext', 'ps-update-manager' ) : esc_html__( 'Text', 'ps-update-manager' ); ?></strong><span><?php echo empty( $tos_content ) ? esc_html__( 'Nicht hinterlegt', 'ps-update-manager' ) : esc_html__( 'Hinterlegt', 'ps-update-manager' ); ?></span></li>
						<li><strong><?php echo is_multisite() ? esc_html__( 'Akzeptanz: Netzwerkvorgabe', 'ps-update-manager' ) : esc_html__( 'Akzeptanz erforderlich', 'ps-update-manager' ); ?></strong><span><?php echo $this->tos_required() ? esc_html__( 'Ja', 'ps-update-manager' ) : esc_html__( 'Nein', 'ps-update-manager' ); ?></span></li>
					</ul>
					<?php if ( is_multisite() && 'per-site' === $mode ) : ?>
						<p class="description"><?php esc_html_e( 'Im Modus „Pro Unterseite“ werden die Einstellungen der jeweiligen Unterseite verwendet.', 'ps-update-manager' ); ?></p>
					<?php endif; ?>
					<p class="description"><?php esc_html_e( 'Diese Übersicht zeigt gespeicherte Einstellungen, keine dokumentierten Zustimmungen.', 'ps-update-manager' ); ?></p>
				</section>
			</aside>
			</div>
		</div>
		<?php
	}

	/**
	 * Save tool settings
	 */
	public function save_settings() {
		$tos_content = isset( $_POST['tos_content'] ) ? wp_kses_post( wp_unslash( $_POST['tos_content'] ) ) : '';
		$tos_required = isset( $_POST['tos_required'] ) ? true : false;

		// Network Admin: Save network-wide settings
		if ( is_multisite() && is_network_admin() ) {
			$mode = isset( $_POST['tos_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['tos_mode'] ) ) : 'global';
			
			// Validate mode
			if ( ! in_array( $mode, array( 'global', 'global-with-override', 'per-site' ), true ) ) {
				$mode = 'global';
			}
			
			update_site_option( 'ps_manager_tos_mode', $mode );
			update_site_option( 'ps_manager_tos_content', $tos_content );
			update_site_option( 'ps_manager_tos_required', $tos_required );
		} 
		// Site Admin: Save site-level settings (only for override/per-site mode)
		elseif ( is_multisite() && ! is_network_admin() ) {
			$mode = $this->get_tos_mode();
			
			// Only allow saving if per-site or override mode
			if ( in_array( $mode, array( 'per-site', 'global-with-override' ), true ) ) {
				update_option( 'ps_manager_tos_content_override', $tos_content );
				update_option( 'ps_manager_tos_required_override', $tos_required );
			}
		}
		// Single-site: Use regular options
		else {
			update_option( 'ps_manager_tos_content', $tos_content );
			update_option( 'ps_manager_tos_required', $tos_required );
		}

		return true;
	}

	/**
	 * Get TOS mode (network-wide setting)
	 */
	private function get_tos_mode() {
		if ( ! is_multisite() ) {
			return 'per-site';
		}

		return get_site_option( 'ps_manager_tos_mode', 'global' );
	}

	/**
	 * Get TOS content
	 */
	private function get_tos_content() {
		$mode = $this->get_tos_mode();
		
		// Network Admin: Always show network-wide content
		if ( is_network_admin() ) {
			return get_site_option( 'ps_manager_tos_content', '' );
		}
		
		// Site Admin with override/per-site: Check for site-specific content
		if ( is_multisite() ) {
			if ( 'per-site' === $mode || 'global-with-override' === $mode ) {
				$site_content = get_option( 'ps_manager_tos_content_override', '' );
				
				// Per-site mode: Only site content
				if ( 'per-site' === $mode ) {
					return $site_content;
				}
				
				// Override mode: Site content if set, otherwise global
				if ( 'global-with-override' === $mode ) {
					return ! empty( $site_content ) ? $site_content : get_site_option( 'ps_manager_tos_content', '' );
				}
			}
			
			// Global mode: Network-wide content
			return get_site_option( 'ps_manager_tos_content', '' );
		}
		
		// Single-site
		return get_option( 'ps_manager_tos_content', '' );
	}

	/**
	 * Check if TOS is required
	 */
	private function tos_required() {
		$mode = $this->get_tos_mode();
		
		// Network Admin: Network-wide setting
		if ( is_network_admin() ) {
			return get_site_option( 'ps_manager_tos_required', false );
		}
		
		// Site Admin with override/per-site
		if ( is_multisite() ) {
			if ( 'per-site' === $mode || 'global-with-override' === $mode ) {
				$site_required = get_option( 'ps_manager_tos_required_override', null );
				
				// Per-site mode: Only site setting
				if ( 'per-site' === $mode ) {
					return (bool) $site_required;
				}
				
				// Override mode: Site setting if set, otherwise global
				if ( 'global-with-override' === $mode ) {
					return null !== $site_required ? (bool) $site_required : get_site_option( 'ps_manager_tos_required', false );
				}
			}
			
			// Global mode: Network-wide setting
			return get_site_option( 'ps_manager_tos_required', false );
		}
		
		// Single-site
		return get_option( 'ps_manager_tos_required', false );
	}

	/**
	 * Show TOS checkbox on registration form (multisite)
	 */
	public function show_tos_checkbox() {
		$tos_content = $this->get_tos_content();
		
		if ( empty( $tos_content ) ) {
			return;
		}

		?>
		<div class="ps-tos-wrapper">
			<div class="ps-tos-content" style="max-height: 300px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; margin-bottom: 10px;">
				<?php echo wp_kses_post( $tos_content ); ?>
			</div>
			<label>
				<input type="checkbox" name="ps_tos_accept" value="1" required>
				<?php esc_html_e( 'Ich akzeptiere die Nutzungsbedingungen', 'ps-update-manager' ); ?>
			</label>
		</div>
		<?php
	}

	/**
	 * Validate TOS acceptance (multisite)
	 */
	public function validate_tos_acceptance( $result ) {
		// Skip validation if in admin area and user has appropriate capabilities
		if ( is_admin() && current_user_can( 'create_users' ) ) {
			return $result;
		}

		if ( ! $this->tos_required() ) {
			return $result;
		}

		$accepted = isset( $_POST['ps_tos_accept'] ) && $_POST['ps_tos_accept'];

		if ( ! $accepted ) {
			$result['errors']->add( 'ps_tos_required', __( 'Bitte akzeptiere die Nutzungsbedingungen.', 'ps-update-manager' ) );
		}

		return $result;
	}

	/**
	 * Validate TOS acceptance (single site)
	 */
	public function validate_tos_acceptance_single_site( $user_login, $user_email, $errors ) {
		// Skip validation if in admin area and user has appropriate capabilities
		if ( is_admin() && current_user_can( 'create_users' ) ) {
			return;
		}

		if ( is_multisite() ) {
			return; // Handled by wpmu_validate_user_signup
		}

		if ( ! $this->tos_required() ) {
			return;
		}

		$accepted = isset( $_POST['ps_tos_accept'] ) && $_POST['ps_tos_accept'];

		if ( ! $accepted ) {
			$errors->add( 'ps_tos_required', __( 'Bitte akzeptiere die Nutzungsbedingungen.', 'ps-update-manager' ) );
		}
	}

	/**
	 * Maybe add site-level settings menu (called on admin_menu hook)
	 */
	public function maybe_add_site_settings_menu() {
		// Only in multisite, not in network admin
		if ( ! is_multisite() || is_network_admin() ) {
			return;
		}

		$mode = $this->get_tos_mode();
		
		// Only show menu if per-site or global-with-override
		if ( ! in_array( $mode, array( 'per-site', 'global-with-override' ), true ) ) {
			return;
		}

		add_options_page(
			__( 'Nutzungsbedingungen', 'ps-update-manager' ),
			__( 'Nutzungsbedingungen', 'ps-update-manager' ),
			'manage_options',
			'ps-manager-tos-site-settings',
			array( $this, 'render_site_settings' )
		);
	}

	/**
	 * Add site-level settings menu (only for per-site or override mode)
	 * @deprecated Use maybe_add_site_settings_menu instead
	 */
	public function add_site_settings_menu() {
		// Redirected to maybe_add_site_settings_menu
		$this->maybe_add_site_settings_menu();
	}

	/**
	 * Render site-level settings page
	 */
	public function render_site_settings() {
		$mode = $this->get_tos_mode();
		
		// Handle form submission
		if ( isset( $_POST['ps_tos_site_save'] ) ) {
			check_admin_referer( 'ps_tos_site_settings' );
			
			$tos_content = isset( $_POST['tos_content'] ) ? wp_kses_post( wp_unslash( $_POST['tos_content'] ) ) : '';
			$tos_required = isset( $_POST['tos_required'] ) ? 1 : 0;
			
			update_option( 'ps_manager_tos_content_override', $tos_content );
			update_option( 'ps_manager_tos_required_override', $tos_required );
			
			echo '<div class="notice notice-success is-dismissible"><p>';
			esc_html_e( 'Nutzungsbedingungen erfolgreich gespeichert!', 'ps-update-manager' );
			echo '</p></div>';
		}

		$site_content = get_option( 'ps_manager_tos_content_override', '' );
		$site_required = get_option( 'ps_manager_tos_required_override', null );
		$global_content = get_site_option( 'ps_manager_tos_content', '' );
		$global_required = get_site_option( 'ps_manager_tos_required', false );

		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Nutzungsbedingungen', 'ps-update-manager' ); ?></h1>
			
			<?php if ( 'global-with-override' === $mode ) : ?>
				<div class="notice notice-info">
					<p>
						<strong><?php esc_html_e( 'Überschreibungs-Modus aktiv', 'ps-update-manager' ); ?></strong><br>
						<?php esc_html_e( 'Du kannst die netzwerkweiten Nutzungsbedingungen für diese Unterseite überschreiben. Lass die Felder leer, um die globalen Einstellungen zu verwenden.', 'ps-update-manager' ); ?>
					</p>
				</div>
			<?php endif; ?>

			<form method="post">
				<?php wp_nonce_field( 'ps_tos_site_settings' ); ?>
				
				<table class="form-table">
					<?php if ( 'global-with-override' === $mode && ! empty( $global_content ) ) : ?>
						<tr>
							<th scope="row">
								<?php esc_html_e( 'Netzwerkweite TOS (Global)', 'ps-update-manager' ); ?>
							</th>
							<td>
								<div style="max-height: 200px; overflow-y: auto; border: 1px solid #ddd; padding: 15px; background: #f9f9f9;">
									<?php echo wp_kses_post( $global_content ); ?>
								</div>
								<p class="description">
									<?php esc_html_e( 'Diese Nutzungsbedingungen sind netzwerkweit definiert.', 'ps-update-manager' ); ?>
									<?php if ( empty( $site_content ) ) : ?>
										<strong><?php esc_html_e( 'Diese werden aktuell verwendet.', 'ps-update-manager' ); ?></strong>
									<?php endif; ?>
								</p>
							</td>
						</tr>
					<?php endif; ?>

					<tr>
						<th scope="row">
							<label for="tos_content">
								<?php
								if ( 'per-site' === $mode ) {
									esc_html_e( 'Nutzungsbedingungen (Diese Unterseite)', 'ps-update-manager' );
								} else {
									esc_html_e( 'Nutzungsbedingungen (Überschreibung)', 'ps-update-manager' );
								}
								?>
							</label>
						</th>
						<td>
							<?php
							wp_editor(
								$site_content,
								'tos_content',
								array(
									'textarea_rows' => 10,
									'media_buttons' => false,
									'teeny'         => false,
									'tinymce'       => array(
										'toolbar1' => 'formatselect,bold,italic,underline,strikethrough,blockquote,bullist,numlist,hr',
										'toolbar2' => 'link,unlink,wp_help',
									),
								)
							);
							?>
							<p class="description">
								<?php
								if ( 'per-site' === $mode ) {
									esc_html_e( 'Diese Nutzungsbedingungen werden nur für diese Unterseite verwendet.', 'ps-update-manager' );
								} else {
									esc_html_e( 'Leer lassen, um die globalen Nutzungsbedingungen zu verwenden.', 'ps-update-manager' );
								}
								?>
							</p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<?php esc_html_e( 'Akzeptanz erforderlich', 'ps-update-manager' ); ?>
						</th>
						<td>
							<label>
								<input type="checkbox" name="tos_required" value="1" 
									<?php checked( null !== $site_required ? $site_required : ( 'global-with-override' === $mode ? $global_required : false ) ); ?> />
								<?php esc_html_e( 'Nutzer müssen die TOS akzeptieren', 'ps-update-manager' ); ?>
							</label>
							<?php if ( 'global-with-override' === $mode ) : ?>
								<p class="description">
									<?php
									printf(
										/* translators: %s: global required status */
										esc_html__( 'Global: %s', 'ps-update-manager' ),
										$global_required ? '<strong>' . esc_html__( 'Erforderlich', 'ps-update-manager' ) . '</strong>' : esc_html__( 'Optional', 'ps-update-manager' )
									);
									?>
								</p>
							<?php endif; ?>
						</td>
					</tr>
				</table>

				<?php submit_button( __( 'Speichern', 'ps-update-manager' ), 'primary', 'ps_tos_site_save' ); ?>
			</form>

			<?php if ( 'global-with-override' === $mode && ! empty( $site_content ) ) : ?>
				<hr>
				<h2><?php esc_html_e( 'Überschreibung zurücksetzen', 'ps-update-manager' ); ?></h2>
				<p><?php esc_html_e( 'Möchtest du die unterseiten-spezifischen Einstellungen löschen und wieder die globalen Einstellungen verwenden?', 'ps-update-manager' ); ?></p>
				<form method="post">
					<?php wp_nonce_field( 'ps_tos_site_reset' ); ?>
					<button type="submit" name="ps_tos_site_reset" class="button button-secondary" 
						onclick="return confirm('<?php esc_attr_e( 'Bist du sicher? Die unterseiten-spezifischen Einstellungen werden gelöscht.', 'ps-update-manager' ); ?>');">
						<?php esc_html_e( 'Überschreibung zurücksetzen', 'ps-update-manager' ); ?>
					</button>
				</form>
				<?php
				if ( isset( $_POST['ps_tos_site_reset'] ) ) {
					check_admin_referer( 'ps_tos_site_reset' );
					delete_option( 'ps_manager_tos_content_override' );
					delete_option( 'ps_manager_tos_required_override' );
					echo '<div class="notice notice-success is-dismissible"><p>';
					esc_html_e( 'Überschreibung wurde zurückgesetzt. Die globalen Einstellungen werden nun verwendet.', 'ps-update-manager' );
					echo '</p></div>';
					echo '<script>window.location.reload();</script>';
				}
				?>
			<?php endif; ?>
		</div>
		<?php
	}
}
