#!/usr/bin/env node

/**
 * Leave plugins that a WordPress version is too old for out of wp-env's plugin lists.
 *
 * wp-env activates every plugin in `.wp-env.json`'s `plugins` lists when it starts,
 * chaining the `wp plugin activate` calls with `&&`. WordPress refuses to activate a
 * plugin whose "Requires at least" header is newer than the running version, and
 * recent WP-CLI releases turn that refusal into an error, so one such plugin makes
 * `wp-env start` fail for the whole job. The CI matrix runs some plugins on older
 * WordPress versions than others support (core supports older versions than the
 * IDE), so this writes a `.wp-env.override.json` that leaves those plugins out.
 * The tests environment maps every plugin's files in separately, so there they
 * stay installed but inactive.
 *
 * It fails loudly when the plugin under test would be left out, because that means
 * the matrix runs a plugin on a WordPress version it doesn't support.
 *
 * Usage:
 *   WP_VERSION=6.5 node scripts/wp-env-skip-incompatible-plugins.js --plugin=wp-graphql
 *
 * Options:
 *   --plugin  Directory name of the plugin under test (e.g. wp-graphql). Required.
 *   --wp      WordPress version the job runs. Defaults to the WP_VERSION
 *             environment variable. Required; "trunk" skips the check.
 *   --config  Path to the wp-env config (default .wp-env.json).
 *   --out     Path to write the override to (default .wp-env.override.json).
 *             The script refuses to overwrite an existing file.
 */

const fs = require('fs');
const path = require('path');

const DEFAULT_CONFIG = '.wp-env.json';
const DEFAULT_OUT = '.wp-env.override.json';

function parseArgs(argv = process.argv.slice(2)) {
	const args = {};
	argv.forEach((arg) => {
		// Split on the first "=" only, so values that contain "=" survive intact.
		const eq = arg.indexOf('=');
		if (arg.startsWith('--') && eq !== -1) {
			args[arg.slice(2, eq)] = arg.slice(eq + 1);
		}
	});
	return args;
}

/**
 * Parse a WordPress version like "6.5" or "6.5.2" into numbers.
 *
 * @param {string} version Version string.
 * @return {number[]|null} The numeric parts, or null when it isn't a version.
 */
function parseVersion(version) {
	const match = /^(\d+)\.(\d+)(?:\.(\d+))?$/.exec(String(version).trim());
	if (!match) {
		return null;
	}
	return [Number(match[1]), Number(match[2]), Number(match[3] || 0)];
}

/**
 * Whether version `a` is lower than version `b`. Both must be parsed versions.
 *
 * @param {number[]} a Parsed version.
 * @param {number[]} b Parsed version.
 * @return {boolean} True when `a` is lower.
 */
function isLower(a, b) {
	for (let i = 0; i < 3; i++) {
		if (a[i] !== b[i]) {
			return a[i] < b[i];
		}
	}
	return false;
}

/**
 * Read the "Requires at least" value from a plugin's main file header.
 *
 * @param {string} header Contents of the plugin's main PHP file.
 * @return {string|null} The required WordPress version, or null when absent.
 */
function readRequiresAtLeast(header) {
	const match = /^[ \t/*#@]*Requires at least:[ \t]*(\S+)/im.exec(header);
	return match ? match[1] : null;
}

/**
 * Find the "Requires at least" value for a local plugin directory, by reading the
 * PHP file in its root that has a "Plugin Name:" header (as WordPress does).
 *
 * @param {string} pluginDir Absolute path to the plugin directory.
 * @return {string|null} The required WordPress version, or null when the
 *                       directory has no plugin header or no requirement.
 */
function requiresAtLeastForDir(pluginDir) {
	if (!fs.existsSync(pluginDir) || !fs.statSync(pluginDir).isDirectory()) {
		return null;
	}
	for (const file of fs.readdirSync(pluginDir).sort()) {
		if (!file.endsWith('.php')) {
			continue;
		}
		// WordPress only reads the first 8 KB of a file for its headers.
		const fd = fs.openSync(path.join(pluginDir, file), 'r');
		const buffer = Buffer.alloc(8192);
		const bytes = fs.readSync(fd, buffer, 0, 8192, 0);
		fs.closeSync(fd);
		const header = buffer.toString('utf8', 0, bytes);
		if (/^[ \t/*#@]*Plugin Name:/im.test(header)) {
			return readRequiresAtLeast(header);
		}
	}
	return null;
}

/**
 * Work out which plugin lists need changing for a WordPress version.
 *
 * @param {Object}   config      Parsed `.wp-env.json`.
 * @param {number[]} wpVersion   Parsed WordPress version the job runs.
 * @param {Function} requiresFor Maps a plugin source from the config to its
 *                               "Requires at least" value, or null.
 * @return {{override: Object, skipped: Array<{source: string, requires: string}>}}
 *         The override to write (empty when nothing changes) and the plugins left out.
 */
function buildOverride(config, wpVersion, requiresFor) {
	const skipped = new Map();
	const filter = (plugins) =>
		plugins.filter((source) => {
			const requires = requiresFor(source);
			const parsed = requires ? parseVersion(requires) : null;
			if (parsed && isLower(wpVersion, parsed)) {
				skipped.set(source, requires);
				return false;
			}
			return true;
		});

	const override = {};
	if (Array.isArray(config.plugins)) {
		const kept = filter(config.plugins);
		if (kept.length !== config.plugins.length) {
			override.plugins = kept;
		}
	}
	for (const [name, env] of Object.entries(config.env || {})) {
		if (env && Array.isArray(env.plugins)) {
			const kept = filter(env.plugins);
			if (kept.length !== env.plugins.length) {
				override.env = override.env || {};
				override.env[name] = { plugins: kept };
			}
		}
	}

	return {
		override,
		skipped: [...skipped].map(([source, requires]) => ({
			source,
			requires,
		})),
	};
}

/**
 * Decide what to do, without touching the file system beyond the given readers.
 *
 * @param {Object}   options
 * @param {string}   options.plugin      Plugin under test.
 * @param {string}   options.wp          WordPress version the job runs.
 * @param {Object}   options.config      Parsed `.wp-env.json`.
 * @param {Function} options.requiresFor See buildOverride().
 * @return {{action: string, reason: string, override?: Object, skipped?: Array}}
 *         action is "write", "skip" (nothing to do) or "fail".
 */
function plan({ plugin, wp, config, requiresFor }) {
	if (!plugin) {
		return { action: 'fail', reason: 'Missing --plugin.' };
	}
	if (!wp) {
		return {
			action: 'fail',
			reason: 'Missing the WordPress version (--wp or WP_VERSION).',
		};
	}
	if (wp === 'trunk') {
		return {
			action: 'skip',
			reason: 'WordPress trunk is newer than every plugin requires.',
		};
	}
	const wpVersion = parseVersion(wp);
	if (!wpVersion) {
		return {
			action: 'fail',
			reason: `"${wp}" isn't a WordPress version.`,
		};
	}

	const { override, skipped } = buildOverride(config, wpVersion, requiresFor);
	const own = skipped.find(({ source }) => path.basename(source) === plugin);
	if (own) {
		return {
			action: 'fail',
			reason: `${plugin} requires WordPress ${own.requires}, but this job runs ${wp}. Move the matrix entry to a supported version.`,
		};
	}
	if (skipped.length === 0) {
		return {
			action: 'skip',
			reason: `Every plugin in the wp-env config supports WordPress ${wp}.`,
		};
	}
	return {
		action: 'write',
		reason: `Leaving out plugins WordPress ${wp} is too old for: ${skipped
			.map(({ source, requires }) => `${source} (requires ${requires})`)
			.join(', ')}.`,
		override,
		skipped,
	};
}

function main() {
	const args = parseArgs();
	const configPath = args.config || DEFAULT_CONFIG;
	const outPath = args.out || DEFAULT_OUT;
	const root = path.dirname(path.resolve(configPath));

	// The job can't start its environment without this, so failures exit non-zero.
	let config;
	try {
		config = JSON.parse(fs.readFileSync(configPath, 'utf8'));
	} catch (error) {
		console.error(`Can't read ${configPath}: ${error.message}`);
		process.exit(1);
	}

	const result = plan({
		plugin: args.plugin,
		wp: args.wp !== undefined ? args.wp : process.env.WP_VERSION,
		config,
		requiresFor: (source) =>
			source.startsWith('.')
				? requiresAtLeastForDir(path.resolve(root, source))
				: null,
	});

	if (result.action === 'fail') {
		console.error(result.reason);
		process.exit(1);
	}
	console.log(result.reason);
	if (result.action === 'skip') {
		return;
	}
	if (fs.existsSync(outPath)) {
		console.error(
			`${outPath} already exists, so it isn't overwritten. Remove it or pass --out.`
		);
		process.exit(1);
	}
	fs.writeFileSync(outPath, JSON.stringify(result.override, null, 2) + '\n');
	console.log(`Wrote ${outPath}.`);
}

if (require.main === module) {
	main();
}

module.exports = {
	parseArgs,
	parseVersion,
	isLower,
	readRequiresAtLeast,
	requiresAtLeastForDir,
	buildOverride,
	plan,
};
