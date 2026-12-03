/** Browser interaction regression tests with a small DOM/fetch fixture. */
const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const test = require( 'node:test' );
const vm = require( 'node:vm' );
const source = fs.readFileSync( path.join( __dirname, '../../public/js/directory.js' ), 'utf8' );

function element( properties = {} ) {
	const events = new Map();
	const attrs = new Map();
	const classes = new Set();
	return {
		...properties,
		classList: { contains: c => classes.has( c ), add: c => classes.add( c ) },
		addEventListener: ( name, callback ) => events.set( name, callback ),
		fire: ( name, event = {} ) => events.get( name )?.( event ),
		setAttribute: ( name, value ) => attrs.set( name, value ),
		removeAttribute: name => attrs.delete( name ),
		getAttribute: name => attrs.get( name )
	};
}

function fixture( live = true, count = 1 ) {
	const requests = [];
	const history = [];
	const timers = new Map();
	let nextTimer = 0;
	const widgets = Array.from( { length: count }, ( _, i ) => {
		const input = element( { value: '', focus() { this.focused = true; } } );
		const clear = element( { hidden: true } );
		const results = element( { childNodes: [ 'initial-' + i ], replaceChildren( ...nodes ) { this.childNodes = nodes; } } );
		const status = element( { hidden: true, dataset: { ldapLoading: 'Loading', ldapError: 'Search unavailable' } } );
		const form = element( {
			action: 'https://example.test/?page_id=123',
			dataset: { ldapLive: live ? '1' : '0' },
			input,
			querySelector: selector => selector === '[name="ldap_search"]' ? input : clear
		} );
		const wrap = element( {
			dataset: { ldapInstance: 'instance-' + i },
			querySelector: selector => ( { '.ldap-search-form': form, '.ldap-directory-results': results, '.ldap-search-status': status } )[ selector ]
		} );
		return { input, clear, results, status, form, wrap };
	} );
	const document = {
		readyState: 'complete',
		querySelectorAll: selector => selector.startsWith( '.ldap-directory-wrap' ) ? widgets.map( w => w.wrap ) : widgets.filter( w => w.form.dataset.ldapLive === '1' ).map( w => w.form ),
		importNode: node => node
	};
	const window = {
		location: new URL( 'https://example.test/?page_id=123' ),
		history: { state: null, replaceState: ( _, __, url ) => history.push( url ) },
		AbortController,
		setTimeout: callback => { timers.set( ++nextTimer, callback ); return nextTimer; },
		clearTimeout: id => timers.delete( id ),
		fetch: ( url, options ) => new Promise( ( resolve, reject ) => requests.push( { url, options, resolve, reject } ) )
	};
	class FormData {
		constructor( form ) { return [ [ 'page_id', '123' ], [ 'ldap_search', form.input.value ] ]; }
	}
	class DOMParser {
		parseFromString( html ) {
			return { querySelectorAll: () => JSON.parse( html ).map( item => ( {
				dataset: { ldapInstance: item.id },
				querySelector: () => ( { childNodes: [ item.content ] } )
			} ) ) };
		}
	}
	vm.runInNewContext( source, { document, window, URL, URLSearchParams, FormData, DOMParser } );
	return {
		widgets, requests, history,
		flushTimers() { for ( const [ id, cb ] of [ ...timers ] ) { timers.delete( id ); cb(); } },
		respond( request, items ) { request.resolve( { ok: true, url: request.url, text: async () => JSON.stringify( items ) } ); }
	};
}

const tick = () => new Promise( resolve => setImmediate( resolve ) );

test( 'typing is debounced, keeps the page ID and replaces only results', async () => {
	const f = fixture();
	const w = f.widgets[0];
	w.input.value = 'ma'; w.input.fire( 'input' );
	w.input.value = 'martin'; w.input.fire( 'input' );
	assert.equal( f.requests.length, 0 );
	assert.equal( w.clear.hidden, false );
	f.flushTimers();
	assert.equal( f.requests.length, 1 );
	assert.equal( new URL( f.requests[0].url ).searchParams.get( 'page_id' ), '123' );
	assert.equal( new URL( f.requests[0].url ).searchParams.get( 'ldap_search' ), 'martin' );
	assert.equal( w.results.getAttribute( 'aria-busy' ), 'true' );
	f.respond( f.requests[0], [ { id: 'instance-0', content: 'Martin' } ] );
	await tick();
	assert.deepEqual( w.results.childNodes, [ 'Martin' ] );
	assert.equal( w.results.getAttribute( 'aria-busy' ), undefined );
	assert.equal( f.history.length, 1 );
	assert.equal( w.input.value, 'martin' );
} );

test( 'clearing fetches the empty state immediately and restores focus', async () => {
	const f = fixture();
	const w = f.widgets[0];
	w.input.value = 'finance'; w.input.fire( 'input' ); f.flushTimers();
	w.clear.fire( 'click' );
	assert.equal( f.requests.length, 2 );
	assert.equal( f.requests[0].options.signal.aborted, true );
	assert.equal( new URL( f.requests[1].url ).searchParams.has( 'ldap_search' ), false );
	assert.equal( w.clear.hidden, true );
	assert.equal( w.input.focused, true );
	f.respond( f.requests[1], [ { id: 'instance-0', content: 'all departments' } ] );
	await tick();
	f.respond( f.requests[0], [ { id: 'instance-0', content: 'stale' } ] );
	await tick();
	assert.deepEqual( w.results.childNodes, [ 'all departments' ] );
} );

test( 'redirect-only form does not fetch or prevent navigation', () => {
	const f = fixture( false );
	const w = f.widgets[0];
	w.input.value = 'martin'; w.input.fire( 'input' ); f.flushTimers();
	let prevented = false;
	w.form.fire( 'submit', { preventDefault() { prevented = true; } } );
	w.clear.fire( 'click' );
	assert.equal( f.requests.length, 0 );
	assert.equal( prevented, false );
	assert.equal( w.input.value, '' );
} );

test( 'a failed request leaves the normal submit fallback available', async () => {
	const f = fixture();
	const w = f.widgets[0];
	w.input.value = 'martin'; w.input.fire( 'input' ); f.flushTimers();
	f.requests[0].reject( new Error( 'offline' ) ); await tick();
	assert.equal( w.status.hidden, false );
	assert.equal( w.status.textContent, 'Search unavailable' );
	assert.deepEqual( w.results.childNodes, [ 'initial-0' ] );
	let prevented = false;
	w.form.fire( 'submit', { preventDefault() { prevented = true; } } );
	assert.equal( prevented, false );
} );

test( 'several independent widgets update only the matching instance', async () => {
	const f = fixture( true, 2 );
	const [ first, second ] = f.widgets;
	second.input.value = 'martin'; second.input.fire( 'input' ); f.flushTimers();
	f.respond( f.requests[0], [ { id: 'instance-0', content: 'other' }, { id: 'instance-1', content: 'matched' } ] );
	await tick();
	assert.deepEqual( first.results.childNodes, [ 'initial-0' ] );
	assert.deepEqual( second.results.childNodes, [ 'matched' ] );
	assert.equal( f.history.length, 0 );
} );

test( 'input method composition waits for the completed text', () => {
	const f = fixture();
	const w = f.widgets[0];
	w.input.fire( 'compositionstart' );
	w.input.value = 'e'; w.input.fire( 'input', { isComposing: true } ); f.flushTimers();
	assert.equal( f.requests.length, 0 );
	w.input.value = 'é'; w.input.fire( 'compositionend' ); f.flushTimers();
	assert.equal( new URL( f.requests[0].url ).searchParams.get( 'ldap_search' ), 'é' );
} );
