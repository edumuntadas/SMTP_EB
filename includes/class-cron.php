<?php
/**
 * Tasques programades: neteja de logs i reintents automàtics.
 *
 * @package SMTP_EB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SMTP_EB_Cron
 */
class SMTP_EB_Cron {

	const CLEANUP_HOOK = 'smtpeb_cleanup_logs';
	const RETRY_HOOK   = 'smtpeb_auto_retry';

	const MAX_ATTEMPTS = 3;

	/**
	 * Constructor: enganxa les accions de cron.
	 */
	public function __construct() {
		add_action( self::CLEANUP_HOOK, array( $this, 'cleanup' ) );
		add_action( self::RETRY_HOOK, array( $this, 'auto_retry' ) );
	}

	/**
	 * Programa els esdeveniments (a l'activació).
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( self::CLEANUP_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CLEANUP_HOOK );
		}
		if ( ! wp_next_scheduled( self::RETRY_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', self::RETRY_HOOK );
		}
	}

	/**
	 * Desprograma els esdeveniments (a la desactivació).
	 */
	public static function unschedule() {
		wp_clear_scheduled_hook( self::CLEANUP_HOOK );
		wp_clear_scheduled_hook( self::RETRY_HOOK );
	}

	/**
	 * Esborra els logs anteriors al període de retenció configurat.
	 */
	public function cleanup() {
		$settings = SMTP_EB_Plugin::get_settings();
		$days     = (int) $settings['log_retention_days'];
		if ( $days > 0 ) {
			SMTP_EB_DB::delete_older_than( $days );
		}
	}

	/**
	 * Reintenta automàticament els correus fallits recents (si està activat).
	 */
	public function auto_retry() {
		$settings = SMTP_EB_Plugin::get_settings();
		if ( empty( $settings['auto_retry'] ) ) {
			return;
		}

		$failed = SMTP_EB_DB::query(
			array(
				'status'       => 'failed',
				'max_attempts' => self::MAX_ATTEMPTS,
				'retryable'    => true,
				'date_from'    => wp_date( 'Y-m-d', time() - DAY_IN_SECONDS ),
				'per_page' => 20,
				'orderby'  => 'created_at',
				'order'    => 'DESC',
			)
		);

		foreach ( $failed as $log ) {
			SMTP_EB_Logger::retry( (int) $log['id'] );
		}
	}
}
