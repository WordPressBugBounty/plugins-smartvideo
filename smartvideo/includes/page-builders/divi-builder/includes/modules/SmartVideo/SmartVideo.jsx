// External Dependencies
import React, { Component, Fragment } from 'react';

// Internal Dependencies
import './style.css';
import { youtubeEmbedUrl } from './youtube-parser';

class SmartVideoDivi extends Component {
	constructor() {
		super(...arguments);
		this.containerRef = React.createRef();
		this.container = null;
	}

	static slug = 'smartvideo_divi_module';
	static ASPECT_RATIO_PRESETS = {
		'16:9': ['640', '360'],
		'4:3': ['640', '480'],
		'21:9': ['640', '274'],
		'9:16': ['360', '640'],
		'1:1': ['640', '640'],
	};

	getSmartVideoElem(props) {
		const {
			video_src,
			media_library,
			youtube,
			vimeo,
			another_source,
			swarmify_url,
			aspect_ratio,
			video_width,
			video_height,
			poster_src,
			internal_poster,
			external_poster,
			autoplay,
			muted,
			loop,
			controls,
			playsinline,
			responsive,
		} = props;

		let videoUrl = null;
		if ('media_library' === video_src) {
			videoUrl = media_library;
		} else if ('youtube' === video_src) {
			videoUrl = youtube;
		} else if ('vimeo' === video_src) {
			videoUrl = vimeo;
		} else if ('swarmify_url' === video_src) {
			videoUrl = swarmify_url;
		} else if ('another_source' === video_src) {
			videoUrl = another_source;
		}

		if (
			'youtube' === video_src ||
			'vimeo' === video_src ||
			'another_source' === video_src
		) {
			videoUrl = videoUrl ? videoUrl.trim() : '';
			videoUrl = youtubeEmbedUrl(videoUrl) || videoUrl;
		}

		if (!videoUrl) {
			const placeholder = document.createElement('div');
			placeholder.style.cssText =
				"background:#2d2d2d;color:#a3a3a3;display:flex;align-items:center;justify-content:center;aspect-ratio:16/9;max-width:100%;border-radius:4px;font-size:14px;gap:8px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;";
			placeholder.innerHTML =
				'<svg width="40" height="40" viewBox="0 0 47 47" xmlns="http://www.w3.org/2000/svg"><path d="M23.04 0l21 11.52v23.04l-21 11.52-21-11.52V11.52L23.05 0z" fill="#ffde17"/><path d="M15.52 13.43c0-2.01 1.32-2.88 2.93-1.93l17.05 9.92c1.62.94 1.62 2.46 0 3.4l-17.05 9.93c-1.61.94-2.93.07-2.93-1.93v-19.4z" fill="#333"/></svg>';
			placeholder.append(
				document.createTextNode(
					window.wp.i18n.__('No video selected', 'swarmify')
				)
			);
			return placeholder;
		}

		const poster =
			'media_library' === poster_src ? internal_poster : external_poster;

		const autoplayVal = 'on' === autoplay ? 'autoplay' : '';
		const mutedVal = 'on' === muted ? 'muted' : '';
		const loopVal = 'on' === loop ? 'loop' : '';
		const controlsVal = 'on' === controls ? 'controls' : '';
		const playsinlineVal = 'on' === playsinline ? 'playsinline' : '';
		const aspectPreset = SmartVideoDivi.ASPECT_RATIO_PRESETS[aspect_ratio];
		const width = aspectPreset ? aspectPreset[0] : video_width || '1280';
		const height = aspectPreset ? aspectPreset[1] : video_height || '720';
		const responsiveClass = 'on' === responsive ? 'swarm-fluid' : '';
		const newSmartVideo = document.createElement('smartvideo');
		newSmartVideo.setAttribute('src', videoUrl);
		newSmartVideo.setAttribute('width', width);
		newSmartVideo.setAttribute('height', height);
		if ('none' !== poster_src && poster) {
			newSmartVideo.setAttribute('poster', poster);
		}
		newSmartVideo.setAttribute('class', responsiveClass);
		if (autoplayVal) {
			newSmartVideo.setAttribute('autoplay', autoplayVal);
		}
		if (loopVal) {
			newSmartVideo.setAttribute('loop', loopVal);
		}
		if (mutedVal) {
			newSmartVideo.setAttribute('muted', mutedVal);
		}
		if (controlsVal) {
			newSmartVideo.setAttribute('controls', controlsVal);
		}
		if (playsinlineVal) {
			newSmartVideo.setAttribute('playsinline', playsinlineVal);
		}
		return newSmartVideo;
	}

	componentDidUpdate(prevProps) {
		if (
			this.props.video_src !== prevProps.video_src ||
			this.props.media_library !== prevProps.media_library ||
			this.props.youtube !== prevProps.youtube ||
			this.props.vimeo !== prevProps.vimeo ||
			this.props.another_source !== prevProps.another_source ||
			this.props.swarmify_url !== prevProps.swarmify_url ||
			this.props.aspect_ratio !== prevProps.aspect_ratio ||
			this.props.video_width !== prevProps.video_width ||
			this.props.video_height !== prevProps.video_height ||
			this.props.poster_src !== prevProps.poster_src ||
			this.props.internal_poster !== prevProps.internal_poster ||
			this.props.external_poster !== prevProps.external_poster ||
			this.props.autoplay !== prevProps.autoplay ||
			this.props.muted !== prevProps.muted ||
			this.props.loop !== prevProps.loop ||
			this.props.controls !== prevProps.controls ||
			this.props.playsinline !== prevProps.playsinline ||
			this.props.responsive !== prevProps.responsive
		) {
			const containDiv = this.container;
			while (containDiv.firstChild) {
				containDiv.removeChild(containDiv.firstChild);
			}
			const newSmartVideo = this.getSmartVideoElem(this.props);
			containDiv.append(newSmartVideo);
		}
	}

	componentDidMount() {
		this.container = this.containerRef.current;
		const containDiv = this.container;
		while (containDiv.firstChild) {
			containDiv.removeChild(containDiv.firstChild);
		}
		const newSmartVideo = this.getSmartVideoElem(this.props);
		containDiv.append(newSmartVideo);
		// console.log('mounted', this.container);
	}

	render() {
		const isActive =
			window.smartvideoBlockData && window.smartvideoBlockData.isActive;
		const settingsUrl =
			window.smartvideoBlockData &&
			window.smartvideoBlockData.settingsUrl;
		/* translators: %s is the linked name of the SmartVideo settings page. */
		const [disabledNoticeBefore, disabledNoticeAfter] = window.wp.i18n
			.__(
				'SmartVideo is currently disabled. Enable it in %s for videos to play.',
				'swarmify'
			)
			.split('%s');
		return (
			<Fragment>
				{!isActive && (
					<div
						style={{
							background: '#fcf0c0',
							border: '1px solid #d4a72c',
							borderRadius: '4px',
							padding: '8px 12px',
							marginBottom: '10px',
							fontSize: '13px',
							color: '#6b5900',
						}}
					>
						{disabledNoticeBefore}
						<a
							href={settingsUrl}
							target="_blank"
							rel="noopener noreferrer"
						>
							{window.wp.i18n.__('Settings', 'swarmify')}
						</a>
						{disabledNoticeAfter}
					</div>
				)}
				<div ref={this.containerRef}></div>
			</Fragment>
		);
	}
}

export default SmartVideoDivi;
