import React, { act } from 'react';
import { createRoot } from 'react-dom/client';
import { buildSchema, parse, print, validate } from 'graphql';
import ExplorerWrapper from '../../../../plugins/query-composer-panel/src/components/ExplorerWrapper';

const schema = buildSchema(`
	interface Node { id: ID }
	type Author implements Node { id: ID name: String posts: [Post] }
	type Post implements Node { id: ID title(format: String): String author: Author }
	union Result = Author | Post
	type Query { post: Post node: Node result: Result author: Author posts: [Post!]! }
`);

const format = (query) => print(parse(query));

/**
 * Render the composer around a document it can edit, the way QueryComposer
 * does, and record every edit it makes. Like the real editor, it reports the
 * old cursor offset with the new text first, and then moves the cursor to the
 * start.
 *
 * @param {string}      initialQuery
 * @param {number|null} initialCursor
 */
function renderComposer(initialQuery, initialCursor = null) {
	const container = document.createElement('div');
	document.body.appendChild(container);
	const root = createRoot(container);
	const edits = [];
	let moveCursor;
	let type;

	const Composer = () => {
		const [query, setQuery] = React.useState(initialQuery);
		const [cursor, setCursor] = React.useState(initialCursor);
		moveCursor = (offset) => act(() => setCursor(offset));
		type = (text) => act(() => setQuery(text));
		React.useEffect(() => {
			if (query !== initialQuery) {
				setCursor(0);
			}
		}, [query]);
		return (
			<ExplorerWrapper
				schema={schema}
				query={query}
				cursorOffset={cursor}
				onEdit={(nextQuery) => {
					edits.push(nextQuery);
					setQuery(nextQuery);
				}}
			/>
		);
	};
	act(() => root.render(<Composer />));

	const getButtons = () => [
		...container.querySelectorAll('.graphiql-explorer-extract'),
	];
	const getButton = (fieldName) =>
		getButtons().find(
			(button) =>
				button.getAttribute('aria-label') ===
				`Extract to fragment: ${fieldName}`
		);

	return {
		container,
		edits,
		moveCursor: (offset) => moveCursor(offset),
		type: (text) => type(text),
		getButton,
		extract: (fieldName) => act(() => getButton(fieldName).click()),
		unmount: () => {
			act(() => root.unmount());
			container.remove();
		},
	};
}

describe('Query Composer "Extract to fragment"', () => {
	let composer;

	beforeAll(() => {
		globalThis.IS_REACT_ACT_ENVIRONMENT = true;
	});

	afterEach(() => {
		composer.unmount();
		delete window.WPGRAPHQL_IDE_DATA;
	});

	afterAll(() => {
		delete globalThis.IS_REACT_ACT_ENVIRONMENT;
	});

	it.each([
		[
			'an object field',
			'query Q { post { id title } }',
			'post',
			'query Q { post { ...PostFields } } fragment PostFields on Post { id title }',
		],
		[
			'a list field',
			'query Q { posts { id } }',
			'posts',
			'query Q { posts { ...PostFields } } fragment PostFields on Post { id }',
		],
		[
			'an interface field',
			'query Q { node { id ... on Post { title } } }',
			'node',
			'query Q { node { ...NodeFields } } fragment NodeFields on Node { id ... on Post { title } }',
		],
		[
			'a union field',
			'query Q { result { ... on Post { id } } }',
			'result',
			'query Q { result { ...ResultFields } } fragment ResultFields on Result { ... on Post { id } }',
		],
		[
			'a field inside an inline fragment',
			'query Q { node { ... on Post { author { name } } } }',
			'author',
			'query Q { node { ... on Post { author { ...AuthorFields } } } } fragment AuthorFields on Author { name }',
		],
		[
			'the type row of an inline fragment',
			'query Q { node { id ... on Post @include(if: true) { id title } } }',
			'Post',
			'query Q { node { id ... on Post @include(if: true) { ...PostFields } } } fragment PostFields on Post { id title }',
		],
		[
			'a type row under a union field',
			'query Q { result { ... on Author { name } ... on Post { id } } }',
			'Author',
			'query Q { result { ... on Author { ...AuthorFields } ... on Post { id } } } fragment AuthorFields on Author { name }',
		],
		[
			'a field inside another fragment',
			'query Q { post { ...P } } fragment P on Post { author { name } }',
			'author',
			'query Q { post { ...P } } fragment P on Post { author { ...AuthorFields } } fragment AuthorFields on Author { name }',
		],
		[
			'aliases, arguments, directives, variables and existing spreads',
			'query Q($f: String, $on: Boolean!) { p: post @include(if: $on) { t: title(format: $f) author { name } ...P } } fragment P on Post { id }',
			'post',
			'query Q($f: String, $on: Boolean!) { p: post @include(if: $on) { ...PostFields } } fragment P on Post { id } fragment PostFields on Post { t: title(format: $f) author { name } ...P }',
		],
	])('extracts %s in one edit', (_name, query, field, expected) => {
		composer = renderComposer(query);
		if (!composer.getButton(field)) {
			// Definitions after the first start out collapsed.
			composer.container
				.querySelectorAll(
					'.graphiql-operation-toggle[aria-expanded="false"]'
				)
				.forEach((toggle) => act(() => toggle.click()));
		}
		composer.extract(field);

		expect(composer.edits).toEqual([format(expected)]);
		expect(validate(schema, parse(composer.edits[0]))).toEqual([]);
	});

	it('leaves another alias of a parent field alone', () => {
		composer = renderComposer(
			'query Q { a: post { author { id } } b: post { title } }'
		);
		composer.extract('author');

		expect(composer.edits).toEqual([
			format(
				'query Q { a: post { author { ...AuthorFields } } b: post { title } } fragment AuthorFields on Author { id }'
			),
		]);
	});

	it('leaves other selections of the same field alone', () => {
		composer = renderComposer(
			'query Q { a: post { id } b: post { title } }'
		);
		composer.extract('post');

		expect(composer.edits).toEqual([
			format(
				'query Q { a: post { ...PostFields } b: post { title } } fragment PostFields on Post { id }'
			),
		]);
	});

	it.each([
		[
			'by a fragment on the same type',
			'fragment PostFields on Post { id }',
		],
		[
			'by a fragment on another type',
			'fragment PostFields on Author { id }',
		],
	])('picks a free name when one is taken %s', (_name, fragment) => {
		composer = renderComposer(`query Q { post { title } } ${fragment}`);
		composer.extract('post');

		expect(composer.edits[0]).toContain('...PostFields2');
		expect(composer.edits[0]).toContain('fragment PostFields2 on Post');
	});

	it('skips every taken name, and only exact matches count', () => {
		composer = renderComposer(
			'query Q { post { title } author { id } } fragment PostFields on Post { id } fragment PostFields2 on Post { id } fragment AuthorFieldsShort on Author { id }'
		);
		composer.extract('post');
		composer.extract('author');

		expect(composer.edits[0]).toContain('fragment PostFields3 on Post');
		expect(composer.edits[1]).toContain('fragment AuthorFields on Author');
	});

	// The server can provide fragments that a document spreads without
	// defining. A new fragment with that name would replace the shared one.
	it('does not take the name of a fragment defined outside the document', () => {
		composer = renderComposer(
			'query Q { post { title } posts { ...PostFields } }'
		);
		composer.extract('post');

		expect(composer.edits[0]).toContain('fragment PostFields2 on Post');
	});

	// Server fragments can spread each other, so a name can be in use without
	// appearing in the document at all.
	it('does not take the name of any fragment the server provides', () => {
		window.WPGRAPHQL_IDE_DATA = {
			context: {
				externalFragments: [
					'fragment Summary on Post { author { ...AuthorFields } }',
					'fragment Other on Post { id } fragment AuthorFields on Author { name }',
					'not a fragment',
				],
			},
		};
		composer = renderComposer(
			'query Q { post { ...Summary } author { id } }'
		);
		composer.extract('author');

		expect(composer.edits[0]).toContain('fragment AuthorFields2 on Author');
	});

	it.each([
		['a field that is not selected', 'query Q { author { id } }'],
		[
			'a field with nothing selected in it',
			'query Q { post author { id } }',
		],
		[
			'a selection that is only fragments',
			'query Q { post { ...P } author { id } } fragment P on Post { id }',
		],
		[
			'type rows that are not selected or have only fragments',
			'query Q { author { id } node { ... on Author { ...A } } } fragment A on Author { id }',
		],
	])('is not offered on %s', (_name, query) => {
		composer = renderComposer(query);

		expect(composer.getButton('author')).toBeDefined();
		expect(composer.getButton('post')).toBeUndefined();
		expect(composer.getButton('id')).toBeUndefined();
		expect(composer.getButton('Post')).toBeUndefined();
		expect(composer.getButton('Author')).toBeUndefined();
	});

	it('is a labeled button outside the row it sits next to', () => {
		composer = renderComposer('query Q { post { id } }');
		const button = composer.getButton('post');

		expect(button.textContent).toBe('Extract to fragment');
		// The row handles Enter and Space itself, so a button inside it would
		// also trigger the row.
		expect(button.closest('[role="button"]')).toBeNull();
	});

	it('shows the new fragment as selected, editable, and keeps focus on the field', () => {
		composer = renderComposer('query Q { node { id } }');
		composer.getButton('node').focus();
		composer.extract('node');

		expect(document.activeElement.dataset.fieldName).toBe('node');
		expect(composer.getButton('node')).toBeUndefined();
		expect(
			composer.container.querySelector('.graphiql-explorer-NodeFields')
		).not.toBeNull();

		act(() =>
			composer.container
				.querySelector(
					'.graphiql-operation-toggle[aria-expanded="false"]'
				)
				.click()
		);
		const fragment = composer.container.querySelector(
			'[id="fragment-NodeFields"]'
		);
		expect(fragment.querySelector('[data-field-name="id"]')).not.toBeNull();
	});

	// Focus lands on the row after extracting, so the row has to work there.
	it.each(['Enter', ' '])('the row can be toggled with "%s"', (key) => {
		composer = renderComposer('query Q { post { id } author { id } }');
		const press = () =>
			act(() => {
				composer.container
					.querySelector('[data-field-path="query:Q|post"]')
					.dispatchEvent(
						new KeyboardEvent('keydown', { key, bubbles: true })
					);
			});
		press();
		expect(composer.edits).toEqual([format('query Q { author { id } }')]);
		press();
		expect(composer.edits[1]).toBe(
			format('query Q { author { id } post { id } }')
		);
	});

	// The offset the composer knows belongs to the old text, so in the new one
	// it can point into any definition, and the row must survive that.
	it.each([
		[
			'a field row',
			'query Q { post { id title author { id name posts { title } } } }',
			'post',
		],
		[
			'a type row',
			'query Q { node { id ... on Post { id title author { id name } } } }',
			'Post',
		],
		[
			'a row in the second operation',
			'query A { author { id name } }\nquery B { post { id title } }',
			'post',
		],
		[
			'a row in a fragment',
			'query A { post { ...P } }\nfragment P on Post { id author { id name } }',
			'author',
		],
	])(
		'keeps focus on %s wherever the editor cursor is',
		(_name, query, label) => {
			for (let cursor = 0; cursor <= query.length; cursor++) {
				composer?.unmount();
				composer = renderComposer(query, cursor);
				if (!composer.getButton(label)) {
					const toggles = composer.container.querySelectorAll(
						'.graphiql-operation-toggle'
					);
					act(() => toggles[1].click());
				}
				const button = composer.getButton(label);
				const row =
					button.parentElement.querySelector('[role="button"]');
				button.focus();
				composer.extract(label);

				expect(row.isConnected).toBe(true);
				expect(document.activeElement).toBe(row);
			}
		}
	);

	it('follows the editor cursor again once it moves', () => {
		const query = 'query Q { post { id title } }';
		composer = renderComposer(query, query.length);
		composer.extract('post');
		const expanded = () =>
			[
				...composer.container.querySelectorAll(
					'.graphiql-operation-toggle'
				),
			].map((toggle) => toggle.getAttribute('aria-expanded'));

		expect(expanded()).toEqual(['true', 'false']);
		composer.moveCursor(composer.edits[0].indexOf('fragment'));
		expect(expanded()).toEqual(['false', 'true']);
		composer.moveCursor(0);
		expect(expanded()).toEqual(['true', 'false']);
	});

	it('shows a new fragment as selected on a type row', () => {
		composer = renderComposer('query Q { node { ... on Post { id } } }');
		composer.extract('Post');

		const clickRow = (name) =>
			act(() =>
				composer.container
					.querySelector(
						`.graphiql-explorer-Post .graphiql-explorer-${name} [role="button"]`
					)
					.click()
			);
		clickRow('title');
		clickRow('PostFields');
		expect(format(composer.edits[2])).toBe(
			format(
				'query Q { node { ... on Post { title } } } fragment PostFields on Post { id }'
			)
		);
	});

	it.each([
		['a field row', 'query Q { post { id } }', 'post'],
		['a type row', 'query Q { node { ... on Post { id } } }', 'Post'],
	])(
		'does not overwrite text that does not parse from %s',
		(_, query, name) => {
			composer = renderComposer(query);
			composer.type(`${query} query Unfinished { author(`);

			expect(composer.getButton(name).disabled).toBe(true);
			composer.extract(name);
			expect(composer.edits).toEqual([]);

			composer.type(`${query} query Finished { author { name } }`);
			expect(composer.getButton(name).disabled).toBe(false);
			composer.extract(name);
			expect(composer.edits).toHaveLength(1);
			expect(composer.edits[0]).toContain('query Finished');
			expect(composer.edits[0]).toContain('...PostFields');
		}
	);

	it('is disabled while it shows an earlier document', () => {
		composer = renderComposer('query Q { post { id } }');
		composer.unmount();
		composer = renderComposer('query Q { post { id } } }');

		expect(composer.getButton('post').disabled).toBe(true);
	});

	it.each([
		['a field row', 'query Q { post { id } }', 'post', 'Enter'],
		['a field row', 'query Q { post { id } }', 'post', ' '],
		[
			'a type row',
			'query Q { node { ... on Post { id } } }',
			'Post',
			'Enter',
		],
		['a type row', 'query Q { node { ... on Post { id } } }', 'Post', ' '],
	])(
		'leaves %s selected while the key is still held (%#)',
		(_, query, name, key) => {
			composer = renderComposer(query);
			composer.extract(name);

			const press = (repeat) => {
				const event = new window.KeyboardEvent('keydown', {
					key,
					repeat,
					bubbles: true,
					cancelable: true,
				});
				act(() => document.activeElement.dispatchEvent(event));
				return event;
			};
			// Still handled, so that Space doesn't scroll the panel.
			expect(press(true).defaultPrevented).toBe(true);
			expect(composer.edits).toHaveLength(1);
			press(false);
			expect(composer.edits).toHaveLength(2);
		}
	);

	it('shows a new fragment as selected inside an inline fragment', () => {
		composer = renderComposer(
			'query Q { node { ... on Post { author { name } } } }'
		);
		composer.extract('author');

		expect(
			composer.container.querySelector('.graphiql-explorer-AuthorFields')
		).not.toBeNull();
	});
});
