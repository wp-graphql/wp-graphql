import {
	getDocuments,
	createDocument,
	updateDocument,
	deleteDocument,
	reorderDocuments,
} from '../../api/documents';
import { getPreferences, setPreference } from '../../api/preferences';
import {
	getUnsavedTabs,
	saveUnsavedTab,
	removeUnsavedTab,
	scrubUnsavedTabHeaders,
} from './unsaved-tabs-storage';
import { scrubHistoryHeaders } from '../../api/history-local';
import { migrateLegacyTabs } from './legacy-graphiql-tabs-migration';
import { isTempId } from '../../utils/document-id';
import { WELCOME_QUERY } from './welcome-query';
import { endpointMode } from '../../bootstrap';
import LZString from 'lz-string';
import { parse, print } from 'graphql';

export { isTempId };

/**
 * Decode a `?wpgraphql_ide=` deep-link share payload from the current
 * URL, if present. The Share dialog (`buildShareUrl` in ShareDialog.jsx)
 * packs `{ query, variables?, headers? }` into an LZString-compressed,
 * URI-encoded blob. Returns the decoded fields — query normalized via
 * parse → print when it's valid GraphQL, raw otherwise — or null when
 * the param is absent or undecodable.
 *
 * Always strips the param from the address bar so a reload, or a later
 * `loadDocuments` refresh, doesn't re-open the shared tab.
 *
 * @return {{query: string, variables: string, headers: string}|null} Decoded payload, or null.
 */
function readSharedDocumentFromUrl() {
	if (typeof window === 'undefined' || !window.location) {
		return null;
	}
	let url;
	try {
		url = new URL(window.location.href);
	} catch (e) {
		return null;
	}
	const encoded = url.searchParams.get('wpgraphql_ide');
	if (!encoded) {
		return null;
	}

	// Strip the param up front so a decode failure can't leave a broken
	// link that re-attempts hydration on every refresh.
	url.searchParams.delete('wpgraphql_ide');
	window.history.replaceState({}, '', url.toString());

	let payload;
	try {
		payload = JSON.parse(
			LZString.decompressFromEncodedURIComponent(encoded)
		);
	} catch (e) {
		// eslint-disable-next-line no-console
		console.error('Failed to decode shared IDE document from URL', e);
		return null;
	}
	if (!payload || typeof payload.query !== 'string') {
		return null;
	}

	// Normalize the shared query for display. Fall back to the raw
	// string when it doesn't parse so the recipient still sees what was
	// shared (and can fix it) instead of an empty editor.
	let query = payload.query;
	try {
		query = print(parse(payload.query));
	} catch (e) {
		// keep the raw query string
	}

	return {
		query,
		variables:
			typeof payload.variables === 'string' ? payload.variables : '',
		headers: typeof payload.headers === 'string' ? payload.headers : '',
	};
}

const actions = {
	registerButton: (name, config, priority) => ({
		type: 'REGISTER_BUTTON',
		name,
		config,
		priority,
	}),

	/**
	 * Register a workspace tab type with a content renderer.
	 *
	 * @param {string} name   Unique tab type identifier.
	 * @param {Object} config Tab type config (title, content component, optional icon).
	 */
	registerTabType: (name, config) => ({
		type: 'REGISTER_TAB_TYPE',
		name,
		config,
	}),

	/**
	 * Register a topbar action button that opens a workspace tab.
	 *
	 * @param {string} name     Unique action identifier.
	 * @param {Object} config   Action config (title, icon, tabType, tabId).
	 * @param {number} priority Sort order (lower = first).
	 */
	registerTopbarAction: (name, config, priority) => ({
		type: 'REGISTER_TOPBAR_ACTION',
		name,
		config,
		priority,
	}),

	/**
	 * Open a workspace tab of a given type. Creates a virtual tab entry
	 * (not backed by a document) and makes it active.
	 *
	 * @param {string} name  Tab type name (must be registered).
	 * @param {string} tabId Unique tab ID.
	 * @param {string} title Display title for the tab.
	 */
	openWorkspaceTab:
		(name, tabId, title) =>
		async ({ dispatch, select }) => {
			// If already open, just switch to it.
			if (select.getOpenTabs().includes(tabId)) {
				dispatch({ type: 'SET_ACTIVE_TAB', tabId });
				return;
			}
			dispatch({
				type: 'OPEN_TAB',
				tabId,
				tabType: name,
			});
			dispatch({ type: 'SET_ACTIVE_TAB', tabId });
			// Store a minimal virtual document for the tab title. The
			// `tabType` marker lets consumers (e.g. SavedQueriesPanel)
			// distinguish workspace tabs from real query documents.
			dispatch({
				type: 'UPDATE_DOCUMENT',
				document: { id: tabId, title: title || name, tabType: name },
			});
		},

	/**
	 * Patch the virtual document backing a workspace tab (e.g. Settings).
	 * Used by workspace tab content to surface their own dirty/title state
	 * to the document store without going through the server save flow.
	 *
	 * @param {string} id    Workspace tab id (matches tabId in openWorkspaceTab).
	 * @param {Object} patch Partial fields to merge into the virtual doc.
	 */
	updateWorkspaceTab: (id, patch) => ({
		type: 'UPDATE_DOCUMENT',
		document: { id, ...patch },
	}),

	setDocumentResponse: (id, response) => ({
		type: 'SET_DOCUMENT_RESPONSE',
		id,
		response,
	}),

	/**
	 * Load saved documents and preferences from the server.
	 */
	loadDocuments:
		() =>
		async ({ dispatch, select }) => {
			// One-shot upgrade path from 4.x: if the previous IDE left
			// `graphiql:tabState` in localStorage, migrate it into the
			// new unsaved-tabs + open_tabs prefs model before reading
			// anything else. No-op on second boot (migrator records its
			// own flag) and on fresh installs (no legacy key present).
			await migrateLegacyTabs();

			// Headers saved before the user turned persistence off (or
			// by the migration above) must not linger in storage.
			scrubHistoryHeaders();
			scrubUnsavedTabHeaders();

			// Deep-link share payload (`?wpgraphql_ide=`), if any. Read
			// (and stripped from the URL) once up front so the branches
			// below can decide whether to suppress the welcome tab, and
			// so a `loadDocuments` re-run can't double-open it.
			const shared = readSharedDocumentFromUrl();

			// REST and localStorage are independent sources. A 401 on
			// the REST routes (anonymous visitor on the public endpoint)
			// must NOT prevent localStorage tab hydration — anonymous
			// users still have unsaved drafts that need to survive
			// refresh. Try REST in its own try/catch; localStorage
			// always runs.
			let docs = [];
			let prefs = {};
			// Endpoint mode skips the REST round-trip entirely. The
			// public surface doesn't render a saved-queries UI, and
			// anonymous callers would just get a 403 + 401 pair —
			// pure console noise with no user-visible payoff.
			if (!endpointMode) {
				try {
					[docs, prefs] = await Promise.all([
						getDocuments(),
						getPreferences(),
					]);
				} catch (error) {
					// eslint-disable-next-line no-console
					console.warn(
						'Failed to load IDE documents from REST:',
						error
					);
				}
			}
			try {
				// Hydrate any unsaved drafts the user had open before
				// the page reloaded. They live alongside saved docs in
				// the documents store but keep their `temp-*` IDs.
				const openDocs = select.getDocuments();
				const unsaved = getUnsavedTabs().map((t) => {
					const query = t.query || '';
					const variables = t.variables || '';
					// Storage holds no headers when persistence is off, so a
					// re-run keeps the ones typed this session.
					const live = openDocs.find(
						(d) => String(d.id) === String(t.id)
					);
					const headers = live?.headers ?? (t.headers || '');
					return {
						id: t.id,
						title: t.title || 'Untitled',
						query,
						variables,
						headers,
						// Pre-baseline entries fall back to live values
						// (hydrate as clean — best we can do).
						lastSavedQuery: t.lastSavedQuery ?? query,
						lastSavedVariables: t.lastSavedVariables ?? variables,
						lastSavedHeaders:
							live?.lastSavedHeaders ??
							t.lastSavedHeaders ??
							headers,
						status: 'draft',
						collections: [],
					};
				});

				const hydratedDocs = docs.map((d) => ({
					...d,
					lastSavedQuery: d.query ?? '',
					lastSavedVariables: d.variables ?? '',
					lastSavedHeaders: d.headers ?? '',
				}));

				dispatch({
					type: 'SET_DOCUMENTS',
					documents: [...hydratedDocs, ...unsaved],
				});

				const openTabs = prefs.open_tabs || [];
				const activeTab = prefs.active_tab || '';

				const docIds = docs.map((d) => String(d.id));
				const unsavedIds = unsaved.map((d) => String(d.id));
				const validIds = new Set([...docIds, ...unsavedIds]);

				// Reconstruct the full tab order from persisted prefs.
				// Saved docs and temp drafts both have stable ids across
				// refreshes (saved docs via post id, temp drafts via the
				// localStorage-pinned `temp-{timestamp}` id), so the
				// stored order is a 1:1 record of what the user had.
				// Drop any id that no longer resolves to a doc or draft.
				const persisted = openTabs
					.map(String)
					.filter((id) => validIds.has(id));

				// Saved docs only appear as tabs if they're in the
				// persisted list — opening a saved doc is always an
				// explicit user action. Temp drafts, on the other hand,
				// live in localStorage and may exist without being in
				// the persisted list (e.g. created in another browser
				// window, or carried over from older builds whose
				// persistTabState filtered out temps). Append any such
				// orphaned temps so refresh doesn't lose them.
				const orphanedTemps = unsavedIds.filter(
					(id) => !persisted.includes(id)
				);

				// Preserve any workspace tabs the user has already opened
				// (e.g. clicked the Settings cog while loadDocuments was
				// in-flight). Their ids are neither doc nor draft ids so
				// they'd fall out of `validIds`, and `prefs.open_tabs`
				// doesn't carry them across reloads. Reading the live
				// store state recovers them and keeps the tab strip
				// stable when hydrate races with topbar actions.
				const workspaceTabObjs = select
					.getOpenTabObjects()
					.filter((t) => t && t.type && t.type !== 'query-editor');

				const queryTabIds = [...persisted, ...orphanedTemps];
				// Mix string ids (default to query-editor in the
				// reducer) with workspace tab objects so the latter
				// keep their `type` after SET_OPEN_TABS.
				const tabIds = [...queryTabIds, ...workspaceTabObjs];

				if (tabIds.length > 0) {
					dispatch({ type: 'SET_OPEN_TABS', tabIds });

					// Mixed strings + objects — normalize for lookup.
					const tabIdStrings = tabIds.map((t) =>
						typeof t === 'string' ? t : String(t.id)
					);
					// If the user interacted during hydrate and is now
					// looking at a workspace tab, keep them there rather
					// than yanking focus back to the persisted active tab.
					const liveActive = String(select.getActiveTab() || '');
					const liveActiveIsWorkspace = workspaceTabObjs.some(
						(t) => String(t.id) === liveActive
					);

					let activeId = '';
					if (liveActiveIsWorkspace) {
						activeId = liveActive;
					} else if (tabIdStrings.includes(String(activeTab))) {
						activeId = String(activeTab);
					} else if (unsavedIds.length > 0) {
						// Prefer landing on the most recent draft so a
						// reload of an unsaved tab puts the user back
						// where they were typing.
						activeId = unsavedIds[unsavedIds.length - 1];
					} else {
						activeId = tabIdStrings[0];
					}
					dispatch({ type: 'SET_ACTIVE_TAB', tabId: activeId });
				} else if (!shared) {
					// No remembered tabs and no orphaned drafts. Spawn a
					// fresh welcome tab rather than auto-opening a saved
					// doc — silently dropping the user into an existing
					// published doc on every "I closed everything"
					// refresh was confusing. createTab seeds the welcome
					// boilerplate, persists the temp draft to localStorage,
					// and sets it active. Skipped when a share link is
					// present — the shared tab opened below is the landing
					// content, so we don't want a stray empty welcome tab.
					dispatch.createTab('', WELCOME_QUERY);
				}
			} catch (error) {
				// eslint-disable-next-line no-console
				console.error('Failed to load IDE documents:', error);
			}

			// Deep-link: open a `?wpgraphql_ide=` shared document as a new
			// active tab, layered on top of whatever was restored above.
			// Done here, in the deterministic boot sequence — not from
			// AppWrapper's app-store hydration, which the tab-switch sync
			// in IDELayout would immediately clobber.
			if (shared) {
				dispatch.createTab(
					'',
					shared.query,
					shared.variables,
					shared.headers
				);
			}
		},

	/**
	 * Create a new in-memory tab. No server call — the document only
	 * persists when the user explicitly saves (via saveTab).
	 *
	 * Defaults to an empty doc. Welcome boilerplate is opt-in (pass
	 * `WELCOME_QUERY`) and reserved for the initial IDE-load-with-no-
	 * tabs fallback — clicking `+` should give the user a clean slate.
	 *
	 * @param {string} title     Tab title.
	 * @param {string} query     Initial query content. Defaults to empty.
	 * @param {string} variables Initial variables JSON. Defaults to empty.
	 * @param {string} headers   Initial headers JSON. Defaults to empty.
	 */
	createTab:
		(title = '', query = '', variables = '', headers = '') =>
		({ dispatch }) => {
			const tempId = `temp-${Date.now()}`;
			dispatch({
				type: 'CREATE_IN_MEMORY_TAB',
				title,
				tempId,
				query,
				variables,
				headers,
			});
			// Seed localStorage so the tab survives a refresh even
			// before the user types anything into it.
			saveUnsavedTab({
				id: tempId,
				title,
				query,
				variables,
				headers,
			});
			return tempId;
		},

	/**
	 * Save the active document to the server.
	 *
	 * If the document has a temporary ID (never saved), creates a new
	 * CPT post and swaps the temp ID for the real server ID. If it has
	 * a real ID, updates the existing post.
	 *
	 * @param {string|number} id   Document ID (may be temp).
	 * @param {Object}        data Document fields to save.
	 * @return {Promise<Object|null>} Saved document or null on error.
	 */
	saveTab:
		(id, data) =>
		async ({ dispatch, select }) => {
			try {
				const doc = select
					.getDocuments()
					.find((d) => String(d.id) === String(id));
				if (!doc) {
					return null;
				}

				const payload = {
					title: data.title ?? doc.title ?? 'Untitled',
					query: data.query ?? doc.query ?? '',
					variables: data.variables ?? doc.variables ?? '',
					headers: data.headers ?? doc.headers ?? '',
				};
				if (Array.isArray(data.collections)) {
					payload.collections = data.collections;
				}
				if (
					data.documentSettings &&
					typeof data.documentSettings === 'object'
				) {
					payload.documentSettings = data.documentSettings;
				}

				let saved;
				if (isTempId(id)) {
					// First save — create on server.
					saved = await createDocument(payload);
					dispatch({
						type: 'UPDATE_DOCUMENT_ID',
						oldId: String(id),
						newId: String(saved.id),
						document: {
							...saved,
							lastSavedQuery: saved.query ?? '',
							lastSavedVariables: saved.variables ?? '',
							lastSavedHeaders: saved.headers ?? '',
						},
					});
					// Promoted to a real doc — drop the localStorage draft.
					removeUnsavedTab(id);
				} else {
					// Subsequent save — update existing.
					saved = await updateDocument(id, payload);
					dispatch({
						type: 'UPDATE_DOCUMENT',
						document: {
							...saved,
							lastSavedQuery: saved.query ?? '',
							lastSavedVariables: saved.variables ?? '',
							lastSavedHeaders: saved.headers ?? '',
						},
					});
				}

				await dispatch.persistTabState();
				return saved;
			} catch (error) {
				// eslint-disable-next-line no-console
				console.error('Failed to save document:', error);
				throw error;
			}
		},

	/**
	 * Publish a saved draft document.
	 *
	 * As of 5.0 there's no separate publish-with-hash REST endpoint —
	 * Smart Cache validates, normalizes, and hashes (sets post_name to
	 * the sha256) on every save via its `save_document_cb` hook. We
	 * just flip status to `publish` through the standard update path
	 * and read the resulting slug back off the post.
	 *
	 * @param {string|number} id Document ID (must be a saved draft).
	 * @return {Promise<Object|null>} Updated document or null.
	 */
	publishTab:
		(id) =>
		async ({ dispatch }) => {
			if (isTempId(id)) {
				return null;
			}
			try {
				const updated = await updateDocument(id, { status: 'publish' });
				dispatch({
					type: 'UPDATE_DOCUMENT',
					document: {
						id: updated.id,
						status: 'publish',
					},
				});
				return updated;
			} catch (error) {
				// eslint-disable-next-line no-console
				console.error('Failed to publish document:', error);
				throw error;
			}
		},

	/**
	 * Close a tab. If it's the active tab, switch to an adjacent one.
	 *
	 * @param {string} tabId Tab ID to close.
	 */
	closeTab:
		(tabId) =>
		async ({ dispatch, select }) => {
			dispatch({ type: 'CLOSE_TAB', tabId: String(tabId) });

			// If the closed doc was temp (unsaved), remove it from state
			// and drop the localStorage copy so it doesn't reappear next
			// time the IDE loads.
			if (isTempId(tabId)) {
				dispatch({ type: 'REMOVE_DOCUMENT', id: tabId });
				removeUnsavedTab(tabId);
			}

			const openTabs = select.getOpenTabs();
			const activeTab = select.getActiveTab();

			// If we closed the active tab, switch to first remaining.
			if (String(tabId) === activeTab && openTabs.length > 0) {
				dispatch({
					type: 'SET_ACTIVE_TAB',
					tabId: openTabs[0],
				});
			}

			await dispatch.persistTabState();
		},

	/**
	 * Switch to a tab, opening it first if it isn't already in the tab bar.
	 *
	 * @param {string} tabId   Tab ID to switch to.
	 * @param {string} tabType Optional tab type (defaults to 'query-editor').
	 */
	switchTab:
		(tabId, tabType) =>
		async ({ dispatch }) => {
			dispatch({
				type: 'OPEN_TAB',
				tabId: String(tabId),
				tabType,
			});
			dispatch({ type: 'SET_ACTIVE_TAB', tabId: String(tabId) });
			await dispatch.persistTabState();
		},

	/**
	 * Save document content to the server (legacy — use saveTab for
	 * the explicit save flow).
	 *
	 * @param {number} id   Post ID.
	 * @param {Object} data Fields to update.
	 */
	saveDocument:
		(id, data) =>
		async ({ dispatch, select }) => {
			if (isTempId(id)) {
				// In-memory doc — update local state and mirror to
				// localStorage so the draft survives a page refresh.
				dispatch({
					type: 'UPDATE_DOCUMENT',
					document: { id, ...data },
				});
				const updated = select
					.getDocuments()
					.find((d) => String(d.id) === String(id));
				if (updated) {
					saveUnsavedTab(updated);
				}
				return;
			}
			try {
				const doc = await updateDocument(id, data);
				dispatch({
					type: 'UPDATE_DOCUMENT',
					document: {
						...doc,
						lastSavedQuery: doc.query ?? '',
						lastSavedVariables: doc.variables ?? '',
						lastSavedHeaders: doc.headers ?? '',
					},
				});
			} catch (error) {
				// eslint-disable-next-line no-console
				console.error('Failed to save document:', error);
			}
		},

	/**
	 * Delete a document permanently.
	 *
	 * @param {number} id Post ID.
	 */
	removeDocument:
		(id) =>
		async ({ dispatch }) => {
			try {
				dispatch({ type: 'CLOSE_TAB', tabId: String(id) });
				dispatch({ type: 'REMOVE_DOCUMENT', id });
				if (isTempId(id)) {
					removeUnsavedTab(id);
				} else {
					await deleteDocument(id, true);
				}
				await dispatch.persistTabState();
			} catch (error) {
				// eslint-disable-next-line no-console
				console.error('Failed to delete document:', error);
			}
		},

	/**
	 * Reorder documents — applies the order locally for instant feedback,
	 * then persists `menu_order` server-side. Temp (unsaved) IDs are
	 * filtered out before hitting the network.
	 *
	 * @param {Array<string|number>} ids Document IDs in their new order.
	 */
	reorderDocuments:
		(ids) =>
		async ({ dispatch }) => {
			dispatch({ type: 'REORDER_DOCUMENTS', ids });
			const persistableIds = ids
				.filter((id) => !isTempId(id))
				.map((id) => Number(id));
			if (persistableIds.length === 0) {
				return;
			}
			try {
				await reorderDocuments(persistableIds);
			} catch (error) {
				// eslint-disable-next-line no-console
				console.error('Failed to persist document order:', error);
			}
		},

	/**
	 * Set the open-tabs order to an explicit array of ids. Used by the
	 * tab strip's drag-to-reorder. Persists immediately so refresh
	 * preserves the new order.
	 *
	 * @param {Array<string>} tabIds Tab ids in the desired order.
	 */
	reorderTabs:
		(tabIds) =>
		async ({ dispatch }) => {
			if (!Array.isArray(tabIds)) {
				return;
			}
			dispatch({
				type: 'SET_OPEN_TABS',
				tabIds: tabIds.map(String),
			});
			await dispatch.persistTabState();
		},

	/**
	 * Persist open tabs and active tab to user meta.
	 *
	 * Both saved and temp ids are persisted. Temp ids look like
	 * `temp-{timestamp}` and are stable across refreshes because the
	 * unsaved-tabs localStorage shape stores them with their original id —
	 * so persisting the full order lets the tab strip reconstruct exactly
	 * what the user had open, including the relative position of temp
	 * drafts interleaved with saved docs. The post-refresh hydration in
	 * `loadDocuments` resolves each id against the freshly-loaded doc set
	 * and silently drops any that no longer correspond to a saved doc or
	 * an unsaved draft.
	 */
	persistTabState:
		() =>
		async ({ select }) => {
			const openTabs = select.getOpenTabs();
			const activeTab = select.getActiveTab();

			try {
				await Promise.all([
					setPreference('open_tabs', openTabs),
					setPreference('active_tab', activeTab || ''),
				]);
			} catch (error) {
				// eslint-disable-next-line no-console
				console.error('Failed to persist tab state:', error);
			}
		},
};

export default actions;
