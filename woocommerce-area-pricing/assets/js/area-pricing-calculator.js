/* global wap_settings */
jQuery( function ( $ ) {
	'use strict';

	if ( typeof wap_settings === 'undefined' ) {
		return;
	}

	const $inputs = $( '#wap_width_feet, #wap_width_inches, #wap_height_feet, #wap_height_inches' );
	if ( ! $inputs.length ) {
		return;
	}

	const $unitPrice  = $( '#wap_unit_price_display .price' );
	const $finalPrice = $( '#wap_final_price_display .price' );
	const $error      = $( '<div id="wap_error_message" role="alert" style="color:#b32d2e;margin-top:10px;"></div>' )
		.insertAfter( '#wap_final_price_display' );

	const basePrice = parseFloat( wap_settings.product_price );
	const decimals  = parseInt( wap_settings.decimals, 10 ) || 0;

	/**
	 * Format a number the way WooCommerce does: decimals, separators and
	 * currency position (left, right, left_space, right_space).
	 *
	 * @param {number} amount
	 * @return {string}
	 */
	function formatPrice( amount ) {
		const parts = amount.toFixed( decimals ).split( '.' );
		parts[ 0 ]  = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, wap_settings.thousand_separator );
		const number = parts.join( wap_settings.decimal_separator );
		const symbol = wap_settings.currency_symbol;

		switch ( wap_settings.currency_position ) {
			case 'right':
				return number + symbol;
			case 'left_space':
				return symbol + '\u00a0' + number;
			case 'right_space':
				return number + '\u00a0' + symbol;
			default: // 'left'
				return symbol + number;
		}
	}

	function value( id ) {
		return parseFloat( $( '#' + id ).val() ) || 0;
	}

	function update() {
		const wFt = value( 'wap_width_feet' );
		const wIn = value( 'wap_width_inches' );
		const hFt = value( 'wap_height_feet' );
		const hIn = value( 'wap_height_inches' );
		const touched = wFt || wIn || hFt || hIn;

		$error.text( '' );
		$finalPrice.text( '' );

		if ( isNaN( basePrice ) || basePrice <= 0 ) {
			$unitPrice.text( '' );
			$error.text( wap_settings.i18n.invalid_base_price );
			return;
		}

		$unitPrice.text( formatPrice( basePrice ) );

		if ( wIn < 0 || wIn >= 12 || hIn < 0 || hIn >= 12 ) {
			$error.text( wap_settings.i18n.invalid_inches );
			return;
		}

		const width  = wFt + wIn / 12;
		const height = hFt + hIn / 12;

		if ( width <= 0 || height <= 0 || wFt < 0 || hFt < 0 ) {
			if ( touched ) {
				$error.text( wap_settings.i18n.enter_dimensions );
			}
			return;
		}

		$finalPrice.text( formatPrice( width * height * basePrice ) );
	}

	$inputs.on( 'input change', update );
	update();
} );
