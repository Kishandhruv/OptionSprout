/* global jQuery, optionsproutData */
/*
 * Live price preview on the product page.
 *
 * Prices are calculated on the server (WC-AJAX endpoint) with the same code
 * that prices the cart, so the preview always matches what is charged,
 * including taxes, variations and quantity.
 */
( function ( $ ) {
	'use strict';

	const DEBOUNCE_MS = 250;

	function initForm( $form ) {
		const $box = $form.find( '.optionsprout' );
		if ( ! $box.length ) {
			return;
		}

		const $summary = $box.find( '.optionsprout__summary' );
		let timer = null;
		let request = null;

		function fetchPrice() {
			if ( request ) {
				request.abort();
			}

			const data = $box.find( ':input' ).serializeArray();
			data.push(
				{ name: 'product_id', value: $box.data( 'productId' ) },
				{
					name: 'variation_id',
					value:
						$form.find( 'input[name="variation_id"]' ).val() || 0,
				},
				{
					name: 'quantity',
					value: $form.find( 'input.qty' ).val() || 1,
				}
			);

			$box.addClass( 'is-loading' );
			request = $.post( optionsproutData.ajaxUrl, data )
				.done( ( response ) => {
					if ( response && response.success ) {
						$summary.html( response.data.html );
					}
				} )
				.always( () => {
					$box.removeClass( 'is-loading' );
					request = null;
				} );
		}

		function schedule() {
			window.clearTimeout( timer );
			timer = window.setTimeout( fetchPrice, DEBOUNCE_MS );
		}

		function updateCounter( input ) {
			const max = parseInt( input.getAttribute( 'maxlength' ), 10 );
			const $counter = $( input ).siblings( '.optionsprout-addon__counter' );
			if ( max && $counter.length ) {
				$counter.text(
					optionsproutData.charsLeft.replace( '%d', max - input.value.length )
				);
			}
		}

		$box.on( 'input change', ':input', function () {
			updateCounter( this );
			schedule();
		} );

		// Quantity and variation changes (variation events are jQuery events on the form).
		$form.on( 'change input', 'input.qty', schedule );
		$form.on( 'found_variation reset_data', schedule );

		$box.find( 'input[maxlength]' ).each( function () {
			updateCounter( this );
		} );

		// Show the summary immediately if values were restored after a validation error.
		schedule();
	}

	$( function () {
		$( 'form.cart' ).each( function () {
			initForm( $( this ) );
		} );
	} );
} )( jQuery );
