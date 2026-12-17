/**
 * ESLint flat config for wp-graphql. Extends `@wordpress/scripts` and adds globals/rules
 * for the GraphiQL packages (runtime-injected globals, relaxed JSDoc to match existing code).
 *
 * Migrated from .eslintrc.js / .eslintignore: ESLint 10 (bundled with
 * `@wordpress/scripts` 32+) no longer reads either file.
 */
const wpScriptsConfig = require('@wordpress/scripts/config/eslint.config.cjs');
const jestPlugin = require('eslint-plugin-jest');
const globals = require('globals');

/**
 * Whether a rule setting turns the rule on.
 *
 * Used by isVitestEntry() below. eslint-config-prettier 10.2+ turns off
 * Vitest's formatting rules, so the Prettier entries now mention `vitest/`
 * rules too, set to `'off'`. Only an entry that turns a `vitest/` rule on
 * belongs to the Vitest config.
 *
 * @param {string|number|Array} setting A rule setting, such as `'off'` or `['error', {}]`.
 * @return {boolean} False for `'off'` or `0`, true otherwise.
 */
const isRuleOn = (setting) => {
	const severity = Array.isArray(setting) ? setting[0] : setting;
	return severity !== 'off' && severity !== 0;
};

/**
 * The wp-scripts default config lints unit tests with the Vitest plugin
 * (wp-scripts 36+ runs `test-unit-js` on Vitest), but these tests run on Jest.
 * Drop the Vitest entries and lint the same files with the Jest plugin, as
 * wp-scripts did before 36.
 *
 * @param {Object} entry A flat config entry.
 * @return {boolean} Whether the entry belongs to the Vitest unit-test config.
 */
const isVitestEntry = (entry) =>
	Boolean(entry.plugins?.vitest) ||
	Object.entries(entry.rules || {}).some(
		([rule, setting]) => rule.startsWith('vitest/') && isRuleOn(setting)
	);

/**
 * `jsdoc/no-undefined-types` with `JSX` added to the upstream defined types, so
 * `@return {JSX.Element}` keeps passing: eslint-plugin-jsdoc 64 (bundled since
 * wp-scripts 32) checks namespaced types that the old version skipped.
 */
const noUndefinedTypes = wpScriptsConfig
	.map((entry) => entry.rules?.['jsdoc/no-undefined-types'])
	.filter(Boolean)
	.pop();

module.exports = [
	{
		ignores: ['tests/_output/**', 'build/**', 'coverage/**', 'vendor/**'],
	},
	...wpScriptsConfig.filter((entry) => !isVitestEntry(entry)),
	{
		files: ['**/@(test|__tests__)/**/*.js', '**/?(*.)test.js'],
		...jestPlugin.configs['flat/recommended'],
	},
	{
		rules: {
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
		files: ['packages/**/*.js', 'packages/**/*.jsx'],
		languageOptions: {
			globals: {
				history: 'readonly',
				wpGraphiQL: 'readonly',
				wpGraphiQLSettings: 'readonly',
				wpgraphqlExtensions: 'readonly',
			},
		},
		rules: {
			'array-callback-return': 'off',
			'import/no-extraneous-dependencies': 'off',
			'jest/expect-expect': 'off',
			'jest/no-conditional-expect': 'off',
			'jsx-a11y/click-events-have-key-events': 'off',
			'jsx-a11y/no-static-element-interactions': 'off',
			'jsdoc/check-alignment': 'off',
			'jsdoc/check-line-alignment': 'off',
			'jsdoc/check-param-names': 'off',
			'jsdoc/check-tag-names': 'off',
			'jsdoc/multiline-blocks': 'off',
			'jsdoc/no-multi-asterisks': 'off',
			'jsdoc/require-param': 'off',
			'jsdoc/require-param-type': 'off',
			'jsdoc/require-returns': 'off',
			'jsdoc/require-returns-description': 'off',
			'jsdoc/require-returns-type': 'off',
			'no-nested-ternary': 'off',
			'no-shadow': 'off',
			'no-unused-expressions': 'off',
			'no-unused-vars': 'off',
			eqeqeq: 'off',
			'react/jsx-key': 'off',
			'react/no-unescaped-entities': 'off',
			camelcase: 'off',
			'no-console': 'off',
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
			},
		},
		rules: {
			'import/no-extraneous-dependencies': 'off',
			'no-unused-vars': [
				'error',
				{ argsIgnorePattern: '^_', varsIgnorePattern: '^_' },
			],
		},
	},
];
