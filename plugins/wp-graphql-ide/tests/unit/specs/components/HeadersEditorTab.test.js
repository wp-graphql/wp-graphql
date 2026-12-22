import '@testing-library/jest-dom';
import React from 'react';
import { render, screen, fireEvent } from '@testing-library/react';

// `@wordpress/components` probes matchMedia at render time; jsdom lacks it.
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

global.__het = { saveUserPreference: jest.fn() };

jest.mock('@wordpress/data', () => ({
	...jest.requireActual('@wordpress/data'),
	useDispatch: () => ({
		saveUserPreference: global.__het.saveUserPreference,
	}),
}));
// CodeMirror is irrelevant here; the toggle is what is under test.
jest.mock('../../../../src/components/editors/JSONEditor', () => ({
	JSONEditor: () => <div data-testid="json-editor" />,
}));
jest.mock('../../../../src/api/history-local', () => ({
	scrubHistoryHeaders: jest.fn(),
}));
jest.mock('../../../../src/stores/document-editor/unsaved-tabs-storage', () => ({
	scrubUnsavedTabHeaders: jest.fn(),
}));

const { __het } = global;

// eslint-disable-next-line import/first
import { HeadersEditorTab } from '../../../../src/components/editor-bottom-tabs/HeadersEditorTab';
// eslint-disable-next-line import/first
import { scrubHistoryHeaders } from '../../../../src/api/history-local';
// eslint-disable-next-line import/first
import { scrubUnsavedTabHeaders } from '../../../../src/stores/document-editor/unsaved-tabs-storage';

const setData = (data) => {
	window.WPGRAPHQL_IDE_DATA = data;
};

describe('HeadersEditorTab persist-headers toggle', () => {
	beforeEach(() => {
		jest.clearAllMocks();
	});

	afterEach(() => {
		delete window.WPGRAPHQL_IDE_DATA;
	});

	it('saves the preference when the toggle is switched on', () => {
		setData({ isUserLoggedIn: true, persistHeaders: false });
		render(<HeadersEditorTab headers="" onHeadersChange={() => {}} />);

		fireEvent.click(screen.getByRole('checkbox'));

		expect(__het.saveUserPreference).toHaveBeenCalledWith(
			'persist_headers',
			true
		);
		expect(window.WPGRAPHQL_IDE_DATA.persistHeaders).toBe(true);
		expect(scrubHistoryHeaders).not.toHaveBeenCalled();
		expect(scrubUnsavedTabHeaders).not.toHaveBeenCalled();
	});

	it('cleans stored headers when the toggle is switched off', () => {
		setData({ isUserLoggedIn: true, persistHeaders: true });
		render(<HeadersEditorTab headers="" onHeadersChange={() => {}} />);

		fireEvent.click(screen.getByRole('checkbox'));

		expect(__het.saveUserPreference).toHaveBeenCalledWith(
			'persist_headers',
			false
		);
		expect(window.WPGRAPHQL_IDE_DATA.persistHeaders).toBe(false);
		expect(scrubHistoryHeaders).toHaveBeenCalledTimes(1);
		expect(scrubUnsavedTabHeaders).toHaveBeenCalledTimes(1);
	});

	it('hides the toggle for users without IDE access in endpoint mode', () => {
		setData({ isUserLoggedIn: true, endpointMode: true });
		render(<HeadersEditorTab headers="" onHeadersChange={() => {}} />);

		expect(screen.queryByRole('checkbox')).toBeNull();
		expect(screen.getByTestId('json-editor')).toBeInTheDocument();
	});

	it('hides the toggle from anonymous visitors', () => {
		setData({ isUserLoggedIn: false });
		render(<HeadersEditorTab headers="" onHeadersChange={() => {}} />);

		expect(screen.queryByRole('checkbox')).toBeNull();
		expect(screen.getByTestId('json-editor')).toBeInTheDocument();
	});
});
