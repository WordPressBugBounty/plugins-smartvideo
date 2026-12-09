// External Dependencies.
import React, { ReactElement, useEffect, useRef, useState } from 'react';
import { __ } from '@wordpress/i18n';

// Divi Dependencies.
import { ModuleContainer } from '@divi/module';
import { useSelect } from '@divi/data';
import { useDynamicData } from '@divi/dynamic-data';

// Local Dependencies.
import { SmartVideoEditProps } from './types';
import { ModuleStyles } from './styles';
import { moduleClassnames } from './module-classnames';
import { ModuleScriptData } from './module-script-data';
import { youtubeEmbedUrl } from '../../../../../../src/gutenberg-block/youtube-parser';

/**
 * Helper to get innerContent value from attrs (desktop breakpoint).
 * @param attr
 * @param fallback
 */
const getVal = (attr: any, fallback: string = ''): string => {
	return attr?.innerContent?.desktop?.value ?? fallback;
};

declare global {
	interface Window {
		smartvideoBlockData?: {
			disabledNoticeHtml?: string;
			ctaGate?: { disabled: boolean };
			ctaGateHtml?: string;
		};
	}
}

// The settings panel renders in the top window; the canvas is an iframe in it.
const topDocument = (): Document => {
	try {
		return window.top?.document ?? document;
	} catch {
		return document;
	}
};

// Divi names a field wrapper after its attribute, kebab-cased.
const CTA_FIELD_SLUGS = [
	'overlay-enabled',
	'overlay-text',
	'overlay-url',
	'overlay-color',
	'overlay-align',
	'overlay-start',
	'overlay-end',
	'overlay-bg',
	'overlay-bg-color',
	'overlay-bg-opacity',
];

const CTA_GATE_ID = 'sv-cta-gate';
const CTA_GATE_STYLE_ID = 'smartvideo-cta-gate';

const CTA_GATE_STYLES = `
#${CTA_GATE_ID} {
	margin: 0 -16px;
	padding: 12px 16px;
	background: #f8fafc;
	border-bottom: 1px solid #e2e8f0;
	color: #334155;
	font-size: 12px;
	line-height: 1.55;
	text-transform: none;
}

#${CTA_GATE_ID} a {
	color: #8a6d00;
	text-decoration: underline;
}

#${CTA_GATE_ID} a:hover,
#${CTA_GATE_ID} a:active {
	color: #6b5500;
}

#${CTA_GATE_ID} a:focus-visible {
	outline: 2px solid #6b5500;
	outline-offset: 2px;
	border-radius: 4px;
}

.sv-cta-gated {
	opacity: 0.55;
}
`;

const applyCtaGate = (doc: Document, html: string): void => {
	const fields = CTA_FIELD_SLUGS.map((slug) =>
		doc.querySelector(`.et-vb-field-${slug}-inner-content`)
	).filter((field): field is Element => null !== field);

	if (0 === fields.length) {
		return;
	}

	if (!doc.getElementById(CTA_GATE_ID)) {
		const band = doc.createElement('p');
		band.id = CTA_GATE_ID;
		// Escaped by CtaGate::html() in PHP.
		band.innerHTML = html;
		fields[0].parentElement?.insertBefore(band, fields[0]);
	}

	fields.forEach((field) => {
		field.classList.add('sv-cta-gated');
		field.setAttribute('inert', '');
		field
			.querySelectorAll('input, select, textarea, button')
			.forEach((control) => control.setAttribute('disabled', ''));
	});
};

let gateInstances = 0;
let gateObserver: MutationObserver | null = null;

const startCtaGate = (html: string): void => {
	gateInstances += 1;
	if (gateObserver) {
		return;
	}

	const doc = topDocument();
	const view = doc.defaultView ?? window;

	if (!doc.getElementById(CTA_GATE_STYLE_ID)) {
		const styleEl = doc.createElement('style');
		styleEl.id = CTA_GATE_STYLE_ID;
		styleEl.textContent = CTA_GATE_STYLES;
		doc.head.appendChild(styleEl);
	}

	// The panel mounts and remounts the group as the user opens it.
	let queued = false;
	gateObserver = new view.MutationObserver(() => {
		if (queued) {
			return;
		}
		queued = true;
		view.requestAnimationFrame(() => {
			queued = false;
			applyCtaGate(doc, html);
		});
	});
	gateObserver.observe(doc.body, { childList: true, subtree: true });
	applyCtaGate(doc, html);
};

const stopCtaGate = (): void => {
	gateInstances -= 1;
	if (0 === gateInstances) {
		gateObserver?.disconnect();
		gateObserver = null;
	}
};

/**
 * SmartVideo edit component for the Divi 5 Visual Builder.
 *
 * Renders a <smartvideo> custom element inside a ModuleContainer,
 * matching the D4 module's visual behavior.
 * @param props
 */
const SmartVideoEdit = (props: SmartVideoEditProps): ReactElement => {
	const { attrs, id, name, elements } = props;

	const containerRef = useRef<HTMLDivElement>(null);

	// Aspect ratio presets (must match PHP AspectRatio::PRESETS).
	const ASPECT_RATIO_PRESETS: Record<string, [string, string]> = {
		'16:9': ['640', '360'],
		'4:3': ['640', '480'],
		'21:9': ['640', '274'],
		'9:16': ['360', '640'],
		'1:1': ['640', '640'],
	};

	// Read attribute values.
	const videoUrlAttr = getVal(attrs?.videoUrl);
	const videoUrlValue = useDynamicData(videoUrlAttr).resolvedValue ?? '';
	const mediaLibrary =
		useDynamicData(getVal(attrs?.mediaLibrary)).resolvedValue ?? '';
	// Old attributes for backward compat.
	const videoSource = getVal(attrs?.videoSource, 'media_library');
	const youtubeUrl = getVal(attrs?.youtubeUrl);
	const vimeoUrl = getVal(attrs?.vimeoUrl);
	const anotherSource = getVal(attrs?.anotherSource);
	const swarmifyUrlVal = getVal(attrs?.swarmifyUrl);
	const posterSource = getVal(attrs?.posterSource, 'none');
	const posterImage =
		useDynamicData(getVal(attrs?.posterImage)).resolvedValue ?? '';
	const posterUrl =
		useDynamicData(getVal(attrs?.posterUrl)).resolvedValue ?? '';
	const aspectRatio = getVal(attrs?.aspectRatio, '');
	const videoWidth = getVal(attrs?.videoWidth, '1280');
	const videoHeight = getVal(attrs?.videoHeight, '720');
	const autoplay = getVal(attrs?.autoplay, 'off');
	const muted = getVal(attrs?.muted, 'off');
	const loop = getVal(attrs?.loop, 'off');
	const controls = getVal(attrs?.controls, 'on');
	const playsinline = getVal(attrs?.playsinline, 'off');
	const responsive = getVal(attrs?.responsive, 'on');
	const overlayEnabled = getVal(attrs?.overlayEnabled, 'off');
	const overlayBg = getVal(attrs?.overlayBg, 'on');

	// Resolve video URL: new videoUrl field first, then media library, then old fields.
	let videoUrl = '';
	const trimmedVideoUrl = videoUrlValue.trim();
	if (trimmedVideoUrl) {
		videoUrl = youtubeEmbedUrl(trimmedVideoUrl) || trimmedVideoUrl;
	} else if (mediaLibrary) {
		videoUrl = mediaLibrary;
	} else {
		// Backward compat: resolve from old source-type attributes.
		switch (videoSource) {
			case 'media_library':
				videoUrl = mediaLibrary;
				break;
			case 'youtube': {
				const trimmedYoutubeUrl = youtubeUrl.trim();
				videoUrl = youtubeEmbedUrl(trimmedYoutubeUrl) || trimmedYoutubeUrl;
				break;
			}
			case 'vimeo':
				videoUrl = vimeoUrl;
				break;
			case 'swarmify_url':
				videoUrl = swarmifyUrlVal;
				break;
			case 'another_source':
				videoUrl = anotherSource;
				break;
		}
	}
	if (videoUrl.includes('$variable(')) {
		videoUrl = '';
	}

	// Resolve poster.
	const posterValue =
		posterSource === 'media_library'
			? posterImage
			: posterSource === 'another_source'
				? posterUrl
				: '';
	const poster = posterValue.includes('$variable(') ? '' : posterValue;

	// Check activation status.
	const blockData = window.smartvideoBlockData;
	const disabledNoticeHtml = blockData?.disabledNoticeHtml;
	const ctaGate = blockData?.ctaGate;
	const ctaGateHtml = blockData?.ctaGateHtml;

	// Probe direct video URLs for native dimensions (aspect ratio).
	// YouTube/Vimeo default to 16:9 since we can't probe cross-origin.
	const [detectedWidth, setDetectedWidth] = useState<number | null>(null);
	const [detectedHeight, setDetectedHeight] = useState<number | null>(null);

	const isYouTubeOrVimeo = videoUrl.includes('youtube.com/embed/') || videoUrl.includes('vimeo.com');

	useEffect(() => {
		if (isYouTubeOrVimeo || !videoUrl) {
			setDetectedWidth(null);
			setDetectedHeight(null);
			return;
		}

		const probe = document.createElement('video');
		probe.preload = 'metadata';
		probe.muted = true;
		probe.style.display = 'none';
		let cancelled = false;

		const cleanup = () => {
			cancelled = true;
			probe.removeEventListener('loadedmetadata', handleLoadedMetadata);
			probe.removeEventListener('error', handleError);
			probe.removeAttribute('src');
			probe.load();
			probe.remove();
		};

		const handleLoadedMetadata = () => {
			if (cancelled) {
				return;
			}
			if (probe.videoWidth && probe.videoHeight) {
				setDetectedWidth(probe.videoWidth);
				setDetectedHeight(probe.videoHeight);
			}
			cleanup();
		};

		const handleError = () => {
			if (cancelled) {
				return;
			}
			setDetectedWidth(null);
			setDetectedHeight(null);
			cleanup();
		};

		probe.addEventListener('loadedmetadata', handleLoadedMetadata);
		probe.addEventListener('error', handleError);
		probe.src = videoUrl;
		return cleanup;
	}, [videoUrl, isYouTubeOrVimeo]);

	// Resolve dimensions: preset > user-configured > auto-detected (backward compat only).
	const presetDims = ASPECT_RATIO_PRESETS[aspectRatio];
	let effectiveWidth: string, effectiveHeight: string;
	if (presetDims) {
		// Standard preset selected — use preset dimensions.
		effectiveWidth = presetDims[0];
		effectiveHeight = presetDims[1];
	} else if (aspectRatio === 'custom') {
		// Explicit custom — always honor user's values.
		effectiveWidth = videoWidth;
		effectiveHeight = videoHeight;
	} else {
		// No aspect ratio field (backward compat) — detected > user's values.
		effectiveWidth = detectedWidth ? String(detectedWidth) : videoWidth;
		effectiveHeight = detectedHeight ? String(detectedHeight) : videoHeight;
	}

	// Build <smartvideo> element via DOM manipulation.
	useEffect(() => {
		const container = containerRef.current;
		if (!container) {
			return;
		}

		// Clear previous content.
		while (container.firstChild) {
			container.removeChild(container.firstChild);
		}

		if (!videoUrl) {
			container.innerHTML =
				'<div style="background:#2d2d2d;color:#a3a3a3;display:flex;align-items:center;justify-content:center;aspect-ratio:16/9;max-width:100%;border-radius:4px;font-size:14px;gap:8px;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif">' +
				'<svg width="40" height="40" viewBox="0 0 47 47" xmlns="http://www.w3.org/2000/svg"><path d="M23.04 0l21 11.52v23.04l-21 11.52-21-11.52V11.52L23.05 0z" fill="#ffde17"/><path d="M15.52 13.43c0-2.01 1.32-2.88 2.93-1.93l17.05 9.92c1.62.94 1.62 2.46 0 3.4l-17.05 9.93c-1.61.94-2.93.07-2.93-1.93v-19.4z" fill="#333"/></svg>' +
				'</div>';
			container.firstElementChild?.append(
				document.createTextNode(__('No video selected', 'swarmify'))
			);
			return;
		}

		const el = document.createElement('smartvideo');
		el.setAttribute('src', videoUrl);
		el.setAttribute('width', effectiveWidth);
		el.setAttribute('height', effectiveHeight);

		if (poster && posterSource !== 'none') {
			el.setAttribute('poster', poster);
		}
		if (responsive === 'on') {
			el.setAttribute('class', 'swarm-fluid');
		}

		const toggles: Record<string, string> = {
			autoplay, muted, loop, controls, playsinline,
		};
		Object.keys(toggles).forEach((k) => {
			if (toggles[k] === 'on') el.setAttribute(k, k);
		});

		container.appendChild(el);
	}, [
		videoUrlAttr,
		mediaLibrary,
		videoSource,
		youtubeUrl,
		vimeoUrl,
		anotherSource,
		swarmifyUrlVal,
		posterSource,
		posterImage,
		posterUrl,
		effectiveWidth,
		effectiveHeight,
		autoplay,
		muted,
		loop,
		controls,
		playsinline,
		responsive,
		videoUrl,
		poster,
	]);

	// All instances share one tag, so only the module whose settings are open writes it.
	const settingsOwner = useSelect(
		(select) => select('divi/modal-library').getModalOwner('divi/module'),
		[]
	);

	// Hide irrelevant poster fields based on selected source.
	// Also hide width/height when a preset aspect ratio is selected.
	useEffect(() => {
		if (settingsOwner !== id) {
			return;
		}

		const posterHide: Record<string, string[]> = {
			none: ['poster-image', 'poster-url'],
			media_library: ['poster-url'],
			another_source: ['poster-image'],
		};

		// Hide width/height fields when a preset aspect ratio is selected.
		const dimensionHide =
			aspectRatio && aspectRatio !== 'custom'
				? ['video-width', 'video-height']
				: [];

		let ctaHide: string[] = [];
		if (overlayEnabled !== 'on') {
			ctaHide = CTA_FIELD_SLUGS.filter((slug) => slug !== 'overlay-enabled');
		} else if (overlayBg !== 'on') {
			ctaHide = ['overlay-bg-color', 'overlay-bg-opacity'];
		}

		const fields = [
			...(videoUrlAttr.trim() ? ['media-library'] : []), // URL wins at render
			...(posterHide[posterSource] || []),
			...dimensionHide,
			...ctaHide,
		];

		const css = fields
			.map(
				(f) =>
					`.et-vb-field-${f}-inner-content { display: none !important; }`
			)
			.join('\n');

		// Inject into top window where the settings panel lives.
		const styleId = 'smartvideo-field-visibility';
		const targetDoc = topDocument();

		let styleEl = targetDoc.getElementById(
			styleId
		) as HTMLStyleElement | null;
		if (!styleEl) {
			styleEl = targetDoc.createElement('style');
			styleEl.id = styleId;
			targetDoc.head.appendChild(styleEl);
		}
		styleEl.textContent = css;
	}, [settingsOwner, id, videoUrlAttr, posterSource, aspectRatio, overlayEnabled, overlayBg]);

	useEffect(() => {
		if (!ctaGate?.disabled || !ctaGateHtml) {
			return undefined;
		}

		startCtaGate(ctaGateHtml);
		return stopCtaGate;
	}, [ctaGate, ctaGateHtml]);

	return (
		<ModuleContainer
			attrs={attrs}
			elements={elements}
			id={id}
			name={name}
			stylesComponent={ModuleStyles}
			classnamesFunction={moduleClassnames}
			scriptDataComponent={ModuleScriptData}
		>
			{elements.styleComponents({
				attrName: 'module',
			})}
			{disabledNoticeHtml && (
				<div dangerouslySetInnerHTML={{ __html: disabledNoticeHtml }} />
			)}
			<div ref={containerRef} />
		</ModuleContainer>
	);
};

export { SmartVideoEdit };
