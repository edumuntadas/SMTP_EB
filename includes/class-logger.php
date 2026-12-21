<?php
/**
 * Registre d'enviaments de correu.
 *
 * @package SMTP_EB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SMTP_EB_Logger
 *
 * Captura cada crida a wp_mail() i n'enregistra el resultat.
 */
class SMTP_EB_Logger {

	/**
	 * ID del log de l'enviament en curs.
	 *
	 * @var int
	 */
	private $current_log_id = 0;

	/**
	 * ID del log que s'està reintentant (0 si és un enviament nou).
	 *
	 * @var int
	 */
	private static $retry_id = 0;

	/**
	 * Constructor: registra els hooks.
	 */
	public function __construct() {
		add_filter( 'wp_mail', array( $this, 'capture_mail' ), 99 );
		add_action( 'phpmailer_init', array( $this, 'mark_sent_on_send' ), 99 );
		add_action( 'wp_mail_failed', array( $this, 'capture_failure' ), 99 );
		add_action( 'wp_mail_succeeded', array( $this, 'capture_success' ), 99 );
	}

	/**
	 * Comprova si el registre està activat.
	 *
	 * @return bool
	 */
	private function enabled() {
		$settings = SMTP_EB_Plugin::get_settings();
		return ! empty( $settings['log_enabled'] );
	}

	/**
	 * Captura les dades del correu abans d'enviar-lo i crea un registre "pending".
	 *
	 * @param array $args Arguments de wp_mail.
	 * @return array
	 */
	public function capture_mail( $args ) {
		// Un reintent reutilitza el registre original: no es crea cap fila nova.
		if ( self::$retry_id ) {
			$this->current_log_id = self::$retry_id;
			self::$retry_id       = 0;
			do_action( 'smtpeb_before_send', $args, $this->current_log_id );
			return $args;
		}

		$this->current_log_id = 0;

		if ( ! $this->enabled() ) {
			return $args;
		}

		$settings    = SMTP_EB_Plugin::get_settings();
		$store_body  = ! empty( $settings['log_body'] );
		$to          = is_array( $args['to'] ) ? implode( ', ', $args['to'] ) : (string) $args['to'];
		$headers     = isset( $args['headers'] ) ? $args['headers'] : '';
		$attachments = isset( $args['attachments'] ) ? $args['attachments'] : array();

		$this->current_log_id = SMTP_EB_DB::insert(
			array(
				'to_email'    => $to,
				'subject'     => isset( $args['subject'] ) ? $args['subject'] : '',
				'status'      => 'pending',
				// Per privadesa (RGPD), el cos i les capçaleres només es desen si l'opció està activada.
				'headers'     => $store_body ? ( is_array( $headers ) ? wp_json_encode( $headers ) : (string) $headers ) : '',
				'attachments' => is_array( $attachments ) ? wp_json_encode( $attachments ) : (string) $attachments,
				'body'        => $store_body ? ( isset( $args['message'] ) ? $args['message'] : '' ) : '',
			)
		);

		do_action( 'smtpeb_before_send', $args, $this->current_log_id );

		return $args;
	}

	/**
	 * Guarda el From real (resolt per PHPMailer) al registre en curs.
	 *
	 * @param PHPMailer\PHPMailer\PHPMailer $phpmailer Instància de PHPMailer.
	 */
	public function mark_sent_on_send( $phpmailer ) {
		if ( $this->current_log_id ) {
			SMTP_EB_DB::update(
				$this->current_log_id,
				array( 'from_email' => $phpmailer->From )
			);
		}
	}

	/**
	 * Marca l'enviament com a correcte.
	 *
	 * Disponible a WP 5.9+ via l'acció wp_mail_succeeded.
	 *
	 * @param array $mail_data Dades del correu.
	 */
	public function capture_success( $mail_data = array() ) {
		if ( $this->current_log_id ) {
			SMTP_EB_DB::update( $this->current_log_id, array( 'status' => 'sent' ) );
			do_action( 'smtpeb_after_send', true, $this->current_log_id, $mail_data );
			$this->current_log_id = 0;
		}
	}

	/**
	 * Marca l'enviament com a fallit.
	 *
	 * @param WP_Error $error Error retornat per wp_mail.
	 */
	public function capture_failure( $error ) {
		if ( $this->current_log_id ) {
			SMTP_EB_DB::update(
				$this->current_log_id,
				array(
					'status' => 'failed',
					'error'  => is_wp_error( $error ) ? $error->get_error_message() : (string) $error,
				)
			);
			do_action( 'smtpeb_after_send', false, $this->current_log_id, $error );
			$this->current_log_id = 0;
		}
	}

	/**
	 * Indica si un registre es pot reenviar fidelment.
	 *
	 * Cal que s'hagi desat el cos i que els adjunts encara existeixin.
	 *
	 * @param array $log Registre.
	 * @return bool
	 */
	public static function can_retry( array $log ) {
		if ( 'sent' === $log['status'] || '' === (string) $log['body'] ) {
			return false;
		}
		$attachments = json_decode( (string) $log['attachments'], true );
		foreach ( is_array( $attachments ) ? $attachments : array() as $file ) {
			if ( ! is_readable( $file ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Reenvia un correu a partir d'un log existent i n'actualitza l'estat.
	 *
	 * @param int $log_id ID del log a reenviar.
	 * @return bool Resultat de wp_mail().
	 */
	public static function retry( $log_id ) {
		$log = SMTP_EB_DB::get( $log_id );
		if ( ! $log || ! self::can_retry( $log ) ) {
			return false;
		}

		$headers     = json_decode( (string) $log['headers'], true );
		$attachments = json_decode( (string) $log['attachments'], true );

		// L'intent es compta abans d'enviar, perquè un error fatal no provoqui un bucle.
		SMTP_EB_DB::update(
			$log_id,
			array(
				'attempts' => (int) $log['attempts'] + 1,
				'status'   => 'pending',
			)
		);

		self::$retry_id = (int) $log_id;
		$ok             = wp_mail(
			$log['to_email'],
			$log['subject'],
			$log['body'],
			is_array( $headers ) ? $headers : (string) $log['headers'],
			is_array( $attachments ) ? $attachments : array()
		);
		self::$retry_id = 0;

		// L'estat es fixa aquí també, encara que el registre estigui desactivat.
		SMTP_EB_DB::update( $log_id, array( 'status' => $ok ? 'sent' : 'failed' ) );

		return $ok;
	}
}
