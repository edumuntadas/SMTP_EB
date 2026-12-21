<?php
/**
 * Interfície d'administració del plugin.
 *
 * @package SMTP_EB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SMTP_EB_Admin
 */
class SMTP_EB_Admin {

	const CAPABILITY = 'manage_options';

	/**
	 * Constructor: registra hooks d'admin.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );

		// Accions (admin-post).
		add_action( 'admin_post_smtpeb_test_email', array( $this, 'handle_test_email' ) );
		add_action( 'admin_post_smtpeb_retry', array( $this, 'handle_retry' ) );
		add_action( 'admin_post_smtpeb_export', array( $this, 'handle_export' ) );
	}

	/**
	 * Registra els menús.
	 */
	public function menu() {
		add_menu_page(
			'SMTP_EB',
			'SMTP_EB',
			self::CAPABILITY,
			'smtp-eb',
			array( $this, 'render_settings' ),
			'dashicons-email-alt',
			81
		);
		add_submenu_page( 'smtp-eb', __( 'Configuració', 'smtp-eb' ), __( 'Configuració', 'smtp-eb' ), self::CAPABILITY, 'smtp-eb', array( $this, 'render_settings' ) );
		add_submenu_page( 'smtp-eb', __( 'Registre d\'enviaments', 'smtp-eb' ), __( 'Logs', 'smtp-eb' ), self::CAPABILITY, 'smtp-eb-logs', array( $this, 'render_logs' ) );
		add_submenu_page( 'smtp-eb', __( 'Informes', 'smtp-eb' ), __( 'Informes', 'smtp-eb' ), self::CAPABILITY, 'smtp-eb-reports', array( $this, 'render_reports' ) );
	}

	/**
	 * Registra els ajustos amb la Settings API.
	 */
	public function register_settings() {
		register_setting( 'smtpeb_settings_group', 'smtpeb_settings', array( $this, 'sanitize_settings' ) );
	}

	/**
	 * Sanejament i xifratge de la configuració abans de guardar.
	 *
	 * @param array $input Dades del formulari.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$current = SMTP_EB_Plugin::get_settings();
		$out     = array();

		$out['host']       = isset( $input['host'] ) ? sanitize_text_field( $input['host'] ) : '';
		$out['port']       = isset( $input['port'] ) ? absint( $input['port'] ) : 587;
		$out['encryption'] = isset( $input['encryption'] ) && in_array( $input['encryption'], array( 'none', 'ssl', 'tls' ), true ) ? $input['encryption'] : 'none';
		$out['auth']       = empty( $input['auth'] ) ? 0 : 1;
		$out['username']   = isset( $input['username'] ) ? sanitize_text_field( $input['username'] ) : '';

		// Contrasenya: només es reescriu si l'usuari n'ha introduït una de nova.
		if ( isset( $input['password'] ) && '' !== $input['password'] ) {
			$out['password'] = SMTP_EB_SMTP::encrypt( $input['password'] );
		} else {
			$out['password'] = isset( $current['password'] ) ? $current['password'] : '';
		}

		$out['from_email'] = isset( $input['from_email'] ) ? sanitize_email( $input['from_email'] ) : '';
		$out['from_name']  = isset( $input['from_name'] ) ? sanitize_text_field( $input['from_name'] ) : '';
		$out['reply_to']   = isset( $input['reply_to'] ) ? sanitize_email( $input['reply_to'] ) : '';

		$out['log_enabled']        = empty( $input['log_enabled'] ) ? 0 : 1;
		$out['log_body']           = empty( $input['log_body'] ) ? 0 : 1;
		$out['log_retention_days'] = isset( $input['log_retention_days'] ) ? max( 1, absint( $input['log_retention_days'] ) ) : 30;
		$out['auto_retry']         = empty( $input['auto_retry'] ) ? 0 : 1;

		return $out;
	}

	/**
	 * Encolat de CSS/JS només a les pàgines del plugin.
	 *
	 * @param string $hook Hook de la pàgina actual.
	 */
	public function assets( $hook ) {
		if ( false === strpos( $hook, 'smtp-eb' ) ) {
			return;
		}
		wp_enqueue_style( 'smtpeb-admin', SMTPEB_URL . 'assets/admin.css', array(), SMTPEB_VERSION );
		wp_enqueue_script( 'smtpeb-admin', SMTPEB_URL . 'assets/admin.js', array( 'jquery' ), SMTPEB_VERSION, true );
		wp_localize_script(
			'smtpeb-admin',
			'SMTPEB_PRESETS',
			SMTP_EB_SMTP::presets()
		);
	}

	/* ---------- Renderitzat de vistes ---------- */

	/**
	 * Render de la pàgina de configuració.
	 */
	public function render_settings() {
		$settings = SMTP_EB_Plugin::get_settings();
		$presets  = SMTP_EB_SMTP::presets();
		require SMTPEB_DIR . 'admin/views/settings.php';
	}

	/**
	 * Render de la pàgina de logs.
	 */
	public function render_logs() {
		require_once SMTPEB_DIR . 'includes/class-list-table.php';
		require SMTPEB_DIR . 'admin/views/logs.php';
	}

	/**
	 * Render de la pàgina d'informes.
	 */
	public function render_reports() {
		$filters = array(
			'date_from' => isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			'date_to'   => isset( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		);
		$summary = SMTP_EB_Exporter::summary( $filters );
		require SMTPEB_DIR . 'admin/views/reports.php';
	}

	/* ---------- Accions ---------- */

	/**
	 * Envia un correu de prova.
	 */
	public function handle_test_email() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Permís denegat.', 'smtp-eb' ) );
		}
		check_admin_referer( 'smtpeb_test_email' );

		$to = isset( $_POST['test_to'] ) ? sanitize_email( wp_unslash( $_POST['test_to'] ) ) : '';
		if ( ! is_email( $to ) ) {
			$this->redirect_with( 'smtp-eb', 'test', 'invalid' );
		}

		$ok = wp_mail(
			$to,
			__( 'Correu de prova de SMTP_EB', 'smtp-eb' ),
			__( 'Aquest és un correu de prova enviat per SMTP_EB. Si el reps, la configuració SMTP funciona.', 'smtp-eb' )
		);

		$this->redirect_with( 'smtp-eb', 'test', $ok ? 'ok' : 'fail' );
	}

	/**
	 * Reenvia un correu fallit.
	 */
	public function handle_retry() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Permís denegat.', 'smtp-eb' ) );
		}
		$id = isset( $_GET['log'] ) ? absint( $_GET['log'] ) : 0;
		check_admin_referer( 'smtpeb_retry_' . $id );

		$ok = SMTP_EB_Logger::retry( $id );
		$this->redirect_with( 'smtp-eb-logs', 'retry', $ok ? 'ok' : 'fail' );
	}

	/**
	 * Exporta els logs a .xlsx.
	 */
	public function handle_export() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Permís denegat.', 'smtp-eb' ) );
		}
		check_admin_referer( 'smtpeb_export' );

		$filters = array(
			'status'    => isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : '',
			'search'    => isset( $_GET['search'] ) ? sanitize_text_field( wp_unslash( $_GET['search'] ) ) : '',
			'date_from' => isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : '',
			'date_to'   => isset( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : '',
		);
		SMTP_EB_Exporter::export_xlsx( $filters );
	}

	/**
	 * Redirigeix a una pàgina del plugin amb un avís.
	 *
	 * @param string $page   Slug de la pàgina.
	 * @param string $key    Clau de l'avís.
	 * @param string $value  Valor de l'avís.
	 */
	private function redirect_with( $page, $key, $value ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'         => $page,
					'smtpeb_' . $key => $value,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
