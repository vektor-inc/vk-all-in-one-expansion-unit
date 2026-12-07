/**
 * issue #1577 の確認テスト（assets/_js/master.js の snsCount）
 * Tests for issue #1577 ( snsCount in assets/_js/master.js ).
 *
 * はてなと Facebook の件数取得が、それぞれの件数欄と設定に応じて独立して動くことを確かめる。
 * Checks that the Hatena and Facebook counts are fetched independently,
 * according to their own count elements and settings.
 *
 * ブラウザの代わりに window・document・fetch を差し替えて master.js を実行し、
 * 問い合わせた URL と件数欄に入った値を見る。
 * Runs master.js with stubbed window, document and fetch instead of a browser,
 * and checks the requested URLs and the values put into the count elements.
 *
 * 実行方法 / How to run: node --test tests/js/test-sns-count.js
 */
const { test } = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const vm = require( 'node:vm' );

const MASTER_JS = path.resolve( __dirname, '../../assets/_js/master.js' );
const PAGE_URL = 'https://example.com/sample-post/';
const HATENA_ENTRY = 'https://example.com/wp-json/vk_ex_unit/v1/hatena_entry/';
const FACEBOOK_ENTRY =
	'https://example.com/wp-json/vk_ex_unit/v1/facebook_entry/';
const HATENA_COUNT = 3;
const FACEBOOK_COUNT = 5;

// GET で問い合わせるときの URL（master.js と同じく / を -#- に置き換えて付ける）
// URLs for GET requests ( "/" is replaced with "-#-" as in master.js ).
const ENCODED_PAGE_URL = encodeURIComponent( PAGE_URL.replace( /\//g, '-#-' ) );
const HATENA_GET_URL = HATENA_ENTRY + ENCODED_PAGE_URL;
const FACEBOOK_GET_URL = FACEBOOK_ENTRY + ENCODED_PAGE_URL;

/**
 * 問い合わせ先の URL に応じた件数を返す。
 * Returns the count for the requested URL.
 *
 * @param {string} url 問い合わせ先の URL / Requested URL.
 * @return {Object} 応答の本文 / Response body.
 */
function respondWithCount( url ) {
	return {
		count: url.startsWith( HATENA_ENTRY ) ? HATENA_COUNT : FACEBOOK_COUNT,
	};
}

/**
 * 件数欄の代わりのオブジェクトを作る。
 * Creates objects that stand in for the count elements.
 *
 * @param {number} count 作る数 / Number of elements.
 * @return {Object[]} 件数欄 / Count elements.
 */
function createElements( count ) {
	return Array.from( { length: count }, () => ( { textContent: '' } ) );
}

/**
 * window・document・fetch を差し替えて master.js を実行し、load の処理が終わるまで待つ。
 * Runs master.js with stubbed window, document and fetch, and waits for the load handler to finish.
 *
 * @param {Object}   args
 * @param {number}   args.hatenaElements   はてなの件数欄の数 / Number of Hatena count elements.
 * @param {number}   args.facebookElements Facebook の件数欄の数 / Number of Facebook count elements.
 * @param {Object}   args.options          vkExOpt に上書きする値 / Values that override vkExOpt.
 * @param {Function} args.respond          URL から応答の本文を返す関数 / Returns the response body for a URL.
 * @return {Promise<Object>} 問い合わせの一覧と、各件数欄の値 / Requests made and the values of the count elements.
 */
async function runSnsCount( {
	hatenaElements = 0,
	facebookElements = 0,
	options = {},
	respond = respondWithCount,
} ) {
	// 件数欄と問い合わせの記録を用意する
	// Prepare the count elements and the request log.
	const elementsByClass = {
		veu_count_sns_hb: createElements( hatenaElements ),
		veu_count_sns_fb: createElements( facebookElements ),
	};
	const requests = [];
	let loadHandler = null;

	// master.js が参照するブラウザの値を差し替える
	// Stub the browser values that master.js refers to.
	const sandbox = {
		window: {
			addEventListener: ( type, handler ) => {
				if ( type === 'load' ) {
					loadHandler = handler;
				}
			},
		},
		document: {
			getElementsByClassName: ( className ) =>
				elementsByClass[ className ] || [],
			querySelectorAll: () => [],
		},
		location: { href: PAGE_URL },
		vkExOpt: {
			hatena_entry: HATENA_ENTRY,
			facebook_entry: FACEBOOK_ENTRY,
			facebook_count_enable: true,
			entry_count: true,
			entry_from_post: false,
			...options,
		},
		fetch: ( url, param ) => {
			requests.push( { url, param } );
			return Promise.resolve( {
				ok: true,
				json: () => Promise.resolve( respond( url ) ),
			} );
		},
	};
	vm.runInNewContext( fs.readFileSync( MASTER_JS, 'utf8' ), sandbox );

	// ページの読み込み完了を再現し、fetch の後の処理がすべて終わるまで待つ
	// Simulate the page load, then wait until every callback after fetch has run.
	assert.equal( typeof loadHandler, 'function' );
	loadHandler();
	await new Promise( ( resolve ) => setImmediate( resolve ) );

	return {
		requests,
		hatena: elementsByClass.veu_count_sns_hb.map(
			( elm ) => elm.textContent
		),
		facebook: elementsByClass.veu_count_sns_fb.map(
			( elm ) => elm.textContent
		),
	};
}

test( 'はてなだけ表示: はてなだけに問い合わせて件数を表示する', async () => {
	const result = await runSnsCount( { hatenaElements: 1 } );

	// Facebook の件数取得は有効でも、件数欄が無いので Facebook には問い合わせない
	// Facebook counts are enabled, but there is no Facebook count element, so Facebook is not requested.
	assert.deepEqual(
		result.requests.map( ( request ) => request.url ),
		[ HATENA_GET_URL ]
	);
	assert.equal( result.requests[ 0 ].param.method, 'GET' );
	assert.deepEqual( result.hatena, [ HATENA_COUNT ] );
} );

test( 'Facebook だけ表示: はてなの件数欄が無くても Facebook に問い合わせて件数を表示する', async () => {
	const result = await runSnsCount( { facebookElements: 1 } );

	assert.deepEqual(
		result.requests.map( ( request ) => request.url ),
		[ FACEBOOK_GET_URL ]
	);
	assert.deepEqual( result.facebook, [ FACEBOOK_COUNT ] );
} );

test( '両方表示: 両方に問い合わせてそれぞれの件数を表示する', async () => {
	const result = await runSnsCount( {
		hatenaElements: 2,
		facebookElements: 2,
	} );

	assert.deepEqual(
		result.requests.map( ( request ) => request.url ),
		[ HATENA_GET_URL, FACEBOOK_GET_URL ]
	);
	assert.deepEqual( result.hatena, [ HATENA_COUNT, HATENA_COUNT ] );
	assert.deepEqual( result.facebook, [ FACEBOOK_COUNT, FACEBOOK_COUNT ] );
} );

test( 'どちらも表示しない: どこにも問い合わせない', async () => {
	const result = await runSnsCount( {} );

	assert.equal( result.requests.length, 0 );
} );

test( 'Facebook の件数取得が無効: Facebook の件数欄があっても Facebook には問い合わせない', async () => {
	const result = await runSnsCount( {
		hatenaElements: 1,
		facebookElements: 1,
		options: { facebook_count_enable: false },
	} );

	assert.deepEqual(
		result.requests.map( ( request ) => request.url ),
		[ HATENA_GET_URL ]
	);
	assert.deepEqual( result.hatena, [ HATENA_COUNT ] );
	assert.deepEqual( result.facebook, [ '' ] );
} );

test( 'シェア数の表示が無効: 件数欄があってもどこにも問い合わせない', async () => {
	const result = await runSnsCount( {
		hatenaElements: 1,
		facebookElements: 1,
		options: { entry_count: false },
	} );

	assert.equal( result.requests.length, 0 );
	assert.deepEqual( result.hatena, [ '' ] );
	assert.deepEqual( result.facebook, [ '' ] );
} );

test( 'POST で取得する設定: ページの URL を本文に入れて両方に POST する', async () => {
	const result = await runSnsCount( {
		hatenaElements: 1,
		facebookElements: 1,
		options: { entry_from_post: true },
	} );

	assert.deepEqual(
		result.requests.map( ( request ) => request.url ),
		[ HATENA_ENTRY, FACEBOOK_ENTRY ]
	);
	result.requests.forEach( ( request ) => {
		assert.equal( request.param.method, 'POST' );
		assert.deepEqual( JSON.parse( request.param.body ), {
			linkurl: PAGE_URL,
		} );
	} );
	assert.deepEqual( result.hatena, [ HATENA_COUNT ] );
	assert.deepEqual( result.facebook, [ FACEBOOK_COUNT ] );
} );

test( '応答に件数が無い: 件数欄を書き換えない', async () => {
	const result = await runSnsCount( {
		hatenaElements: 1,
		facebookElements: 1,
		respond: () => ( {} ),
	} );

	assert.equal( result.requests.length, 2 );
	assert.deepEqual( result.hatena, [ '' ] );
	assert.deepEqual( result.facebook, [ '' ] );
} );
