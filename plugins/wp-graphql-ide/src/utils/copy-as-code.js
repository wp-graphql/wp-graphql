/**
 * Build runnable request snippets from the IDE's current query state.
 *
 * The copied request mirrors what the IDE sends (method, custom headers,
 * variables) but omits credential headers unless explicitly requested.
 *
 * @since x-release-please-version
 */

import { parse as parseGraphQL, visit } from 'graphql';
import { __, sprintf } from '@wordpress/i18n';
import hooks from '../wordpress-hooks';

// Header names that can carry credentials. Compared case-insensitively.
// Matches auth/token/cookie/nonce/secret/credential/session/password/
// signature/HMAC/JWT/bearer names and key-suffixed headers such as
// X-API-Key, apikey, X-Signature, or X-Functions-Key.
const AUTH_HEADER_PATTERN =
	/(oauth|authorization|authentication|(^|[-_])auth([-_]|$)|token|cookie|nonce|secret|credential|session|passphrase|passw(?:or)?d|pwd|signature|jwt|bearer|hmac|key([-_]|$)|(^|[-_])api$)/i;
const NON_AUTH_HEADER_PATTERN = /^(x-)?idempotency-key$/i;

/**
 * Parse a JSON-object editor value ("Variables" / "Headers").
 *
 * @param {string} value JSON string from the editor. Blank means `{}`.
 * @param {string} label Field label for error messages.
 * @return {Object} Parsed object.
 */
function parseJsonObject(value, label) {
	const text = typeof value === 'string' ? value : '';
	if (text.trim() === '') {
		return {};
	}

	let parsed;
	try {
		parsed = JSON.parse(text);
	} catch (error) {
		throw new Error(
			sprintf(
				/* translators: 1: "Variables" or "Headers", 2: JSON parser error message. */
				__('%1$s are not valid JSON: %2$s', 'wpgraphql-ide'),
				label,
				error.message
			)
		);
	}

	if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
		throw new Error(
			sprintf(
				/* translators: %s: "Variables" or "Headers". */
				__('%s must be a JSON object.', 'wpgraphql-ide'),
				label
			)
		);
	}

	return parsed;
}

/**
 * Merge header maps case-insensitively, letting later entries replace
 * earlier ones with the same name.
 *
 * @param {Array<Array<string, *>>} entries `[name, value]` pairs in priority order.
 * @return {Object} Header map with string values.
 */
function mergeHeaders(entries) {
	const names = new Map();
	const headers = {};

	for (const [name, value] of entries) {
		const lower = name.toLowerCase();
		if (names.has(lower)) {
			delete headers[names.get(lower)];
		}
		names.set(lower, name);
		headers[name] = String(value);
	}

	return headers;
}

/**
 * Remove a header by case-insensitive name.
 *
 * @param {Object} headers Header map.
 * @param {string} name    Header name.
 */
function deleteHeader(headers, name) {
	const lower = name.toLowerCase();
	for (const key of Object.keys(headers)) {
		if (key.toLowerCase() === lower) {
			delete headers[key];
		}
	}
}

/**
 * Normalize the current editor state into one request shape.
 *
 * @param {Object}  [input]                    Request inputs.
 * @param {string}  [input.query]              GraphQL document.
 * @param {string}  [input.variables]          Variables JSON string.
 * @param {string}  [input.headers]            Custom headers JSON string.
 * @param {string}  [input.endpoint]           GraphQL endpoint URL.
 * @param {string}  [input.method='POST']      HTTP method.
 * @param {string}  [input.operationName]      Selected operation name, if any.
 * @param {boolean} [input.includeAuthHeaders] Keep credential headers (and X-WP-Nonce).
 * @param {boolean} [input.isAuthenticated]    Whether the IDE sends requests authenticated.
 * @param {string}  [input.nonce]              Current WordPress REST nonce.
 * @param {Object}  [options]                  Extra options.
 * @param {boolean} [options.requireEndpoint]  Require an endpoint (false for graphql()).
 * @return {Object} Normalized request.
 */
export function buildCopyRequest(
	{
		query = '',
		variables = '',
		headers = '',
		endpoint = '',
		method = 'POST',
		operationName = '',
		includeAuthHeaders = false,
		isAuthenticated = false,
		nonce = '',
	} = {},
	{ requireEndpoint = true } = {}
) {
	const sourceQuery = String(query || '');
	if (!sourceQuery.trim()) {
		throw new Error(__('There is no query to copy.', 'wpgraphql-ide'));
	}
	if (requireEndpoint && !endpoint) {
		throw new Error(
			__('GraphQL endpoint is not configured.', 'wpgraphql-ide')
		);
	}

	const parsedVariables = parseJsonObject(
		variables,
		__('Variables', 'wpgraphql-ide')
	);
	const parsedHeaders = parseJsonObject(
		headers,
		__('Headers', 'wpgraphql-ide')
	);
	const baseRequest = {
		query: sourceQuery,
		variables: parsedVariables,
		operationName: operationName || undefined,
		headers: parsedHeaders,
		httpMethod:
			String(method || 'POST').toUpperCase() === 'GET' ? 'GET' : 'POST',
	};
	const filteredRequest =
		hooks.applyFilters('wpgraphql-ide.executeRequest', baseRequest) ||
		baseRequest;

	const sourceQueryAfterFilter =
		typeof filteredRequest.query === 'string'
			? filteredRequest.query
			: sourceQuery;
	if (!sourceQueryAfterFilter.trim()) {
		throw new Error(__('There is no query to copy.', 'wpgraphql-ide'));
	}
	const filteredVariables =
		filteredRequest.variables &&
		typeof filteredRequest.variables === 'object' &&
		!Array.isArray(filteredRequest.variables)
			? filteredRequest.variables
			: parsedVariables;
	const filteredHeaders =
		filteredRequest.headers &&
		typeof filteredRequest.headers === 'object' &&
		!Array.isArray(filteredRequest.headers)
			? filteredRequest.headers
			: parsedHeaders;
	const requestMethod =
		String(filteredRequest.httpMethod || 'POST').toUpperCase() === 'GET'
			? 'GET'
			: 'POST';

	let resolvedOperationName =
		typeof filteredRequest.operationName === 'string'
			? filteredRequest.operationName.trim()
			: '';
	let parsedOperations = null;
	let isIntrospection = false;
	try {
		const ast = parseGraphQL(sourceQueryAfterFilter);
		const operations = ast.definitions.filter(
			(definition) => definition.kind === 'OperationDefinition'
		);
		parsedOperations = {
			count: operations.length,
			names: operations
				.map((operation) => operation.name?.value)
				.filter(Boolean),
		};
		visit(ast, {
			Field(node) {
				if (
					node.name.value === '__schema' ||
					node.name.value === '__type'
				) {
					isIntrospection = true;
					return visit.BREAK;
				}
			},
		});
	} catch {
		// Copying an unparseable query is still allowed; the server will report it.
	}

	if (parsedOperations) {
		if (parsedOperations.count > 1) {
			if (
				!resolvedOperationName ||
				!parsedOperations.names.includes(resolvedOperationName)
			) {
				throw new Error(
					__(
						'This document defines multiple operations. Place the cursor in the operation you want to copy, or run it first.',
						'wpgraphql-ide'
					)
				);
			}
		} else if (
			resolvedOperationName &&
			!parsedOperations.names.includes(resolvedOperationName)
		) {
			resolvedOperationName = '';
		}
	}

	if (!resolvedOperationName) {
		resolvedOperationName = undefined;
	}

	const baseEntries =
		requestMethod === 'GET'
			? [['Accept', 'application/json']]
			: [
					['Content-Type', 'application/json'],
					['Accept', 'application/json'],
				];
	const merged = mergeHeaders([
		...baseEntries,
		...Object.entries(filteredHeaders),
	]);

	if (requestMethod === 'GET') {
		deleteHeader(merged, 'Content-Type');
	}

	const sendsAuthenticated = !!isAuthenticated || isIntrospection;

	if (includeAuthHeaders) {
		if (sendsAuthenticated && nonce) {
			deleteHeader(merged, 'X-WP-Nonce');
			merged['X-WP-Nonce'] = String(nonce);
		}
	} else {
		for (const name of Object.keys(merged)) {
			if (
				!NON_AUTH_HEADER_PATTERN.test(name) &&
				AUTH_HEADER_PATTERN.test(name)
			) {
				delete merged[name];
			}
		}
	}

	let url = endpoint;
	if (requestMethod === 'GET') {
		const params = new URLSearchParams();
		params.set('query', sourceQueryAfterFilter);
		params.set('variables', JSON.stringify(filteredVariables));
		if (resolvedOperationName) {
			params.set('operationName', resolvedOperationName);
		}
		const separator = endpoint.includes('?') ? '&' : '?';
		url = `${endpoint}${separator}${params.toString()}`;
	}

	return {
		endpoint,
		url,
		method: requestMethod,
		headers: merged,
		query: sourceQueryAfterFilter,
		variables: filteredVariables,
		operationName: resolvedOperationName,
		includeAuthHeaders: !!includeAuthHeaders,
		sendsAuthenticated,
	};
}

/**
 * Pick the operation name to include when copying a multi-operation document.
 *
 * @param {Object}   input
 * @param {string}   [input.operationAtCursor]     Operation under the editor cursor.
 * @param {string}   [input.lastExecutedOperation] Last operation run in the IDE.
 * @param {string[]} [input.operationNames]        Named operations in the document.
 * @return {string} Selected operation name, or empty when none applies.
 */
export function resolveCopyOperationName({
	operationAtCursor = '',
	lastExecutedOperation = '',
	operationNames = [],
} = {}) {
	if (operationAtCursor) {
		return operationAtCursor;
	}
	if (
		lastExecutedOperation &&
		operationNames.includes(lastExecutedOperation)
	) {
		return lastExecutedOperation;
	}
	if (operationNames.length === 1) {
		return operationNames[0];
	}
	return '';
}

function shellQuote(value) {
	return `'${String(value).replace(/'/g, "'\\''")}'`;
}

/**
 * Quote a string as a PHP single-quoted literal.
 *
 * @param {string} value Raw string.
 * @return {string} PHP literal.
 */
function phpString(value) {
	return `'${String(value).replace(/\\/g, '\\\\').replace(/'/g, "\\'")}'`;
}

/**
 * Render a JS value as a PHP array literal.
 *
 * @param {*}       value                 Value to render.
 * @param {number}  depth                 Nesting depth for indentation.
 * @param {Object}  [options]             Rendering options.
 * @param {boolean} [options.castObjects] Cast JSON objects to stdClass so
 *                                        wp_json_encode() preserves `{}`.
 * @return {string} PHP expression.
 */
function toPhpValue(value, depth = 0, { castObjects = false } = {}) {
	if (Array.isArray(value)) {
		if (value.length === 0) {
			return '[]';
		}
		const indent = '\t'.repeat(depth);
		const childIndent = '\t'.repeat(depth + 1);
		const items = value.map(
			(item) =>
				`${childIndent}${toPhpValue(item, depth + 1, { castObjects })},`
		);
		return `[\n${items.join('\n')}\n${indent}]`;
	}

	if (value && typeof value === 'object') {
		const entries = Object.entries(value);
		const needsCast =
			castObjects &&
			(entries.length === 0 ||
				entries.every(([key], index) => key === String(index)));
		const prefix = needsCast ? '(object) ' : '';
		if (entries.length === 0) {
			return `${prefix}[]`;
		}
		const indent = '\t'.repeat(depth);
		const childIndent = '\t'.repeat(depth + 1);
		const items = entries.map(
			([key, item]) =>
				`${childIndent}${phpString(key)} => ${toPhpValue(item, depth + 1, { castObjects })},`
		);
		return `${prefix}[\n${items.join('\n')}\n${indent}]`;
	}

	if (typeof value === 'string') {
		return phpString(value);
	}
	if (typeof value === 'boolean') {
		return value ? 'true' : 'false';
	}
	if (typeof value === 'number') {
		return Number.isFinite(value) ? String(value) : 'null';
	}
	return 'null';
}

function requestPayload(request) {
	return {
		query: request.query,
		variables: request.variables,
		...(request.operationName
			? { operationName: request.operationName }
			: {}),
	};
}

/**
 * Build a cURL command for a normalized request.
 *
 * @param {Object} request Request from buildCopyRequest().
 * @return {string} cURL command.
 */
export function toCurl(request) {
	const lines = [
		`curl -X ${request.method} ${shellQuote(request.method === 'GET' ? request.url : request.endpoint)}`,
	];

	for (const [name, value] of Object.entries(request.headers)) {
		lines.push(`-H ${shellQuote(`${name}: ${value}`)}`);
	}

	if (request.method === 'POST') {
		lines.push(
			`--data-raw ${shellQuote(JSON.stringify(requestPayload(request)))}`
		);
	}

	return lines.join(' \\\n  ');
}

function toTemplateLiteral(value) {
	return `\`${String(value)
		.replace(/\\/g, '\\\\')
		.replace(/`/g, '\\`')
		.replace(/\$\{/g, '\\${')}\``;
}

/**
 * Build a JavaScript fetch snippet for a normalized request.
 *
 * @param {Object} request Request from buildCopyRequest().
 * @return {string} Fetch snippet.
 */
export function toFetch(request) {
	const headers = Object.entries(request.headers)
		.map(
			([name, value]) =>
				`\t\t${JSON.stringify(name)}: ${JSON.stringify(value)},`
		)
		.join('\n');
	const credentials =
		request.includeAuthHeaders && request.sendsAuthenticated
			? 'include'
			: 'omit';
	const lines = [
		`const response = await fetch(${JSON.stringify(request.method === 'GET' ? request.url : request.endpoint)}, {`,
		`\tmethod: ${JSON.stringify(request.method)},`,
		'\theaders: {',
		headers,
		'\t},',
	];

	if (request.method === 'POST') {
		const bodyFields = request.operationName
			? `query, variables, operationName: ${JSON.stringify(request.operationName)}`
			: 'query, variables';
		lines.push(`\tbody: JSON.stringify({ ${bodyFields} }),`);
	}
	lines.push(`\tcredentials: ${JSON.stringify(credentials)},`);
	lines.push('});');

	if (request.method === 'POST') {
		lines.unshift(
			`const query = ${toTemplateLiteral(request.query)};`,
			'',
			`const variables = ${JSON.stringify(request.variables, null, '\t')};`,
			''
		);
	}
	lines.push('');
	lines.push('const result = await response.json();');
	lines.push('console.log(result);');

	return lines.join('\n');
}

/**
 * Build a PHP snippet using the WordPress HTTP API.
 *
 * @param {Object} request Request from buildCopyRequest().
 * @return {string} PHP wp_remote_post() / wp_remote_get() snippet.
 */
export function toWpRemotePost(request) {
	const isGet = request.method === 'GET';
	const fn = isGet ? 'wp_remote_get' : 'wp_remote_post';
	const lines = [
		'<?php',
		`$response = ${fn}(`,
		`\t${phpString(isGet ? request.url : request.endpoint)},`,
		'\t[',
		`\t\t'headers' => ${toPhpValue(request.headers, 2)},`,
	];

	if (!isGet) {
		lines.push("\t\t'body' => wp_json_encode(");
		lines.push(
			`\t\t\t${toPhpValue(requestPayload(request), 3, { castObjects: true })}`
		);
		lines.push('\t\t),');
	}

	lines.push('\t]');
	lines.push(');');
	lines.push('');
	lines.push('if ( is_wp_error( $response ) ) {');
	lines.push('\t// Handle the error.');
	lines.push('\treturn;');
	lines.push('}');
	lines.push('');
	lines.push(
		'$result = json_decode( wp_remote_retrieve_body( $response ), true );'
	);

	return lines.join('\n');
}

/**
 * Build a PHP snippet using WPGraphQL's in-process graphql() function.
 *
 * @param {Object} request Request from buildCopyRequest().
 * @return {string} PHP graphql() snippet.
 */
export function toGraphqlPhp(request) {
	const lines = [
		'<?php',
		'$result = graphql(',
		`\t${toPhpValue(requestPayload(request), 1)}`,
		');',
		'',
		"if ( ! empty( $result['errors'] ) ) {",
		'\t// Handle the errors.',
		'\treturn;',
		'}',
		'',
		"$data = $result['data'] ?? null;",
	];

	return lines.join('\n');
}

/**
 * Generate code for the requested copy format.
 *
 * @param {'curl'|'fetch'|'wp_remote_post'|'graphql'} format Output format.
 * @param {Object}                                    input  Request inputs for buildCopyRequest().
 * @return {string} Copied snippet.
 */
export function generateCopyCode(format, input) {
	const request = buildCopyRequest(
		format === 'graphql' ? { ...(input || {}), headers: '' } : input,
		{
			requireEndpoint: format !== 'graphql',
		}
	);

	switch (format) {
		case 'curl':
			return toCurl(request);
		case 'fetch':
			return toFetch(request);
		case 'wp_remote_post':
			return toWpRemotePost(request);
		case 'graphql':
			return toGraphqlPhp(request);
		default:
			throw new Error(__('Unknown code format.', 'wpgraphql-ide'));
	}
}
