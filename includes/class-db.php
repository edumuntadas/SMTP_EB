<?php
/**
 * Gestió de la taula de logs.
 *
 * @package SMTP_EB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SMTP_EB_DB
 */
class SMTP_EB_DB {

	const DB_VERSION = '1.1.0';

	/**
	 * Nom complet de la taula de logs.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'smtpeb_logs';
	}

	/**
	 * Crea o actualitza la taula de logs.
	 */
	public static function create_table() {
		global $wpdb;

		$table           = self::table();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			created_at DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			to_email TEXT NOT NULL,
			from_email VARCHAR(191) NULL DEFAULT '',
			subject TEXT NOT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'pending',
			error TEXT NULL,
			headers LONGTEXT NULL,
			attachments LONGTEXT NULL,
			body LONGTEXT NULL,
			attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY status (status),
			KEY created_at (created_at)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Executa migracions si la versió de BD ha canviat.
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'smtpeb_db_version' ) !== self::DB_VERSION ) {
			self::create_table();
			update_option( 'smtpeb_db_version', self::DB_VERSION );
		}
	}

	/**
	 * Insereix un registre de log.
	 *
	 * @param array $data Dades del log.
	 * @return int ID inserit (0 si falla).
	 */
	public static function insert( array $data ) {
		global $wpdb;

		$defaults = array(
			'created_at'  => current_time( 'mysql' ),
			'to_email'    => '',
			'from_email'  => '',
			'subject'     => '',
			'status'      => 'pending',
			'error'       => '',
			'headers'     => '',
			'attachments' => '',
			'body'        => '',
		);
		$data = wp_parse_args( $data, $defaults );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert( self::table(), $data );
		return (int) $wpdb->insert_id;
	}

	/**
	 * Actualitza un registre per ID.
	 *
	 * @param int   $id   ID del log.
	 * @param array $data Camps a actualitzar.
	 * @return bool
	 */
	public static function update( $id, array $data ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return false !== $wpdb->update( self::table(), $data, array( 'id' => (int) $id ) );
	}

	/**
	 * Recupera un registre per ID.
	 *
	 * @param int $id ID del log.
	 * @return array|null
	 */
	public static function get( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ), ARRAY_A );
	}

	/**
	 * Consulta de logs amb filtres.
	 *
	 * @param array $args Filtres: status, search, date_from, date_to, per_page, offset, orderby, order.
	 * @return array
	 */
	public static function query( array $args = array() ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'status'    => '',
				'search'    => '',
				'date_from' => '',
				'date_to'   => '',
				'per_page'  => 20,
				'offset'    => 0,
				'orderby'   => 'created_at',
				'order'     => 'DESC',
			)
		);

		list( $where, $params ) = self::build_where( $args );

		$allowed_orderby = array( 'created_at', 'status', 'subject', 'to_email', 'id' );
		$orderby         = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'created_at';
		$order           = 'ASC' === strtoupper( $args['order'] ) ? 'ASC' : 'DESC';

		$sql      = 'SELECT * FROM ' . self::table() . " {$where} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
		$params[] = (int) $args['per_page'];
		$params[] = (int) $args['offset'];

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );
	}

	/**
	 * Compta logs segons filtres.
	 *
	 * @param array $args Mateixos filtres que query().
	 * @return int
	 */
	public static function count( array $args = array() ) {
		global $wpdb;
		list( $where, $params ) = self::build_where( $args );
		$sql = 'SELECT COUNT(*) FROM ' . self::table() . " {$where}";
		if ( $params ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
			return (int) $wpdb->get_var( $wpdb->prepare( $sql, $params ) );
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->get_var( $sql );
	}

	/**
	 * Construeix la clàusula WHERE i els paràmetres preparats.
	 *
	 * @param array $args Filtres.
	 * @return array [ string $where, array $params ]
	 */
	private static function build_where( array $args ) {
		$args   = wp_parse_args(
			$args,
			array(
				'status'    => '',
				'search'    => '',
				'date_from' => '',
				'date_to'   => '',
			)
		);
		$where  = array();
		$params = array();

		if ( '' !== $args['status'] ) {
			$where[]  = 'status = %s';
			$params[] = $args['status'];
		}
		if ( '' !== $args['search'] ) {
			global $wpdb;
			$like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[]  = '(to_email LIKE %s OR subject LIKE %s)';
			$params[] = $like;
			$params[] = $like;
		}
		if ( '' !== $args['date_from'] ) {
			$where[]  = 'created_at >= %s';
			$params[] = $args['date_from'] . ' 00:00:00';
		}
		if ( '' !== $args['date_to'] ) {
			$where[]  = 'created_at <= %s';
			$params[] = $args['date_to'] . ' 23:59:59';
		}

		if ( ! empty( $args['max_attempts'] ) ) {
			$where[]  = 'attempts < %d';
			$params[] = (int) $args['max_attempts'];
		}
		if ( ! empty( $args['retryable'] ) ) {
			$where[] = "body <> ''";
		}

		$clause = $where ? 'WHERE ' . implode( ' AND ', $where ) : '';
		return array( $clause, $params );
	}

	/**
	 * Esborra logs anteriors a N dies.
	 *
	 * @param int $days Dies de retenció.
	 * @return int Files esborrades.
	 */
	public static function delete_older_than( $days ) {
		global $wpdb;
		$days  = max( 1, (int) $days );
		$limit = wp_date( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::table() . ' WHERE created_at < %s', $limit ) );
	}
}
