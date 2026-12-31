import React from 'react';
import Checkbox from './Checkbox';
import FieldView from './FieldView';
import FragmentView from './FragmentView';
import ExtractFragmentButton from './ExtractFragmentButton';

class AbstractView extends React.PureComponent {
	_rowRef = React.createRef();
	_previousSelection;
	_addFragment = () => {
		this.props.modifySelections([
			...this.props.selections,
			this._previousSelection || {
				kind: 'InlineFragment',
				typeCondition: {
					kind: 'NamedType',
					name: {
						kind: 'Name',
						value: this.props.implementingType.name,
					},
				},
				selectionSet: {
					kind: 'SelectionSet',
					selections: this.props
						.getDefaultFieldNames(this.props.implementingType)
						.map((fieldName) => ({
							kind: 'Field',
							name: { kind: 'Name', value: fieldName },
						})),
				},
			},
		]);
	};
	_removeFragment = () => {
		const thisSelection = this._getSelection();
		this._previousSelection = thisSelection;
		this.props.modifySelections(
			this.props.selections.filter((s) => s !== thisSelection)
		);
	};
	_getSelection = () => {
		const foundSelection = this.props.selections.find(
			(selection) =>
				selection.kind === 'InlineFragment' &&
				selection.typeCondition &&
				this.props.implementingType.name ===
					selection.typeCondition.name.value
		);
		if (!foundSelection) {
			return null;
		}
		if (foundSelection.kind === 'InlineFragment') {
			return foundSelection;
		}
		return null;
	};

	_modifyChildSelections = (selections, options) => {
		const thisSelection = this._getSelection();
		return this.props.modifySelections(
			this.props.selections.map((selection) => {
				if (selection === thisSelection) {
					return {
						directives: selection.directives,
						kind: 'InlineFragment',
						typeCondition: {
							kind: 'NamedType',
							name: {
								kind: 'Name',
								value: this.props.implementingType.name,
							},
						},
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

	render() {
		const { implementingType, schema, getDefaultFieldNames, styleConfig } =
			this.props;
		const selection = this._getSelection();
		const fields = implementingType.getFields();
		let childSelections = [];
		if (selection && selection.selectionSet) {
			childSelections = selection.selectionSet.selections;
		}
		const applicableFragments =
			this.props.availableFragments?.[implementingType.name] || [];

		return (
			<div className={`graphiql-explorer-${implementingType.name}`}>
				<span
					ref={this._rowRef}
					role="button"
					tabIndex="0"
					style={{ cursor: 'pointer' }}
					onClick={
						selection ? this._removeFragment : this._addFragment
					}
					onKeyDown={(e) => {
						if (e.key === 'Enter' || e.key === ' ') {
							e.preventDefault();
							// A key held down on the extract button repeats
							// here once the button hands over its focus.
							if (e.repeat) {
								return;
							}
							if (selection) {
								this._removeFragment();
							} else {
								this._addFragment();
							}
						}
					}}
				>
					<Checkbox
						checked={!!selection}
						styleConfig={this.props.styleConfig}
					/>
					<span style={{ color: styleConfig.colors.atom }}>
						{this.props.implementingType.name}
					</span>
				</span>
				<ExtractFragmentButton
					label={implementingType.name}
					typeName={implementingType.name}
					selection={selection}
					selections={this.props.selections}
					modifySelections={this.props.modifySelections}
					onCommit={this.props.onCommit}
					rowRef={this._rowRef}
				/>
				{selection ? (
					<div style={{ marginLeft: 16 }}>
						{applicableFragments.map((fragment) => (
							<FragmentView
								key={fragment.name.value}
								fragment={fragment}
								selections={childSelections}
								modifySelections={this._modifyChildSelections}
								schema={schema}
								styleConfig={this.props.styleConfig}
								onCommit={this.props.onCommit}
							/>
						))}
						{Object.keys(fields)
							.sort()
							.map((fieldName) => (
								<FieldView
									key={fieldName}
									field={fields[fieldName]}
									parentTypeName={implementingType.name}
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
									onCommit={this.props.onCommit}
									styleConfig={this.props.styleConfig}
									definition={this.props.definition}
									availableFragments={
										this.props.availableFragments
									}
								/>
							))}
					</div>
				) : null}
			</div>
		);
	}
}

export default AbstractView;
