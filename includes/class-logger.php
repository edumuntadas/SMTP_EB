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
	 * Reenvia un correu a partir d'un log existent.
	 *
	 * @param int $log_id ID del log a reenviar.
	 * @return bool Resultat de wp_mail().
	 */
	public static function retry( $log_id ) {
		$log = SMTP_EB_DB::get( $log_id );
		if ( ! $log ) {
			return false;
		}

		$headers     = json_decode( $log['headers'], true );
		$attachments = json_decode( $log['attachments'], true );

		return wp_mail(
			$log['to_email'],
			$log['subject'],
			$log['body'],
			is_array( $headers ) ? $headers : $log['headers'],
			is_array( $attachments ) ? $attachments : array()
		);
	}
}
