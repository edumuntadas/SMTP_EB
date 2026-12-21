<?php
/**
 * Plugin Name:       SMTP_EB
 * Plugin URI:        https://elisabetblanch.com/smtp-eb/
 * Description:        Envia els correus de WordPress a través d'un servidor SMTP configurable, amb remitent personalitzat, registre d'enviaments i informes exportables a Excel (.xlsx).
 * Version:           1.2.2
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * Author:            EB
 * Author URI:        https://elisabetblanch.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       smtp-eb
 * Domain Path:       /languages
 *
 * @package SMTP_EB
 */

defined( 'ABSPATH' ) || exit;

define( 'SMTPEB_VERSION', '1.2.2' );
define( 'SMTPEB_FILE', __FILE__ );
define( 'SMTPEB_DIR', plugin_dir_path( __FILE__ ) );
define( 'SMTPEB_URL', plugin_dir_url( __FILE__ ) );
define( 'SMTPEB_BASENAME', plugin_basename( __FILE__ ) );

// Carrega l'autoload de Composer (PhpSpreadsheet) si existeix.
if ( file_exists( SMTPEB_DIR . 'vendor/autoload.php' ) ) {
	require_once SMTPEB_DIR . 'vendor/autoload.php';
}

require_once SMTPEB_DIR . 'includes/class-db.php';
require_once SMTPEB_DIR . 'includes/class-smtp.php';
require_once SMTPEB_DIR . 'includes/class-logger.php';
require_once SMTPEB_DIR . 'includes/class-cron.php';
require_once SMTPEB_DIR . 'includes/class-exporter.php';
require_once SMTPEB_DIR . 'includes/class-updater.php';
require_once SMTPEB_DIR . 'includes/class-plugin.php';

if ( is_admin() ) {
	require_once SMTPEB_DIR . 'admin/class-admin.php';
}

/**
 * Activació: crea la taula de logs i programa el cron.
 */
function smtpeb_activate() {
	SMTP_EB_DB::create_table();
	SMTP_EB_Cron::schedule();
	add_option( 'smtpeb_db_version', SMTP_EB_DB::DB_VERSION );
}
register_activation_hook( __FILE__, 'smtpeb_activate' );

/**
 * Desactivació: desprograma el cron (no esborra dades).
 */
function smtpeb_deactivate() {
	SMTP_EB_Cron::unschedule();
}
register_deactivation_hook( __FILE__, 'smtpeb_deactivate' );

/**
 * Arrenca el plugin.
 */
function smtpeb() {
	return SMTP_EB_Plugin::instance();
}
add_action( 'plugins_loaded', 'smtpeb' );
