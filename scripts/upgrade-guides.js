const fs = require('node:fs');
const path = require('node:path');

// Keep these routes aligned with websites/wpgraphql.com/src/lib/docs-products.ts.
const DOCS_ROUTES = new Map([
	['wp-graphql', '/docs'],
	['wp-graphql-acf', '/docs/acf'],
	['wp-graphql-ide', '/docs/ide'],
	['wp-graphql-smart-cache', '/docs/smart-cache'],
]);
const LIMIT = 300;

function guidePaths(pluginDir, version) {
	if (!/^\d+\.\d+\.\d+(?:-[\w.-]+)?$/.test(version)) {
		throw new Error(`Invalid upgrade guide version: ${version}`);
	}
	const component = path.basename(pluginDir);
	const docsRoute = DOCS_ROUTES.get(component);
	if (!docsRoute) {
		throw new Error(`No upgrade guide route for ${component}.`);
	}
	const slug = `v${version.toLowerCase().replaceAll('.', '-')}`;
	const directory = path.join(pluginDir, 'docs', 'upgrade-guides');
	return {
		component,
		draft: path.join(directory, 'next.md'),
		published: path.join(directory, `${slug}.md`),
		url: `https://www.wpgraphql.com${docsRoute}/upgrade-guides/${slug}`,
	};
}

function readGuide(file) {
	const contents = fs.readFileSync(file, 'utf8');
	const frontmatter = contents.match(
		/^\uFEFF?---\r?\n([\s\S]*?)\r?\n---(?:\r?\n|$)/
	);
	const body = frontmatter
		? contents.slice(frontmatter[0].length).trim()
		: '';
	const invalidFormat = `${file} needs a single-line JSON-quoted title and notice, and a Markdown body.`;
	const fields = new Map();
	// JSON-quoted strings are valid YAML. Validate the entire two-field
	// frontmatter so Next.js can parse the same file after it is published.
	for (const line of frontmatter?.[1].split(/\r?\n/) ?? []) {
		if (!line.trim()) {
			continue;
		}
		const field = line.match(/^(title|notice):[ \t]+(.+)$/);
		if (!field || fields.has(field[1])) {
			throw new Error(invalidFormat);
		}
		let value;
		try {
			value = JSON.parse(field[2]);
		} catch {
			throw new Error(invalidFormat);
		}
		if (
			typeof value !== 'string' ||
			!value.trim() ||
			!value.isWellFormed() ||
			/[\u0000-\u001f\u0085\u2028\u2029]/.test(value)
		) {
			throw new Error(invalidFormat);
		}
		fields.set(field[1], value.trim());
	}
	if (fields.size !== 2 || !body) {
		throw new Error(invalidFormat);
	}
	const notice = fields.get('notice');
	if (
		/[`*_~[\]{}<>\\]/.test(notice) ||
		/^(?:[=#]|(?:[-+]|\d+\.)\s)/.test(notice) ||
		/&(?:#[\da-z]+|[a-z][\da-z]*);/i.test(notice)
	) {
		throw new Error(
			`${file}: use plain prose in notice, without Markdown, HTML, or HTML entities.`
		);
	}
	return { notice, body };
}

function validateNotice(notice, version, readmePath, generated = false) {
	// Standalone Plugin Check applies strip_tags and esc_html before strlen.
	// This is a standalone estimate for older hand-written notices with markup.
	// Generated notices are constrained to plain prose and a bare URL, which
	// WordPress.org's Markdown parser renders as a single paragraph.
	const sanitized = notice
		.replace(/<!--[\s\S]*?-->|<\/?[A-Za-z][^>]*>/g, '')
		.replace(/&(?!#\d+;|#x[\da-f]+;|[a-z][\da-z]*;)/gi, '&amp;')
		.replaceAll('"', '&quot;')
		.replaceAll("'", '&#039;')
		.replaceAll('<', '&lt;')
		.replaceAll('>', '&gt;')
		.trim();
	const bytes = Buffer.byteLength(
		generated ? `<p>${sanitized}</p>` : sanitized,
		'utf8'
	);
	if (bytes > LIMIT) {
		const parsing = generated
			? 'including the WordPress.org paragraph tags'
			: 'standalone Plugin Check estimate';
		throw new Error(
			`${readmePath}: upgrade notice for ${version} is ${bytes} UTF-8 bytes (limit ${LIMIT}; ${parsing}).`
		);
	}
}

module.exports = { guidePaths, readGuide, validateNotice };
