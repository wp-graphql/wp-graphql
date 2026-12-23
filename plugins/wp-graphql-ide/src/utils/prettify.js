import { parse } from 'graphql';
import { format } from 'prettier/standalone';
import * as graphqlPlugin from 'prettier/plugins/graphql';

const INDENT = '  ';

/**
 * Format a GraphQL document and keep its comments. graphql-js's `print()`
 * drops them, because they are not part of the AST.
 *
 * @param {string} query GraphQL source.
 * @return {Promise<string>} The formatted source. Rejects if it doesn't parse.
 */
export async function formatGraphQL(query) {
	// Prettier accepts an empty selection set (`{ posts {} }`), which is not
	// valid GraphQL. The editor closes brackets while typing, so unfinished
	// queries often look like that. Let graphql-js reject them first.
	parse(query);
	const formatted = await format(query, {
		parser: 'graphql',
		plugins: [graphqlPlugin],
	});
	return formatted.trimEnd();
}

/**
 * Format JSON with a two-space indent. Only whitespace changes: a
 * `JSON.parse()` / `JSON.stringify()` round trip would also round large
 * numbers and drop repeated keys.
 *
 * @param {string} json JSON source.
 * @return {string} The formatted source, or the input if it isn't valid JSON.
 */
export function formatJson(json) {
	try {
		JSON.parse(json);
	} catch {
		// Blank or unfinished: leave it to the editor's linter.
		return json;
	}

	// The input is valid, so these are all of its tokens: strings,
	// punctuation, and numbers or literals.
	const tokens = json.match(/"(?:\\.|[^"\\])*"|[{}[\]:,]|[^\s{}[\]:,"]+/g);
	let depth = 0;
	let output = '';
	const newLine = () => '\n' + INDENT.repeat(depth);

	tokens.forEach((token, index) => {
		const previous = tokens[index - 1];
		if (token === '}' || token === ']') {
			depth--;
			// Nothing between the brackets: keep `{}` and `[]` together.
			const isEmpty = previous === '{' || previous === '[';
			output += isEmpty ? token : newLine() + token;
			return;
		}
		if (previous === '{' || previous === '[' || previous === ',') {
			output += newLine();
		}
		output += token === ':' ? ': ' : token;
		if (token === '{' || token === '[') {
			depth++;
		}
	});

	return output;
}
