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
					'help'       => array(
						__( 'Activa la verificació en dos passos al compte de Google.', 'smtp-eb' ),
						__( 'Crea una contrasenya d\'aplicació i posa-la al camp Contrasenya (no serveix la contrasenya normal).', 'smtp-eb' ),
						__( 'Usuari: l\'adreça completa. Port 587 amb TLS, o 465 amb SSL.', 'smtp-eb' ),
						__( 'Remitent: la mateixa adreça o un àlies verificat a Gmail.', 'smtp-eb' ),
						__( 'En comptes de feina o d\'escola, l\'administrador pot haver desactivat aquesta opció.', 'smtp-eb' ),
						__( 'Si canvies la contrasenya del compte, cal crear una contrasenya d\'aplicació nova.', 'smtp-eb' ),
					),
					'help_url'   => 'https://myaccount.google.com/apppasswords',
				),
				'outlook' => array(
					'label'      => 'Outlook / Microsoft 365',
					'host'       => 'smtp.office365.com',
					'port'       => 587,
					'encryption' => 'tls',
					'help'       => array(
						__( 'L\'administrador ha d\'activar «SMTP autenticat» (Authenticated SMTP) a la bústia que faràs servir.', 'smtp-eb' ),
						__( 'Si l\'organització té activats els valors de seguretat predeterminats (Security defaults), SMTP autenticat està desactivat.', 'smtp-eb' ),
						__( 'Usuari: l\'adreça completa de la bústia.', 'smtp-eb' ),
						__( 'Microsoft ha anunciat que retirarà l\'accés amb usuari i contrasenya per SMTP. Aquest plugin no admet OAuth.', 'smtp-eb' ),
						__( 'Els comptes gratuïts d\'outlook.com poden no funcionar.', 'smtp-eb' ),
					),
					'help_url'   => 'https://learn.microsoft.com/en-us/exchange/clients-and-mobile-in-exchange-online/authenticated-client-smtp-submission',
				),
				'sendgrid' => array(
					'label'      => 'SendGrid',
					'host'       => 'smtp.sendgrid.net',
					'port'       => 587,
					'encryption' => 'tls',
					'help'       => array(
						__( 'Usuari: escriu literalment apikey (no el teu correu).', 'smtp-eb' ),
						__( 'Contrasenya: una clau API amb permís d\'enviament (Mail Send).', 'smtp-eb' ),
						__( 'El remitent o el domini han d\'estar verificats a SendGrid.', 'smtp-eb' ),
					),
					'help_url'   => 'https://app.sendgrid.com/settings/api_keys',
				),
				'mailgun' => array(
					'label'      => 'Mailgun',
					'host'       => 'smtp.mailgun.org',
					'port'       => 587,
					'encryption' => 'tls',
					'help'       => array(
						__( 'Fes servir les credencials SMTP del domini (Sending > Domain Settings > SMTP Credentials), no les del compte.', 'smtp-eb' ),
						__( 'Si el domini és a la regió europea, canvia el servidor a smtp.eu.mailgun.org.', 'smtp-eb' ),
						__( 'Cal tenir el domini verificat a Mailgun.', 'smtp-eb' ),
					),
					'help_url'   => 'https://documentation.mailgun.com/docs/mailgun/user-manual/sending-messages/send-smtp',
				),
				'brevo'   => array(
					'label'      => 'Brevo (Sendinblue)',
					'host'       => 'smtp-relay.brevo.com',
					'port'       => 587,
					'encryption' => 'tls',
					'help'       => array(
						__( 'Usuari i contrasenya: l\'identificador i la clau SMTP que mostra Brevo a l\'apartat SMTP & API.', 'smtp-eb' ),
						__( 'No serveixen la contrasenya del compte ni una clau API.', 'smtp-eb' ),
						__( 'El remitent o el domini han d\'estar verificats a Brevo.', 'smtp-eb' ),
					),
					'help_url'   => 'https://help.brevo.com/hc/en-us/articles/7924908994450',
				),
				'custom'  => array(
					'label'      => __( 'SMTP genèric', 'smtp-eb' ),
					'host'       => '',
					'port'       => 587,
					'encryption' => 'tls',
					'help'       => array(
						__( 'Demana al proveïdor el servidor, el port, l\'usuari i la contrasenya SMTP.', 'smtp-eb' ),
						__( 'Habitualment: port 587 amb TLS o port 465 amb SSL.', 'smtp-eb' ),
					),
					'help_url'   => '',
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

		// No s'afegeix si el correu ja porta un Reply-To (p. ex. el d'un formulari).
		if ( ! $phpmailer->getReplyToAddresses() && ! empty( $settings['reply_to'] ) && is_email( $settings['reply_to'] ) ) {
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

	const CIPHER_PREFIX = 'smtpeb2:';

	/**
	 * Xifra una cadena (per guardar la contrasenya).
	 *
	 * És idempotent: WordPress crida el sanejament dues vegades la primera
	 * vegada que es desa una opció, i un valor ja xifrat no s'ha de tornar a xifrar.
	 *
	 * @param string $value Text pla.
	 * @return string
	 */
	public static function encrypt( $value ) {
		if ( '' === $value ) {
			return '';
		}
		if ( 0 === strpos( $value, self::CIPHER_PREFIX ) && '' !== self::decrypt( $value ) ) {
			return $value;
		}
		// Sense OpenSSL no es desa la contrasenya: cal usar SMTPEB_SMTP_PASS.
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return '';
		}
		$iv     = random_bytes( 16 );
		$cipher = openssl_encrypt( $value, 'AES-256-CBC', self::crypto_key(), OPENSSL_RAW_DATA, $iv );
		if ( false === $cipher ) {
			return '';
		}
		return self::CIPHER_PREFIX . base64_encode( $iv . $cipher ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * Desxifra un valor desat, inclosos els formats de la versió 1.0.0.
	 *
	 * @param string $value Valor desat.
	 * @return string Cadena buida si no es pot desxifrar.
	 */
	public static function decrypt( $value ) {
		if ( '' === $value || ! function_exists( 'openssl_decrypt' ) ) {
			return '';
		}
		if ( 0 !== strpos( $value, self::CIPHER_PREFIX ) ) {
			return self::decrypt_legacy( $value );
		}
		$raw = base64_decode( substr( $value, strlen( self::CIPHER_PREFIX ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if ( false === $raw || strlen( $raw ) <= 16 ) {
			return '';
		}
		$out = openssl_decrypt( substr( $raw, 16 ), 'AES-256-CBC', self::crypto_key(), OPENSSL_RAW_DATA, substr( $raw, 0, 16 ) );
		return false === $out ? '' : $out;
	}

	/**
	 * Formats antics: IV aleatori sense prefix, o IV fix. Desfà també el doble xifratge.
	 *
	 * @param string $value Valor desat.
	 * @param int    $depth Nivell de recursió.
	 * @return string
	 */
	private static function decrypt_legacy( $value, $depth = 0 ) {
		$raw = base64_decode( $value, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if ( false === $raw ) {
			return '';
		}
		$key = self::crypto_key();
		$out = false;
		if ( strlen( $raw ) > 16 ) {
			$out = openssl_decrypt( substr( $raw, 16 ), 'AES-256-CBC', $key, 0, substr( $raw, 0, 16 ) );
		}
		if ( false === $out ) {
			$out = openssl_decrypt( $raw, 'AES-256-CBC', $key, 0, substr( hash( 'sha256', 'smtpeb_iv' ), 0, 16 ) );
		}
		if ( false === $out ) {
			return '';
		}
		if ( 0 === $depth ) {
			$inner = self::decrypt_legacy( $out, 1 );
			if ( '' !== $inner ) {
				return $inner;
			}
		}
		return $out;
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
