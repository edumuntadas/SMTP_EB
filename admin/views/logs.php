<?php
/**
 * Vista: registre d'enviaments.
 *
 * @package SMTP_EB
 */

defined( 'ABSPATH' ) || exit;

$table = new SMTP_EB_List_Table();
$table->prepare_items();

// phpcs:disable WordPress.Security.NonceVerification.Recommended
$retry_notice = isset( $_GET['smtpeb_retry'] ) ? sanitize_text_field( wp_unslash( $_GET['smtpeb_retry'] ) ) : '';
$export_args  = array(
	'action'    => 'smtpeb_export',
	'status'    => isset( $_REQUEST['status'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['status'] ) ) : '',
	'search'    => isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '',
	'date_from' => isset( $_REQUEST['date_from'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['date_from'] ) ) : '',
	'date_to'   => isset( $_REQUEST['date_to'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['date_to'] ) ) : '',
);
// phpcs:enable WordPress.Security.NonceVerification.Recommended
$export_url = wp_nonce_url( add_query_arg( $export_args, admin_url( 'admin-post.php' ) ), 'smtpeb_export' );
?>
<div class="wrap smtpeb-wrap">
	<h1 class="wp-heading-inline"><img class="smtpeb-logo" src="<?php echo esc_url( SMTPEB_URL . 'assets/icon.svg' ); ?>" alt="" width="48" height="48" /><?php esc_html_e( 'Registre d\'enviaments', 'smtp-eb' ); ?></h1>
	<a href="<?php echo esc_url( $export_url ); ?>" class="page-title-action"><?php esc_html_e( 'Exportar a Excel (.xlsx)', 'smtp-eb' ); ?></a>
	<hr class="wp-header-end" />

	<?php if ( 'ok' === $retry_notice ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Correu reenviat correctament.', 'smtp-eb' ); ?></p></div>
	<?php elseif ( 'fail' === $retry_notice ) : ?>
		<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'El reenviament ha fallat. Revisa la configuració SMTP.', 'smtp-eb' ); ?></p></div>
	<?php endif; ?>

	<form method="get">
		<input type="hidden" name="page" value="smtp-eb-logs" />
		<?php $table->search_box( __( 'Cercar', 'smtp-eb' ), 'smtpeb-log' ); ?>
		<?php $table->display(); ?>
	</form>
</div>
