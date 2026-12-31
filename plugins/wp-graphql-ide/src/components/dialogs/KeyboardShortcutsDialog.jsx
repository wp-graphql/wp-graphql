import React from 'react';
import { __ } from '@wordpress/i18n';
import { Button, Modal } from '@wordpress/components';
import {
	RUN_QUERY_LABEL,
	PRETTIFY_LABEL,
	MERGE_LABEL,
	SHORTCUTS_DIALOG_LABEL,
} from '../../utils/shortcut-labels';

/**
 * Shortcuts that are actually bound: the first three are the editor key
 * bindings in `IDELayout.jsx` (`editorKeyBindings`); the last one is the
 * global handler that opens this dialog.
 *
 * @return {Array<{label: string, shortcut: string}>} Rows to display.
 */
function getShortcuts() {
	return [
		{ label: __('Run query', 'wpgraphql-ide'), shortcut: RUN_QUERY_LABEL },
		{
			label: __('Prettify query', 'wpgraphql-ide'),
			shortcut: PRETTIFY_LABEL,
		},
		{
			label: __('Merge fragments into query', 'wpgraphql-ide'),
			shortcut: MERGE_LABEL,
		},
		{
			label: __('Keyboard shortcuts', 'wpgraphql-ide'),
			shortcut: SHORTCUTS_DIALOG_LABEL,
		},
	];
}

/**
 * Dialog listing the IDE keyboard shortcuts.
 *
 * @param {Object}     props
 * @param {() => void} props.onClose - Close the modal.
 *
 * @return {JSX.Element}
 */
export function KeyboardShortcutsDialog({ onClose }) {
	return (
		<Modal
			title={__('Keyboard shortcuts', 'wpgraphql-ide')}
			onRequestClose={onClose}
			className="wpgraphql-ide-dialog wpgraphql-ide-keyboard-shortcuts"
		>
			<dl className="wpgraphql-ide-keyboard-shortcuts-list">
				{getShortcuts().map(({ label, shortcut }) => (
					<div
						key={label}
						className="wpgraphql-ide-keyboard-shortcuts-row"
					>
						<dt>{label}</dt>
						<dd>
							<kbd>{shortcut}</kbd>
						</dd>
					</div>
				))}
			</dl>
			<div className="wpgraphql-ide-dialog-actions">
				<Button variant="tertiary" onClick={onClose}>
					{__('Close', 'wpgraphql-ide')}
				</Button>
			</div>
		</Modal>
	);
}
