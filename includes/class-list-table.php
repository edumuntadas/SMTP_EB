<?php
/**
 * Llista de logs amb WP_List_Table.
 *
 * @package SMTP_EB
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Class SMTP_EB_List_Table
 */
class SMTP_EB_List_Table extends WP_List_Table {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'smtpeb_log',
				'plural'   => 'smtpeb_logs',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Columnes de la taula.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'created_at' => __( 'Data', 'smtp-eb' ),
			'to_email'   => __( 'Destinatari', 'smtp-eb' ),
			'from_email' => __( 'Remitent', 'smtp-eb' ),
			'subject'    => __( 'Assumpte', 'smtp-eb' ),
			'status'     => __( 'Estat', 'smtp-eb' ),
		);
	}

	/**
	 * Columnes ordenables.
	 *
	 * @return array
	 */
	protected function get_sortable_columns() {
		return array(
			'created_at' => array( 'created_at', true ),
			'status'     => array( 'status', false ),
			'subject'    => array( 'subject', false ),
		);
	}

	/**
	 * Valor per defecte d'una columna.
	 *
	 * @param array  $item        Fila.
	 * @param string $column_name Nom de columna.
	 * @return string
	 */
	protected function column_default( $item, $column_name ) {
		$value = isset( $item[ $column_name ] ) ? $item[ $column_name ] : '';
		return esc_html( $value );
	}

	/**
	 * Columna d'estat amb format.
	 *
	 * @param array $item Fila.
	 * @return string
	 */
	protected function column_status( $item ) {
		$labels = array(
			'sent'    => array( __( 'Enviat', 'smtp-eb' ), '#16a34a' ),
			'failed'  => array( __( 'Error', 'smtp-eb' ), '#dc2626' ),
			'pending' => array( __( 'Pendent', 'smtp-eb' ), '#ca8a04' ),
		);
		$status = isset( $labels[ $item['status'] ] ) ? $labels[ $item['status'] ] : array( $item['status'], '#64748b' );

		$html = '<span style="color:' . esc_attr( $status[1] ) . ';font-weight:600;">' . esc_html( $status[0] ) . '</span>';
		if ( 'failed' === $item['status'] && ! empty( $item['error'] ) ) {
			$html .= '<br><small title="' . esc_attr( $item['error'] ) . '">' . esc_html( wp_trim_words( $item['error'], 10 ) ) . '</small>';
		}
		return $html;
	}

	/**
	 * Columna d'assumpte amb accions de fila.
	 *
	 * @param array $item Fila.
	 * @return string
	 */
	protected function column_subject( $item ) {
		$subject = esc_html( $item['subject'] );
		$actions = array();

		if ( SMTP_EB_Logger::can_retry( $item ) ) {
			$url = wp_nonce_url(
				add_query_arg(
					array(
						'action' => 'smtpeb_retry',
						'log'    => $item['id'],
					),
					admin_url( 'admin-post.php' )
				),
				'smtpeb_retry_' . $item['id']
			);
			$actions['retry'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Reintentar', 'smtp-eb' ) . '</a>';
		}

		return $subject . $this->row_actions( $actions );
	}

	/**
	 * Prepara els ítems per mostrar.
	 */
	public function prepare_items() {
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );

		$per_page = 20;
		$paged    = $this->get_pagenum();

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$filters = array(
			'status'    => isset( $_REQUEST['status'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['status'] ) ) : '',
			'search'    => isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '',
			'date_from' => isset( $_REQUEST['date_from'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['date_from'] ) ) : '',
			'date_to'   => isset( $_REQUEST['date_to'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['date_to'] ) ) : '',
			'orderby'   => isset( $_REQUEST['orderby'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['orderby'] ) ) : 'created_at',
			'order'     => isset( $_REQUEST['order'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['order'] ) ) : 'DESC',
		);
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$total = SMTP_EB_DB::count( $filters );

		$this->items = SMTP_EB_DB::query(
			array_merge(
				$filters,
				array(
					'per_page' => $per_page,
					'offset'   => ( $paged - 1 ) * $per_page,
				)
			)
		);

		$this->set_pagination_args(
			array(
				'total_items' => $total,
				'per_page'    => $per_page,
				'total_pages' => (int) ceil( $total / $per_page ),
			)
		);
	}

	/**
	 * Filtre d'estat a la zona superior de la taula.
	 *
	 * @param string $which Posició (top/bottom).
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current   = isset( $_REQUEST['status'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['status'] ) ) : '';
		$date_from = isset( $_REQUEST['date_from'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['date_from'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$date_to   = isset( $_REQUEST['date_to'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['date_to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$statuses  = array(
			''        => __( 'Tots els estats', 'smtp-eb' ),
			'sent'    => __( 'Enviats', 'smtp-eb' ),
			'failed'  => __( 'Errors', 'smtp-eb' ),
			'pending' => __( 'Pendents', 'smtp-eb' ),
		);
		echo '<div class="alignleft actions">';
		echo '<select name="status">';
		foreach ( $statuses as $value => $label ) {
			printf(
				'<option value="%s" %s>%s</option>',
				esc_attr( $value ),
				selected( $current, $value, false ),
				esc_html( $label )
			);
		}
		echo '</select> ';
		echo '<input type="date" name="date_from" value="' . esc_attr( $date_from ) . '" /> ';
		echo '<input type="date" name="date_to" value="' . esc_attr( $date_to ) . '" /> ';
		submit_button( __( 'Filtrar', 'smtp-eb' ), '', 'filter_action', false );
		echo '</div>';
	}
}
