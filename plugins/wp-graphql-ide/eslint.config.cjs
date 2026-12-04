/**
 * ESLint flat config for wp-graphql-ide. Extends `@wordpress/scripts` and relaxes
 * rules for existing code (console, JSDoc, browser globals, activeElement, etc.).
 *
 * Migrated from .eslintrc.js / .eslintignore: ESLint 10 (bundled with
 * `@wordpress/scripts` 32+) no longer reads either file.
 */
const wpScriptsConfig = require('@wordpress/scripts/config/eslint.config.cjs');
const jestPlugin = require('eslint-plugin-jest');
const globals = require('globals');

/**
 * The wp-scripts default config lints unit tests with the Vitest plugin
 * (wp-scripts 36+ runs `test-unit-js` on Vitest), but tests/unit runs on Jest.
 * Drop the Vitest entries and lint the same files with the Jest plugin, as
 * wp-scripts did before 36.
 *
 * @param {Object} entry A flat config entry.
 * @return {boolean} Whether the entry belongs to the Vitest unit-test config.
 */
const isVitestEntry = (entry) =>
	Boolean(entry.plugins?.vitest) ||
	Object.keys(entry.rules || {}).some((rule) => rule.startsWith('vitest/'));

/**
 * `jsdoc/no-undefined-types` with `JSX` added to the upstream defined types, so
 * `@return {JSX.Element}` keeps passing: eslint-plugin-jsdoc 64 (bundled since
 * wp-scripts 32) checks namespaced types that the old version skipped.
 */
const noUndefinedTypes = wpScriptsConfig
	.map((entry) => entry.rules?.['jsdoc/no-undefined-types'])
	.filter(Boolean)
	.pop();

/**
 * ESLint 9 changed `no-unused-vars` to report unused `catch` bindings by
 * default (`caughtErrors: 'all'`). Keep the pre-upgrade behavior.
 */
const unusedVarsOptions = {
	ignoreRestSiblings: true,
	caughtErrors: 'none',
};

module.exports = [
	{
		ignores: [
			'tests/_output/**',
			'build/**',
			'coverage/**',
			'plugins/*/build/**',
			'vendor/**',
		],
	},
	...wpScriptsConfig.filter((entry) => !isVitestEntry(entry)),
	{
		files: ['**/@(test|__tests__)/**/*.js', '**/?(*.)test.js'],
		...jestPlugin.configs['flat/recommended'],
	},
	{
		rules: {
			'no-unused-vars': ['error', unusedVarsOptions],
			...(noUndefinedTypes && {
				'jsdoc/no-undefined-types': [
					noUndefinedTypes[0],
					{
						...noUndefinedTypes[1],
						definedTypes: [
							...(noUndefinedTypes[1]?.definedTypes || []),
							'JSX',
						],
					},
				],
			}),
		},
	},
	{
		files: ['src/**/*.js', 'src/**/*.jsx'],
		languageOptions: {
			globals: {
				MutationObserver: 'readonly',
			},
		},
		rules: {
			'no-console': 'off',
			'jsdoc/require-returns-description': 'off',
			'@wordpress/no-global-active-element': 'off',
		},
	},
	{
		files: ['bin/**/*.js', 'webpack.config.js'],
		rules: {
			'no-console': 'off',
			'import/no-extraneous-dependencies': 'off',
		},
	},
	{
		files: ['plugins/**/src/**/*.js', 'plugins/**/src/**/*.jsx'],
		languageOptions: {
			globals: {
				HTMLTextAreaElement: 'readonly',
			},
		},
		rules: {
			'no-console': 'off',
			'import/no-extraneous-dependencies': 'off',
			'jsx-a11y/click-events-have-key-events': 'off',
			'jsx-a11y/no-static-element-interactions': 'off',
			'@wordpress/no-global-active-element': 'off',
			'no-unused-vars': [
				'error',
				{
					...unusedVarsOptions,
					argsIgnorePattern: '^_',
					varsIgnorePattern: '^_',
				},
			],
		},
	},
	{
		files: ['tests-examples/**/*.js'],
		languageOptions: {
			globals: {
				...globals.node,
				...globals.browser,
				localStorage: 'readonly',
			},
		},
	},
	{
		files: ['tests/e2e/**/*.js'],
		languageOptions: {
			globals: {
				...globals.node,
				...globals.browser,
				expect: 'readonly',
				localStorage: 'readonly',
				navigator: 'readonly',
			},
		},
		rules: {
			'no-console': 'off',
			'no-duplicate-imports': 'off',
			'no-unused-vars': [
				'error',
				{
					...unusedVarsOptions,
					argsIgnorePattern: '^_',
					varsIgnorePattern: '^_',
				},
			],
			'import/no-extraneous-dependencies': 'off',
			'jsdoc/check-param-names': 'off',
			'jsdoc/require-param-type': 'off',
			'jsdoc/require-returns-description': 'off',
		},
	},
	{
		files: ['tests/unit/**/*.js'],
		languageOptions: {
			globals: {
				...globals.browser,
			},
		},
		rules: {
			'jest/expect-expect': 'off',
			'jest/no-disabled-tests': 'off',
		},
	},
];
