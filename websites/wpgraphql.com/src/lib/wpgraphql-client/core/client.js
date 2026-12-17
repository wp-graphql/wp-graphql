import { parse } from "graphql"
import { getGraphqlEndpoint } from "./endpoint.js"
import { sha256 } from "./hash.js"
import { printQuery, getOperation } from "./print.js"

const URL_LENGTH_GUARD = 6000

let _fetch = globalThis.fetch?.bind(globalThis)

export function setFetch(fn) {
  _fetch = fn
}

/**
 * Thrown when the GraphQL endpoint answers with a body that is not JSON,
 * such as the HTML error page a firewall or proxy sends when it rejects a
 * request. `status` is the HTTP status of that response, so a caller can
 * tell a request the backend refused (a 4xx) from a backend that is down
 * (a 5xx). The JSON parse error is kept as `cause`.
 */
export class UpstreamResponseError extends Error {
  /**
   * @param {string} message
   * @param {{ status?: number, cause?: unknown }} [details]
   */
  constructor(message, { status, cause } = {}) {
    super(message, { cause })
    this.name = "UpstreamResponseError"
    this.status = status
  }
}

/**
 * Parse a response body as JSON. A body that is JSON is returned whatever
 * the status, since GraphQL errors can arrive with a 4xx or 5xx. A body that
 * is not JSON throws an UpstreamResponseError instead of a bare SyntaxError.
 */
async function readJson(res) {
  try {
    return await res.json()
  } catch (error) {
    throw new UpstreamResponseError(
      `wpgraphql-client/client: the GraphQL endpoint returned a response that is not JSON (HTTP ${res.status})`,
      { status: res.status, cause: error }
    )
  }
}

function asDocument(query) {
  if (typeof query === "string") return parse(query)
  if (query && query.kind === "Document") return query
  throw new TypeError("request: query must be a string or DocumentNode")
}

function isPersistedQueryNotFound(errors) {
  if (!Array.isArray(errors)) return false
  return errors.some((e) => {
    const msg = typeof e?.message === "string" ? e.message : ""
    return msg.includes("PersistedQueryNotFound")
  })
}

function buildGetUrl(endpoint, { queryId, variables, operationName }) {
  const params = new URLSearchParams()
  params.set("queryId", queryId)
  if (variables && Object.keys(variables).length > 0) {
    params.set("variables", JSON.stringify(variables))
  }
  if (operationName) params.set("operationName", operationName)
  return `${endpoint}?${params.toString()}`
}

/**
 * Hostname of this site, advertised to the RadiQL proxy via
 * X-RadiQL-Origin-Host so its dashboard can attribute server-side
 * traffic. Server-side fetch() in Node doesn't send Origin/Referer,
 * so without this header the dashboard's "Origin" column stays blank
 * for SSR/SSG/ISR requests originating from this app.
 *
 * Falls back gracefully when NEXT_PUBLIC_SITE_URL isn't set (e.g.
 * unit-test runs that don't load the .env file) — the header is
 * simply omitted and RadiQL records null.
 */
function originHostHeaders() {
  const raw = process.env.NEXT_PUBLIC_SITE_URL
  if (!raw) return {}
  try {
    return { "X-RadiQL-Origin-Host": new URL(raw).hostname }
  } catch {
    return {}
  }
}

async function postJson(endpoint, body) {
  if (!_fetch) {
    throw new Error(
      "wpgraphql-client/client: no fetch implementation available"
    )
  }
  const res = await _fetch(endpoint, {
    method: "POST",
    // See the note in getJson: the framework's fetch cache must not sit
    // between this client and the GraphQL endpoint.
    cache: "no-store",
    headers: {
      "Content-Type": "application/json",
      Accept: "application/json",
      ...originHostHeaders(),
    },
    body: JSON.stringify(body),
  })
  return readJson(res)
}

async function getJson(url) {
  if (!_fetch) {
    throw new Error(
      "wpgraphql-client/client: no fetch implementation available"
    )
  }
  const res = await _fetch(url, {
    method: "GET",
    headers: { Accept: "application/json", ...originHostHeaders() },
    // Never let the framework cache this response.
    //
    // `_fetch` is whatever `globalThis.fetch` was at module load, which in a
    // Next server runtime is Next's patched fetch, not the platform one. Left
    // to its own devices it can store the response in the Data Cache, which
    // outlives the request, survives deployments, and is invisible to every
    // purge in the system: RadiQL invalidates its entry, ISR regenerates the
    // page, and the render still gets the stale body from a cache two layers
    // above the one that was purged.
    //
    // Caching is already handled deliberately elsewhere: RadiQL caches by
    // tag and is purged by Smart Cache, and ISR caches the rendered page.
    // This layer should always go to the network.
    cache: "no-store",
  })
  return readJson(res)
}

/**
 * @param {object} args
 * @param {string|object} args.query
 * @param {Record<string, unknown>} [args.variables]
 * @param {string} [args.operationName]
 * @param {string} [args.endpoint]
 */
export async function request({
  query,
  variables = {},
  operationName,
  endpoint,
} = {}) {
  if (!query) throw new TypeError("request: query is required")

  const document = asDocument(query)
  const operation = getOperation(document)
  const printed = printQuery(document)
  const url = endpoint || getGraphqlEndpoint()

  if (operation === "mutation") {
    return postJson(url, { query: printed, variables, operationName })
  }

  const queryId = await sha256(printed)
  const getUrl = buildGetUrl(url, { queryId, variables, operationName })

  if (getUrl.length > URL_LENGTH_GUARD) {
    return postJson(url, { queryId, query: printed, variables, operationName })
  }

  const result = await getJson(getUrl)

  if (result && isPersistedQueryNotFound(result.errors)) {
    return postJson(url, { queryId, query: printed, variables, operationName })
  }

  return result
}
