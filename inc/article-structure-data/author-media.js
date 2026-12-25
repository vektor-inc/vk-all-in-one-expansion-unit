/* global jQuery */
( function ( $ ) {
	'use strict';
	$( function () {
		const input = $( '#veu_author_image_url' );
		const preview = $( '#veu-author-image-preview' );
		input.on( 'input.veuAuthorMedia change.veuAuthorMedia', function () {
			const url = input.val().trim();
			preview
				.attr( 'src', /^https?:\/\//i.test( url ) ? url : '' )
				.prop( 'hidden', ! /^https?:\/\//i.test( url ) );
		} );
		$( '.veu-author-select-image' ).on(
			'click.veuAuthorMedia',
			function () {
				if ( ! wp.media ) {
					return;
				}
				const button = this;
				const frame = wp.media( {
					library: { type: 'image' },
					multiple: false,
				} );
				frame.on( 'select', function () {
					input
						.val(
							frame.state().get( 'selection' ).first().toJSON()
								.url
						)
						.trigger( 'change' );
					wp.a11y.speak( input.val() );
				} );
				frame.on( 'close', function () {
					button.focus();
				} );
				frame.open();
			}
		);
	} );
} )( jQuery );
