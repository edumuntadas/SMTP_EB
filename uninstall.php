<?php
/**
 * Desinstal·lació: esborra la taula de logs i les opcions.
 *
 * @package SMTP_EB
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

$table = $wpdb->prefix . 'smtpeb_logs';
// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
$wpdb->query( "DROP TABLE IF EXISTS {$table}" );

delete_option( 'smtpeb_settings' );
delete_option( 'smtpeb_db_version' );

// Neteja qualsevol esdeveniment de cron pendent.
wp_clear_scheduled_hook( 'smtpeb_cleanup_logs' );
wp_clear_scheduled_hook( 'smtpeb_auto_retry' );
