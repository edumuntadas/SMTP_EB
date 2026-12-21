<?php
/**
 * Actualitzacions des de les releases de GitHub.
 *
 * @package SMTP_EB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SMTP_EB_Updater
 *
 * Fa servir plugin-update-checker (instal·lada amb Composer). Cada release ha de
 * portar adjunt un fitxer SMTP_EB.zip amb la carpeta vendor/ inclosa.
 */
class SMTP_EB_Updater {

	const REPOSITORY = 'https://github.com/edumuntadas/SMTP_EB/';

	/**
	 * Constructor: inicialitza el comprovador d'actualitzacions.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'init_checker' ) );
	}

	/**
	 * Inicialitza el plugin-update-checker si la llibreria existeix.
	 */
	public function init_checker() {
		if ( ! class_exists( '\YahnisElsts\PluginUpdateChecker\v5\PucFactory' ) ) {
			return;
		}

		$checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
			self::REPOSITORY,
			SMTPEB_FILE,
			'smtp-eb'
		);

		// Només releases publicades: les etiquetes i les branques no porten vendor/.
		$checker->addFilter(
			'vcs_update_detection_strategies',
			function ( $strategies ) {
				return array_intersect_key( $strategies, array( 'latest_release' => true ) );
			}
		);

		$api = $checker->getVcsApi();
		$api->enableReleaseAssets( '/^SMTP_EB\.zip$/', $api::REQUIRE_RELEASE_ASSETS );
	}
}
