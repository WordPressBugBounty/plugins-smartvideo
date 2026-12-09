/* global tb_app, smartvideoThemify */

((api) => {
	api.ModuleSmartvideo = class extends api.Module {
		static getOptions() {
			return smartvideoThemify.options.map((option) => ({ ...option }));
		}

		static default() {
			return { ...smartvideoThemify.defaults };
		}
	};
})(tb_app);
