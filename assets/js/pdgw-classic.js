( function ( $ ) {
	'use strict';

	if ( 'undefined' === typeof window.pdgwClassicConfig ) {
		return;
	}

	var config = window.pdgwClassicConfig;
	var debounceTimer = null;

	function syncClassicState( $box, refreshTotals ) {
		var enabled = $box.find( '.pdgw-checkbox' ).is( ':checked' ) ? '1' : '0';
		var message = $box.find( '.pdgw-textarea' ).val() || '';

		if ( refreshTotals ) {
			$box.addClass( 'is-updating' );
		}

		$.ajax( {
			url: config.ajaxUrl,
			type: 'POST',
			dataType: 'json',
			data: {
				action: 'pdgw_update_gift_wrap',
				nonce: config.nonce,
				enabled: enabled,
				message: message,
			},
		} ).always( function () {
			if ( ! refreshTotals ) {
				return;
			}

			$box.removeClass( 'is-updating' );
			if ( config.isCart ) {
				$( document.body ).trigger( 'wc_update_cart' );
			} else {
				$( document.body ).trigger( 'update_checkout' );
			}
		} );
	}

	$( document ).on( 'change', '[data-pdgw-box] .pdgw-checkbox', function () {
		var $box = $( this ).closest( '[data-pdgw-box]' );
		var isChecked = $( this ).is( ':checked' );
		var $messageWrap = $box.find( '.pdgw-message-wrap' );

		if ( isChecked ) {
			$messageWrap.slideDown( 150 );
		} else {
			$messageWrap.slideUp( 150 );
		}

		if ( debounceTimer ) {
			window.clearTimeout( debounceTimer );
			debounceTimer = null;
		}
		syncClassicState( $box, true );
	} );

	$( document ).on( 'input', '[data-pdgw-box] .pdgw-textarea', function () {
		var $textarea = $( this );
		var $box = $textarea.closest( '[data-pdgw-box]' );
		var val = $textarea.val() || '';

		$box.find( '.pdgw-char-count' ).text( val.length );

		if ( debounceTimer ) {
			window.clearTimeout( debounceTimer );
		}
		debounceTimer = window.setTimeout( function () {
			debounceTimer = null;
			syncClassicState( $box, false );
		}, 500 );
	} );

	$( document ).on( 'blur', '[data-pdgw-box] .pdgw-textarea', function () {
		var $box = $( this ).closest( '[data-pdgw-box]' );
		if ( debounceTimer ) {
			window.clearTimeout( debounceTimer );
			debounceTimer = null;
			syncClassicState( $box, false );
		}
	} );
} )( jQuery );
