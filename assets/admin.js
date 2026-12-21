/* global SMTPEB_PRESETS, jQuery */
( function ( $ ) {
	'use strict';

	function showHelp( key ) {
		var preset = SMTPEB_PRESETS[ key ];
		var $box = $( '#smtpeb_help' );
		var $list = $box.find( 'ul' ).empty();
		if ( ! preset || ! preset.help ) {
			$box.hide();
			return;
		}
		$.each( preset.help, function ( i, line ) {
			$( '<li>' ).text( line ).appendTo( $list );
		} );
		$box.find( 'a' ).attr( 'href', preset.help_url || '' ).toggle( !! preset.help_url );
		$box.show();
	}

	$( function () {
		// En obrir la pàgina, mostra l'ajuda del proveïdor ja configurat.
		var host = $.trim( $( '#smtpeb_host' ).val() || '' ).toLowerCase();
		if ( host === 'smtp.eu.mailgun.org' ) {
			showHelp( 'mailgun' );
		}
		$.each( SMTPEB_PRESETS, function ( key, preset ) {
			if ( preset.host && preset.host === host ) {
				showHelp( key );
			}
		} );

		$( '#smtpeb_preset' ).on( 'change', function () {
			var key = $( this ).val();
			showHelp( key );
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
