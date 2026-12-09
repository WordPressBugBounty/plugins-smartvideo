// Visual Composer loads element chunks into its shared React and vc-cake runtime.
(self.vcvWebpackJsonp4x = self.vcvWebpackJsonp4x || []).push([
	['element'],
	{
		'./smartvideo/index.js'(module, exports, require) {
			const cake = require('./node_modules/vc-cake/index.js');
			const React = require('./node_modules/react/index.js');
			const { debounce } = require('./node_modules/lodash/lodash.js');
			const api = cake.getService('api');

			class SmartVideo extends api.elementComponent {
				constructor(props) {
					super(props);
					this.preview = React.createRef();
					this.updatePreview = debounce(() => {
						this.updateShortcodeToHtml(
							this.shortcode(),
							this.preview.current
						);
					}, 500);
				}

				shortcode() {
					const bytes = new TextEncoder().encode(
						JSON.stringify(this.props.atts)
					);
					const payload = window.btoa(
						Array.from(bytes, (byte) =>
							String.fromCharCode(byte)
						).join('')
					);
					return '[smartvideo_vcv payload="' + payload + '"]';
				}

				componentDidMount() {
					this.updateShortcodeToHtml(
						this.shortcode(),
						this.preview.current
					);
				}

				componentDidUpdate(previous) {
					if (
						JSON.stringify(previous.atts) !==
						JSON.stringify(this.props.atts)
					) {
						this.updatePreview();
					}
				}

				componentWillUnmount() {
					this.updatePreview.cancel();
				}

				render() {
					return React.createElement(
						'div',
						{ className: 'vce-smartvideo', ...this.props.editor },
						React.createElement('div', {
							className: 'vcvhelper',
							ref: this.preview,
							'data-vcvs-html': this.shortcode(),
						})
					);
				}
			}

			cake.getService('cook').add(
				window.smartvideoVisualComposer,
				function (component) {
					component.add(SmartVideo);
				},
				{ css: '', editorCss: '', mixins: {} },
				''
			);
		},
	},
	[['./smartvideo/index.js']],
]);
