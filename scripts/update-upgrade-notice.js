#!/usr/bin/env node

/**
 * Publishes a release's upgrade guide and updates its notice in readme.txt.
 * Without a guide, breaking changes get a short link to the GitHub release.
 *
 * Usage:
 *   node scripts/update-upgrade-notice.js --version=1.0.0 --plugin-dir=plugins/wp-graphql
 *
 * Options:
 *   --version     Version number for the upgrade notice
 *   --plugin-dir  Path to the plugin directory (relative to repo root)
 */

const fs = require('fs');
const path = require('path');
const { VERSION_HEADING, extractUpgradeNotice, findNoticeEntry, findNoticeSection, parseArgs } = require('./extract-upgrade-notice');
const { guidePaths, readGuide, validateNotice } = require('./upgrade-guides');

// Keep recognizing the old boilerplate on release PRs created before guides.
const LEGACY_GENERATED_MARKER =
	'**⚠️ BREAKING CHANGES**: This release contains breaking changes that may require updates to your code.';
const BREAKING_NOTICE = 'This release contains breaking changes. Review the changelog before upgrading:';

/**
 * Escape special characters in a string for use in a regular expression
 * @param {string} string - The string to escape
 * @returns {string} The escaped string safe for use in RegExp
 */
function escapeRegExp(string) {
	return string.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

/**
 * Extract breaking changes from CHANGELOG.md for a specific version
 *
 * @param {string} changelogPath Path to the CHANGELOG.md file
 * @param {string} version Version to extract breaking changes for
 * @returns {Array} Array of breaking change descriptions
 */
function extractBreakingChanges(changelogPath, version) {
	if (!fs.existsSync(changelogPath)) {
		console.log('CHANGELOG.md not found.');
		return [];
	}

	const content = fs.readFileSync(changelogPath, 'utf8').replace(/\r\n?/g, '\n');

	// Find the section for this version
	// Release-please format: ## [1.0.0](url) (date) or ## 1.0.0 (date)
	const escapedVersion = escapeRegExp(version);
	const versionPattern = new RegExp(
		`(?:^|\\n)## (?:\\[${escapedVersion}\\]|${escapedVersion}(?=[ \\t\\n]))[^\\n]*\\n([\\s\\S]*?)(?=\\n## |$)`,
		'i'
	);

	const versionMatch = content.match(versionPattern);
	if (!versionMatch) {
		console.log(`No changelog entry found for version ${version}`);
		return [];
	}

	const versionContent = versionMatch[1];

	// Look for breaking changes section
	// Release-please uses "### ⚠ BREAKING CHANGES" or similar headers
	const breakingPatterns = [
		/### ⚠ BREAKING CHANGES?\n([\s\S]*?)(?=\n### |$)/i,
		/### BREAKING CHANGES?\n([\s\S]*?)(?=\n### |$)/i,
		/### ⚠️ BREAKING CHANGES?\n([\s\S]*?)(?=\n### |$)/i,
	];

	let breakingSection = null;
	for (const pattern of breakingPatterns) {
		const match = versionContent.match(pattern);
		if (match) {
			breakingSection = match[1];
			break;
		}
	}

	if (!breakingSection) {
		console.log('No breaking changes section found for this version.');
		return [];
	}

	// Extract individual breaking changes (lines starting with * or -)
	const breakingChanges = [];
	const lines = breakingSection.split('\n');

	for (const line of lines) {
		const trimmed = line.trim();
		if (trimmed.startsWith('* ') || trimmed.startsWith('- ')) {
			// Clean up the line - remove leading bullet and clean markdown
			let change = trimmed.replace(/^[*-]\s+/, '');

			// Keep PR links but clean up other markdown
			breakingChanges.push(change);
		}
	}

	console.log(
		`Found ${breakingChanges.length} breaking change(s) for version ${version}`
	);
	return breakingChanges;
}

function upsertNotice(content, version, notice) {
	const section = findNoticeSection(content);
	const block = `= ${version} =\n\n${notice}`;
	if (!section) {
		const changelog = content.search(/(?:^|\n)==[ \t]*Changelog[ \t]*==/i);
		if (changelog === -1) {
			throw new Error('Could not find Changelog section to insert Upgrade Notice before.');
		}
		const start = content[changelog] === '\n' ? changelog + 1 : changelog;
		return content.slice(0, start) + `== Upgrade Notice ==\n\n${block}\n\n` + content.slice(start);
	}

	const originalBody = section[1];
	const entry = findNoticeEntry(originalBody, version);
	// A versionless preamble must stay outside the first version entry.
	const firstHeading = originalBody.search(VERSION_HEADING);
	const insertAt = firstHeading === -1 ? originalBody.length : firstHeading;
	const updatedBody = entry
		? originalBody.slice(0, entry.start) + block + '\n\n' + originalBody.slice(entry.end)
		: `${originalBody.slice(0, insertAt)}\n${block}\n\n${originalBody.slice(insertAt)}`;
	const bodyStart = section.index + section[0].length - originalBody.length;
	console.log(`${entry ? 'Updated existing' : 'Added new'} upgrade notice for version ${version}`);
	return content.slice(0, bodyStart) + updatedBody + content.slice(bodyStart + originalBody.length);
}

function main() {
	const args = parseArgs(process.argv.slice(2));
	if (typeof args.version !== 'string' || !args.version) {
		throw new Error('--version is required.');
	}
	const version = args.version.replace(/^v/i, '');
	const pluginDir = path.resolve(String(args['plugin-dir'] || 'plugins/wp-graphql'));
	const paths = guidePaths(pluginDir, version);
	const readmePath = path.join(pluginDir, 'readme.txt');
	const original = fs.readFileSync(readmePath, 'utf8');
	const readme = original.replace(/\r\n?/g, '\n');
	const currentSection = findNoticeSection(readme);
	const current = currentSection && findNoticeEntry(currentSection[1], version, true);
	const existing = current ? current.body.trim() : '';
	const hasDraft = fs.existsSync(paths.draft);
	const hasPublished = fs.existsSync(paths.published);
	if (hasDraft && hasPublished) {
		throw new Error(`Both ${paths.draft} and ${paths.published} exist. Resolve the duplicate upgrade guides.`);
	}

	let notice;
	if (hasDraft || hasPublished) {
		const guide = readGuide(hasDraft ? paths.draft : paths.published);
		notice = `${guide.notice} ${paths.url}`;
	} else {
		const breaking = extractBreakingChanges(path.join(pluginDir, 'CHANGELOG.md'), version);
		if (breaking.length === 0) {
			console.log('No breaking changes found for this release.');
		}
		if (existing && !existing.startsWith(BREAKING_NOTICE) && !existing.startsWith(LEGACY_GENERATED_MARKER)) {
			console.log(`Existing upgrade notice for version ${version} appears hand-written; leaving it untouched.`);
		} else if (breaking.length > 0) {
			notice = `${BREAKING_NOTICE} https://github.com/wp-graphql/wp-graphql/releases/tag/${paths.component}/v${version}`;
		}
	}

	// Check the current release even if there is only a manual notice.
	validateNotice(notice ?? existing, version, readmePath, Boolean(notice));
	if (notice && notice !== existing) {
		const updated = upsertNotice(readme, version, notice);
		if (extractUpgradeNotice(updated, version) !== notice) {
			throw new Error(`${readmePath}: generated notice for ${version} does not parse as a single notice.`);
		}
		fs.writeFileSync(readmePath, original.includes('\r\n') ? updated.replaceAll('\n', '\r\n') : updated);
	}
	if (hasDraft) {
		fs.renameSync(paths.draft, paths.published);
		console.log(`Published upgrade guide ${paths.published}`);
	}
}

if (require.main === module) {
	try {
		main();
	} catch (error) {
		console.error(error.message);
		process.exitCode = 1;
	}
}
