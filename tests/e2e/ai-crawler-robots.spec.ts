import { test as base, expect } from '@playwright/test';
import { runWpCli } from './utils/wp-cli';
import { login } from './utils/auth';
import { saveAdminSettings } from './utils/admin-settings';

// パーマリンクの準備に失敗した場合も、DB と実ファイルをそれぞれ復元する。
const test = base.extend< { robotsPermalinks: void } >( {
	robotsPermalinks: [
		async ( {}, use ) => {
			const original = JSON.parse(
				runWpCli( [
					'eval',
					`
			echo json_encode( array(
				'permalink' => get_option( 'permalink_structure', null ),
				'htaccess' => file_exists( ABSPATH . '.htaccess' ) ? base64_encode( file_get_contents( ABSPATH . '.htaccess' ) ) : null,
			) );
		`,
				] )
			);
			try {
				runWpCli( [
					'rewrite',
					'structure',
					'/%postname%/',
					'--hard',
				] );
				await use();
			} finally {
				try {
					if ( original.permalink === null ) {
						runWpCli( [
							'option',
							'delete',
							'permalink_structure',
						] );
					} else {
						runWpCli( [
							'option',
							'update',
							'permalink_structure',
							original.permalink,
						] );
					}
					runWpCli( [ 'rewrite', 'flush' ] );
				} finally {
					const content = original.htaccess;
					runWpCli( [
						'eval',
						content === null
							? "if ( file_exists( ABSPATH . '.htaccess' ) && ! unlink( ABSPATH . '.htaccess' ) ) { throw new Exception( 'Cannot remove .htaccess' ); }"
							: `if ( false === file_put_contents( ABSPATH . '.htaccess', base64_decode( '${ content }' ) ) ) { throw new Exception( 'Cannot restore .htaccess' ); }`,
					] );
				}
			}
		},
		{ auto: true },
	],
} );

test( 'AI crawler blocking is added and removed through settings', async ( {
	page,
	request,
} ) => {
	await login( page );
	await page.goto( '/wp-admin/admin.php?page=vkExUnit_main_setting' );
	const section = page.locator( '.sectionBox' ).filter( {
		has: page.locator( 'input[name="vkExUnit_ai_crawler_robots[gptbot]"]' ),
	} );
	const checkboxes = section.locator( 'input[type="checkbox"]' );
	const original = await checkboxes.evaluateAll( ( inputs ) =>
		inputs.map( ( input ) => ( input as HTMLInputElement ).checked )
	);
	const robots = async () => {
		const response = await request.get( '/robots.txt' );
		expect( response.status() ).toBe( 200 );
		const content = await response.text();
		expect( content ).toMatch( /^User-agent: \*\r?$/m );
		return content;
	};
	try {
		for ( const checkbox of await checkboxes.all() ) {
			await checkbox.uncheck();
		}
		await saveAdminSettings(
			page,
			section.locator( 'input[type="submit"]' )
		);
		const baseline = await robots();
		await section
			.locator( 'input[name="vkExUnit_ai_crawler_robots[gptbot]"]' )
			.check();
		await saveAdminSettings(
			page,
			section.locator( 'input[type="submit"]' )
		);
		const blocked = await robots();
		expect( blocked ).toBe(
			baseline + '\n\nUser-agent: GPTBot\nDisallow: /\n\n'
		);
		await section
			.locator( 'input[name="vkExUnit_ai_crawler_robots[gptbot]"]' )
			.uncheck();
		await saveAdminSettings(
			page,
			section.locator( 'input[type="submit"]' )
		);
		expect( await robots() ).toBe( baseline );
	} finally {
		for ( const [ index, checkbox ] of (
			await checkboxes.all()
		).entries() ) {
			await checkbox.setChecked( original[ index ] );
		}
		await saveAdminSettings(
			page,
			section.locator( 'input[type="submit"]' )
		);
	}
} );
