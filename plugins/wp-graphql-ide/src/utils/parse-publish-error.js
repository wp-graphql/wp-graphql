/**
 * Recognize Smart Cache's content-addressed collision errors on save /
 * publish.
 *
 * Smart Cache treats the sha256 of a normalized GraphQL document as the
 * `graphql_document`'s identity (the `graphql_query_alias` taxonomy
 * term). It rejects writes that would create two documents with the
 * same content. Two related messages come out of the server:
 *
 *   Alias "<sha256>" already in use by another query "<title>"
 *     — fires when a publish mutation's input alias collides with the
 *       term attached to another doc.
 *
 *   This query has already been associated with another query "<title>"
 *     — fires from `valid_or_throw` on any save (draft or publish) when
 *       the new content's hash matches a term already attached to a
 *       different doc.
 *
 * Both surfaces the same UX outcome — point at the existing doc — so
 * the parser collapses them into one shape.
 *
 * Newer versions of Smart Cache escape these messages and quote the values
 * with curly quotes (“…”) instead, so both quote styles are accepted, and
 * the entities escaping produces in the title are decoded.
 *
 * Returns `{ alias, conflictTitle }` when the message matches either
 * form (`alias` is null for the content-collision case since the
 * server doesn't include it), or `null` for any other error. Callers
 * use this to surface an actionable notice ("Open existing") instead
 * of the raw error.
 *
 * @param {string} message
 * @return {{ alias: string|null, conflictTitle: string } | null}
 */
export function parseAliasInUseError(message) {
	if (typeof message !== 'string' || !message) {
		return null;
	}
	const aliasMatch = message.match(
		/Alias\s+["\u201c]([a-f0-9]{64})["\u201d]\s+already in use by another query\s+(?:"([^"]+)"|\u201c([^\u201d]+)\u201d)/i
	);
	if (aliasMatch) {
		return {
			alias: aliasMatch[1],
			conflictTitle: decodeEscapedText(aliasMatch[2] ?? aliasMatch[3]),
		};
	}
	const contentMatch = message.match(
		/This query has already been associated with another query\s+(?:"([^"]+)"|\u201c([^\u201d]+)\u201d)/i
	);
	if (contentMatch) {
		return {
			alias: null,
			conflictTitle: decodeEscapedText(
				contentMatch[1] ?? contentMatch[2]
			),
		};
	}
	return null;
}

/**
 * The entities WordPress's `esc_html()` produces, and the characters they stand for.
 */
const ESCAPED_ENTITIES = {
	'&amp;': '&',
	'&lt;': '<',
	'&gt;': '>',
	'&quot;': '"',
	'&#039;': "'",
};

/**
 * Decodes the entities `esc_html()` produces, in one pass so an encoded
 * ampersand is decoded only once.
 *
 * @param {string} text
 * @return {string} The text with those entities decoded.
 */
function decodeEscapedText(text) {
	return text.replace(
		/&(?:amp|lt|gt|quot|#039);/g,
		(entity) => ESCAPED_ENTITIES[entity]
	);
}
