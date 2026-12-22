import React, { useState } from 'react';
import { __ } from '@wordpress/i18n';
import { ToggleControl } from '@wordpress/components';
import { useDispatch } from '@wordpress/data';
import { JSONEditor } from '../editors/JSONEditor';
import { PREFERENCE_KEYS } from '../../api/preferences';
import { scrubHistoryHeaders } from '../../api/history-local';
import { scrubUnsavedTabHeaders } from '../../stores/document-editor/unsaved-tabs-storage';
import { shouldPersistHeaders } from '../../utils/persist-headers';

/**
 * Built-in editor-bottom tab for HTTP request headers. Receives the
 * active doc's headers string and change handler from EditorPane.
 *
 * Signed-in users also get a toggle for saving headers in this browser.
 * Anonymous visitors can't write user meta, so for them it stays off.
 *
 * @param {Object}   props
 * @param {string}   props.headers
 * @param {Function} props.onHeadersChange
 * @param {Object}   [props.editorKeyBindings] - Shared CM keymap ref (Cmd+Enter etc.).
 *
 * @return {JSX.Element}
 */
export function HeadersEditorTab({
	headers,
	onHeadersChange,
	editorKeyBindings,
}) {
	const { saveUserPreference } = useDispatch('wpgraphql-ide/app');
	const [persist, setPersist] = useState(shouldPersistHeaders);
	// endpointMode = user lacks manage_graphql_ide, so the meta write would 403.
	const canPersist =
		!!window.WPGRAPHQL_IDE_DATA?.isUserLoggedIn &&
		!window.WPGRAPHQL_IDE_DATA?.endpointMode;

	const onToggle = (next) => {
		setPersist(next);
		// Storage code reads the flag from here on every write.
		window.WPGRAPHQL_IDE_DATA.persistHeaders = next;
		if (!next) {
			scrubHistoryHeaders();
			scrubUnsavedTabHeaders();
		}
		saveUserPreference(PREFERENCE_KEYS.PERSIST_HEADERS, next);
	};

	return (
		<div className="wpgraphql-ide-headers-tab">
			{canPersist && (
				<ToggleControl
					className="wpgraphql-ide-headers-persist-toggle"
					label={__('Save headers in this browser', 'wpgraphql-ide')}
					help={__(
						'Off by default. Headers can hold credentials, so they stay in memory unless you turn this on.',
						'wpgraphql-ide'
					)}
					checked={persist}
					onChange={onToggle}
					__nextHasNoMarginBottom
				/>
			)}
			<div className="wpgraphql-ide-headers-tab-editor">
				<JSONEditor
					value={headers}
					onChange={onHeadersChange}
					placeholder={__('Headers (JSON)', 'wpgraphql-ide')}
					extraKeys={editorKeyBindings?.current}
				/>
			</div>
		</div>
	);
}
