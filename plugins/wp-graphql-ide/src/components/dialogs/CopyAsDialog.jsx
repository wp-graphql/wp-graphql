import React, { useState } from 'react';
import { __ } from '@wordpress/i18n';
import { Button, Modal, ToggleControl } from '@wordpress/components';
import copy from 'copy-to-clipboard';
import { generateCopyCode } from '../../utils/copy-as-code';

/**
 * "Copy as…" dialog. Lets the user copy the current request as cURL,
 * JavaScript fetch, or PHP, optionally including credential headers.
 *
 * @since x-release-please-version
 *
 * @param {Object}   props
 * @param {string}   props.query           Current GraphQL query.
 * @param {string}   props.variables       Current variables JSON.
 * @param {string}   props.headers         Current custom headers JSON.
 * @param {string}   props.httpMethod      Current HTTP method.
 * @param {string}   [props.operationName] Selected operation name, if any.
 * @param {boolean}  props.isAuthenticated Whether the IDE sends auth headers.
 * @param {Function} props.onClose         Close the dialog.
 * @param {Function} [props.onCopy]        Called after a successful copy.
 * @return {JSX.Element}
 */
export function CopyAsDialog({
	query,
	variables,
	headers,
	httpMethod = 'POST',
	operationName = '',
	isAuthenticated = false,
	onClose,
	onCopy,
}) {
	const [includeAuthHeaders, setIncludeAuthHeaders] = useState(false);
	const [error, setError] = useState(null);

	const formats = [
		{
			id: 'curl',
			label: __('Copy as cURL', 'wpgraphql-ide'),
		},
		{
			id: 'fetch',
			label: __('Copy as JavaScript fetch', 'wpgraphql-ide'),
		},
		{
			id: 'wp_remote_post',
			label: __('Copy as PHP (WordPress HTTP API)', 'wpgraphql-ide'),
		},
		{
			id: 'graphql',
			label: __('Copy as PHP (graphql())', 'wpgraphql-ide'),
		},
	];

	const handleCopy = async (format) => {
		setError(null);
		try {
			const data = window.WPGRAPHQL_IDE_DATA || {};
			const code = generateCopyCode(format.id, {
				query,
				variables,
				headers,
				endpoint: data.graphqlEndpoint || '',
				method: httpMethod,
				operationName,
				includeAuthHeaders,
				isAuthenticated,
				nonce: data.nonce || '',
			});
			let copied = false;
			try {
				copied = await copy(code);
			} catch {
				copied = false;
			}
			if (!copied) {
				setError(
					__(
						'Could not copy to clipboard. Check your browser clipboard permissions and try again.',
						'wpgraphql-ide'
					)
				);
				return;
			}
			onCopy?.();
			onClose();
		} catch (copyError) {
			setError(
				copyError?.message ||
					__('Could not build the code snippet.', 'wpgraphql-ide')
			);
		}
	};

	return (
		<Modal
			title={__('Copy as code', 'wpgraphql-ide')}
			onRequestClose={onClose}
			className="wpgraphql-ide-dialog wpgraphql-ide-copy-as-dialog"
		>
			<p className="wpgraphql-ide-dialog-message">
				{__(
					'Copy the current query as a ready-to-run request.',
					'wpgraphql-ide'
				)}
			</p>
			<ToggleControl
				label={__('Include authentication headers', 'wpgraphql-ide')}
				help={__(
					'Off by default. Adds credential headers from the Headers panel (Authorization, Cookie, etc.) and the current X-WP-Nonce when the IDE sends it. The fetch snippet uses credentials: "include" when authentication is included.',
					'wpgraphql-ide'
				)}
				checked={includeAuthHeaders}
				onChange={setIncludeAuthHeaders}
				__nextHasNoMarginBottom
			/>
			{error && (
				<p className="wpgraphql-ide-copy-as-error" role="alert">
					{error}
				</p>
			)}
			<div className="wpgraphql-ide-copy-as-formats">
				{formats.map((format) => (
					<Button
						key={format.id}
						variant="secondary"
						onClick={() => handleCopy(format)}
					>
						{format.label}
					</Button>
				))}
			</div>
			<div className="wpgraphql-ide-dialog-actions">
				<Button variant="tertiary" onClick={onClose}>
					{__('Cancel', 'wpgraphql-ide')}
				</Button>
			</div>
		</Modal>
	);
}
