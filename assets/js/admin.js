/* global jQuery, optionsproutAdmin */
/*
 * Add-ons repeater in the product data meta box.
 *
 * Rows are re-ordered with jQuery UI Sortable. Field names keep their original
 * index; PHP receives them in DOM order, so the saved order matches the screen.
 */
( function ( $ ) {
	'use strict';

	$( function () {
		const $root = $( '.optionsprout-admin' );
		if ( ! $root.length ) {
			return;
		}

		const $list = $root.find( '.optionsprout-admin__list' );
		const $empty = $root.find( '.optionsprout-admin__empty' );
		const template = $( '#tmpl-optionsprout-addon-row' ).html();
		let nextIndex = $list.children( '.optionsprout-addon-row' ).length;

		const refreshEmptyState = () =>
			$empty.prop( 'hidden', $list.children().length > 0 );

		$root.on( 'click', '.optionsprout-admin__add', function () {
			const $row = $(
				template.replace( /{{INDEX}}/g, 'new' + nextIndex++ )
			);
			$list.append( $row );
			refreshEmptyState();
			$row.find( '.optionsprout-addon-row__label' ).trigger( 'focus' );
		} );

		$list.on( 'click', '.optionsprout-addon-row__remove', function () {
			// eslint-disable-next-line no-alert
			if ( window.confirm( optionsproutAdmin.confirmRemove ) ) {
				$( this ).closest( '.optionsprout-addon-row' ).remove();
				refreshEmptyState();
			}
		} );

		// CSS shows/hides type-specific fields based on data-type.
		$list.on( 'change', '.optionsprout-addon-row__type', function () {
			$( this )
				.closest( '.optionsprout-addon-row' )
				.attr( 'data-type', $( this ).val() );
		} );

		$list.on( 'input', '.optionsprout-addon-row__label', function () {
			$( this )
				.closest( '.optionsprout-addon-row' )
				.find( '.optionsprout-addon-row__title' )
				.text( $( this ).val() || optionsproutAdmin.untitled );
		} );

		$list.sortable( {
			items: '> .optionsprout-addon-row',
			handle: '.optionsprout-addon-row__handle',
			axis: 'y',
			placeholder: 'optionsprout-addon-row--placeholder',
			forcePlaceholderSize: true,
		} );
	} );
} )( jQuery );
