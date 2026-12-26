import React from 'react';
import ErrorBoundary from './ErrorBoundary';
import ExplorerView from './ExplorerView';
import { IsQueryCurrentContext } from './ExtractFragmentButton';
import { isParsedQueryCurrent } from '../utils';

class ExplorerWrapper extends React.PureComponent {
	render() {
		return (
			<div className="docExplorerWrap" aria-label="Query Composer">
				<div className="doc-explorer-contents">
					<ErrorBoundary>
						<IsQueryCurrentContext.Provider
							value={isParsedQueryCurrent(this.props.query)}
						>
							<ExplorerView {...this.props} />
						</IsQueryCurrentContext.Provider>
					</ErrorBoundary>
				</div>
			</div>
		);
	}
}

export default ExplorerWrapper;
