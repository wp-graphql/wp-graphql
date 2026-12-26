import hooks from '../../../../src/wordpress-hooks';
import {
	buildCopyRequest,
	generateCopyCode,
	resolveCopyOperationName,
} from '../../../../src/utils/copy-as-code';

const baseInput = {
	query: 'query GetPost($id: ID!) {\n  post(id: $id) {\n    id\n  }\n}',
	variables: '{"id":"42"}',
	headers:
		'{"Authorization":"Bearer secret","x-wp-nonce":"custom-nonce","X-CSRFToken":"csrf-secret","X-Functions-Key":"function-key","X-Session-Id":"session-id","X-My-Token":"also-secret","apikey":"api-secret","X-Signature":"signature-secret","X-Password":"password-secret","X-Passphrase":"passphrase-secret","X-JFrog-Art-Api":"artifactory-secret","X-HMAC":"hmac-secret","Idempotency-Key":"idem-1","X-API-Version":"2","X-Author":"Jane","X-Trace":"abc","accept":"application/json"}',
	endpoint: 'https://example.com/index.php?graphql',
	method: 'POST',
	isAuthenticated: true,
	nonce: 'fresh-nonce',
};

describe('buildCopyRequest', () => {
	it('omits authentication headers by default and keeps other headers', () => {
		const request = buildCopyRequest(baseInput);

		expect(request.headers).toEqual({
			'Content-Type': 'application/json',
			'Idempotency-Key': 'idem-1',
			'X-API-Version': '2',
			'X-Author': 'Jane',
			'X-Trace': 'abc',
			accept: 'application/json',
		});
		expect(request.variables).toEqual({ id: '42' });
		expect(request.method).toBe('POST');
	});

	it('includes authentication headers and the current nonce when requested', () => {
		const request = buildCopyRequest({
			...baseInput,
			includeAuthHeaders: true,
		});

		expect(request.headers).toEqual({
			'Content-Type': 'application/json',
			'Idempotency-Key': 'idem-1',
			'X-API-Version': '2',
			accept: 'application/json',
			Authorization: 'Bearer secret',
			'X-Author': 'Jane',
			'X-CSRFToken': 'csrf-secret',
			'X-Functions-Key': 'function-key',
			'X-HMAC': 'hmac-secret',
			'X-JFrog-Art-Api': 'artifactory-secret',
			'X-My-Token': 'also-secret',
			'X-Passphrase': 'passphrase-secret',
			'X-Password': 'password-secret',
			'X-Session-Id': 'session-id',
			'X-Signature': 'signature-secret',
			'X-WP-Nonce': 'fresh-nonce',
			'X-Trace': 'abc',
			apikey: 'api-secret',
		});
	});

	it('applies the executeRequest filter and strips auth headers it injects by default', () => {
		const namespace = 'test-copy-as-code-filter';
		hooks.addFilter(
			'wpgraphql-ide.executeRequest',
			namespace,
			(request) => ({
				...request,
				query: `fragment PostFields on Post { id }\n\n${request.query}`,
				headers: {
					...request.headers,
					'X-Injected': 'yes',
					Authorization: 'Bearer injected',
				},
			})
		);
		try {
			const input = {
				query: '{ posts { nodes { ...PostFields } } }',
				endpoint: 'https://example.com/graphql',
			};
			const request = buildCopyRequest(input);
			expect(request.query).toContain(
				'fragment PostFields on Post { id }'
			);
			expect(request.headers['X-Injected']).toBe('yes');
			expect(request.headers.Authorization).toBeUndefined();

			const authRequest = buildCopyRequest({
				...input,
				includeAuthHeaders: true,
			});
			expect(authRequest.headers.Authorization).toBe('Bearer injected');
		} finally {
			hooks.removeFilter('wpgraphql-ide.executeRequest', namespace);
		}
	});

	it('requires an operationName when the document defines multiple operations', () => {
		const query = 'query A { a } query B { b }';
		const endpoint = 'https://example.com/graphql';

		expect(() => buildCopyRequest({ query, endpoint })).toThrow(
			/multiple operations/i
		);

		const request = buildCopyRequest({
			query,
			endpoint,
			operationName: 'B',
		});
		expect(request.operationName).toBe('B');

		const curl = generateCopyCode('curl', {
			query,
			endpoint,
			operationName: 'B',
		});
		expect(curl).toContain('"operationName":"B"');

		const fetchCode = generateCopyCode('fetch', {
			query,
			endpoint,
			operationName: 'B',
		});
		expect(fetchCode).toContain('operationName: "B"');

		const getRequest = buildCopyRequest({
			query,
			endpoint,
			method: 'GET',
			operationName: 'B',
		});
		expect(new URL(getRequest.url).searchParams.get('operationName')).toBe(
			'B'
		);

		const phpRemote = generateCopyCode('wp_remote_post', {
			query,
			endpoint,
			operationName: 'B',
		});
		expect(phpRemote).toContain("'operationName' => 'B'");

		const phpGraphql = generateCopyCode('graphql', {
			query,
			endpoint,
			operationName: 'B',
		});
		expect(phpGraphql).toContain("'operationName' => 'B'");
	});

	it('picks the operation under the cursor, then the last executed one, then a lone operation', () => {
		expect(
			resolveCopyOperationName({
				operationAtCursor: 'B',
				lastExecutedOperation: 'A',
				operationNames: ['A', 'B'],
			})
		).toBe('B');
		expect(
			resolveCopyOperationName({
				lastExecutedOperation: 'B',
				operationNames: ['A', 'B'],
			})
		).toBe('B');
		expect(
			resolveCopyOperationName({
				lastExecutedOperation: 'Stale',
				operationNames: ['A', 'B'],
			})
		).toBe('');
		expect(
			resolveCopyOperationName({
				operationNames: ['Only'],
			})
		).toBe('Only');
	});

	it('drops a stale operationName that is not defined in the current document', () => {
		const request = buildCopyRequest({
			query: '{ a }',
			endpoint: 'https://example.com/graphql',
			operationName: 'A',
		});

		expect(request.operationName).toBeUndefined();
	});

	it('does not invent a nonce for public requests', () => {
		const request = buildCopyRequest({
			query: '{ posts { nodes { id } } }',
			endpoint: 'https://example.com/graphql',
			includeAuthHeaders: true,
			isAuthenticated: false,
			nonce: 'fresh-nonce',
		});

		expect(request.headers['X-WP-Nonce']).toBeUndefined();
	});

	it('builds a GET URL with query and variables and drops Content-Type', () => {
		const request = buildCopyRequest({
			query: '{ posts(first: 2) { nodes { id } } }',
			variables: '{"first":2}',
			headers: '{"Authorization":"Bearer secret","X-Foo":"bar"}',
			endpoint: 'https://example.com/index.php?graphql',
			method: 'GET',
		});

		const url = new URL(request.url);
		expect(url.searchParams.get('query')).toBe(
			'{ posts(first: 2) { nodes { id } } }'
		);
		expect(url.searchParams.get('variables')).toBe('{"first":2}');
		expect(request.headers).toEqual({
			Accept: 'application/json',
			'X-Foo': 'bar',
		});
	});

	it('rejects missing queries, missing endpoints, and malformed JSON', () => {
		expect(() =>
			buildCopyRequest({
				query: '  ',
				endpoint: 'https://x.test/graphql',
			})
		).toThrow(/no query/i);
		expect(() => buildCopyRequest({ query: '{ a }' })).toThrow(
			/endpoint is not configured/i
		);
		expect(() =>
			buildCopyRequest({
				query: '{ a }',
				endpoint: 'https://x.test/graphql',
				variables: '{bad',
			})
		).toThrow(/Variables are not valid JSON/i);
		expect(() =>
			buildCopyRequest({
				query: '{ a }',
				endpoint: 'https://x.test/graphql',
				headers: '[]',
			})
		).toThrow(/Headers must be a JSON object/i);
	});
});

describe('copy as code snippets', () => {
	it('generates a shell-safe cURL command without auth headers', () => {
		const code = generateCopyCode('curl', {
			...baseInput,
			query: '{ post(id: "it\'s") { id } }',
			headers: '{"Authorization":"Bearer secret","X-Test":"a\'b"}',
		});

		expect(code).toContain(
			"curl -X POST 'https://example.com/index.php?graphql'"
		);
		expect(code).toContain("-H 'X-Test: a'\\''b'");
		expect(code).toContain('--data-raw');
		expect(code).not.toContain('Authorization');
		expect(code).not.toContain('Bearer secret');
	});

	it('generates a GET cURL command without a request body', () => {
		const code = generateCopyCode('curl', {
			query: '{ posts { nodes { id } } }',
			endpoint: 'https://example.com/index.php?graphql',
			method: 'GET',
		});

		expect(code).toContain('curl -X GET');
		expect(code).toContain('graphql&query=');
		expect(code).not.toContain('--data-raw');
	});

	it('generates a GET fetch snippet without unused query/variables declarations', () => {
		const code = generateCopyCode('fetch', {
			query: '{ posts { nodes { id } } }',
			endpoint: 'https://example.com/index.php?graphql',
			method: 'GET',
		});

		expect(code).toContain('method: "GET"');
		expect(code).toContain('graphql&query=');
		expect(code).not.toContain('const query');
		expect(code).not.toContain('const variables');
	});

	it('generates a fetch snippet with an escaped template query', () => {
		const code = generateCopyCode('fetch', {
			...baseInput,
			query: 'query Q { post(id: "`${id}`") { id } }',
		});

		expect(code).toContain('const query = `query Q');
		expect(code).toContain('\\`');
		expect(code).toContain('\\${id}');
		expect(code).toContain('body: JSON.stringify({ query, variables })');
		expect(code).toContain('credentials: "omit"');
		expect(code).not.toContain('Authorization');
	});

	it('includes credentials and auth headers in fetch when requested', () => {
		const code = generateCopyCode('fetch', {
			...baseInput,
			includeAuthHeaders: true,
		});

		expect(code).toContain('credentials: "include"');
		expect(code).toContain('"Authorization": "Bearer secret"');
		expect(code).toContain('"X-WP-Nonce": "fresh-nonce"');
	});

	it('omits fetch credentials for a public request even when auth headers are included', () => {
		const code = generateCopyCode('fetch', {
			...baseInput,
			includeAuthHeaders: true,
			isAuthenticated: false,
		});

		expect(code).toContain('credentials: "omit"');
		expect(code).not.toContain('credentials: "include"');
	});

	it('includes nonce and credentials for introspection queries when auth is included', () => {
		const introspection = {
			...baseInput,
			query: '{ __schema { types { name } } }',
			headers: '{}',
			includeAuthHeaders: true,
			isAuthenticated: false,
		};

		const fetchCode = generateCopyCode('fetch', introspection);
		expect(fetchCode).toContain('"X-WP-Nonce": "fresh-nonce"');
		expect(fetchCode).toContain('credentials: "include"');

		const curl = generateCopyCode('curl', introspection);
		expect(curl).toContain("'X-WP-Nonce: fresh-nonce'");

		const withoutAuth = generateCopyCode('curl', {
			...introspection,
			includeAuthHeaders: false,
		});
		expect(withoutAuth).not.toContain('X-WP-Nonce');
	});

	it('generates a wp_remote_post snippet with a PHP-escaped value', () => {
		const code = generateCopyCode('wp_remote_post', {
			...baseInput,
			headers: '{"Authorization":"Bearer secret","X-Test":"v"}',
			variables: '{"id":"it\'s\\\\x","nested":{"ids":[1,2],"flag":true}}',
		});

		expect(code).toContain('wp_remote_post(');
		expect(code).toContain("'query' => 'query GetPost($id: ID!) {");
		expect(code).toContain("'id' => 'it\\'s\\\\x'");
		expect(code).toContain("'flag' => true");
		expect(code).toContain("'X-Test' => 'v'");
		expect(code).toContain('wp_json_encode');
		expect(code).not.toContain('Authorization');
		expect(code).not.toContain('Bearer secret');
	});

	it('preserves empty JSON objects in wp_remote_post variables', () => {
		const code = generateCopyCode('wp_remote_post', {
			query: '{ a }',
			endpoint: 'https://example.com/graphql',
			variables: '{"filter":{},"ids":[]}',
		});

		expect(code).toContain("'filter' => (object) []");
		expect(code).toContain("'ids' => []");
	});

	it('uses wp_remote_get for GET requests', () => {
		const code = generateCopyCode('wp_remote_post', {
			query: '{ a }',
			endpoint: 'https://example.com/graphql',
			method: 'GET',
		});

		expect(code).toContain('wp_remote_get(');
		expect(code).not.toContain('wp_remote_post(');
		expect(code).not.toContain("'body' =>");
	});

	it('generates a graphql() snippet without HTTP headers', () => {
		const code = generateCopyCode('graphql', {
			query: '{ posts { nodes { id } } }',
			variables: '{"first":2}',
			headers: '{"Authorization":"Bearer secret"}',
			endpoint: 'https://example.com/index.php?graphql',
		});

		expect(code).toMatch(/^<\?php\n\$result = graphql\(/);
		expect(code).toContain("'query' => '{ posts { nodes { id } } }'");
		expect(code).toContain("'first' => 2");
		expect(code).toContain("$data = $result['data'] ?? null;");
		expect(code).not.toContain('Bearer secret');
	});

	it('does not require an endpoint for the in-process graphql() snippet', () => {
		const code = generateCopyCode('graphql', {
			query: '{ posts { nodes { id } } }',
			headers: '{bad',
		});

		expect(code).toMatch(/^<\?php\n\$result = graphql\(/);
	});

	it('rejects unknown formats', () => {
		expect(() => generateCopyCode('xml', baseInput)).toThrow(
			/Unknown code format/i
		);
	});
});
