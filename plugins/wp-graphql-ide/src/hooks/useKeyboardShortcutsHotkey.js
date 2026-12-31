import { useEffect } from 'react';
import { isKeyboardEvent } from '@wordpress/keycodes';

/**
 * Listens for Shift+Alt+H (Ctrl+Option+H on Mac), the same chord the block
 * editor uses, and opens the keyboard shortcuts dialog.
 *
 * @param {(open: boolean) => void} setOpen - Dialog open-state setter (stable).
 */
export function useKeyboardShortcutsHotkey(setOpen) {
	useEffect(() => {
		const handleKeyDown = (e) => {
			if (isKeyboardEvent.access(e, 'h')) {
				e.preventDefault();
				setOpen(true);
			}
		};
		document.addEventListener('keydown', handleKeyDown);
		return () => document.removeEventListener('keydown', handleKeyDown);
	}, [setOpen]);
}
