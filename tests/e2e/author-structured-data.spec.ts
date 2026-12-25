import { test, expect } from '@playwright/test';
import { login } from './utils/auth';

// メディアのフォーカス復帰は実際の画面で検証する（#1523）。
test( 'Author image picker returns focus and URL input updates preview', async ( {
	page,
} ) => {
	await login( page );
	await page.goto( '/wp-admin/profile.php' );
	const input = page.locator( '#veu_author_image_url' );
	await input.fill( 'https://example.com/author.jpg' );
	await expect( page.locator( '#veu-author-image-preview' ) ).toHaveAttribute(
		'src',
		'https://example.com/author.jpg'
	);
	const button = page.locator( '.veu-author-select-image' );
	await button.click();
	const modal = page.locator( '.media-modal' );
	await expect( modal ).toBeVisible();
	await modal.locator( '.media-modal-close' ).click();
	await expect( button ).toBeFocused();
	await input.fill( '' );
	await expect( page.locator( '#veu-author-image-preview' ) ).toBeHidden();
} );

// レイアウトはブラウザで検証し、長い不正入力による横あふれを防ぐ。
test( 'Author fields keep notices and image controls within the viewport', async ( {
	page,
} ) => {
	await login( page );
	await page.goto( '/wp-admin/profile.php' );
	const sameAs = page.locator( '#author_sameAs' );
	const original = await sameAs.inputValue();
	try {
		await sameAs.fill( 'x'.repeat( 200 ) );
		await page.locator( '#submit' ).click();
		// Exclude core update nags and unrelated plugin notices.
		// 本体の更新案内と他プラグインの通知を除外する。
		const notice = page
			.locator( '.notice-warning:not(.update-nag)' )
			.filter( { hasText: 'sameAs' } );
		await expect( notice ).toContainText( 'x'.repeat( 200 ) );
		for ( const width of [ 375, 1280 ] ) {
			await page.setViewportSize( { width, height: 900 } );
			expect(
				await page.evaluate(
					() => document.documentElement.scrollWidth
				)
			).toBeLessThanOrEqual( width );
			const input = await page
				.locator( '#veu_author_image_url' )
				.boundingBox();
			const button = await page
				.locator( '.veu-author-select-image' )
				.boundingBox();
			expect( input ).not.toBeNull();
			expect( button ).not.toBeNull();
			const gap = button!.y - input!.y - input!.height;
			expect( gap ).toBeGreaterThanOrEqual( 8 );
			expect( gap ).toBeLessThanOrEqual( 12 );
		}
	} finally {
		await sameAs.fill( original );
		await page.locator( '#submit' ).click();
	}
} );
