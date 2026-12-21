<?php
/**
 * Vista: configuració SMTP.
 *
 * @package SMTP_EB
 * @var array $settings Configuració actual.
 * @var array $presets  Presets de proveïdors.
 */

defined( 'ABSPATH' ) || exit;

// Avisos del correu de prova.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$test_notice = isset( $_GET['smtpeb_test'] ) ? sanitize_text_field( wp_unslash( $_GET['smtpeb_test'] ) ) : '';
?>
<div class="wrap smtpeb-wrap">
	<h1><img class="smtpeb-logo" src="<?php echo esc_url( SMTPEB_URL . 'assets/icon.svg' ); ?>" alt="" width="48" height="48" /><?php esc_html_e( 'SMTP_EB — Configuració', 'smtp-eb' ); ?></h1>

	<?php if ( 'ok' === $test_notice ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Correu de prova enviat correctament.', 'smtp-eb' ); ?></p></div>
	<?php elseif ( 'fail' === $test_notice ) : ?>
		<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'No s\'ha pogut enviar el correu de prova. Revisa la configuració i els logs.', 'smtp-eb' ); ?></p></div>
	<?php elseif ( 'invalid' === $test_notice ) : ?>
		<div class="notice notice-warning is-dismissible"><p><?php esc_html_e( 'Adreça de prova no vàlida.', 'smtp-eb' ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="options.php">
		<?php settings_fields( 'smtpeb_settings_group' ); ?>

		<h2 class="title"><?php esc_html_e( 'Servidor SMTP', 'smtp-eb' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="smtpeb_preset"><?php esc_html_e( 'Proveïdor', 'smtp-eb' ); ?></label></th>
				<td>
					<select id="smtpeb_preset">
						<option value=""><?php esc_html_e( '— Selecciona per omplir host/port —', 'smtp-eb' ); ?></option>
						<?php foreach ( $presets as $key => $preset ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $preset['label'] ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Omple automàticament servidor, port i xifratge.', 'smtp-eb' ); ?></p>
					<div id="smtpeb_help" class="smtpeb-help" style="display:none;">
						<strong><?php esc_html_e( 'Com configurar-ho', 'smtp-eb' ); ?></strong>
						<ul></ul>
						<a target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Obre la pàgina del proveïdor', 'smtp-eb' ); ?></a>
					</div>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="smtpeb_host"><?php esc_html_e( 'Servidor (host)', 'smtp-eb' ); ?></label></th>
				<td><input name="smtpeb_settings[host]" id="smtpeb_host" type="text" class="regular-text" value="<?php echo esc_attr( $settings['host'] ); ?>" placeholder="smtp.exemple.com" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="smtpeb_port"><?php esc_html_e( 'Port', 'smtp-eb' ); ?></label></th>
				<td><input name="smtpeb_settings[port]" id="smtpeb_port" type="number" class="small-text" value="<?php echo esc_attr( $settings['port'] ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Xifratge', 'smtp-eb' ); ?></th>
				<td>
					<?php
					$encryptions = array(
						'none' => __( 'Cap', 'smtp-eb' ),
						'ssl'  => 'SSL',
						'tls'  => 'TLS',
					);
					foreach ( $encryptions as $value => $label ) :
						?>
						<label style="margin-right:14px;">
							<input type="radio" name="smtpeb_settings[encryption]" value="<?php echo esc_attr( $value ); ?>" <?php checked( $settings['encryption'], $value ); ?> />
							<?php echo esc_html( $label ); ?>
						</label>
					<?php endforeach; ?>
				</td>
			</tr>
		</table>

		<h2 class="title"><?php esc_html_e( 'Autenticació', 'smtp-eb' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Usar autenticació', 'smtp-eb' ); ?></th>
				<td><label><input type="checkbox" name="smtpeb_settings[auth]" value="1" <?php checked( $settings['auth'], 1 ); ?> /> <?php esc_html_e( 'El servidor requereix usuari i contrasenya', 'smtp-eb' ); ?></label></td>
			</tr>
			<tr>
				<th scope="row"><label for="smtpeb_username"><?php esc_html_e( 'Usuari (compte SMTP)', 'smtp-eb' ); ?></label></th>
				<td>
					<input name="smtpeb_settings[username]" id="smtpeb_username" type="text" class="regular-text" value="<?php echo esc_attr( $settings['username'] ); ?>" autocomplete="off" />
					<p class="description"><?php esc_html_e( 'Compte amb què s\'autentica al servidor (ex.: info@hola.hola).', 'smtp-eb' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="smtpeb_password"><?php esc_html_e( 'Contrasenya', 'smtp-eb' ); ?></label></th>
				<td>
					<?php if ( defined( 'SMTPEB_SMTP_PASS' ) ) : ?>
						<em><?php esc_html_e( 'Definida a wp-config.php (constant SMTPEB_SMTP_PASS).', 'smtp-eb' ); ?></em>
					<?php else : ?>
						<input name="smtpeb_settings[password]" id="smtpeb_password" type="password" class="regular-text" value="" autocomplete="new-password" placeholder="<?php echo $settings['password'] ? esc_attr__( '•••••••• (deixa-ho buit per mantenir-la)', 'smtp-eb' ) : ''; ?>" />
						<p class="description"><?php esc_html_e( 'Es guarda xifrada. Per màxima seguretat, defineix la constant SMTPEB_SMTP_PASS a wp-config.php.', 'smtp-eb' ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
		</table>

		<h2 class="title"><?php esc_html_e( 'Remitent (From)', 'smtp-eb' ); ?></h2>
		<p class="description" style="max-width:640px;">
			<?php esc_html_e( 'L\'adreça remitent visible pot ser diferent del compte d\'autenticació. Per exemple, pots autenticar-te amb info@hola.hola però fer que els correus apareguin com web@hola.hola.', 'smtp-eb' ); ?>
		</p>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="smtpeb_from_email"><?php esc_html_e( 'Adreça remitent (From)', 'smtp-eb' ); ?></label></th>
				<td><input name="smtpeb_settings[from_email]" id="smtpeb_from_email" type="email" class="regular-text" value="<?php echo esc_attr( $settings['from_email'] ); ?>" placeholder="web@hola.hola" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="smtpeb_from_name"><?php esc_html_e( 'Nom del remitent', 'smtp-eb' ); ?></label></th>
				<td><input name="smtpeb_settings[from_name]" id="smtpeb_from_name" type="text" class="regular-text" value="<?php echo esc_attr( $settings['from_name'] ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="smtpeb_reply_to"><?php esc_html_e( 'Respondre a (Reply-To)', 'smtp-eb' ); ?></label></th>
				<td><input name="smtpeb_settings[reply_to]" id="smtpeb_reply_to" type="email" class="regular-text" value="<?php echo esc_attr( $settings['reply_to'] ); ?>" placeholder="<?php esc_attr_e( 'opcional', 'smtp-eb' ); ?>" /></td>
			</tr>
		</table>
		<div class="notice notice-info inline" style="max-width:640px;">
			<p><strong><?php esc_html_e( 'Lliurabilitat:', 'smtp-eb' ); ?></strong> <?php esc_html_e( 'perquè els correus no acabin a spam, el domini de l\'adreça remitent ha de tenir registres SPF, DKIM i DMARC que autoritzin aquest servidor SMTP a enviar en el seu nom.', 'smtp-eb' ); ?></p>
		</div>

		<h2 class="title"><?php esc_html_e( 'Registre i manteniment', 'smtp-eb' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Registrar enviaments', 'smtp-eb' ); ?></th>
				<td><label><input type="checkbox" name="smtpeb_settings[log_enabled]" value="1" <?php checked( $settings['log_enabled'], 1 ); ?> /> <?php esc_html_e( 'Guardar un registre de cada correu', 'smtp-eb' ); ?></label></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Desar el contingut', 'smtp-eb' ); ?></th>
				<td>
					<label><input type="checkbox" name="smtpeb_settings[log_body]" value="1" <?php checked( $settings['log_body'], 1 ); ?> /> <?php esc_html_e( 'Desar el cos del missatge i les capçaleres al registre', 'smtp-eb' ); ?></label>
					<p class="description"><?php esc_html_e( 'Per privadesa (RGPD), desactiva-ho per registrar només data, destinatari, assumpte i estat. Nota: si està desactivat, els correus no es podran reenviar amb el botó «Reintentar» perquè no es guarda el contingut.', 'smtp-eb' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="smtpeb_retention"><?php esc_html_e( 'Retenció de logs (dies)', 'smtp-eb' ); ?></label></th>
				<td><input name="smtpeb_settings[log_retention_days]" id="smtpeb_retention" type="number" class="small-text" min="1" value="<?php echo esc_attr( $settings['log_retention_days'] ); ?>" /> <span class="description"><?php esc_html_e( 'S\'esborren automàticament els més antics.', 'smtp-eb' ); ?></span></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Reintents automàtics', 'smtp-eb' ); ?></th>
				<td><label><input type="checkbox" name="smtpeb_settings[auto_retry]" value="1" <?php checked( $settings['auto_retry'], 1 ); ?> /> <?php esc_html_e( 'Reintentar cada hora els correus fallits d\'ahir i d\'avui (màxim 3 intents; cal desar el contingut)', 'smtp-eb' ); ?></label></td>
			</tr>
		</table>

		<?php submit_button(); ?>
	</form>

	<hr />
	<h2><?php esc_html_e( 'Enviar correu de prova', 'smtp-eb' ); ?></h2>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="smtpeb_test_email" />
		<?php wp_nonce_field( 'smtpeb_test_email' ); ?>
		<input type="email" name="test_to" class="regular-text" placeholder="<?php esc_attr_e( 'adreça@destinatari.com', 'smtp-eb' ); ?>" required />
		<?php submit_button( __( 'Enviar prova', 'smtp-eb' ), 'secondary', 'submit', false ); ?>
	</form>
</div>
