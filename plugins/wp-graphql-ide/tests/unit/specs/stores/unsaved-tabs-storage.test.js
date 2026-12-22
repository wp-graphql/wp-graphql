import {
	saveUnsavedTab,
	getUnsavedTabs,
	scrubUnsavedTabHeaders,
} from '../../../../src/stores/document-editor/unsaved-tabs-storage';

const KEY = 'wpgraphql-ide:unsaved-tabs:v1:user-7:ctx-admin';

const setData = (persistHeaders) => {
	window.WPGRAPHQL_IDE_DATA = {
		context: { currentUserId: 7 },
		persistHeaders,
	};
};

const readRaw = () => JSON.parse(window.localStorage.getItem(KEY));

const tab = {
	id: 'temp-1',
	title: 'T',
	query: '{ a }',
	variables: '{"v":1}',
	headers: '{"Authorization":"Bearer x"}',
	lastSavedHeaders: '{"Authorization":"Bearer y"}',
};

describe('unsaved-tabs-storage header persistence', () => {
	beforeEach(() => {
		window.localStorage.clear();
	});

	afterEach(() => {
		delete window.WPGRAPHQL_IDE_DATA;
	});

	it('stores empty headers and lastSavedHeaders when persistHeaders is off', () => {
		setData(false);
		saveUnsavedTab(tab);
		const [stored] = readRaw();
		expect(stored.headers).toBe('');
		expect(stored.lastSavedHeaders).toBe('');
		expect(stored.query).toBe('{ a }');
		expect(stored.variables).toBe('{"v":1}');
	});

	it('stores headers unchanged when persistHeaders is on', () => {
		setData(true);
		saveUnsavedTab(tab);
		const [stored] = readRaw();
		expect(stored.headers).toBe(tab.headers);
		expect(stored.lastSavedHeaders).toBe(tab.lastSavedHeaders);
	});

	it('scrubUnsavedTabHeaders removes headers that were stored earlier', () => {
		setData(true);
		saveUnsavedTab(tab);
		setData(false);
		scrubUnsavedTabHeaders();
		const [stored] = getUnsavedTabs();
		expect(stored.headers).toBe('');
		expect(stored.lastSavedHeaders).toBe('');
		expect(stored.query).toBe('{ a }');
	});

	it('scrubUnsavedTabHeaders does not create a bucket when none exists', () => {
		setData(false);
		scrubUnsavedTabHeaders();
		expect(window.localStorage.getItem(KEY)).toBeNull();
	});
});
