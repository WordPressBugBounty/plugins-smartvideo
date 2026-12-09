// External dependencies.
import React, { ReactElement } from 'react';

// Divi dependencies.
import { StyleContainer, StylesProps } from '@divi/module';

// Local dependencies.
import { SmartVideoAttrs } from './types';

// Only the module wrapper is styled: all rendering happens inside the
// <smartvideo> custom element, which has no styled sub-elements to walk.
const ModuleStyles = ({
	settings,
	mode,
	state,
	noStyleTag,
	elements,
}: StylesProps<SmartVideoAttrs>): ReactElement => {
	return (
		<StyleContainer mode={mode} state={state} noStyleTag={noStyleTag}>
			{elements.style({
				attrName: 'module',
				styleProps: {
					disabledOn: {
						disabledModuleVisibility:
							settings?.disabledModuleVisibility,
					},
				},
			})}
		</StyleContainer>
	);
};

export { ModuleStyles };
