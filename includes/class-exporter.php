<?php
/**
 * Exportació dels logs a Excel (.xlsx).
 *
 * @package SMTP_EB
 */

defined( 'ABSPATH' ) || exit;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * Class SMTP_EB_Exporter
 */
class SMTP_EB_Exporter {

	/**
	 * Comprova si PhpSpreadsheet està disponible.
	 *
	 * @return bool
	 */
	public static function available() {
		return class_exists( '\PhpOffice\PhpSpreadsheet\Spreadsheet' );
	}

	/**
	 * Genera i envia un fitxer .xlsx amb els logs filtrats.
	 *
	 * @param array $filters Filtres (status, search, date_from, date_to).
	 */
	public static function export_xlsx( array $filters = array() ) {
		if ( ! self::available() ) {
			wp_die( esc_html__( 'PhpSpreadsheet no està instal·lat. Executa «composer install» a la carpeta del plugin.', 'smtp-eb' ) );
		}

		// Recupera els registres que compleixen els filtres.
		// Límit per no esgotar la memòria del servidor (els més recents primer).
		$filters['per_page'] = (int) apply_filters( 'smtpeb_export_limit', 10000 );
		$filters['offset']   = 0;
		$rows                = SMTP_EB_DB::query( $filters );

		$columns = apply_filters(
			'smtpeb_export_columns',
			array(
				'created_at' => __( 'Data', 'smtp-eb' ),
				'to_email'   => __( 'Destinatari', 'smtp-eb' ),
				'from_email' => __( 'Remitent', 'smtp-eb' ),
				'subject'    => __( 'Assumpte', 'smtp-eb' ),
				'status'     => __( 'Estat', 'smtp-eb' ),
				'error'      => __( 'Error', 'smtp-eb' ),
			)
		);

		$spreadsheet = new Spreadsheet();
		$sheet       = $spreadsheet->getActiveSheet();
		$sheet->setTitle( 'SMTP_EB Logs' );

		// Capçaleres.
		$col = 1;
		foreach ( $columns as $label ) {
			$sheet->setCellValueByColumnAndRow( $col, 1, $label );
			$col++;
		}
		$last_col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex( count( $columns ) );
		$sheet->getStyle( "A1:{$last_col}1" )->getFont()->setBold( true );
		$sheet->getStyle( "A1:{$last_col}1" )->getFill()
			->setFillType( Fill::FILL_SOLID )
			->getStartColor()->setRGB( 'E2E8F0' );

		// Files de dades.
		$row_num = 2;
		foreach ( $rows as $row ) {
			$col = 1;
			foreach ( array_keys( $columns ) as $key ) {
				$value = isset( $row[ $key ] ) ? $row[ $key ] : '';
				// Sempre com a text: així un assumpte que comenci per «=» mai és una fórmula.
				$sheet->setCellValueExplicitByColumnAndRow( $col, $row_num, (string) $value, DataType::TYPE_STRING );
				$col++;
			}
			$row_num++;
		}

		// Amplada automàtica de columnes.
		foreach ( range( 1, count( $columns ) ) as $i ) {
			$letter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex( $i );
			$sheet->getColumnDimension( $letter )->setAutoSize( true );
		}

		$filename = 'smtp-eb-logs-' . gmdate( 'Ymd-His' ) . '.xlsx';

		// Capçaleres de descàrrega.
		nocache_headers();
		header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

		$writer = new Xlsx( $spreadsheet );
		$writer->save( 'php://output' );
		exit;
	}

	/**
	 * Calcula estadístiques resum per a la pàgina d'informes.
	 *
	 * @param array $filters Filtres de data.
	 * @return array { total, sent, failed, pending, rate }
	 */
	public static function summary( array $filters = array() ) {
		$total   = SMTP_EB_DB::count( $filters );
		$sent    = SMTP_EB_DB::count( array_merge( $filters, array( 'status' => 'sent' ) ) );
		$failed  = SMTP_EB_DB::count( array_merge( $filters, array( 'status' => 'failed' ) ) );
		$pending = SMTP_EB_DB::count( array_merge( $filters, array( 'status' => 'pending' ) ) );
		$rate    = $total > 0 ? round( ( $sent / $total ) * 100, 1 ) : 0;

		return apply_filters(
			'smtpeb_report_data',
			compact( 'total', 'sent', 'failed', 'pending', 'rate' ),
			$filters
		);
	}
}
