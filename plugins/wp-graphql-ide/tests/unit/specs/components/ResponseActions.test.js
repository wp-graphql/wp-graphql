import { select } from '@wordpress/data';
import copy from 'copy-to-clipboard';
import { registerStores } from '../../../../src/stores';
import { initializeRegistry } from '../../../../src/registry';
import hooks from '../../../../src/wordpress-hooks';

jest.mock('copy-to-clipboard', () => jest.fn());

describe('Copy response (#4837)', () => {
	const parsedResponse = {
		data: { title: 'Page' },
		extensions: { count: 3 },
	};
	const response = JSON.stringify(parsedResponse, null, 2);
	let action;

	beforeAll(() => {
		registerStores();
		initializeRegistry();
		action = select('wpgraphql-ide/response-actions')
			.responseActions()
			.find(({ name }) => name === 'copy-response');
	});

	it.each(['data', 'full'])(
		'copies the %s scope and closes the menu',
		async (dataScope) => {
			const closeMenu = jest.fn();
			copy.mockResolvedValueOnce(true);
			await action.onClick({
				response,
				parsedResponse,
				dataScope,
				closeMenu,
			});
			expect(copy).toHaveBeenLastCalledWith(
				dataScope === 'data'
					? JSON.stringify(parsedResponse.data, null, 2)
					: response
			);
			expect(closeMenu).toHaveBeenCalled();
		}
	);

	it('reports a failed clipboard write instead of claiming success', async () => {
		const notice = jest.fn();
		hooks.addAction('wpgraphql-ide.notice', 'test/copy', notice);
		try {
			copy.mockResolvedValueOnce(false);
			await action.onClick({
				response,
				dataScope: 'full',
				closeMenu: jest.fn(),
			});
			expect(notice).toHaveBeenCalledWith(
				'Could not copy response',
				'error'
			);
		} finally {
			hooks.removeAction('wpgraphql-ide.notice', 'test/copy');
		}
	});

	it('does not copy an empty pane or substitute errors for missing data', () => {
		expect(action.isDisabled({ dataScope: 'full', response: '' })).toBe(
			true
		);
		expect(
			action.isDisabled({
				dataScope: 'data',
				response: '{"data":null}',
				parsedResponse: { data: null },
			})
		).toBe(true);
	});
});
