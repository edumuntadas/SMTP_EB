<?php
/**
 * Classe principal del plugin (singleton).
 *
 * @package SMTP_EB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SMTP_EB_Plugin
 */
final class SMTP_EB_Plugin {

	/**
	 * Instància única.
	 *
	 * @var SMTP_EB_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Subcomponents instanciats.
	 *
	 * @var array
	 */
	private $components = array();

	/**
	 * Retorna la instància única.
	 *
	 * @return SMTP_EB_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor: registra els hooks i instancia components.
	 */
	private function __construct() {
		load_plugin_textdomain( 'smtp-eb', false, dirname( SMTPEB_BASENAME ) . '/languages' );

		// Migració de BD si cal.
		SMTP_EB_DB::maybe_upgrade();

		$this->components['smtp']    = new SMTP_EB_SMTP();
		$this->components['logger']  = new SMTP_EB_Logger();
		$this->components['cron']    = new SMTP_EB_Cron();
		$this->components['updater'] = new SMTP_EB_Updater();

		if ( is_admin() ) {
			$this->components['admin'] = new SMTP_EB_Admin();
		}
	}

	/**
	 * Accés a un component.
	 *
	 * @param string $key Clau del component.
	 * @return object|null
	 */
	public function get( $key ) {
		return isset( $this->components[ $key ] ) ? $this->components[ $key ] : null;
	}

	/**
	 * Retorna la configuració del plugin amb valors per defecte.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$defaults = array(
			'host'       => '',
			'port'       => 587,
			'encryption' => 'tls', // none | ssl | tls.
			'auth'       => 1,
			'username'   => '',
			'password'   => '',
			'from_email' => '',
			'from_name'  => '',
			'reply_to'   => '',
			'log_enabled' => 1,
			'log_body'    => 0, // Per privadesa, desactivat per defecte.
			'log_retention_days' => 30,
			'auto_retry' => 0,
		);

		$settings = get_option( 'smtpeb_settings', array() );
		return wp_parse_args( is_array( $settings ) ? $settings : array(), $defaults );
	}
}
