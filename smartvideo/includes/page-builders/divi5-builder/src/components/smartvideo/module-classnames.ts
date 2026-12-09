import { ModuleClassnamesParams } from '@divi/module';
import { SmartVideoAttrs } from './types';

// Empty on purpose: SmartVideo adds no classnames, and Divi types this hook optional but slates it to become mandatory.
export const moduleClassnames = (
	_params: ModuleClassnamesParams<SmartVideoAttrs>
): void => {};
