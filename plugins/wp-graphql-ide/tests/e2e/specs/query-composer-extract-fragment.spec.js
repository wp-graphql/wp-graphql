import {
	loginToWordPressAdmin,
	visitDedicatedIde,
	ensureDocumentOpen,
	typeQuery,
	readQuery,
	runQuery,
	selectors,
} from '../utils.js';

const { test, expect } = require('@wordpress/e2e-test-utils-playwright');

const composerPanel = (page) =>
	page.locator('.wpgraphql-ide-query-composer-inline');

const extractButton = (page, field) =>
	composerPanel(page).getByRole('button', {
		name: `Extract to fragment: ${field}`,
		exact: true,
	});

const openQueryComposer = async (page) => {
	const btn = page.locator('.wpgraphql-ide-toolbar-composer-btn');
	await expect(btn).toBeVisible();
	if ((await btn.getAttribute('aria-pressed')) !== 'true') {
		await btn.click();
	}
	await expect(btn).toHaveAttribute('aria-pressed', 'true');
};

// The editor shows the document with line breaks and indentation.
const queryOnOneLine = async (page) =>
	(await readQuery(page)).replace(/\s+/g, ' ').trim();

test.describe('Query Composer "Extract to fragment"', () => {
	test.beforeEach(async ({ page }) => {
		await loginToWordPressAdmin(page);
		await visitDedicatedIde(page);
		await ensureDocumentOpen(page);
		await openQueryComposer(page);
	});

	test('moves a selection into a named fragment that still runs', async ({
		page,
	}) => {
		await typeQuery(page, 'query MyQuery { posts { nodes { id title } } }');
		await extractButton(page, 'nodes').click();

		await expect
			.poll(() => queryOnOneLine(page))
			.toBe(
				'query MyQuery { posts { nodes { ...PostFields } } } fragment PostFields on Post { id title }'
			);
		await expect(extractButton(page, 'nodes')).toHaveCount(0);

		// The run shortcut belongs to the editor, and focus is on the composer.
		await page.locator(selectors.graphqlEditorContent).first().focus();
		const [response] = await Promise.all([
			page.waitForResponse((res) =>
				(res.request().postData() || '').includes('...PostFields')
			),
			runQuery(page),
		]);
		const { data, errors } = await response.json();
		expect(errors).toBeUndefined();
		expect(data.posts.nodes).toBeInstanceOf(Array);
	});

	test('works from the keyboard without toggling the field', async ({
		page,
	}) => {
		await typeQuery(page, 'query MyQuery { posts { nodes { id } } }');
		const row = composerPanel(page).locator(
			'[data-field-path="query:MyQuery|posts|nodes"]'
		);
		await row.focus();
		await page.keyboard.press('Tab');
		await expect(extractButton(page, 'nodes')).toBeFocused();
		await page.keyboard.press('Enter');

		await expect
			.poll(() => queryOnOneLine(page))
			.toBe(
				'query MyQuery { posts { nodes { ...PostFields } } } fragment PostFields on Post { id }'
			);
		await expect(row).toBeFocused();
	});

	test('leaves the field selected when Enter is held down', async ({
		page,
	}) => {
		await typeQuery(page, 'query MyQuery { posts { nodes { id } } }');
		await extractButton(page, 'nodes').focus();
		await page.keyboard.down('Enter');
		await expect(extractButton(page, 'nodes')).toHaveCount(0);
		// Each further `down` without an `up` is a repeat.
		await page.keyboard.down('Enter');
		await page.keyboard.down('Enter');
		await page.keyboard.up('Enter');

		await expect
			.poll(() => queryOnOneLine(page))
			.toBe(
				'query MyQuery { posts { nodes { ...PostFields } } } fragment PostFields on Post { id }'
			);
	});

	test('waits until the text in the editor parses', async ({ page }) => {
		await typeQuery(page, 'query MyQuery { posts { nodes { id } } }');
		await expect(extractButton(page, 'nodes')).toBeEnabled();

		await page.keyboard.type(' x');
		await expect(extractButton(page, 'nodes')).toBeDisabled();
		await page.keyboard.press('Backspace');
		await expect(extractButton(page, 'nodes')).toBeEnabled();
	});

	// Typing leaves the editor cursor at the end of the query, which is where
	// the new fragment lands.
	test('keeps focus on the row after a longer query is typed', async ({
		page,
	}) => {
		await typeQuery(
			page,
			'query MyQuery { posts { nodes { id title date slug author { node { id name slug } } } } }'
		);
		const row = composerPanel(page).locator(
			'[data-field-path="query:MyQuery|posts|nodes"]'
		);
		await extractButton(page, 'nodes').click();

		await expect
			.poll(() => queryOnOneLine(page))
			.toContain('...PostFields');
		await expect(row).toBeFocused();
		await page.keyboard.press('Tab');
		await expect(row).toBeVisible();
	});

	test('moves the fields of an inline fragment', async ({ page }) => {
		await typeQuery(
			page,
			'query MyQuery { contentNodes { nodes { id ... on Post { title date slug } } } }'
		);
		await extractButton(page, 'Post').click();

		await expect
			.poll(() => queryOnOneLine(page))
			.toBe(
				'query MyQuery { contentNodes { nodes { id ... on Post { ...PostFields } } } } fragment PostFields on Post { title date slug }'
			);
		await expect(extractButton(page, 'Post')).toHaveCount(0);
		await expect(
			composerPanel(page).locator(
				'.graphiql-explorer-Post > [role="button"]'
			)
		).toBeFocused();
	});
});
