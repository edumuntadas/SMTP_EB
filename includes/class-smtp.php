<?php
/**
 * Configuració del transport SMTP de PHPMailer.
 *
 * @package SMTP_EB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SMTP_EB_SMTP
 */
class SMTP_EB_SMTP {

	/**
	 * Constructor: registra els hooks de PHPMailer i del remitent.
	 */
	public function __construct() {
		add_action( 'phpmailer_init', array( $this, 'configure' ), 10 );
		add_filter( 'wp_mail_from', array( $this, 'filter_from_email' ), 99 );
		add_filter( 'wp_mail_from_name', array( $this, 'filter_from_name' ), 99 );
	}

	/**
	 * Presets de proveïdors coneguts.
	 *
	 * @return array
	 */
	public static function presets() {
		return apply_filters(
			'smtpeb_presets',
			array(
				'gmail'   => array(
					'label'      => 'Gmail / Google Workspace',
					'host'       => 'smtp.gmail.com',
					'port'       => 587,
					'encryption' => 'tls',
				),
				'outlook' => array(
					'label'      => 'Outlook / Microsoft 365',
					'host'       => 'smtp.office365.com',
					'port'       => 587,
					'encryption' => 'tls',
				),
				'sendgrid' => array(
					'label'      => 'SendGrid',
					'host'       => 'smtp.sendgrid.net',
					'port'       => 587,
					'encryption' => 'tls',
				),
				'mailgun' => array(
					'label'      => 'Mailgun',
					'host'       => 'smtp.mailgun.org',
					'port'       => 587,
					'encryption' => 'tls',
				),
				'brevo'   => array(
					'label'      => 'Brevo (Sendinblue)',
					'host'       => 'smtp-relay.brevo.com',
					'port'       => 587,
					'encryption' => 'tls',
				),
				'custom'  => array(
					'label'      => __( 'SMTP genèric', 'smtp-eb' ),
					'host'       => '',
					'port'       => 587,
					'encryption' => 'tls',
				),
			)
		);
	}

	/**
	 * Retorna la contrasenya SMTP, prioritzant la constant de wp-config.php.
	 *
	 * @param array $settings Configuració del plugin.
	 * @return string
	 */
	private function get_password( $settings ) {
		if ( defined( 'SMTPEB_SMTP_PASS' ) && SMTPEB_SMTP_PASS ) {
			return SMTPEB_SMTP_PASS;
		}
		return self::decrypt( isset( $settings['password'] ) ? $settings['password'] : '' );
	}

	/**
	 * Configura PHPMailer per usar SMTP.
	 *
	 * @param PHPMailer\PHPMailer\PHPMailer $phpmailer Instància de PHPMailer.
	 */
	public function configure( $phpmailer ) {
		$settings = apply_filters( 'smtpeb_smtp_config', SMTP_EB_Plugin::get_settings() );

		if ( empty( $settings['host'] ) ) {
			return; // Sense host configurat, deixem el comportament per defecte.
		}

		$phpmailer->isSMTP();
		$phpmailer->Host = $settings['host'];
		$phpmailer->Port = (int) $settings['port'];

		if ( ! empty( $settings['auth'] ) ) {
			$phpmailer->SMTPAuth = true;
			$phpmailer->Username = $settings['username'];
			$phpmailer->Password = $this->get_password( $settings );
		} else {
			$phpmailer->SMTPAuth = false;
		}

		switch ( $settings['encryption'] ) {
			case 'ssl':
				$phpmailer->SMTPSecure = 'ssl';
				break;
			case 'tls':
				$phpmailer->SMTPSecure = 'tls';
				break;
			default:
				$phpmailer->SMTPSecure = '';
				$phpmailer->SMTPAutoTLS = false;
				break;
		}

		// Remitent visible (From) independent del compte d'autenticació.
		if ( ! empty( $settings['from_email'] ) && is_email( $settings['from_email'] ) ) {
			$phpmailer->setFrom( $settings['from_email'], $settings['from_name'], false );
		}

		if ( ! empty( $settings['reply_to'] ) && is_email( $settings['reply_to'] ) ) {
			$phpmailer->addReplyTo( $settings['reply_to'] );
		}
	}

	/**
	 * Força l'adreça remitent (From) configurada.
	 *
	 * @param string $from Adreça per defecte.
	 * @return string
	 */
	public function filter_from_email( $from ) {
		$settings = SMTP_EB_Plugin::get_settings();
		if ( ! empty( $settings['from_email'] ) && is_email( $settings['from_email'] ) ) {
			return $settings['from_email'];
		}
		return $from;
	}

	/**
	 * Força el nom del remitent configurat.
	 *
	 * @param string $name Nom per defecte.
	 * @return string
	 */
	public function filter_from_name( $name ) {
		$settings = SMTP_EB_Plugin::get_settings();
		if ( ! empty( $settings['from_name'] ) ) {
			return $settings['from_name'];
		}
		return $name;
	}

	/**
	 * Xifra una cadena (per guardar la contrasenya).
	 *
	 * Usa AUTH_KEY/AUTH_SALT de wp-config.php com a clau.
	 *
	 * @param string $value Text pla.
	 * @return string Base64 del text xifrat.
	 */
	public static function encrypt( $value ) {
		if ( '' === $value ) {
			return '';
		}
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return base64_encode( $value ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		}
		$key    = self::crypto_key();
		$iv     = random_bytes( 16 ); // IV aleatori per cada xifratge.
		$cipher = openssl_encrypt( $value, 'AES-256-CBC', $key, 0, $iv );
		if ( false === $cipher ) {
			return '';
		}
		// Es guarda l'IV juntament amb el text xifrat per poder desxifrar.
		return base64_encode( $iv . $cipher ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * Desxifra una cadena guardada amb encrypt().
	 *
	 * @param string $value Text xifrat en base64.
	 * @return string
	 */
	public static function decrypt( $value ) {
		if ( '' === $value ) {
			return '';
		}
		$decoded = base64_decode( $value, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if ( false === $decoded ) {
			return '';
		}
		if ( ! function_exists( 'openssl_decrypt' ) ) {
			return $decoded;
		}
		if ( strlen( $decoded ) <= 16 ) {
			return '';
		}
		$key    = self::crypto_key();
		$iv     = substr( $decoded, 0, 16 ); // L'IV va al davant del text xifrat.
		$cipher = substr( $decoded, 16 );
		$out    = openssl_decrypt( $cipher, 'AES-256-CBC', $key, 0, $iv );
		return false === $out ? '' : $out;
	}

	/**
	 * Clau de xifratge derivada de les sals de WordPress.
	 *
	 * @return string
	 */
	private static function crypto_key() {
		$base = ( defined( 'AUTH_KEY' ) ? AUTH_KEY : '' ) . ( defined( 'AUTH_SALT' ) ? AUTH_SALT : '' );
		if ( '' === $base ) {
			$base = wp_salt( 'auth' );
		}
		return hash( 'sha256', $base );
	}
}
