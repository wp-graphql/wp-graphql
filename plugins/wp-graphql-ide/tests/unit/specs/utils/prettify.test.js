import { formatGraphQL, formatJson } from '../../../../src/utils/prettify';

describe('formatGraphQL', () => {
	it('keeps comments', async () => {
		const query =
			'# Latest posts\n{posts{nodes{id # the global ID\ntitle}}}\n# end';

		expect(await formatGraphQL(query)).toBe(
			[
				'# Latest posts',
				'{',
				'  posts {',
				'    nodes {',
				'      id # the global ID',
				'      title',
				'    }',
				'  }',
				'}',
				'# end',
			].join('\n')
		);
	});

	it('gives the same result when it runs again', async () => {
		const once = await formatGraphQL(
			'query Q($id:ID!){post(id:$id){title}} # done'
		);
		expect(await formatGraphQL(once)).toBe(once);
	});

	it.each(['{ posts { ', '{ posts { }}'])('rejects %j', async (query) => {
		await expect(formatGraphQL(query)).rejects.toThrow();
	});
});

describe('formatJson', () => {
	it.each([
		['nested values', '{"a":{"b":[1,-2.5,{"c":null}]},"d":true}'],
		['empty objects and arrays', '{"a":{},"b":[ ],"c":[[]]}'],
		['punctuation and escapes in strings', '{"a:{":"x, [\\"y\\"] \\\\"}'],
		['a top-level value', ' "text" '],
	])('indents %s like JSON.stringify', (_, json) => {
		expect(formatJson(json)).toBe(
			JSON.stringify(JSON.parse(json), null, 2)
		);
	});

	it('does not change numbers or repeated keys', () => {
		expect(formatJson('{"id":12345678901234567890,"a":1e3,"a":2}')).toBe(
			'{\n  "id": 12345678901234567890,\n  "a": 1e3,\n  "a": 2\n}'
		);
	});

	it.each(['', '  ', '{"a": ', '{a: 1}'])('leaves %j alone', (json) => {
		expect(formatJson(json)).toBe(json);
	});
});
