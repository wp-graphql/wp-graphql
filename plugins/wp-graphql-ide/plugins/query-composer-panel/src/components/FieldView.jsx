import React from 'react';
import { __, sprintf } from '@wordpress/i18n';
import { defaultArgs, uniqueFragmentName, unwrapOutputType } from '../utils';
import {
	getNamedType,
	isCompositeType,
	isInterfaceType,
	isObjectType,
	isUnionType,
} from 'graphql';
import Checkbox from './Checkbox';
import ArgView from './ArgView';
import FragmentView from './FragmentView';
import AbstractView from './AbstractView';
import ArgHoverTooltip from './ArgHoverTooltip';

class FieldView extends React.PureComponent {
	_rowRef = React.createRef();
	_previousSelection;
	_addAllFieldsToSelections = (rawSubfields) => {
		const subFields = !!rawSubfields
			? Object.keys(rawSubfields).map((fieldName) => {
					return {
						kind: 'Field',
						name: { kind: 'Name', value: fieldName },
						arguments: [],
					};
				})
			: [];

		const subSelectionSet = {
			kind: 'SelectionSet',
			selections: subFields,
		};

		const nextSelections = [
			...this.props.selections.filter((selection) => {
				if (selection.kind === 'InlineFragment') {
					return true;
				}
				return selection.name.value !== this.props.field.name;
			}),
			{
				kind: 'Field',
				name: { kind: 'Name', value: this.props.field.name },
				arguments: defaultArgs(
					this.props.getDefaultScalarArgValue,
					this.props.makeDefaultArg,
					this.props.field
				),
				selectionSet: subSelectionSet,
			},
		];

		this.props.modifySelections(nextSelections);
	};

	_addFieldToSelections = () => {
		const nextSelections = [
			...this.props.selections,
			this._previousSelection || {
				kind: 'Field',
				name: { kind: 'Name', value: this.props.field.name },
				arguments: defaultArgs(
					this.props.getDefaultScalarArgValue,
					this.props.makeDefaultArg,
					this.props.field
				),
			},
		];

		this.props.modifySelections(nextSelections);
	};

	_handleUpdateSelections = (event) => {
		const selection = this._getSelection();
		if (selection && !event.altKey) {
			this._removeFieldFromSelections();
		} else {
			const fieldType = getNamedType(this.props.field.type);
			const rawSubfields =
				isObjectType(fieldType) && fieldType.getFields();

			const shouldSelectAllSubfields = !!rawSubfields && event.altKey;

			if (shouldSelectAllSubfields) {
				this._addAllFieldsToSelections(rawSubfields);
			} else {
				this._addFieldToSelections();
			}
		}
	};

	_removeFieldFromSelections = () => {
		const previousSelection = this._getSelection();
		this._previousSelection = previousSelection;
		this.props.modifySelections(
			this.props.selections.filter(
				(selection) => selection !== previousSelection
			)
		);
	};
	_getSelection = () => {
		const foundSelection = this.props.selections.find(
			(selection) =>
				selection.kind === 'Field' &&
				this.props.field.name === selection.name.value
		);
		if (!foundSelection) {
			return null;
		}
		if (foundSelection.kind === 'Field') {
			return foundSelection;
		}
		return null;
	};

	_setArguments = (argumentNodes, options) => {
		const selection = this._getSelection();
		if (!selection) {
			// eslint-disable-next-line no-console
			console.error(
				'Missing selection when setting arguments',
				argumentNodes
			);
			return;
		}
		return this.props.modifySelections(
			this.props.selections.map((s) =>
				s === selection
					? {
							alias: selection.alias,
							arguments: argumentNodes,
							directives: selection.directives,
							kind: 'Field',
							name: selection.name,
							selectionSet: selection.selectionSet,
						}
					: s
			),
			options
		);
	};

	_modifyChildSelections = (selections, options) => {
		return this.props.modifySelections(
			this.props.selections.map((selection) => {
				if (
					selection.kind === 'Field' &&
					this.props.field.name === selection.name.value
				) {
					if (selection.kind !== 'Field') {
						throw new Error('invalid selection');
					}
					return {
						alias: selection.alias,
						arguments: selection.arguments,
						directives: selection.directives,
						kind: 'Field',
						name: selection.name,
						selectionSet: {
							kind: 'SelectionSet',
							selections,
						},
					};
				}
				return selection;
			}),
			options
		);
	};

	// Move this field's selection into a new fragment and spread it in place.
	// Both changes go into one commit, so the document is never left with a
	// spread that has no definition, and one undo reverts them.
	_extractFragment = () => {
		const selection = this._getSelection();
		const typeName = unwrapOutputType(this.props.field.type).name;

		const typeNameNode = { kind: 'Name', value: typeName };

		// Unmodified: only read, to find a name that isn't used yet.
		const currentDocument = this.props.modifySelections(
			this.props.selections,
			{ commit: false }
		);
		const fragmentNameNode = {
			kind: 'Name',
			value: uniqueFragmentName(`${typeName}Fields`, currentDocument),
		};

		const nextDocument = this.props.modifySelections(
			this.props.selections.map((s) =>
				s === selection
					? {
							...s,
							selectionSet: {
								kind: 'SelectionSet',
								selections: [
									{
										kind: 'FragmentSpread',
										name: fragmentNameNode,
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
		this._rowRef.current?.focus();

		this.props.onCommit({
			...nextDocument,
			definitions: [
				...nextDocument.definitions,
				{
					kind: 'FragmentDefinition',
					name: fragmentNameNode,
					typeCondition: { kind: 'NamedType', name: typeNameNode },
					directives: [],
					selectionSet: selection.selectionSet,
				},
			],
		});
	};

	render() {
		const { field, schema, getDefaultFieldNames } = this.props;
		const selection = this._getSelection();
		const type = unwrapOutputType(field.type);
		const args = field.args.sort((a, b) => a.name.localeCompare(b.name));
		let className = `graphiql-explorer-node graphiql-explorer-${field.name}`;

		if (field.isDeprecated) {
			className += ' graphiql-explorer-deprecated';
		}

		// Path used to match against the editor cursor's AST position. The
		// pipe delimiter is safe because it's not valid in GraphQL identifiers.
		const pathSegments = this.props.pathSegments || [];
		const myPath = [...pathSegments, field.name];
		const dataFieldPath = this.props.opKey
			? `${this.props.opKey}|${myPath.join('|')}`
			: null;

		const applicableFragments =
			isObjectType(type) || isInterfaceType(type) || isUnionType(type)
				? this.props.availableFragments &&
					this.props.availableFragments[type.name]
				: null;

		// There is nothing to extract once the selection is only fragments.
		const canExtractFragment =
			isCompositeType(type) &&
			!!selection?.selectionSet?.selections.some(
				(subSelection) => subSelection.kind !== 'FragmentSpread'
			);

		const node = (
			<div className={className}>
				<ArgHoverTooltip
					argName={field.name}
					argType={field.type.toString()}
					parentName={this.props.parentTypeName}
					description={field.description}
				>
					<span
						ref={this._rowRef}
						role="button"
						tabIndex="0"
						className="graphiql-explorer-row"
						data-field-name={field.name}
						data-field-type={type.name}
						data-field-path={dataFieldPath}
						onClick={this._handleUpdateSelections}
						onKeyDown={(e) => {
							if (e.key === 'Enter' || e.key === ' ') {
								e.preventDefault();
								this._handleUpdateSelections();
							}
						}}
					>
						{isObjectType(type) ? (
							<span>
								{!!selection
									? this.props.styleConfig.arrowOpen
									: this.props.styleConfig.arrowClosed}
							</span>
						) : null}
						{isObjectType(type) ? null : (
							<Checkbox
								checked={!!selection}
								styleConfig={this.props.styleConfig}
							/>
						)}
						<span className="graphiql-explorer-field-view">
							{field.name}
						</span>
					</span>
				</ArgHoverTooltip>
				{canExtractFragment ? (
					<button
						type="button"
						className="graphiql-explorer-extract"
						title={__(
							'Move the fields selected here into a new fragment, and use that fragment in their place',
							'wpgraphql-ide'
						)}
						aria-label={sprintf(
							/* translators: %s: name of the field whose selected fields are moved into a fragment. */
							__('Extract to fragment: %s', 'wpgraphql-ide'),
							field.name
						)}
						onClick={this._extractFragment}
					>
						{__('Extract to fragment', 'wpgraphql-ide')}
					</button>
				) : null}
				{selection && args.length ? (
					<div
						style={{ marginLeft: 16 }}
						className="graphiql-explorer-graphql-arguments"
					>
						{args.map((arg) => (
							<ArgView
								key={arg.name}
								parentField={field}
								arg={arg}
								selection={selection}
								modifyArguments={this._setArguments}
								getDefaultScalarArgValue={
									this.props.getDefaultScalarArgValue
								}
								makeDefaultArg={this.props.makeDefaultArg}
								onRunOperation={this.props.onRunOperation}
								styleConfig={this.props.styleConfig}
								onCommit={this.props.onCommit}
								definition={this.props.definition}
							/>
						))}
					</div>
				) : null}
			</div>
		);

		if (
			selection &&
			(isObjectType(type) || isInterfaceType(type) || isUnionType(type))
		) {
			const fields = isUnionType(type) ? {} : type.getFields();
			let childSelections = [];
			if (selection && selection.selectionSet) {
				childSelections = selection.selectionSet.selections;
			}
			return (
				<div className={`graphiql-explorer-${field.name}`}>
					{node}
					<div style={{ marginLeft: 16 }}>
						{!!applicableFragments
							? applicableFragments.map((fragment) => {
									const fragmentType = schema.getType(
										fragment.typeCondition.name.value
									);
									const fragmentName = fragment.name.value;
									return !fragmentType ? null : (
										<FragmentView
											key={fragmentName}
											fragment={fragment}
											selections={childSelections}
											modifySelections={
												this._modifyChildSelections
											}
											schema={schema}
											styleConfig={this.props.styleConfig}
											onCommit={this.props.onCommit}
										/>
									);
								})
							: null}
						{Object.keys(fields)
							.sort()
							.map((fieldName) => (
								<FieldView
									key={fieldName}
									field={fields[fieldName]}
									// Children of this field's return type
									// belong to *that* type — surface its
									// name in the hover signature instead of
									// inheriting our own parent's name.
									parentTypeName={type.name}
									selections={childSelections}
									modifySelections={
										this._modifyChildSelections
									}
									schema={schema}
									getDefaultFieldNames={getDefaultFieldNames}
									getDefaultScalarArgValue={
										this.props.getDefaultScalarArgValue
									}
									makeDefaultArg={this.props.makeDefaultArg}
									onRunOperation={this.props.onRunOperation}
									styleConfig={this.props.styleConfig}
									onCommit={this.props.onCommit}
									definition={this.props.definition}
									availableFragments={
										this.props.availableFragments
									}
									opKey={this.props.opKey}
									pathSegments={myPath}
								/>
							))}
						{isInterfaceType(type) || isUnionType(type)
							? schema
									.getPossibleTypes(type)
									.map((possibleType) => (
										<AbstractView
											key={possibleType.name}
											implementingType={possibleType}
											selections={childSelections}
											modifySelections={
												this._modifyChildSelections
											}
											schema={schema}
											getDefaultFieldNames={
												getDefaultFieldNames
											}
											getDefaultScalarArgValue={
												this.props
													.getDefaultScalarArgValue
											}
											makeDefaultArg={
												this.props.makeDefaultArg
											}
											onRunOperation={
												this.props.onRunOperation
											}
											styleConfig={this.props.styleConfig}
											onCommit={this.props.onCommit}
											definition={this.props.definition}
											availableFragments={
												this.props.availableFragments
											}
										/>
									))
							: null}
					</div>
				</div>
			);
		}
		return node;
	}
}

export default FieldView;
