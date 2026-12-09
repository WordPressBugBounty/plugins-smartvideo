import React, { Fragment, ReactElement } from 'react';

import { ModuleScriptDataProps } from '@divi/module';
import { SmartVideoAttrs } from './types';

export const ModuleScriptData = ({
	elements,
}: ModuleScriptDataProps<SmartVideoAttrs>): ReactElement => (
	<Fragment>
		{elements.scriptData({
			attrName: 'module',
		})}
	</Fragment>
);
