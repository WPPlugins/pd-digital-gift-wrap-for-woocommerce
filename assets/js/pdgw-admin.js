( function ( $ ) {
	'use strict';

	var mediaFrame = null;

	$( document ).on( 'click', '.pdgw-upload-image-btn', function ( event ) {
		event.preventDefault();

		var $wrap = $( this ).closest( '.pdgw-image-field' );
		var $input = $wrap.find( '.pdgw-image-id-input' );
		var $preview = $wrap.find( '.pdgw-image-preview' );
		var $removeBtn = $wrap.find( '.pdgw-remove-image-btn' );

		if ( mediaFrame ) {
			mediaFrame.open();
			return;
		}

		mediaFrame = wp.media( {
			title: $wrap.data( 'frame-title' ) || 'Select gift wrap image',
			button: {
				text: $wrap.data( 'button-text' ) || 'Use this image',
			},
			library: {
				type: 'image',
			},
			multiple: false,
		} );

		mediaFrame.on( 'select', function () {
			var attachment = mediaFrame.state().get( 'selection' ).first().toJSON();
			var thumbUrl =
				attachment.sizes && attachment.sizes.thumbnail
					? attachment.sizes.thumbnail.url
					: attachment.url;

			$input.val( attachment.id ).trigger( 'change' );
			$preview.html( $( '<img>', { src: thumbUrl, alt: attachment.alt || '' } ) ).show();
			$removeBtn.show();
		} );

		mediaFrame.open();
	} );

	$( document ).on( 'click', '.pdgw-remove-image-btn', function ( event ) {
		event.preventDefault();

		var $wrap = $( this ).closest( '.pdgw-image-field' );
		$wrap.find( '.pdgw-image-id-input' ).val( '' ).trigger( 'change' );
		$wrap.find( '.pdgw-image-preview' ).empty().hide();
		$( this ).hide();
	} );
} )( jQuery );
