/**
 * ESLint flat config: the `@wordpress/scripts` defaults plus the repo ignores.
 */
const wpConfig = require( '@wordpress/scripts/config/eslint.config.cjs' );

module.exports = [
	{
		ignores: [
			'**/vendor/**',
			'**/node_modules/**',
			'**/build/**',
			'coverage/**',
			// Deliberately bad code for bin/gate-proof.sh; never part of a normal run.
			'tests/gate-fixtures/**',
		],
	},
	...wpConfig,
	{
		files: [ 'bin/**/*.mjs' ],
		languageOptions: {
			globals: {
				console: 'readonly',
				process: 'readonly',
			},
		},
		rules: {
			// Command line scripts report to the console.
			'no-console': 'off',
		},
	},
	{
		// Admin apps render every value as text (SR-CORE-22): no raw HTML sinks.
		files: [ 'plugins/*/admin/**/*.js' ],
		rules: {
			'react/no-danger': 'error',
			'no-restricted-syntax': [
				'error',
				{
					selector:
						'AssignmentExpression > MemberExpression.left[property.name=/^(innerHTML|outerHTML)$/]',
					message:
						'Do not write HTML strings into the DOM (SR-CORE-22).',
				},
				{
					selector:
						"CallExpression[callee.property.name='insertAdjacentHTML']",
					message:
						'Do not write HTML strings into the DOM (SR-CORE-22).',
				},
			],
		},
	},
];
