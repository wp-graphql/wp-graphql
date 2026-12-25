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
});
