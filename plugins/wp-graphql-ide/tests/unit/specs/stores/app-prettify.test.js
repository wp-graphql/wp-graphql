import { createRegistry, createReduxStore } from '@wordpress/data';
import { store as appStore } from '../../../../src/stores/app';

const setup = (doc) => {
	const saveDocument = jest.fn(() => ({ type: 'SAVE' }));
	const registry = createRegistry();
	registry.register(appStore);
	registry.register(
		createReduxStore('wpgraphql-ide/document-editor', {
			reducer: (state = {}) => state,
			selectors: { getActiveDocument: () => doc },
			actions: { saveDocument },
		})
	);
	return {
		app: registry.dispatch('wpgraphql-ide/app'),
		state: registry.select('wpgraphql-ide/app'),
		saveDocument,
	};
};

describe('prettify', () => {
	let warn;

	beforeEach(() => {
		warn = jest.spyOn(console, 'warn').mockImplementation(() => {});
	});

	afterEach(() => warn.mockRestore());

	it('keeps the comments of the query', async () => {
		const { app, state } = setup({ id: 'temp-1' });
		app.setQuery('# Shortcuts\n{posts{nodes{id}}}');

		await app.prettifyDocument();

		expect(state.getQuery()).toBe(
			'# Shortcuts\n{\n  posts {\n    nodes {\n      id\n    }\n  }\n}'
		);
	});

	it('formats and saves the variables and headers', async () => {
		const { app, state, saveDocument } = setup({ id: 'temp-1' });
		app.setVariables('{"first":5}');
		app.setHeaders('{"X-Test":"1"}');

		await app.prettifyDocument();

		const variables = '{\n  "first": 5\n}';
		const headers = '{\n  "X-Test": "1"\n}';
		expect(state.getVariables()).toBe(variables);
		expect(state.getHeaders()).toBe(headers);
		expect(saveDocument).toHaveBeenCalledTimes(1);
		expect(saveDocument).toHaveBeenCalledWith('temp-1', {
			variables,
			headers,
		});
	});

	it('leaves a pane that does not parse alone and formats the others', async () => {
		const { app, state, saveDocument } = setup({ id: 'temp-1' });
		app.setQuery('{ posts { ');
		app.setVariables('{"first":');
		app.setHeaders('{"X-Test":"1"}');

		await app.prettifyDocument();

		expect(state.getQuery()).toBe('{ posts { ');
		expect(state.getVariables()).toBe('{"first":');
		expect(saveDocument).toHaveBeenCalledWith('temp-1', {
			headers: '{\n  "X-Test": "1"\n}',
		});
	});

	it('does not touch a published document', async () => {
		const { app, state, saveDocument } = setup({
			id: 7,
			status: 'publish',
		});
		app.setQuery('{posts{nodes{id}}}');
		app.setVariables('{"first":5}');

		await app.prettifyDocument();

		expect(state.getQuery()).toBe('{posts{nodes{id}}}');
		expect(state.getVariables()).toBe('{"first":5}');
		expect(saveDocument).not.toHaveBeenCalled();
	});

	it('does not overwrite a query that changed while formatting', async () => {
		const { app, state } = setup({ id: 'temp-1' });
		app.setQuery('{posts{nodes{id}}}');

		const formatting = app.prettifyDocument();
		app.setQuery('{pages{nodes{id}}}');
		await formatting;

		expect(state.getQuery()).toBe('{pages{nodes{id}}}');
	});
});
