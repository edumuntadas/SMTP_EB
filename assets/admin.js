/* global SMTPEB_PRESETS, jQuery */
( function ( $ ) {
	'use strict';

	$( function () {
		$( '#smtpeb_preset' ).on( 'change', function () {
			var key = $( this ).val();
			if ( ! key || ! SMTPEB_PRESETS[ key ] ) {
				return;
			}
			var preset = SMTPEB_PRESETS[ key ];
			$( '#smtpeb_host' ).val( preset.host );
			$( '#smtpeb_port' ).val( preset.port );
			$( 'input[name="smtpeb_settings[encryption]"][value="' + preset.encryption + '"]' ).prop( 'checked', true );
		} );
	} );
} )( jQuery );
