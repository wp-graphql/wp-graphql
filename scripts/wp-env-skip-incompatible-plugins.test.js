#!/usr/bin/env node

/**
 * Tests for wp-env-skip-incompatible-plugins.js
 *
 * Run with: node scripts/wp-env-skip-incompatible-plugins.test.js
 */

const fs = require('fs');
const os = require('os');
const path = require('path');
const assert = require('assert');
const { execFileSync } = require('child_process');
const {
	parseArgs,
	parseVersion,
	isLower,
	readRequiresAtLeast,
	requiresAtLeastForDir,
	buildOverride,
	plan,
} = require('./wp-env-skip-incompatible-plugins');

const SCRIPT_PATH = path.join(__dirname, 'wp-env-skip-incompatible-plugins.js');

let passed = 0;
function test(name, fn) {
	try {
		fn();
		passed++;
		console.log(`  ✓ ${name}`);
	} catch (error) {
		console.error(`  ✗ ${name}`);
		throw error;
	}
}

// A config shaped like the repo's .wp-env.json.
const CONFIG = {
	plugins: ['./plugins/core', './plugins/ide', './plugins/acf'],
	env: {
		development: { config: {} },
		tests: {
			plugins: [
				'./plugins/core',
				'./plugins/ide',
				'./plugins/acf',
				'./plugins/core/tests/e2e/plugins/spec',
			],
		},
	},
};
const REQUIRES = {
	'./plugins/core': '6.0',
	'./plugins/ide': '6.6',
	'./plugins/acf': '5.9',
};
const requiresFor = (source) => REQUIRES[source] || null;

console.log('wp-env-skip-incompatible-plugins');

test('parseArgs splits on the first "=" only', () => {
	assert.deepStrictEqual(
		parseArgs(['--out=a=b.json', '--plugin=core', 'x']),
		{
			out: 'a=b.json',
			plugin: 'core',
		}
	);
});

test('parseVersion accepts major.minor and major.minor.patch only', () => {
	assert.deepStrictEqual(parseVersion('6.5'), [6, 5, 0]);
	assert.deepStrictEqual(parseVersion(' 6.5.2 '), [6, 5, 2]);
	assert.strictEqual(parseVersion('trunk'), null);
	assert.strictEqual(parseVersion('6'), null);
	assert.strictEqual(parseVersion('6.5-beta1'), null);
});

test('isLower compares numerically, not as strings', () => {
	assert.strictEqual(isLower([6, 5, 0], [6, 6, 0]), true);
	assert.strictEqual(isLower([6, 10, 0], [6, 6, 0]), false);
	assert.strictEqual(isLower([6, 6, 0], [6, 6, 0]), false);
	assert.strictEqual(isLower([6, 6, 0], [6, 6, 1]), true);
});

test('readRequiresAtLeast reads the header in plugin-file and readme styles', () => {
	assert.strictEqual(
		readRequiresAtLeast(
			'<?php\n/**\n * Plugin Name: X\n * Requires at least: 6.6\n */'
		),
		'6.6'
	);
	assert.strictEqual(readRequiresAtLeast('Requires at least: 5.9\n'), '5.9');
	assert.strictEqual(readRequiresAtLeast('<?php\n// Plugin Name: X\n'), null);
});

test('below a plugin minimum: leaves it out of every list that has it', () => {
	const { override, skipped } = buildOverride(CONFIG, [6, 5, 0], requiresFor);
	assert.deepStrictEqual(override, {
		plugins: ['./plugins/core', './plugins/acf'],
		env: {
			tests: {
				plugins: [
					'./plugins/core',
					'./plugins/acf',
					'./plugins/core/tests/e2e/plugins/spec',
				],
			},
		},
	});
	assert.deepStrictEqual(skipped, [
		{ source: './plugins/ide', requires: '6.6' },
	]);
});

test('at the minimum: nothing changes', () => {
	const { override, skipped } = buildOverride(CONFIG, [6, 6, 0], requiresFor);
	assert.deepStrictEqual(override, {});
	assert.deepStrictEqual(skipped, []);
});

test('plan writes the override when a plugin is too new for the version', () => {
	const result = plan({
		plugin: 'core',
		wp: '6.5',
		config: CONFIG,
		requiresFor,
	});
	assert.strictEqual(result.action, 'write');
	assert.match(result.reason, /\.\/plugins\/ide \(requires 6\.6\)/);
});

test('plan gives distinct reasons for each no-op', () => {
	const trunk = plan({
		plugin: 'core',
		wp: 'trunk',
		config: CONFIG,
		requiresFor,
	});
	const compatible = plan({
		plugin: 'core',
		wp: '7.0',
		config: CONFIG,
		requiresFor,
	});
	assert.strictEqual(trunk.action, 'skip');
	assert.strictEqual(compatible.action, 'skip');
	assert.notStrictEqual(trunk.reason, compatible.reason);
});

test('plan fails when the plugin under test is the one left out', () => {
	const result = plan({
		plugin: 'ide',
		wp: '6.5',
		config: CONFIG,
		requiresFor,
	});
	assert.strictEqual(result.action, 'fail');
	assert.match(
		result.reason,
		/ide requires WordPress 6\.6, but this job runs 6\.5/
	);
});

test('plan fails on a missing plugin, a missing version or a malformed version', () => {
	assert.strictEqual(
		plan({ wp: '6.5', config: CONFIG, requiresFor }).action,
		'fail'
	);
	assert.strictEqual(
		plan({ plugin: 'core', wp: '', config: CONFIG, requiresFor }).action,
		'fail'
	);
	assert.strictEqual(
		plan({ plugin: 'core', wp: '6.x', config: CONFIG, requiresFor }).action,
		'fail'
	);
});

// The rest runs the real CLI against plugin files in a temporary directory.
const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'wp-env-skip-'));
try {
	const writePlugin = (name, requires) => {
		fs.mkdirSync(path.join(dir, 'plugins', name), { recursive: true });
		fs.writeFileSync(
			path.join(dir, 'plugins', name, 'readme.txt'),
			'Requires at least: 1.0\n'
		);
		fs.writeFileSync(
			path.join(dir, 'plugins', name, 'helpers.php'),
			'<?php\n// No plugin header in this file.\n'
		);
		fs.writeFileSync(
			path.join(dir, 'plugins', name, `${name}.php`),
			`<?php\n/**\n * Plugin Name: ${name}\n${
				requires ? ` * Requires at least: ${requires}\n` : ''
			} */\n`
		);
	};
	writePlugin('core', '6.0');
	writePlugin('ide', '6.6');
	writePlugin('spec', null);
	const configPath = path.join(dir, '.wp-env.json');
	fs.writeFileSync(
		configPath,
		JSON.stringify({
			plugins: [
				'./plugins/core',
				'./plugins/ide',
				'https://example.org/x.zip',
			],
			env: {
				tests: {
					plugins: [
						'./plugins/core',
						'./plugins/ide',
						'./plugins/spec',
					],
				},
			},
		})
	);
	const outPath = path.join(dir, '.wp-env.override.json');
	const run = (args, env = {}) =>
		execFileSync(
			'node',
			[
				SCRIPT_PATH,
				`--config=${configPath}`,
				`--out=${outPath}`,
				...args,
			],
			{
				env: { ...process.env, ...env },
				encoding: 'utf8',
				stdio: ['ignore', 'pipe', 'pipe'],
			}
		);

	test('requiresAtLeastForDir reads the file with the plugin header, not the readme', () => {
		assert.strictEqual(
			requiresAtLeastForDir(path.join(dir, 'plugins', 'ide')),
			'6.6'
		);
		assert.strictEqual(
			requiresAtLeastForDir(path.join(dir, 'plugins', 'spec')),
			null
		);
		assert.strictEqual(
			requiresAtLeastForDir(path.join(dir, 'plugins', 'missing')),
			null
		);
	});

	test('CLI reads WP_VERSION from the environment and writes the override', () => {
		const output = run(['--plugin=core'], { WP_VERSION: '6.5' });
		assert.match(output, /Wrote /);
		assert.deepStrictEqual(JSON.parse(fs.readFileSync(outPath, 'utf8')), {
			plugins: ['./plugins/core', 'https://example.org/x.zip'],
			env: { tests: { plugins: ['./plugins/core', './plugins/spec'] } },
		});
	});

	test('CLI refuses to overwrite an existing override', () => {
		assert.throws(
			() => run(['--plugin=core', '--wp=6.5']),
			/already exists/
		);
		fs.rmSync(outPath);
	});

	test('CLI writes nothing when every plugin supports the version', () => {
		const output = run(['--plugin=core', '--wp=6.6']);
		assert.match(
			output,
			/Every plugin in the wp-env config supports WordPress 6\.6/
		);
		assert.strictEqual(fs.existsSync(outPath), false);
	});

	test('CLI exits non-zero when the plugin under test is too new for the version', () => {
		assert.throws(
			() => run(['--plugin=ide', '--wp=6.5']),
			/ide requires WordPress 6\.6/
		);
		assert.strictEqual(fs.existsSync(outPath), false);
	});
} finally {
	fs.rmSync(dir, { recursive: true, force: true });
}

console.log(`\n${passed} passed`);
