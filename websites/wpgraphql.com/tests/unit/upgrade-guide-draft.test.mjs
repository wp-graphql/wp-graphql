import assert from "node:assert/strict"
import fs from "node:fs/promises"
import { registerHooks } from "node:module"
import os from "node:os"
import path from "node:path"
import { test } from "node:test"

// Next.js resolves extensionless TypeScript imports in the application.
const hook = registerHooks({
  resolve(specifier, context, nextResolve) {
    if (specifier === "cross-fetch") {
      return nextResolve(
        "data:text/javascript,export default function(url) { throw new Error('Unexpected remote docs request: ' + url) }",
        context
      )
    }
    return nextResolve(
      specifier === "./docs-products" ? "./docs-products.ts" : specifier,
      context
    )
  },
})
const { getAllDocUri, getDocContent, getParsedDoc } =
  await import("../../src/lib/parse-mdx-docs.ts")
hook.deregister()

test("keeps pending upgrade guides out of prerendering and direct requests", async (t) => {
  const directory = await fs.mkdtemp(path.join(os.tmpdir(), "wpgraphql-docs-"))
  const website = path.join(directory, "websites", "wpgraphql.com")
  const guides = path.join(
    directory,
    "plugins",
    "wp-graphql",
    "docs",
    "upgrade-guides"
  )
  const originalCwd = process.cwd()
  t.after(async () => {
    process.chdir(originalCwd)
    await fs.rm(directory, { recursive: true, force: true })
  })
  await fs.mkdir(website, { recursive: true })
  await fs.mkdir(guides, { recursive: true })
  await fs.writeFile(path.join(guides, "next.md"), "Pending instructions.")
  const title = 'Upgrade: “WPGraphQL” with "new" defaults'
  const notice = "Read these steps before upgrading."
  const guide = `---\ntitle: ${JSON.stringify(title)}\nnotice: ${JSON.stringify(notice)}\n---\n\nReleased instructions.\n`
  await fs.writeFile(path.join(guides, "v9-2-1.md"), guide)
  process.chdir(website)

  assert.deepEqual(await getAllDocUri(), ["/docs/upgrade-guides/v9-2-1"])
  const draftSlugs = [
    "upgrade-guides/next",
    "upgrade-guides//next",
    "upgrade-guides%2F%2fnext",
    "upgrade-guides/next%2f",
  ]
  await Promise.all(
    draftSlugs.map((slug) =>
      assert.rejects(getDocContent(slug), { notFound: true }, slug)
    )
  )
  assert.equal(await getDocContent("upgrade-guides/v9-2-1"), guide)
  const { source } = await getParsedDoc("upgrade-guides/v9-2-1")
  assert.deepEqual(source.frontmatter, { title, notice })

  // The same inputs must be discarded before attempting the remote fallback.
  await fs.unlink(path.join(guides, "next.md"))
  await Promise.all(
    draftSlugs.map((slug) =>
      assert.rejects(getDocContent(slug), { notFound: true }, slug)
    )
  )
})
