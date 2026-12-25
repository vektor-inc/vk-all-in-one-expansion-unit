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
