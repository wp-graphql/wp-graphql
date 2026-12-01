/**
 * A stand-in for WordPress's `react-jsx-runtime` script, for WordPress
 * versions before 6.6 that don't register it.
 *
 * Our scripts are built with the automatic JSX runtime, so they call
 * `window.ReactJSXRuntime.jsx()` / `.jsxs()` instead of `React.createElement()`.
 * WordPress 6.6+ provides that global. On older versions,
 * `WPGraphQL\Admin\ReactJsxRuntime` registers this file under the same handle,
 * and it maps the runtime's functions onto the `React` that WordPress loads.
 *
 * The runtime passes children inside `props` and the key as a separate
 * argument; `createElement()` reads both from its config object, so passing
 * the key back in is all that's needed.
 */
import { createElement, Fragment } from 'react';

/**
 * Creates an element the way `react/jsx-runtime`'s `jsx()` does.
 *
 * @param {import('react').ElementType} type  The element type.
 * @param {Object}                      props The element's props, including `children`.
 * @param {import('react').Key}         [key] The element's key, if it has one.
 * @return {import('react').ReactElement} The React element.
 */
function jsx(type, props, key) {
	if (key === undefined) {
		return createElement(type, props);
	}

	return createElement(type, { ...props, key });
}

/**
 * Creates an element with static children, the way `jsxs()` does.
 *
 * The compiler uses this for children written out in the source, which can't
 * be reordered, so React's development build shouldn't ask them for keys.
 * The real runtime marks each one as validated; this does the same, since
 * `createElement()` only does that for children passed as separate arguments.
 *
 * @param {import('react').ElementType} type  The element type.
 * @param {Object}                      props The element's props, including `children`.
 * @param {import('react').Key}         [key] The element's key, if it has one.
 * @return {import('react').ReactElement} The React element.
 */
function jsxs(type, props, key) {
	if (Array.isArray(props.children)) {
		props.children.forEach((child) => {
			// Only development builds of React give elements a _store.
			if (child && child._store) {
				child._store.validated = true;
			}
		});
	}

	return jsx(type, props, key);
}

/**
 * Creates an element in development builds, which call `jsxDEV()` with
 * debugging arguments after the key. Those aren't needed here.
 *
 * @param {import('react').ElementType} type             The element type.
 * @param {Object}                      props            The element's props, including `children`.
 * @param {import('react').Key}         [key]            The element's key, if it has one.
 * @param {boolean}                     isStaticChildren Whether the children are static.
 * @return {import('react').ReactElement} The React element.
 */
function jsxDEV(type, props, key, isStaticChildren) {
	return isStaticChildren ? jsxs(type, props, key) : jsx(type, props, key);
}

if (!window.ReactJSXRuntime) {
	window.ReactJSXRuntime = { Fragment, jsx, jsxs, jsxDEV };
}
