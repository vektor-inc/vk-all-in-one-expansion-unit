import { test, expect } from '@playwright/test';
import { login } from './utils/auth';
import { saveAdminSettings } from './utils/admin-settings';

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
	const robots = () =>
		request.get( '/robots.txt' ).then( ( response ) => response.text() );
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
