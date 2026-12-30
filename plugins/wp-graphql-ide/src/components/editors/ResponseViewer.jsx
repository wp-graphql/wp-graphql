import React, { useRef, useEffect, useCallback } from 'react';
import { __ } from '@wordpress/i18n';
import { EditorView, hoverTooltip } from '@codemirror/view';
import { syntaxTree } from '@codemirror/language';
import { EditorState } from '@codemirror/state';
import { json } from '@codemirror/lang-json';
import { basicSetup } from 'codemirror';

/**
 * Preview an image URL only when hovering a JSON string value, not a key
 * or a URL embedded in prose. Resolve relative paths against the site.
 *
 * @param {EditorView} view Response editor.
 * @param {number}     pos  Hover position.
 * @return {import('@codemirror/view').Tooltip|null} Image preview, if applicable.
 */
function imagePreview(view, pos) {
	const { state } = view;
	const node = syntaxTree(state).resolveInner(pos);
	if (node.name !== 'String') {
		return null;
	}

	let url;
	try {
		const path = JSON.parse(state.sliceDoc(node.from, node.to));
		if (!/^(?:https?:\/\/|\/|\.{1,2}\/)/i.test(path)) {
			return null;
		}
		url = new URL(path, window.location.origin);
	} catch {
		return null;
	}
	if (
		!['http:', 'https:'].includes(url.protocol) ||
		url.username ||
		url.password ||
		!/\.(bmp|gif|jpe?g|png|svg|webp|avif)$/i.test(url.pathname)
	) {
		return null;
	}

	return {
		pos: node.from,
		end: node.to,
		create() {
			const dom = document.createElement('div');
			dom.className = 'wpgraphql-ide-image-preview';
			const image = document.createElement('img');
			image.alt = '';
			image.setAttribute('referrerpolicy', 'no-referrer');
			image.onload = () => {
				dom.append(`${image.naturalWidth} × ${image.naturalHeight}`);
			};
			image.onerror = () => {
				dom.textContent = __('Image unavailable', 'wpgraphql-ide');
			};
			image.src = url.href;
			dom.append(image);
			return { dom };
		},
	};
}

/**
 * Read-only CodeMirror 6 JSON viewer for GraphQL responses.
 *
 * @param {Object} props
 * @param {string} props.value       - JSON response string to display.
 * @param {string} [props.className] - Additional CSS class for the wrapper.
 */
export function ResponseViewer({ value = '', className = '' }) {
	const containerRef = useRef(null);
	const viewRef = useRef(null);

	useEffect(() => {
		if (!containerRef.current) {
			return;
		}

		const extensions = [
			basicSetup,
			json(),
			hoverTooltip(imagePreview, { hideOnChange: true }),
			EditorState.readOnly.of(true),
			EditorView.lineWrapping,
		];

		const state = EditorState.create({
			doc: value,
			extensions,
		});

		const view = new EditorView({
			state,
			parent: containerRef.current,
		});

		viewRef.current = view;

		return () => {
			view.destroy();
			viewRef.current = null;
		};
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, []);

	// Sync response content.
	useEffect(() => {
		const view = viewRef.current;
		if (!view) {
			return;
		}
		const currentDoc = view.state.doc.toString();
		if (value !== currentDoc) {
			view.dispatch({
				changes: {
					from: 0,
					to: currentDoc.length,
					insert: value,
				},
			});
		}
	}, [value]);

	const setRef = useCallback((el) => {
		containerRef.current = el;
	}, []);

	return (
		<div
			ref={setRef}
			className={`wpgraphql-ide-editor wpgraphql-ide-response-viewer ${className}`.trim()}
		/>
	);
}
