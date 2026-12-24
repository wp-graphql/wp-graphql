import { __ } from '@wordpress/i18n';
import { dispatch } from '@wordpress/data';
import { PRETTIFY_LABEL } from '../../utils/shortcut-labels';

export const prettifyButton = () => {
	return {
		label: __('Prettify query', 'wpgraphql-ide'),
		children: __('Prettify', 'wpgraphql-ide'),
		shortcut: PRETTIFY_LABEL,
		mutates: true,
		onClick: () => {
			dispatch('wpgraphql-ide/app').prettifyDocument();
		},
	};
};
