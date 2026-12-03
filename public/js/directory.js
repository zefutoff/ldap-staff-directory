/**
 * Progressive enhancement for directory searches. Fetch the existing page
 * (with its normal access checks) and replace only this shortcode's results.
 */
( function () {
	'use strict';

	function init() {
		document.querySelectorAll( '.ldap-directory-wrap[data-ldap-instance]' ).forEach( function ( wrap ) {
			var form = wrap.querySelector( '.ldap-search-form' );
			if ( ! form || form.classList.contains( 'ldap-search-enhanced' ) ) {
				return;
			}

			var input = form.querySelector( '[name="ldap_search"]' );
			var clear = form.querySelector( '.ldap-search-clear' );
			var results = wrap.querySelector( '.ldap-directory-results' );
			var status = wrap.querySelector( '.ldap-search-status' );
			if ( ! input || ! clear || ! results || ! status ) {
				return;
			}

			var live = '1' === form.dataset.ldapLive && typeof window.fetch === 'function' && typeof window.AbortController === 'function';
			var timer;
			var controller;
			var generation = 0;
			var failed = false;
			var composing = false;

			function syncClear() {
				clear.hidden = '' === input.value;
			}

			function cancel() {
				window.clearTimeout( timer );
				if ( controller ) {
					controller.abort();
					controller = null;
				}
				generation++;
				results.removeAttribute( 'aria-busy' );
				status.hidden = true;
			}

			function searchUrl() {
				var url = new URL( form.action, window.location.href );
				var params = new URLSearchParams( new FormData( form ) );
				var query = input.value.trim();
				params.delete( 'ldap_page' );
				if ( query ) {
					params.set( 'ldap_search', query );
				} else {
					params.delete( 'ldap_search' );
				}
				url.search = params.toString();
				return url;
			}

			async function refresh( id ) {
				controller = new window.AbortController();
				var request = controller;
				results.setAttribute( 'aria-busy', 'true' );
				status.textContent = status.dataset.ldapLoading;
				status.hidden = false;

				try {
					var url = searchUrl();
					if ( url.origin !== window.location.origin ) {
						throw new Error( 'Unexpected search origin' );
					}
					var response = await window.fetch( url.href, {
						credentials: 'same-origin',
						cache: 'no-store',
						signal: request.signal,
						headers: { Accept: 'text/html' }
					} );
					if ( ! response.ok || new URL( response.url || url.href ).origin !== window.location.origin ) {
						throw new Error( 'Search response unavailable' );
					}
					var html = await response.text();
					if ( id !== generation ) {
						return;
					}
					var page = new DOMParser().parseFromString( html, 'text/html' );
					var remote = Array.from( page.querySelectorAll( '.ldap-directory-wrap[data-ldap-instance]' ) ).find( function ( candidate ) {
						return candidate.dataset.ldapInstance === wrap.dataset.ldapInstance;
					} );
					var incoming = remote && remote.querySelector( '.ldap-directory-results' );
					if ( ! incoming ) {
						throw new Error( 'Directory results not found' );
					}

					results.replaceChildren( ...Array.from( incoming.childNodes ).map( function ( node ) {
						return document.importNode( node, true );
					} ) );
					status.hidden = true;

					// With multiple independent search boxes, do not overwrite a shared URL.
					if ( 1 === document.querySelectorAll( '.ldap-search-form[data-ldap-live="1"]' ).length ) {
						try {
							window.history.replaceState( window.history.state, '', url.href );
						} catch ( error ) {
							// History is optional; the results are already updated.
						}
					}
				} catch ( error ) {
					if ( id !== generation || request.signal.aborted ) {
						return;
					}
					failed = true;
					status.textContent = status.dataset.ldapError;
					status.hidden = false;
				} finally {
					if ( id === generation ) {
						controller = null;
						results.removeAttribute( 'aria-busy' );
					}
				}
			}

			function schedule( immediate ) {
				cancel();
				failed = false;
				var id = generation;
				if ( immediate ) {
					refresh( id );
				} else {
					timer = window.setTimeout( function () { refresh( id ); }, 350 );
				}
			}

			form.classList.add( 'ldap-search-enhanced' );
			syncClear();
			clear.addEventListener( 'click', function () {
				input.value = '';
				input.focus();
				syncClear();
				if ( live ) {
					schedule( true );
				}
			} );

			input.addEventListener( 'input', function ( event ) {
				syncClear();
				if ( live && ! composing && ! event.isComposing ) {
					schedule( false );
				}
			} );

			// Redirect-only forms retain normal GET submission, even with JS enabled.
			if ( ! live ) {
				return;
			}

			input.addEventListener( 'compositionstart', function () {
				composing = true;
				cancel();
			} );
			input.addEventListener( 'compositionend', function () {
				composing = false;
				syncClear();
				schedule( false );
			} );

			form.addEventListener( 'submit', function ( event ) {
				// A failed live request can always fall back to regular page navigation.
				if ( ! failed ) {
					event.preventDefault();
					schedule( true );
				}
			} );
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} () );
