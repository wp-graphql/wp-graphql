#!/usr/bin/env node

/** Usage: node scripts/upgrade-guides.test.js */

const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { spawnSync } = require('node:child_process');
const { test } = require('node:test');

const version = '9.2.1';
const historical = '= 9.1.0 =\n\n' + 'Historical text. '.repeat(25).trim();
const initialReadme = `== Upgrade Notice ==\n\n${historical}\n\n== Changelog ==\nAlready published.\n`;
const migration = 'Replace the old filter with the new migration hook.';
const title = 'Upgrading the plugin';
const guideBody = '## Migration\n\nFull instructions go here.';
const guide = (notice = migration) =>
	`---\ntitle: "${title}"\nnotice: ${JSON.stringify(notice)}\n---\n\n${guideBody}\n`;

function fixture(t, plugin = 'wp-graphql') {
	const cwd = fs.mkdtempSync(
		path.join(os.tmpdir(), 'wpgraphql-upgrade-guide-')
	);
	t.after(() => fs.rmSync(cwd, { recursive: true, force: true }));
	const pluginDir = `plugins/${plugin}`;
	const guides = path.join(cwd, pluginDir, 'docs', 'upgrade-guides');
	fs.mkdirSync(guides, { recursive: true });
	const readme = path.join(cwd, pluginDir, 'readme.txt');
	const changelog = path.join(cwd, pluginDir, 'CHANGELOG.md');
	const next = path.join(guides, 'next.md');
	const published = path.join(guides, 'v9-2-1.md');
	fs.writeFileSync(readme, initialReadme);
	fs.writeFileSync(
		changelog,
		`## [${version}] (2026-12-31)\n\n### Fixes\n\n* Ordinary fix.\n`
	);
	return {
		readme,
		changelog,
		next,
		published,
		run(script, args = []) {
			const result = spawnSync(
				process.execPath,
				[
					path.join(__dirname, script),
					`--version=${version}`,
					`--plugin-dir=${pluginDir}`,
					...args,
				],
				{ cwd, encoding: 'utf8' }
			);
			assert.ifError(result.error);
			return result;
		},
	};
}

for (const [plugin, docsRoute] of [
	['wp-graphql', '/docs'],
	['wp-graphql-acf', '/docs/acf'],
	['wp-graphql-ide', '/docs/ide'],
	['wp-graphql-smart-cache', '/docs/smart-cache'],
]) {
	test(`publishes and reuses the guide for ${plugin}`, (t) => {
		const f = fixture(t, plugin);
		fs.writeFileSync(f.next, guide());
		const before = f.run('extract-upgrade-notice.js');
		assert.equal(before.status, 0, before.stderr);
		assert.equal(before.stdout, '');
		const result = f.run('update-upgrade-notice.js');
		assert.equal(result.status, 0, result.stderr);
		assert.equal(fs.existsSync(f.next), false);
		assert.equal(fs.readFileSync(f.published, 'utf8'), guide());
		const updated = fs.readFileSync(f.readme, 'utf8');
		assert.ok(
			updated.includes(
				`${migration} https://www.wpgraphql.com${docsRoute}/upgrade-guides/v9-2-1`
			)
		);
		assert.ok(updated.includes(historical));
		assert.ok(updated.endsWith('== Changelog ==\nAlready published.\n'));
		const rerelease = f.run('update-upgrade-notice.js');
		assert.equal(rerelease.status, 0, rerelease.stderr);
		assert.equal(fs.readFileSync(f.readme, 'utf8'), updated);
		const notes = f.run('extract-upgrade-notice.js');
		assert.equal(notes.status, 0, notes.stderr);
		assert.equal(notes.stdout, `${guideBody}\n`);
	});
}

test('validates the byte budget after adding the full guide URL and paragraph tags', (t) => {
	const f = fixture(t);
	const suffix = ' https://www.wpgraphql.com/docs/upgrade-guides/v9-2-1';
	const budget =
		300 -
		Buffer.byteLength(suffix) -
		Buffer.byteLength('<p></p>') -
		Buffer.byteLength('&amp;');
	const atLimit =
		'é'.repeat(Math.floor(budget / 2)) + 'a'.repeat(budget % 2) + '&';
	fs.writeFileSync(f.next, guide(atLimit + 'a'));
	const invalid = f.run('update-upgrade-notice.js');
	assert.equal(invalid.status, 1);
	assert.match(invalid.stderr, /301.*300/);
	assert.equal(fs.readFileSync(f.readme, 'utf8'), initialReadme);
	assert.equal(fs.existsSync(f.next), true);
	assert.equal(fs.existsSync(f.published), false);
	fs.writeFileSync(f.next, guide(atLimit));
	const valid = f.run('update-upgrade-notice.js');
	assert.equal(valid.status, 0, valid.stderr);
});

test('rejects notice formatting that would change WordPress.org Markdown length', (t) => {
	const f = fixture(t);
	fs.writeFileSync(f.next, guide('Use **the new resolver**.'));
	const result = f.run('update-upgrade-notice.js');
	assert.equal(result.status, 1);
	assert.match(result.stderr, /use plain prose/);
	assert.equal(fs.readFileSync(f.readme, 'utf8'), initialReadme);
});

test('rejects an oversized manual notice for the current release only', (t) => {
	const f = fixture(t);
	const original = `== Upgrade Notice ==\n\n= ${version} =\n\n${'x'.repeat(296)}&\n\n${historical}\n`;
	fs.writeFileSync(f.readme, original);
	const result = f.run('update-upgrade-notice.js');
	assert.equal(result.status, 1);
	assert.match(result.stderr, /301.*300/);
	assert.equal(fs.readFileSync(f.readme, 'utf8'), original);
});

test('requires one Upgrade Notice heading for the current release', (t) => {
	const f = fixture(t);
	const original = `== Upgrade Notice ==\n\n= ${version} =\n= ${version} =\n\nSecond notice.\n`;
	fs.writeFileSync(f.readme, original);
	const result = f.run('update-upgrade-notice.js');
	assert.equal(result.status, 1);
	assert.match(result.stderr, /Multiple Upgrade Notice headings/);
	assert.equal(fs.readFileSync(f.readme, 'utf8'), original);
});

test('retains Markdown headings and equals-prefixed text in a manual notice', (t) => {
	const f = fixture(t);
	const body = `Read these notes.\n\n### Migration\n\n= ${version} = is a sample heading.\n\nFollow the instructions.`;
	const original = `== Upgrade Notice ==\n\n= ${version} =\n\n${body}\n\n${historical}\n\n==Changelog==\nMore text.\n`;
	fs.writeFileSync(f.readme, original);
	const update = f.run('update-upgrade-notice.js');
	assert.equal(update.status, 0, update.stderr);
	assert.equal(fs.readFileSync(f.readme, 'utf8'), original);
	const result = f.run('extract-upgrade-notice.js');
	assert.equal(result.status, 0, result.stderr);
	assert.equal(result.stdout, body + '\n');
});

test('refuses malformed and duplicate guides before changing release files', (t) => {
	const f = fixture(t);
	fs.writeFileSync(f.next, guide('Two\nparagraphs'));
	const malformed = f.run('update-upgrade-notice.js');
	assert.equal(malformed.status, 1);
	assert.match(malformed.stderr, /single-line JSON-quoted title and notice/);
	assert.equal(fs.readFileSync(f.readme, 'utf8'), initialReadme);
	assert.equal(fs.existsSync(f.published), false);

	fs.writeFileSync(f.next, guide());
	fs.writeFileSync(f.published, guide('An existing guide.'));
	const duplicate = f.run('update-upgrade-notice.js');
	assert.equal(duplicate.status, 1);
	assert.match(duplicate.stderr, /duplicate upgrade guides/);
	assert.equal(fs.readFileSync(f.readme, 'utf8'), initialReadme);
	assert.equal(fs.readFileSync(f.next, 'utf8'), guide());
	assert.equal(
		fs.readFileSync(f.published, 'utf8'),
		guide('An existing guide.')
	);
});

test('rejects malformed metadata instead of publishing invalid website frontmatter', (t) => {
	const f = fixture(t);
	for (const original of [
		guide().replace(`title: "${title}"`, 'title: ['),
		guide().replace('title: ', 'title:'),
		guide().replace('notice: ', 'notice:'),
	]) {
		fs.writeFileSync(f.next, original);
		const result = f.run('update-upgrade-notice.js');
		assert.equal(result.status, 1);
		assert.match(result.stderr, /JSON-quoted title and notice/);
		assert.equal(fs.readFileSync(f.readme, 'utf8'), initialReadme);
		assert.equal(fs.readFileSync(f.next, 'utf8'), original);
		assert.equal(fs.existsSync(f.published), false);
	}
});

test('publishes a short breaking notice linking to the component release', (t) => {
	const f = fixture(t, 'wp-graphql-smart-cache');
	fs.writeFileSync(
		f.changelog,
		`## [${version}] (2026-12-31)\n\n### Breaking Changes\n\n* ${'Detailed migration instructions. '.repeat(20)}\n`
	);
	const result = f.run('update-upgrade-notice.js');
	assert.equal(result.status, 0, result.stderr);
	const notice = f.run('extract-upgrade-notice.js');
	assert.equal(notice.status, 0, notice.stderr);
	assert.match(
		notice.stdout,
		/https:\/\/github\.com\/wp-graphql\/wp-graphql\/releases\/tag\/wp-graphql-smart-cache\/v9\.2\.1/
	);
	assert.ok(Buffer.byteLength(notice.stdout.trim()) <= 300);
	assert.ok(!notice.stdout.includes('Detailed migration'));
});
