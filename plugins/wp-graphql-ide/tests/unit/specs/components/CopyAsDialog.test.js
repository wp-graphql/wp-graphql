import '@testing-library/jest-dom';
import React from 'react';
import { render, screen, fireEvent, waitFor } from '@testing-library/react';
import copy from 'copy-to-clipboard';

jest.mock('copy-to-clipboard', () => jest.fn());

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

import { CopyAsDialog } from '../../../../src/components/dialogs/CopyAsDialog';

const baseProps = {
	query: '{ posts { nodes { id } } }',
	variables: '{"first":2}',
	headers: '{"Authorization":"Bearer secret"}',
	httpMethod: 'POST',
	isAuthenticated: true,
	onClose: jest.fn(),
	onCopy: jest.fn(),
};

describe('CopyAsDialog', () => {
	beforeEach(() => {
		jest.clearAllMocks();
		copy.mockResolvedValue(true);
		window.WPGRAPHQL_IDE_DATA = {
			graphqlEndpoint: 'https://example.com/index.php?graphql',
			nonce: 'nonce-123',
		};
	});

	afterEach(() => {
		delete window.WPGRAPHQL_IDE_DATA;
	});

	it('copies cURL without auth headers by default and closes', async () => {
		render(<CopyAsDialog {...baseProps} />);

		expect(
			screen.getByRole('button', { name: 'Copy as cURL' })
		).toBeInTheDocument();
		expect(
			screen.getByRole('button', {
				name: 'Copy as JavaScript fetch',
			})
		).toBeInTheDocument();
		expect(
			screen.getByRole('button', {
				name: 'Copy as PHP (WordPress HTTP API)',
			})
		).toBeInTheDocument();
		expect(
			screen.getByRole('button', { name: 'Copy as PHP (graphql())' })
		).toBeInTheDocument();

		fireEvent.click(screen.getByRole('button', { name: 'Copy as cURL' }));

		await waitFor(() => expect(baseProps.onClose).toHaveBeenCalledTimes(1));
		expect(copy).toHaveBeenCalledTimes(1);
		const code = copy.mock.calls[0][0];
		expect(code).toContain(
			"curl -X POST 'https://example.com/index.php?graphql'"
		);
		expect(code).toContain('--data-raw');
		expect(code).not.toContain('Authorization');
		expect(code).not.toContain('Bearer secret');
		expect(code).not.toContain('nonce-123');
		expect(baseProps.onCopy).toHaveBeenCalledTimes(1);
	});

	it('includes auth headers when the user opts in', async () => {
		render(<CopyAsDialog {...baseProps} />);

		fireEvent.click(
			screen.getByRole('checkbox', {
				name: /Include authentication headers/i,
			})
		);
		fireEvent.click(screen.getByRole('button', { name: 'Copy as cURL' }));

		await waitFor(() => expect(copy).toHaveBeenCalledTimes(1));
		const code = copy.mock.calls[0][0];
		expect(code).toContain('Authorization: Bearer secret');
		expect(code).toContain('X-WP-Nonce: nonce-123');
	});

	it('copies wp_remote_get for a GET request while keeping the HTTP API label', async () => {
		render(<CopyAsDialog {...baseProps} httpMethod="GET" />);

		fireEvent.click(
			screen.getByRole('button', {
				name: 'Copy as PHP (WordPress HTTP API)',
			})
		);

		await waitFor(() => expect(copy).toHaveBeenCalledTimes(1));
		expect(copy.mock.calls[0][0]).toContain('wp_remote_get(');
	});

	it('reports malformed variables without copying or closing', async () => {
		render(<CopyAsDialog {...baseProps} variables="{bad" />);

		fireEvent.click(screen.getByRole('button', { name: 'Copy as cURL' }));

		expect(await screen.findByRole('alert')).toHaveTextContent(
			/Variables are not valid JSON/i
		);
		expect(copy).not.toHaveBeenCalled();
		expect(baseProps.onCopy).not.toHaveBeenCalled();
		expect(baseProps.onClose).not.toHaveBeenCalled();
	});

	it('reports a resolved clipboard failure without claiming success', async () => {
		copy.mockResolvedValue(false);
		render(<CopyAsDialog {...baseProps} />);

		fireEvent.click(screen.getByRole('button', { name: 'Copy as cURL' }));

		expect(await screen.findByRole('alert')).toHaveTextContent(
			/Could not copy to clipboard/i
		);
		expect(baseProps.onCopy).not.toHaveBeenCalled();
		expect(baseProps.onClose).not.toHaveBeenCalled();
	});

	it('reports a rejected clipboard write without claiming success', async () => {
		copy.mockRejectedValue(new Error('Clipboard denied'));
		render(<CopyAsDialog {...baseProps} />);

		fireEvent.click(screen.getByRole('button', { name: 'Copy as cURL' }));

		expect(await screen.findByRole('alert')).toHaveTextContent(
			/Could not copy to clipboard/i
		);
		expect(baseProps.onCopy).not.toHaveBeenCalled();
		expect(baseProps.onClose).not.toHaveBeenCalled();
	});

	it('passes the selected operation name through to the snippet', async () => {
		render(
			<CopyAsDialog
				{...baseProps}
				query="query A { a } query B { b }"
				operationName="B"
			/>
		);

		fireEvent.click(screen.getByRole('button', { name: 'Copy as cURL' }));

		await waitFor(() => expect(copy).toHaveBeenCalledTimes(1));
		expect(copy.mock.calls[0][0]).toContain('"operationName":"B"');
	});
});
