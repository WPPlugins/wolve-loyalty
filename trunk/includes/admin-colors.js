/* global jQuery */
// admin-colors.js – Wolve Loyalty
// -------------------------------------------------------------
// Provides live-preview capability for the Colour settings page.
// As soon as the admin adjusts a colour in the WP picker, the
// corresponding CSS custom property is updated on the preview
// container so the change is reflected instantly.

jQuery( function ( $ ) {
	// Attach the WordPress colour picker to each field that has
	// the .wolve-color-field class added in admin-page.php
	$( '.wolve-color-field' ).wpColorPicker( {
		// Runs continuously as the user drags/chooses colours
		change: function ( event, ui ) {
			const newColour   = ui.color.toString();            // e.g. #rrggbb
			const cssVarName  = $( event.target ).data( 'css-var' );

			// Update the preview block (if present)
			applyColourToPreview( cssVarName, newColour );
		},

		// Runs when "Clear" is clicked in the picker
		clear: function ( event ) {
			const cssVarName = $( event.target )
				.siblings( 'input.wolve-color-field' )
				.data( 'css-var' );

			removeColourFromPreview( cssVarName );
		}
	} );

	/* ----------------------------------------------------------------
	 * Helper functions
	 * ---------------------------------------------------------------- */

	function getPreviewElement() {
		return document.getElementById( 'wolve-color-preview' );
	}

	function applyColourToPreview( varName, value ) {
		const el = getPreviewElement();
		if ( el && varName ) {
			el.style.setProperty( varName, value );
		}
	}

	function removeColourFromPreview( varName ) {
		const el = getPreviewElement();
		if ( el && varName ) {
			el.style.removeProperty( varName );
		}
	}
} ); 