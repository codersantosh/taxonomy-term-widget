/**
 * Taxonomy Term Widget frontend behavior.
 *
 * When a dropdown instance changes, asks the server for the selected
 * term's URL (JSON both ways) and redirects to it. Delegated handler
 * so widgets re-rendered by the Customizer keep working; taxonomy is
 * read from the hidden input rendered immediately after the select.
 */
( function ( $ ) {
	$( document ).on( 'change', '.coder_taxonomy', function () {
		var taxonomyTermId = $( this ).val();
		var $taxonomyInput = $( this ).next( 'input[type="hidden"]' );
		var taxonomy       = $taxonomyInput.length ? $taxonomyInput.val() : '';
		var ajaxurl        = window.taxonomyTermWidgetAjax && window.taxonomyTermWidgetAjax.ajaxurl ? window.taxonomyTermWidgetAjax.ajaxurl : '';

		if ( ! ajaxurl || ! taxonomyTermId || '-1' === String( taxonomyTermId ) ) {
			return;
		}

		$.post( ajaxurl, {
			action: 'coder_taxonomy_term_widget_ajax',
			taxonomy_term_id: taxonomyTermId,
			taxonomy: taxonomy
		} ).done( function ( response ) {
			if ( response && response.success && response.data ) {
				window.location.replace( response.data );
			}
		} );
	} );
} )( jQuery );
