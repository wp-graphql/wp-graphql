#!/usr/bin/env node

/**
 * Reads a release's upgrade guide, falling back to its readme notice.
 * Optionally adds the result to the top of that release's GitHub release notes.
 *
 * Usage:
 *   node scripts/extract-upgrade-notice.js --version=2.1.0 --plugin-dir=plugins/wp-graphql
 *   node scripts/extract-upgrade-notice.js --version=2.1.0 --plugin-dir=plugins/wp-graphql \
 *     --release-notes=current-notes.md --output=updated-notes.md
 *
 * Options:
 *   --version        Version to extract (required, a leading `v` is stripped)
 *   --plugin-dir     Plugin directory containing readme.txt (default: plugins/wp-graphql)
 *   --readme         Path to readme.txt, instead of --plugin-dir
 *   --release-notes  File holding the release's current notes. With --output, writes the notes
 *                    with the upgrade notice added to --output, and writes nothing when there is
 *                    no notice or the notes already include it.
 *   --output         Where to write the updated release notes (requires --release-notes)
 *
 * Without --release-notes, prints the guide or notice to stdout when available.
 *
 * The notices in our readme.txt files use Markdown that GitHub renders the same way (bold, code,
 * links, lists and `#1234` issue references), so the text is used as written.
 */

const fs = require('fs');
const path = require('path');
const { guidePaths, readGuide } = require('./upgrade-guides');

const NOTICE_HEADING = '### ⚠️ Upgrade Notice';
const VERSION_HEADING = /^[ \t]*=[ \t]*\d+\.\d+\.\d+(?:-[\w.-]+)?[ \t]*=[ \t]*$/m;

/**
 * Parses `--key=value` arguments, splitting on the first `=` only, since values can contain one.
 *
 * @param {string[]} argv Arguments after the script name.
 * @returns {Object<string, string|boolean>} The parsed arguments.
 */
function parseArgs(argv) {
	const args = {};
	for (const arg of argv) {
		if (!arg.startsWith('--')) {
			continue;
		}
		const eq = arg.indexOf('=');
		if (eq === -1) {
			args[arg.slice(2)] = true;
		} else {
			args[arg.slice(2, eq)] = arg.slice(eq + 1);
		}
	}
	return args;
}

function escapeRegExp(string) {
	return string.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

/**
 * Returns the upgrade notice for a version, the text of the `= X.Y.Z =` entry under
 * `== Upgrade Notice ==`, without its heading. Entries with the same version in other sections,
 * like the changelog, are ignored.
 *
 * @param {string} readmeContent The contents of readme.txt.
 * @param {string} version       The version, with or without a leading `v`.
 * @returns {string} The notice, or an empty string when the version has none.
 */
function extractUpgradeNotice(readmeContent, version) {
	if (typeof readmeContent !== 'string' || !readmeContent || !version) {
		return '';
	}

	const content = readmeContent.replace(/\r\n/g, '\n');
	const section = findNoticeSection(content);
	if (!section) {
		return '';
	}

	const entry = findNoticeEntry(section[1], String(version).replace(/^v/i, ''));
	return entry ? entry.body.trim() : '';
}

function findNoticeSection(content) {
	return content.match(/(?:^|\n)==[ \t]*Upgrade Notice[ \t]*==[ \t]*\n([\s\S]*?)(?=\n[ \t]*==[^=\n]+==[ \t]*(?:\n|$)|$)/i);
}

function findNoticeEntry(section, version, rejectDuplicates = false) {
	const escapedVersion = escapeRegExp(version);
	const pattern = new RegExp(
		`^[ \\t]*=[ \\t]*${escapedVersion}[ \\t]*=[ \\t]*$`,
		'm'
	);
	const heading = section.match(pattern);
	if (!heading) {
		return null;
	}
	const bodyStart = heading.index + heading[0].length;
	const remaining = section.slice(bodyStart);
	if (rejectDuplicates && pattern.test(remaining)) {
		throw new Error(`Multiple Upgrade Notice headings for ${version}. Combine the notices under one heading.`);
	}
	// Markdown headings and equals-prefixed prose belong to the notice body.
	const next = remaining.search(VERSION_HEADING);
	const end = next === -1 ? section.length : bodyStart + next;
	return { start: heading.index, end, body: section.slice(bodyStart, end) };
}

/**
 * Adds an upgrade notice to the top of a release's notes.
 *
 * @param {string} currentNotes The release's current notes.
 * @param {string} notice       The upgrade notice.
 * @returns {{ notes: string, reason: 'added'|'no-notice'|'already-included' }} The updated notes
 *   and why, so each outcome can be logged on its own.
 */
function buildReleaseNotes(currentNotes, notice) {
	const notes = typeof currentNotes === 'string' ? currentNotes : '';

	if (!notice) {
		return { notes, reason: 'no-notice' };
	}

	// A rerun of the release job, or a re-deploy of an existing tag, must not add it twice.
	if (notes.includes(NOTICE_HEADING)) {
		return { notes, reason: 'already-included' };
	}

	return {
		notes: `${NOTICE_HEADING}\n\n${notice}\n\n---\n\n${notes}`,
		reason: 'added',
	};
}

function main() {
	const args = parseArgs(process.argv.slice(2));

	if (!args.version || args.version === true) {
		console.error('Error: --version is required.');
		process.exit(1);
	}

	if (args.output && !args['release-notes']) {
		console.error('Error: --output requires --release-notes.');
		process.exit(1);
	}

	const pluginDir = String(args['plugin-dir'] || 'plugins/wp-graphql');
	const version = String(args.version).replace(/^v/i, '');
	const readmePath = args.readme
		? path.resolve(process.cwd(), String(args.readme))
		: path.resolve(process.cwd(), pluginDir, 'readme.txt');

	// Every plugin we release has a readme.txt, so a missing one means a wrong path, not "no
	// notice". Say so on its own line, but exit 0: the caller treats the notice as best-effort.
	if (!fs.existsSync(readmePath)) {
		console.error(`::warning::No readme.txt at ${readmePath}, so no upgrade notice was added.`);
		process.exit(0);
	}

	const guideDirectory = path.resolve(pluginDir, 'docs', 'upgrade-guides');
	const publishedGuide = !args.readme && fs.existsSync(guideDirectory)
		? guidePaths(pluginDir, version).published
		: null;
	const notice = publishedGuide && fs.existsSync(publishedGuide)
		? readGuide(publishedGuide).body
		: extractUpgradeNotice(fs.readFileSync(readmePath, 'utf8'), version);

	if (!args['release-notes']) {
		if (notice) {
			process.stdout.write(`${notice}\n`);
		}
		process.exit(0);
	}

	// The workflow just wrote this file, so failing to read it is unexpected: let it throw.
	const currentNotes = fs.readFileSync(path.resolve(process.cwd(), String(args['release-notes'])), 'utf8');
	const { notes, reason } = buildReleaseNotes(currentNotes, notice);

	if (reason === 'no-notice') {
		console.log(`No upgrade notice for ${args.version} in ${readmePath}, release notes unchanged.`);
	} else if (reason === 'already-included') {
		console.log(`The release notes already include the upgrade notice for ${args.version}, left unchanged.`);
	} else {
		if (args.output) {
			fs.writeFileSync(path.resolve(process.cwd(), String(args.output)), notes);
		}
		console.log(`Added the upgrade notice for ${args.version} to the release notes.`);
	}
	process.exit(0);
}

if (require.main === module) {
	main();
}

module.exports = {
	NOTICE_HEADING,
	VERSION_HEADING,
	buildReleaseNotes,
	extractUpgradeNotice,
	findNoticeEntry,
	findNoticeSection,
	parseArgs,
};
