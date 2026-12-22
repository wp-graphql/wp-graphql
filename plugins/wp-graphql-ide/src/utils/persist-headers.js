/**
 * Whether request headers may be written to browser storage. Mirrors the
 * `wpgraphql_ide_persist_headers` user meta, which PHP hands over in
 * `WPGRAPHQL_IDE_DATA.persistHeaders`. Read on every call so toggling the
 * preference mid-session takes effect without a reload.
 *
 * @return {boolean} True when headers may be persisted.
 */
export function shouldPersistHeaders() {
	return (
		typeof window !== 'undefined' &&
		!!window.WPGRAPHQL_IDE_DATA?.persistHeaders
	);
}
