import '@testing-library/jest-dom';
import React from 'react';
import { render, screen, fireEvent, within } from '@testing-library/react';
import { buildSchema } from 'graphql';

// `@wordpress/components` probes matchMedia at render time; jsdom doesn't
// ship it. Stub before the component imports.
if (typeof window.matchMedia !== 'function') {
	window.matchMedia = () => ({
		matches: false,
		media: '',
		onchange: null,
		addListener: () => {},
		removeListener: () => {},
		addEventListener: () => {},
		removeEventListener: () => {},
		dispatchEvent: () => false,
	});
}

// Focusing a field scrolls its row into view; jsdom has no layout, so the
// method doesn't exist there.
if (typeof window.Element.prototype.scrollIntoView !== 'function') {
	window.Element.prototype.scrollIntoView = () => {};
}

// The real `@wordpress/components` drags an untransformed ESM `uuid`
// into jest; the panel only uses `Button`, so stub it with a plain
// button element.
jest.mock('@wordpress/components', () => ({
	// eslint-disable-next-line react/prop-types
	Button: ({ children, onClick, className }) => (
		<button type="button" className={className} onClick={onClick}>
			{children}
		</button>
	),
}));

// Mock the wp-data app store the panel reads its schema from. Stash on
// global so jest.mock's factory can reach the same refs without tripping
// the "no out-of-scope variables" guard.
global.__dep = {
	schema: null,
	docsNavTarget: null,
	setDocsNavTarget: jest.fn(),
};

jest.mock('@wordpress/data', () => {
	const stores = {
		'wpgraphql-ide/app': {
			schema: () => global.__dep.schema,
			getDocsNavTarget: () => global.__dep.docsNavTarget,
		},
	};
	return {
		useSelect: (cb) => cb((name) => stores[name]),
		useDispatch: () => ({
			setDocsNavTarget: global.__dep.setDocsNavTarget,
		}),
	};
});

const { __dep } = global;

// eslint-disable-next-line import/first
import { DocsExplorerPanel } from '../../../../src/components/DocsExplorerPanel';

// Mirrors the shape from issue #4028: an interface hierarchy (interfaces
// implementing interfaces) plus object types implementing them, and a
// union to confirm existing sections are untouched.
const SDL = /* GraphQL */ `
	interface Node {
		id: ID!
	}

	interface ContentTemplate implements Node {
		id: ID!
		templateName: String
	}

	type DefaultTemplate implements ContentTemplate & Node {
		id: ID!
		templateName: String
	}

	type PageNoTitle implements ContentTemplate & Node {
		id: ID!
		templateName: String
	}

	type Plain {
		note: String
	}

	type Query {
		node: Node
		plain: Plain
	}
`;

const SEARCH_SDL = /* GraphQL */ `
	type Post {
		id: ID
	}

	type PostFormat {
		id: ID
	}

	type CreatePostInput {
		id: ID
	}

	type CategoryToPostConnection {
		id: ID
	}

	type Compost {
		id: ID
	}

	type SearchFields {
		post: String
		postStatus: String
		createPostInput: String
		categoryToPostConnection: String
		compost: String
	}

	type Query {
		search: SearchFields
	}
`;

const cappedTypes = Array.from(
	{ length: 30 },
	(_, index) => `type Alpha${index}Target { id: ID }`
).join('\n');
const cappedFields = Array.from(
	{ length: 55 },
	(_, index) => `alpha${index}Target: String`
).join('\n');
const CAPPED_SEARCH_SDL = /* GraphQL */ `
	type Target {
		id: ID
	}

	${cappedTypes}

	type FieldContainer {
		target: String
		${cappedFields}
	}

	type Query {
		target: Target
		fields: FieldContainer
	}
`;

// Type rows carry a composed accessible name so the kind reaches screen
// readers too: "Page, Object" in a list that mixes kinds, "query: RootQuery"
// for a root entry, bare "Node" where neither applies. Match the type name
// wherever it sits in that name, without matching a longer type that merely
// contains it (`Node` must not match `ContentNode, Object`).
const typeRow = (name) => new RegExp(`(^|: )${name}(,|$)`);

// Navigate the panel to a type detail view via the schema search input —
// the same path a user takes.
function openType(name) {
	fireEvent.change(
		screen.getByRole('textbox', {
			name: 'Search GraphQL schema types and fields',
		}),
		{ target: { value: name } }
	);
	const typesGroup = screen
		.getByText('Types')
		.closest('.wpgraphql-ide-docs-search-group');
	fireEvent.click(
		within(typesGroup).getByRole('button', { name: typeRow(name) })
	);
}

function section(title) {
	const el = screen
		.queryByText(title)
		?.closest('.wpgraphql-ide-docs-section');
	return el ? within(el) : null;
}

// The collapse/expand toggle button for a section heading.
function sectionToggle(title) {
	return screen.getByText(title).closest('button');
}

function searchSchema(term) {
	fireEvent.change(
		screen.getByRole('textbox', {
			name: 'Search GraphQL schema types and fields',
		}),
		{ target: { value: term } }
	);
}

function searchGroup(title) {
	return screen.getByText(title).closest('.wpgraphql-ide-docs-search-group');
}

function fieldPath(row) {
	const type = row.querySelector('.wpgraphql-ide-docs-field-link-type');
	const field = row.querySelector('.wpgraphql-ide-docs-field-link-name');
	return `${type.textContent}.${field.textContent}`;
}

// Regression coverage for #4836.
describe('DocsExplorerPanel — schema reference', () => {
	beforeEach(() => {
		__dep.schema = buildSchema(`
			enum Status { LIVE OLD @deprecated(reason: "Use LIVE") }
			scalar JSON
			input Filter {
				enabled: Boolean = false
				label: String = ""
				limit: Int = 0
				options: JSON = { sort: "asc" }
			}
			type Orphan { id: ID }
			type Query {
				posts(status: Status = LIVE, filter: Filter, tag: String = null): String
				legacy: String @deprecated(reason: "Use &quot;posts&quot;")
			}
		`);
		__dep.docsNavTarget = null;
		render(<DocsExplorerPanel />);
	});

	it('links even unreachable types without exposing introspection types', () => {
		const types = section('All Types');
		expect(types.queryByText('__Schema')).not.toBeInTheDocument();
		fireEvent.click(types.getByRole('button', { name: 'Orphan, Object' }));
		expect(section('Fields').getByText('id')).toBeVisible();
	});

	it('keeps deprecated fields searchable and separate from current fields', () => {
		searchSchema('legacy');
		fireEvent.click(within(searchGroup('Fields')).getByRole('button'));
		expect(section('Fields').queryByText('legacy')).toBeNull();
		const deprecated = section('Deprecated Fields');
		expect(deprecated.getByText('legacy')).toBeVisible();
		expect(deprecated.getByText('Use "posts"')).toBeVisible();
	});

	it('lists deprecated enum values with their reasons', () => {
		openType('Status');
		expect(section('Values').queryByText('OLD')).toBeNull();
		const deprecated = section('Deprecated Values');
		expect(deprecated.getByText('OLD')).toBeVisible();
		expect(deprecated.getByText('Use LIVE')).toBeVisible();
	});

	it('prints GraphQL defaults including explicit null and falsy inputs', () => {
		openType('Query');
		fireEvent.click(screen.getByRole('button', { name: /3 arguments/ }));
		expect(screen.getByText('= LIVE')).toBeVisible();
		expect(screen.getByText('= null')).toBeVisible();
		expect(screen.getAllByText(/^= /)).toHaveLength(2);
		fireEvent.click(screen.getByRole('button', { name: 'Filter' }));
		expect(screen.getByText('= false')).toBeVisible();
		expect(screen.getByText('= ""')).toBeVisible();
		expect(screen.getByText('= 0')).toBeVisible();
		expect(screen.getByText('options')).toBeVisible();
	});
});

describe('DocsExplorerPanel — search ranking', () => {
	beforeEach(() => {
		__dep.schema = buildSchema(SEARCH_SDL);
		__dep.docsNavTarget = null;
		__dep.setDocsNavTarget.mockReset();
	});

	it('ranks exact, prefix, camel-case segment, and substring type matches', () => {
		render(<DocsExplorerPanel />);
		searchSchema('post');

		const names = within(searchGroup('Types'))
			.getAllByRole('button')
			.map((row) => row.getAttribute('aria-label'));

		expect(names).toEqual([
			'Post, Object',
			'PostFormat, Object',
			'CreatePostInput, Object',
			'CategoryToPostConnection, Object',
			'Compost, Object',
		]);
	});

	it('applies the same relevance order to field matches', () => {
		render(<DocsExplorerPanel />);
		searchSchema('post');

		const paths = within(searchGroup('Fields'))
			.getAllByRole('button')
			.map(fieldPath);

		expect(paths).toEqual([
			'SearchFields.post',
			'SearchFields.postStatus',
			'SearchFields.createPostInput',
			'SearchFields.categoryToPostConnection',
			'SearchFields.compost',
		]);
	});

	it('applies result caps after ranking', () => {
		__dep.schema = buildSchema(CAPPED_SEARCH_SDL);
		render(<DocsExplorerPanel />);
		searchSchema('target');

		const typeRows = within(searchGroup('Types')).getAllByRole('button');
		expect(typeRows).toHaveLength(25);
		expect(typeRows[0]).toHaveAccessibleName('Target, Object');

		const fieldRows = within(searchGroup('Fields')).getAllByRole('button');
		expect(fieldRows).toHaveLength(50);
		expect(fieldPath(fieldRows[0])).toBe('FieldContainer.target');
	});
});

describe('DocsExplorerPanel — interface relationships', () => {
	beforeEach(() => {
		__dep.schema = buildSchema(SDL);
		__dep.docsNavTarget = null;
		__dep.setDocsNavTarget.mockReset();
	});

	it('shows an Implements section on an object type, linking each interface', () => {
		render(<DocsExplorerPanel />);
		openType('DefaultTemplate');

		const implementsSection = section('Implements');
		expect(implementsSection).not.toBeNull();
		expect(
			implementsSection.getByRole('button', {
				name: typeRow('ContentTemplate'),
			})
		).toBeInTheDocument();
		expect(
			implementsSection.getByRole('button', { name: typeRow('Node') })
		).toBeInTheDocument();
	});

	it('shows Implements and Implementations sections on an interface type', () => {
		render(<DocsExplorerPanel />);
		openType('ContentTemplate');

		// ContentTemplate implements Node…
		const implementsSection = section('Implements');
		expect(implementsSection).not.toBeNull();
		expect(
			implementsSection.getByRole('button', { name: typeRow('Node') })
		).toBeInTheDocument();

		// …and is implemented by the two templates.
		const implementationsSection = section('Implementations');
		expect(implementationsSection).not.toBeNull();
		expect(
			implementationsSection.getByRole('button', {
				name: typeRow('DefaultTemplate'),
			})
		).toBeInTheDocument();
		expect(
			implementationsSection.getByRole('button', {
				name: typeRow('PageNoTitle'),
			})
		).toBeInTheDocument();
	});

	it('lists interfaces that implement an interface among its implementations', () => {
		render(<DocsExplorerPanel />);
		openType('Node');

		const implementationsSection = section('Implementations');
		expect(implementationsSection).not.toBeNull();
		// Objects and the implementing interface both appear.
		expect(
			implementationsSection.getByRole('button', {
				name: typeRow('ContentTemplate'),
			})
		).toBeInTheDocument();
		expect(
			implementationsSection.getByRole('button', {
				name: typeRow('DefaultTemplate'),
			})
		).toBeInTheDocument();
	});

	it('navigates to the interface when an Implements link is clicked', () => {
		render(<DocsExplorerPanel />);
		openType('DefaultTemplate');

		fireEvent.click(
			section('Implements').getByRole('button', {
				name: typeRow('ContentTemplate'),
			})
		);

		// Now on the ContentTemplate detail view — it has its own
		// Implementations section.
		expect(
			screen.getByText('ContentTemplate', {
				selector: '.wpgraphql-ide-docs-type-name',
			})
		).toBeInTheDocument();
		expect(section('Implementations')).not.toBeNull();
	});

	it('navigates to the implementing type when an Implementations link is clicked', () => {
		render(<DocsExplorerPanel />);
		openType('ContentTemplate');

		fireEvent.click(
			section('Implementations').getByRole('button', {
				name: typeRow('PageNoTitle'),
			})
		);

		expect(
			screen.getByText('PageNoTitle', {
				selector: '.wpgraphql-ide-docs-type-name',
			})
		).toBeInTheDocument();
	});

	it('omits both sections for types with no interface relationships', () => {
		render(<DocsExplorerPanel />);
		openType('Plain');

		expect(screen.queryByText('Implements')).not.toBeInTheDocument();
		expect(screen.queryByText('Implementations')).not.toBeInTheDocument();
	});
});

describe('DocsExplorerPanel — click affordances', () => {
	beforeEach(() => {
		__dep.schema = buildSchema(SDL);
		__dep.docsNavTarget = null;
		__dep.setDocsNavTarget.mockReset();
	});

	// The whole row is tinted on hover, so the whole row has to be the
	// button. Previously the row was an inert div wrapping a smaller button,
	// so most of the highlighted area did nothing when clicked.
	it('makes the entire type entry row the click target', () => {
		render(<DocsExplorerPanel />);
		openType('ContentTemplate');

		const row = section('Implementations').getByRole('button', {
			name: typeRow('PageNoTitle'),
		});
		expect(row).toHaveClass('wpgraphql-ide-docs-type-entry');

		// The kind badge is inside that same button, not a sibling of it —
		// clicking it navigates rather than landing on dead space.
		expect(
			within(row).getByText('object', { exact: false })
		).toBeInTheDocument();
	});

	// The kind is the only thing separating an object from an interface in
	// an Implementations list, so it has to reach a screen reader and not
	// just the eye.
	it('names each type row with its kind', () => {
		render(<DocsExplorerPanel />);
		openType('Node');

		const implementations = section('Implementations');
		expect(
			implementations.getByRole('button', {
				name: 'ContentTemplate, Interface',
			})
		).toBeInTheDocument();
		expect(
			implementations.getByRole('button', {
				name: 'DefaultTemplate, Object',
			})
		).toBeInTheDocument();
	});

	// A field row has nowhere to navigate to, so it must not be a button or
	// announce itself as one; only the type badge and args toggle inside it
	// are interactive.
	it('leaves field rows non-interactive', () => {
		render(<DocsExplorerPanel />);
		openType('DefaultTemplate');

		const fieldName = screen.getByText('templateName', {
			selector: '.wpgraphql-ide-docs-field-name',
		});
		const fieldRow = fieldName.closest('.wpgraphql-ide-docs-field');

		expect(fieldRow).not.toBeNull();
		expect(fieldRow.tagName).toBe('DIV');
		expect(fieldRow).not.toHaveAttribute('role');
		expect(fieldRow).not.toHaveAttribute('onclick');
	});
});

describe('DocsExplorerPanel — collapsible sections', () => {
	beforeEach(() => {
		__dep.schema = buildSchema(SDL);
		__dep.docsNavTarget = null;
		__dep.setDocsNavTarget.mockReset();
	});

	it('sections start expanded and show an entry count', () => {
		render(<DocsExplorerPanel />);
		openType('DefaultTemplate');

		const toggle = sectionToggle('Implements');
		expect(toggle).toHaveAttribute('aria-expanded', 'true');
		// DefaultTemplate implements ContentTemplate & Node.
		expect(within(toggle).getByText('2')).toBeInTheDocument();
	});

	it('collapses and re-expands a relationship section', () => {
		render(<DocsExplorerPanel />);
		openType('DefaultTemplate');

		const toggle = sectionToggle('Implements');
		fireEvent.click(toggle);
		expect(toggle).toHaveAttribute('aria-expanded', 'false');
		expect(
			screen.queryByRole('button', { name: 'ContentTemplate' })
		).not.toBeInTheDocument();

		fireEvent.click(toggle);
		expect(toggle).toHaveAttribute('aria-expanded', 'true');
		expect(
			screen.getByRole('button', { name: typeRow('ContentTemplate') })
		).toBeInTheDocument();
	});

	it('collapses the Fields section', () => {
		render(<DocsExplorerPanel />);
		openType('DefaultTemplate');

		expect(screen.getByText('templateName')).toBeInTheDocument();

		fireEvent.click(sectionToggle('Fields'));
		expect(screen.queryByText('templateName')).not.toBeInTheDocument();
	});

	it('resets collapse state to expanded when navigating to another type', () => {
		render(<DocsExplorerPanel />);
		openType('DefaultTemplate');

		fireEvent.click(sectionToggle('Implements'));
		expect(sectionToggle('Implements')).toHaveAttribute(
			'aria-expanded',
			'false'
		);

		// A different type's view starts expanded…
		openType('PageNoTitle');
		expect(sectionToggle('Implements')).toHaveAttribute(
			'aria-expanded',
			'true'
		);

		// …and so does the original type when revisited via Back.
		fireEvent.click(screen.getByRole('button', { name: 'Back' }));
		expect(
			screen.getByText('DefaultTemplate', {
				selector: '.wpgraphql-ide-docs-type-name',
			})
		).toBeInTheDocument();
		expect(sectionToggle('Implements')).toHaveAttribute(
			'aria-expanded',
			'true'
		);
	});

	// `TypeView` is keyed by type name, so hopping between two fields of the
	// SAME type never remounts it and the collapse state carries over. The
	// Fields section still has to re-open, or the field the user asked for
	// sits inside a collapsed section.
	it('re-expands Fields when the focus target moves within one type', () => {
		__dep.docsNavTarget = {
			typeName: 'DefaultTemplate',
			fieldName: 'templateName',
		};
		const { rerender } = render(<DocsExplorerPanel />);
		expect(screen.getByText('templateName')).toBeInTheDocument();

		fireEvent.click(sectionToggle('Fields'));
		expect(sectionToggle('Fields')).toHaveAttribute(
			'aria-expanded',
			'false'
		);

		// Same type, different field — e.g. a second cmd-click in the editor.
		__dep.docsNavTarget = {
			typeName: 'DefaultTemplate',
			fieldName: 'id',
		};
		rerender(<DocsExplorerPanel />);

		expect(sectionToggle('Fields')).toHaveAttribute(
			'aria-expanded',
			'true'
		);
		expect(screen.getByText('id')).toBeInTheDocument();
	});
});
