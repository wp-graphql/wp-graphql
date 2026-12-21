import { parseAliasInUseError } from '../../../../src/utils/parse-publish-error';

describe('parseAliasInUseError', () => {
	it('parses the Smart Cache alias-collision message', () => {
		const message =
			'Alias "dbf44d5f37b20ab4c605bf196d5e0c1116446506969d790f66bd1780d4ff8ae2" already in use by another query "fdsf"';
		expect(parseAliasInUseError(message)).toEqual({
			alias: 'dbf44d5f37b20ab4c605bf196d5e0c1116446506969d790f66bd1780d4ff8ae2',
			conflictTitle: 'fdsf',
		});
	});

	it('handles quoted titles with spaces and punctuation', () => {
		const message =
			'Alias "aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa" already in use by another query "Recent Posts (v2)"';
		expect(parseAliasInUseError(message)?.conflictTitle).toBe(
			'Recent Posts (v2)'
		);
	});

	it('returns null for unrelated error messages', () => {
		expect(parseAliasInUseError('Network request failed')).toBeNull();
		expect(parseAliasInUseError('')).toBeNull();
		expect(parseAliasInUseError(null)).toBeNull();
		expect(parseAliasInUseError(undefined)).toBeNull();
	});

	it('rejects non-sha256 aliases so the pattern stays tight', () => {
		// Same shape but the alias isn't a 64-char hex string — we should
		// fall through to the generic error path.
		const message =
			'Alias "not-a-hash" already in use by another query "fdsf"';
		expect(parseAliasInUseError(message)).toBeNull();
	});

	it('parses the content-collision form thrown on save (no alias hash)', () => {
		// Smart Cache's `valid_or_throw` fires this when a draft or
		// publish would create a second doc with the same content hash.
		const message =
			'This query has already been associated with another query "fdsf"';
		expect(parseAliasInUseError(message)).toEqual({
			alias: null,
			conflictTitle: 'fdsf',
		});
	});

	it('handles a quoted title with spaces on the content-collision form', () => {
		const message =
			'This query has already been associated with another query "Recent Posts (v2)"';
		expect(parseAliasInUseError(message)?.conflictTitle).toBe(
			'Recent Posts (v2)'
		);
	});

	it('parses the alias-collision message with curly quotes', () => {
		// Smart Cache escapes its error messages and quotes values with
		// curly quotes, which escaping leaves alone.
		const message =
			'Alias \u201cdbf44d5f37b20ab4c605bf196d5e0c1116446506969d790f66bd1780d4ff8ae2\u201d already in use by another query \u201cRecent Posts (v2)\u201d';
		expect(parseAliasInUseError(message)).toEqual({
			alias: 'dbf44d5f37b20ab4c605bf196d5e0c1116446506969d790f66bd1780d4ff8ae2',
			conflictTitle: 'Recent Posts (v2)',
		});
	});

	it('parses the content-collision message with curly quotes', () => {
		const message =
			'This query has already been associated with another query \u201cfdsf\u201d';
		expect(parseAliasInUseError(message)).toEqual({
			alias: null,
			conflictTitle: 'fdsf',
		});
	});

	it('decodes the characters escaping encodes in the title', () => {
		const message =
			'This query has already been associated with another query \u201cTom&#039;s &quot;posts&quot; &amp; pages &lt;v2&gt;\u201d';
		expect(parseAliasInUseError(message)?.conflictTitle).toBe(
			'Tom\'s "posts" & pages <v2>'
		);
	});

	it('decodes an ampersand only once', () => {
		const message =
			'This query has already been associated with another query \u201cA &amp;quot; B\u201d';
		expect(parseAliasInUseError(message)?.conflictTitle).toBe('A &quot; B');
	});
});
