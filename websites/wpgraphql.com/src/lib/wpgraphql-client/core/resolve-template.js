import { request, UpstreamResponseError } from "./client.js"
import { resolveTemplateName } from "./hierarchy.js"
import { SEED_QUERY, normalizeSeed } from "./seed-query.js"
import { getRegistry } from "./templates.js"
import { runQueries } from "./run-queries.js"

/**
 * HTTP statuses that mean the backend refused this particular request
 * because of what it contained, for example a firewall rejecting a URI that
 * carries an attack payload (406), a malformed request (400), or a URI that
 * is too long (414).
 *
 * Deliberately short. A 401/403 (credentials), 404 (wrong endpoint), 408 or
 * 429 (timeout, rate limit) or any 5xx can hit every URI at once, and treating
 * those as "this page does not exist" would replace good cached pages with
 * 404s the next time ISR revalidates during an outage. Those keep throwing,
 * so Next keeps serving the last good page.
 */
const REJECTED_URI_STATUSES = new Set([400, 406, 414])

function isRejectedUri(error, uri) {
  return (
    error instanceof UpstreamResponseError &&
    REJECTED_URI_STATUSES.has(error.status) &&
    !normalizeSeed(null, uri).isFrontPage
  )
}

/**
 * Framework-agnostic orchestrator: given a URI, run the seed query, resolve a
 * template via the hierarchy, then run all template + layout queries in
 * parallel. Returns the rendered shape without any framework-specific wrapping.
 *
 * Returns notFound when no node lives at the URI, or when the backend rejects
 * the seed query for that URI (see REJECTED_URI_STATUSES). Any other failure
 * of the seed query throws.
 *
 * @param {object} args
 * @param {string} args.uri              — the URI to resolve (e.g. "/blog/")
 * @param {object} [args.params]         — extra params passed to query variables
 * @returns {Promise<
 *   | { notFound: true, uri: string, seed: object }
 *   | { template: string, data: object, layoutData: object, uri: string, seed: object }
 * >}
 */
export async function resolveTemplate({ uri, params = {} } = {}) {
  if (typeof uri !== "string") {
    throw new TypeError("resolveTemplate: uri must be a string")
  }

  let seedResponse
  try {
    seedResponse = await request({
      query: SEED_QUERY,
      variables: { uri },
      operationName: "WpGraphQLClientSeed",
    })
  } catch (error) {
    if (!isRejectedUri(error, uri)) throw error
    // Scanners send URIs full of attack payloads, and the backend's firewall
    // rejects them. No page lives at such a URI, so answer 404, not 500.
    console.warn(
      `[wpgraphql-client] uri=${uri.slice(0, 200)} rejected by the backend (HTTP ${error.status}), returning notFound`
    )
    return { notFound: true, uri, seed: normalizeSeed(null, uri) }
  }
  const seed = normalizeSeed(seedResponse, uri)

  if (!seed.node && !seed.isFrontPage) {
    return { notFound: true, uri, seed }
  }

  const { templates, Layout } = getRegistry()
  const templateName = resolveTemplateName(seed, templates)
  const Template = templates[templateName]
  const reqCtx = { uri, seed, params }

  const [data, layoutData] = await Promise.all([
    runQueries(Object.entries(Template.queries ?? {}), reqCtx),
    runQueries(Object.entries(Layout?.queries ?? {}), reqCtx),
  ])

  return { template: templateName, data, layoutData, uri, seed }
}
