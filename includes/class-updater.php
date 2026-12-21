<?php
/**
 * Servidor d'actualitzacions propi (distribució fora de WordPress.org).
 *
 * @package SMTP_EB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SMTP_EB_Updater
 *
 * Integra la llibreria plugin-update-checker (Yahnis Elsts) si està present a
 * includes/plugin-update-checker/. Descarrega-la de:
 * https://github.com/YahnisElsts/plugin-update-checker
 *
 * El servidor d'updates ha de servir un info.json amb: version, download_url,
 * sections (changelog), tested, requires. Per a la versió Pro, l'endpoint ha de
 * validar la clau de llicència abans de retornar download_url.
 */
class SMTP_EB_Updater {

	/**
	 * URL de l'endpoint de metadades d'actualització.
	 *
	 * Sobreescriu-la amb la constant SMTPEB_UPDATE_URL o el filtre
	 * smtpeb_update_url.
	 *
	 * @var string
	 */
	private $metadata_url = ''; // Buit: actualitzacions desactivades.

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
		$loader = SMTPEB_DIR . 'includes/plugin-update-checker/plugin-update-checker.php';
		if ( ! file_exists( $loader ) ) {
			return; // Llibreria no inclosa; saltem silenciosament.
		}
		require_once $loader;

		if ( ! class_exists( '\YahnisElsts\PluginUpdateChecker\v5\PucFactory' ) ) {
			return;
		}

		$url = $this->metadata_url;
		if ( defined( 'SMTPEB_UPDATE_URL' ) && SMTPEB_UPDATE_URL ) {
			$url = SMTPEB_UPDATE_URL;
		}
		$url = apply_filters( 'smtpeb_update_url', $url );
		if ( 0 !== strpos( (string) $url, 'https://' ) ) {
			return; // Només s'accepten actualitzacions per HTTPS.
		}

		$checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
			$url,
			SMTPEB_FILE,
			'smtp-eb'
		);

		// Per a la versió Pro: afegir la clau de llicència a la petició perquè
		// el servidor validi i retorni el paquet només si és vàlida.
		$license = apply_filters( 'smtpeb_license_key', '' );
		if ( $license ) {
			$checker->addQueryArgFilter(
				function ( $args ) use ( $license ) {
					$args['license_key'] = $license;
					$args['domain']      = wp_parse_url( home_url(), PHP_URL_HOST );
					return $args;
				}
			);
		}
	}
}
