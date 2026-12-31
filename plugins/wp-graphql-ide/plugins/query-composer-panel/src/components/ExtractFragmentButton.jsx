import React, { useContext } from 'react';
import { __, sprintf } from '@wordpress/i18n';
import { uniqueFragmentName } from '../utils';

/**
 * Whether the composer shows what is in the editor. While the editor's text
 * doesn't parse, the composer keeps showing the last text that did, and
 * extracting from that would overwrite what has been typed since.
 *
 * @since x-release-please-version
 */
export const IsQueryCurrentContext = React.createContext(true);

/**
 * Button that moves the fields selected on a composer row into a new
 * `fragment XFields on X`, and spreads that fragment in their place. Renders
 * nothing when the row has nothing to extract, which includes a selection
 * that is only fragments. Disabled while the editor's text doesn't parse.
 *
 * Render it next to the row, not inside it: the row handles Enter and Space
 * itself, so a button inside it would trigger the row too.
 *
 * @since x-release-please-version
 *
 * @param {Object}      props
 * @param {string}      props.label            - Name the row shows, for the accessible name.
 * @param {string}      props.typeName         - Type the selected fields belong to.
 * @param {Object|null} props.selection        - AST node of the row's field or inline fragment.
 * @param {Object[]}    props.selections       - The selections `selection` is one of.
 * @param {Function}    props.modifySelections - Replaces `selections` and returns the document.
 * @param {Function}    props.onCommit         - Writes a document to the editor.
 * @param {Object}      props.rowRef           - Ref of the row, which gets focus afterwards.
 * @return {JSX.Element|null} The button.
 */
export default function ExtractFragmentButton({
	label,
	typeName,
	selection,
	selections,
	modifySelections,
	onCommit,
	rowRef,
}) {
	const isQueryCurrent = useContext(IsQueryCurrentContext);
	const hasFieldsToExtract = selection?.selectionSet?.selections.some(
		(subSelection) => subSelection.kind !== 'FragmentSpread'
	);
	if (!hasFieldsToExtract) {
		return null;
	}

	const extract = () => {
		// Unmodified: only read, to find a name that isn't used yet.
		const currentDocument = modifySelections(selections, { commit: false });
		const nameNode = {
			kind: 'Name',
			value: uniqueFragmentName(`${typeName}Fields`, currentDocument),
		};

		const nextDocument = modifySelections(
			selections.map((s) =>
				s === selection
					? {
							...s,
							selectionSet: {
								kind: 'SelectionSet',
								selections: [
									{
										kind: 'FragmentSpread',
										name: nameNode,
										directives: [],
									},
								],
							},
						}
					: s
			),
			{ commit: false }
		);

		// The button goes away once its selection is extracted, so hand focus
		// to the row rather than letting it fall back to the page.
		rowRef.current?.focus();

		// One commit, so the document is never left with a spread that has no
		// definition.
		onCommit(
			{
				...nextDocument,
				definitions: [
					...nextDocument.definitions,
					{
						kind: 'FragmentDefinition',
						name: nameNode,
						typeCondition: {
							kind: 'NamedType',
							name: { kind: 'Name', value: typeName },
						},
						directives: [],
						selectionSet: selection.selectionSet,
					},
				],
			},
			{ keepExpanded: true }
		);
	};

	return (
		<button
			type="button"
			className="graphiql-explorer-extract"
			title={__(
				'Move the fields selected here into a new fragment, and use that fragment in their place',
				'wpgraphql-ide'
			)}
			aria-label={sprintf(
				/* translators: %s: name of the field or type whose selected fields are moved into a fragment. */
				__('Extract to fragment: %s', 'wpgraphql-ide'),
				label
			)}
			disabled={!isQueryCurrent}
			onClick={extract}
		>
			{__('Extract to fragment', 'wpgraphql-ide')}
		</button>
	);
}
