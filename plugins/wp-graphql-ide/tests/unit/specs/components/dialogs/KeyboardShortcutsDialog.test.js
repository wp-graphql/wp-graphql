import '@testing-library/jest-dom';
import React from 'react';
import { render, screen, fireEvent, waitFor } from '@testing-library/react';

import { KeyboardShortcutsDialog } from '../../../../../src/components/dialogs/KeyboardShortcutsDialog';
import {
	RUN_QUERY_LABEL,
	PRETTIFY_LABEL,
	MERGE_LABEL,
	SHORTCUTS_DIALOG_LABEL,
} from '../../../../../src/utils/shortcut-labels';

describe('KeyboardShortcutsDialog', () => {
	it('lists the shortcuts the editor binds', () => {
		render(<KeyboardShortcutsDialog onClose={() => {}} />);

		expect(
			screen.getByRole('dialog', { name: 'Keyboard shortcuts' })
		).toBeInTheDocument();
		expect(screen.getByText('Run query')).toBeInTheDocument();
		expect(screen.getByText(RUN_QUERY_LABEL)).toBeInTheDocument();
		expect(screen.getByText('Prettify query')).toBeInTheDocument();
		expect(screen.getByText(PRETTIFY_LABEL)).toBeInTheDocument();
		expect(
			screen.getByText('Merge fragments into query')
		).toBeInTheDocument();
		expect(screen.getByText(MERGE_LABEL)).toBeInTheDocument();
		expect(screen.getByText(SHORTCUTS_DIALOG_LABEL)).toBeInTheDocument();
	});

	it('calls onClose when dismissed with Escape', async () => {
		const onClose = jest.fn();
		render(<KeyboardShortcutsDialog onClose={onClose} />);

		fireEvent.keyDown(screen.getByRole('dialog'), { key: 'Escape' });

		// Modal calls onRequestClose after an async close step.
		await waitFor(() => expect(onClose).toHaveBeenCalled());
	});

	it('calls onClose from the Close button', () => {
		const onClose = jest.fn();
		render(<KeyboardShortcutsDialog onClose={onClose} />);

		const closeButton = screen
			.getAllByRole('button', { name: 'Close' })
			.find((button) => button.closest('.wpgraphql-ide-dialog-actions'));
		fireEvent.click(closeButton);

		expect(onClose).toHaveBeenCalledTimes(1);
	});
});
