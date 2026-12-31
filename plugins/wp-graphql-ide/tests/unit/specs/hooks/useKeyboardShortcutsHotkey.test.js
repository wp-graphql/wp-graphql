import '@testing-library/jest-dom';
import React, { useState } from 'react';
import { render, screen, fireEvent, act } from '@testing-library/react';

import { useKeyboardShortcutsHotkey } from '../../../../src/hooks/useKeyboardShortcutsHotkey';
import { KeyboardShortcutsDialog } from '../../../../src/components/dialogs/KeyboardShortcutsDialog';

// Mirrors how IDELayout wires the hook: the dialog is mounted only while open.
function Harness() {
	const [open, setOpen] = useState(false);
	useKeyboardShortcutsHotkey(setOpen);
	return open ? (
		<KeyboardShortcutsDialog onClose={() => setOpen(false)} />
	) : null;
}

// keyCode is read by keycodes when Alt is held, as in real browsers.
const SHIFT_ALT_H = {
	key: 'H',
	code: 'KeyH',
	keyCode: 72,
	shiftKey: true,
	altKey: true,
};

describe('useKeyboardShortcutsHotkey', () => {
	it('opens the shortcuts dialog on Shift+Alt+H', () => {
		render(<Harness />);
		expect(
			screen.queryByRole('dialog', { name: 'Keyboard shortcuts' })
		).not.toBeInTheDocument();

		act(() => {
			fireEvent.keyDown(document, SHIFT_ALT_H);
		});

		expect(
			screen.getByRole('dialog', { name: 'Keyboard shortcuts' })
		).toBeInTheDocument();
	});

	it('removes its listener on unmount', () => {
		const setOpen = jest.fn();
		const { unmount } = render(<Probe setOpen={setOpen} />);
		unmount();

		expect(() => {
			fireEvent.keyDown(document, SHIFT_ALT_H);
		}).not.toThrow();
		expect(setOpen).not.toHaveBeenCalled();
		expect(
			screen.queryByRole('dialog', { name: 'Keyboard shortcuts' })
		).not.toBeInTheDocument();
	});
});

function Probe({ setOpen }) {
	useKeyboardShortcutsHotkey(setOpen);
	return null;
}
