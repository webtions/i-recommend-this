/**
 * Unit tests for assets/js/irecommendthis.js.
 *
 * @jest-environment jsdom
 */

const $ = require( 'jquery' );

global.$ = $;
global.jQuery = $;
window.$ = $;
window.jQuery = $;

const SETTINGS = {
	ajaxurl: '/wp-admin/admin-ajax.php',
	nonce: 'abc123',
	options: JSON.stringify( { link_title_new: 'Like this Post', link_title_active: 'Unlike', hide_zero: '1' } ),
	removal_delay: 1, // 0 would fall back to 250 in the script.
};

/**
 * Button markup exactly as Themeist_IRecommendThis_Shortcodes::recommend() prints it.
 *
 * @param {number}  postId Post ID.
 * @param {boolean} active Whether the visitor already liked the post.
 * @param {number}  count  Current count.
 * @return {string} Markup.
 */
function buttonHtml( postId, active = false, count = 0 ) {
	const title = active ? 'Unlike' : 'Like this Post';
	const zero = 0 === count;
	const countAttrs = zero ? 'irecommendthis-count count-zero' : 'irecommendthis-count';
	const style = zero ? ' style="display: none;"' : '';
	const suffix = zero ? 'Like' : ( 1 === count ? 'Like' : 'Likes' );
	return (
		`<a href="#" class="irecommendthis${ active ? ' active' : '' } irecommendthis-post-${ postId }" ` +
		`data-post-id="${ postId }" data-like="Like this Post" data-unlike="Unlike" ` +
		`aria-label="${ title }" title="${ title }">` +
		`<span class="${ countAttrs }"${ style }>${ count }</span> <span class="irecommendthis-suffix">${ suffix }</span></a>`
	);
}

/**
 * Server HTML returned by the AJAX endpoint (processor::generate_count_html).
 *
 * @param {number} count Count after the action.
 * @return {string} Markup.
 */
function serverHtml( count ) {
	const zero = 0 === count;
	return (
		`<span class="irecommendthis-count${ zero ? ' count-zero' : '' }"${ zero ? ' style="display: none;"' : '' }>${ count }</span> ` +
		`<span class="irecommendthis-suffix">${ 1 === count ? 'Like' : 'Likes' }</span>`
	);
}

const tick = ( ms = 0 ) => new Promise( ( resolve ) => setTimeout( resolve, ms ) );

let requests;
let ajaxSpy;

/**
 * Load the plugin script against the current DOM.
 *
 * @param {Object} settings Localized settings.
 */
async function loadScript( settings = SETTINGS ) {
	window.irecommendthis = { ...settings };
	global.irecommendthis = window.irecommendthis;
	jest.isolateModules( () => {
		require( '../irecommendthis.js' );
	} );
	await tick( 20 ); // Nested jQuery ready callbacks run asynchronously.
}

/**
 * Make $.ajax a controllable fake. Each call is queued; the test settles it.
 */
function mockAjax() {
	requests = [];
	ajaxSpy = jest.spyOn( $, 'ajax' ).mockImplementation( ( opts ) => {
		requests.push( opts );
		return {};
	} );
}

const respond = ( req, data ) => {
	req.success( data );
	req.complete();
};
const fail = ( req, xhr = {}, status = 'error', error = 'Internal Server Error' ) => {
	req.error( xhr, status, error );
	req.complete();
};

const btns = ( postId ) => $( `.irecommendthis[data-post-id="${ postId }"]` );

beforeEach( async () => {
	document.body.innerHTML =
		'<div id="a">' + buttonHtml( 301 ) + '</div>' +
		'<div id="b">' + buttonHtml( 301 ) + '</div>' +
		'<div id="c">' + buttonHtml( 301 ) + '</div>' +
		'<div id="other">' + buttonHtml( 302 ) + '</div>';
	mockAjax();
	jest.spyOn( console, 'error' ).mockImplementation( () => {} );
	await loadScript();
} );

afterEach( () => {
	$( document ).off( 'click' );
	jest.restoreAllMocks();
} );

describe( 'liking', () => {
	test( 'sends the expected request fields', () => {
		btns( 301 ).eq( 0 ).trigger( 'click' );

		expect( requests ).toHaveLength( 1 );
		expect( requests[ 0 ].url ).toBe( SETTINGS.ajaxurl );
		expect( requests[ 0 ].type ).toBe( 'POST' );
		expect( requests[ 0 ].data ).toMatchObject( {
			action: 'irecommendthis',
			recommend_id: 301,
			unrecommend: false,
			nonce: 'abc123',
		} );
	} );

	test( 'clicking any one of three buttons updates all three', () => {
		for ( const index of [ 0, 1, 2 ] ) {
			// Reset to a fresh page for each clicked button.
			document.body.innerHTML = '<div>' + buttonHtml( 301 ) + buttonHtml( 301 ) + buttonHtml( 301 ) + '</div>';
			requests.length = 0;

			btns( 301 ).eq( index ).trigger( 'click' );
			respond( requests[ 0 ], serverHtml( 1 ) );

			btns( 301 ).each( function () {
				const $b = $( this );
				expect( $b.hasClass( 'active' ) ).toBe( true );
				expect( $b.find( '.irecommendthis-count' ).text() ).toBe( '1' );
				expect( $b.find( '.irecommendthis-count' ).css( 'display' ) ).not.toBe( 'none' );
				expect( $b.attr( 'title' ) ).toBe( 'Unlike' );
				expect( $b.attr( 'aria-label' ) ).toBe( 'Unlike' );
			} );
		}
	} );

	test( 'a button for another post on the same page is untouched', () => {
		const before = $( '#other' ).html();
		btns( 301 ).eq( 0 ).trigger( 'click' );
		respond( requests[ 0 ], serverHtml( 1 ) );

		expect( $( '#other' ).html() ).toBe( before );
		expect( btns( 302 ).hasClass( 'active' ) ).toBe( false );
		expect( btns( 302 ).attr( 'title' ) ).toBe( 'Like this Post' );
	} );

	test( 'unliking from a different button resets all three', () => {
		btns( 301 ).eq( 0 ).trigger( 'click' );
		respond( requests[ 0 ], serverHtml( 1 ) );
		return tick( 5 ).then( () => {
			// Unlike using the third button.
			btns( 301 ).eq( 2 ).trigger( 'click' );
			expect( requests ).toHaveLength( 2 );
			expect( requests[ 1 ].data.unrecommend ).toBe( true );

			respond( requests[ 1 ], serverHtml( 0 ) );

			btns( 301 ).each( function () {
				const $b = $( this );
				expect( $b.hasClass( 'active' ) ).toBe( false );
				expect( $b.find( '.irecommendthis-count' ).text() ).toBe( '0' );
				// hide_zero is on, so the zero count stays hidden.
				expect( $b.find( '.irecommendthis-count' ).css( 'display' ) ).toBe( 'none' );
				expect( $b.attr( 'title' ) ).toBe( 'Like this Post' );
				expect( $b.attr( 'aria-label' ) ).toBe( 'Like this Post' );
			} );
		} );
	} );

	test( 'default titles come from settings when data attributes are missing', () => {
		document.body.innerHTML = '<a href="#" class="irecommendthis irecommendthis-post-9" data-post-id="9"><span class="irecommendthis-count">0</span></a>';
		$( '.irecommendthis' ).trigger( 'click' );
		respond( requests[ 0 ], serverHtml( 1 ) );
		expect( $( '.irecommendthis' ).attr( 'title' ) ).toBe( 'Unlike' );
	} );

	test( 'falls back to the class name when data-post-id is missing', () => {
		document.body.innerHTML = '<a href="#" class="irecommendthis irecommendthis-post-77"><span class="irecommendthis-count">0</span></a>';
		$( '.irecommendthis' ).trigger( 'click' );
		expect( requests[ 0 ].data.recommend_id ).toBe( '77' );
	} );

	test( 'prevents the default link action', () => {
		const event = $.Event( 'click' );
		btns( 301 ).eq( 0 ).trigger( event );
		expect( event.isDefaultPrevented() ).toBe( true );
	} );
} );

describe( 'repeat clicks', () => {
	test( 'a second click on the same button while pending sends only one request', () => {
		const $first = btns( 301 ).eq( 0 );
		$first.trigger( 'click' );
		$first.trigger( 'click' );
		$first.trigger( 'click' );
		expect( requests ).toHaveLength( 1 );
		expect( $first.hasClass( 'processing' ) ).toBe( true );
	} );

	test( 'the processing class is removed after the request completes', async () => {
		btns( 301 ).eq( 0 ).trigger( 'click' );
		respond( requests[ 0 ], serverHtml( 1 ) );
		await tick( 30 );
		expect( $( '.processing' ) ).toHaveLength( 0 );
	} );

	test( 'clicking a different button for the same post while pending sends only one request', () => {
		btns( 301 ).eq( 0 ).trigger( 'click' );
		btns( 301 ).eq( 1 ).trigger( 'click' );
		expect( requests ).toHaveLength( 1 );
	} );
} );

describe( 'failures', () => {
	test( 'a server error response (success:false) leaves the buttons unchanged and usable', async () => {
		const before = $( '#a' ).html();
		btns( 301 ).eq( 0 ).trigger( 'click' );
		respond( requests[ 0 ], { success: false, data: { message: 'Security check failed.', code: 'invalid_nonce' } } );
		await tick( 30 );

		expect( $( '#a' ).html().replace( ' processing', '' ) ).toBe( before );
		expect( btns( 301 ).hasClass( 'active' ) ).toBe( false );
		expect( $( '.processing' ) ).toHaveLength( 0 );

		// Usable again.
		btns( 301 ).eq( 0 ).trigger( 'click' );
		expect( requests ).toHaveLength( 2 );
	} );

	test( 'a failed ajax request leaves the buttons usable', async () => {
		const before = $( '#a' ).html();
		btns( 301 ).eq( 0 ).trigger( 'click' );
		fail( requests[ 0 ], { responseJSON: { data: 'boom' } } );
		await tick( 30 );

		expect( $( '#a' ).html().replace( ' processing', '' ) ).toBe( before );
		expect( btns( 301 ).hasClass( 'active' ) ).toBe( false );
		expect( $( '.processing' ) ).toHaveLength( 0 );

		btns( 301 ).eq( 0 ).trigger( 'click' );
		expect( requests ).toHaveLength( 2 );
	} );

	test( 'a button without a post id sends no request', () => {
		document.body.innerHTML = '<a href="#" class="irecommendthis"></a>';
		$( '.irecommendthis' ).trigger( 'click' );
		expect( requests ).toHaveLength( 0 );
	} );
} );
