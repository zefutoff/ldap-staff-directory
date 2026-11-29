/**
 * Keep optional empty search parameters out of GET URLs.
 * All directory searches work without JavaScript.
 */
( function () {
	'use strict';
	document.addEventListener( 'DOMContentLoaded', function () {
		document.querySelectorAll( '.ldap-search-form' ).forEach( function ( form ) {
			form.addEventListener( 'formdata', function ( event ) {
				var value = event.formData.get( 'ldap_search' );
				if ( typeof value === 'string' && '' === value.trim() ) {
					event.formData.delete( 'ldap_search' );
				}
			} );
		} );
	} );
} () );
