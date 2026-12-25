const defaultConfig = require( '@wordpress/scripts/config/eslint.config.cjs' );

module.exports = [
	...defaultConfig,
	{ ignores: [ '**/build/**', 'library/**', 'languages/**', 'temp/**' ] },
	{
		settings: {
			// Allow only used packages supplied by WordPress so misspelled names are detected.
			// WordPress 本体が提供する使用中のパッケージだけを許可し、誤った名前は検出する。
			'import/core-modules': [
				'@wordpress/block-editor',
				'@wordpress/blocks',
				'@wordpress/components',
				'@wordpress/core-data',
				'@wordpress/data',
				'@wordpress/editor',
				'@wordpress/element',
				'@wordpress/i18n',
				'@wordpress/plugins',
				'@wordpress/server-side-render',
			],
		},
		rules: {
			camelcase: 'off',
		},
	},
];
