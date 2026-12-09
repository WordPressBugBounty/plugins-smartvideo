const youtubeParser = (url) => {
	if (!url) {
		return false;
	}
	const match = String(url)
		.trim()
		.replace(/&amp;/g, '&')
		.match(
			/^(?:https?:)?(?:\/\/)?(?:[A-Za-z0-9-]+\.)*(?:youtube(?:-nocookie)?\.com\/(?:[^/?]+\/[^?]+\/|(?:v|e(?:mbed)?|shorts|live)\/|.*[?&]v=|[^?#]*\?[^#]*#p\/[^?]*\/)|youtu\.be\/)(?!(?:videoseries|live_stream)(?![A-Za-z0-9_-]))([A-Za-z0-9_-]{11})/i
		);
	return match ? match[1] : false;
};

const parseTime = (str) => {
	if (!str) {
		return 0;
	}
	const s = String(str).trim();
	if (/^\d+$/.test(s)) {
		return parseInt(s, 10);
	}
	const matches = [...s.matchAll(/(\d+)([hms])/gi)];
	if (matches.length > 0) {
		let seconds = 0;
		for (const match of matches) {
			const val = parseInt(match[1], 10);
			const unit = match[2].toLowerCase();
			if (unit === 'h') {
				seconds += val * 3600;
			} else if (unit === 'm') {
				seconds += val * 60;
			} else if (unit === 's') {
				seconds += val;
			}
		}
		return seconds;
	}
	const parsed = parseInt(s, 10);
	return isNaN(parsed) ? 0 : parsed;
};

// Mirrors src/gutenberg-block/youtube-parser.js; Divi 4 blocks imports outside includes/.
export const youtubeEmbedUrl = (url) => {
	const ytId = youtubeParser(url);
	if (!ytId) {
		return false;
	}
	let embedUrl = `https://www.youtube.com/embed/${ytId}`;

	if (typeof url === 'string') {
		const beforeHash = url.trim().replace(/&amp;/g, '&').split('#')[0];
		const queryIndex = beforeHash.indexOf('?');
		if (queryIndex !== -1) {
			const params = new URLSearchParams(
				beforeHash.substring(queryIndex + 1)
			);
			const times = new Map();
			for (const [key, value] of params) {
				const array = key.match(/^([^[]+)\[.*\]/);
				times.set(array ? array[1] : key, array ? null : value);
			}
			const rawTime =
				times.has('t') && times.get('t') !== null
					? times.get('t')
					: times.get('start');
			const start = parseTime(rawTime);
			if (start > 0) {
				embedUrl += `?start=${start}`;
			}
		}
	}
	return embedUrl;
};
