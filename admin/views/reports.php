<?php
/**
 * Vista: informes d'enviament.
 *
 * @package SMTP_EB
 * @var array $summary Estadístiques resum.
 * @var array $filters Filtres de data actuals.
 */

defined( 'ABSPATH' ) || exit;

$export_url = wp_nonce_url(
	add_query_arg(
		array_merge( array( 'action' => 'smtpeb_export' ), $filters ),
		admin_url( 'admin-post.php' )
	),
	'smtpeb_export'
);
?>
<div class="wrap smtpeb-wrap">
	<h1><img class="smtpeb-logo" src="<?php echo esc_url( SMTPEB_URL . 'assets/icon.svg' ); ?>" alt="" width="48" height="48" /><?php esc_html_e( 'Informes d\'enviament', 'smtp-eb' ); ?></h1>

	<form method="get" class="smtpeb-report-filters">
		<input type="hidden" name="page" value="smtp-eb-reports" />
		<label><?php esc_html_e( 'Des de', 'smtp-eb' ); ?>
			<input type="date" name="date_from" value="<?php echo esc_attr( $filters['date_from'] ); ?>" />
		</label>
		<label><?php esc_html_e( 'Fins a', 'smtp-eb' ); ?>
			<input type="date" name="date_to" value="<?php echo esc_attr( $filters['date_to'] ); ?>" />
		</label>
		<?php submit_button( __( 'Aplicar', 'smtp-eb' ), 'secondary', 'submit', false ); ?>
		<a href="<?php echo esc_url( $export_url ); ?>" class="button button-primary"><?php esc_html_e( 'Exportar a Excel (.xlsx)', 'smtp-eb' ); ?></a>
	</form>

	<div class="smtpeb-cards">
		<div class="smtpeb-card">
			<span class="smtpeb-card-num"><?php echo esc_html( number_format_i18n( $summary['total'] ) ); ?></span>
			<span class="smtpeb-card-label"><?php esc_html_e( 'Total', 'smtp-eb' ); ?></span>
		</div>
		<div class="smtpeb-card smtpeb-card-ok">
			<span class="smtpeb-card-num"><?php echo esc_html( number_format_i18n( $summary['sent'] ) ); ?></span>
			<span class="smtpeb-card-label"><?php esc_html_e( 'Enviats', 'smtp-eb' ); ?></span>
		</div>
		<div class="smtpeb-card smtpeb-card-fail">
			<span class="smtpeb-card-num"><?php echo esc_html( number_format_i18n( $summary['failed'] ) ); ?></span>
			<span class="smtpeb-card-label"><?php esc_html_e( 'Errors', 'smtp-eb' ); ?></span>
		</div>
		<div class="smtpeb-card smtpeb-card-pending">
			<span class="smtpeb-card-num"><?php echo esc_html( number_format_i18n( $summary['pending'] ) ); ?></span>
			<span class="smtpeb-card-label"><?php esc_html_e( 'Pendents', 'smtp-eb' ); ?></span>
		</div>
		<div class="smtpeb-card smtpeb-card-rate">
			<span class="smtpeb-card-num"><?php echo esc_html( $summary['rate'] ); ?>%</span>
			<span class="smtpeb-card-label"><?php esc_html_e( '% d\'èxit', 'smtp-eb' ); ?></span>
		</div>
	</div>
</div>
