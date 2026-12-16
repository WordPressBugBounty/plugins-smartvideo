=== SmartVideo - Video Player and CDN ===
Contributors: kinggmobb, jdadmin, chris10sen
Tags: video player, video hosting, youtube, video cdn, vimeo
Requires at least: 6.6
Tested up to: 7.2
Stable tag: 2.5.2
Requires PHP: 7.3
License: AGPL-3.0-or-later
License URI: https://www.gnu.org/licenses/agpl-3.0.html

Lightweight HTML5 video player and video hosting with CDN built for WordPress

== Description ==

**SmartVideo** is a YouTube alternative that replaces YouTube and Vimeo embeds on your WordPress site with a clean, ad-free video player served from a global CDN. No "Recommended Videos" pulling visitors away. No YouTube branding competing with yours. Just your content, loading fast.

### The new player in SmartVideo 2.5.2

If your site uses the classic player (**Legacy**), updating to SmartVideo 2.5.2 switches it to the new player (**Stable**). Sites on **Beta** stay on **Beta**. The classic player is still available. To switch back, set **Player → Version** to **Legacy** in the SmartVideo settings.

### Why SmartVideo?

* Configurable script loading can skip pages without detected video — see the FAQ for modes and exceptions
* Global CDN serves your videos from the nearest edge server
* Auto-converts your existing YouTube and Vimeo embeds — no re-embedding, no workflow change
* Removes YouTube/Vimeo branding, overlays, and "Recommended Videos" that pull visitors off your site

### What Our Users Say

⭐⭐⭐⭐⭐ **Stefan G.** – "After using Swarmify we are incredibly annoyed. But only because of our mistake of not having used Swarmify before. Super fast video player and CDN!"

⭐⭐⭐⭐⭐ **Dan S.** – "This tool is easy to setup and as easy to use. Does the job as intended, no nonsense. Really enhances the experience of having video on your website."

⭐⭐⭐⭐⭐ **Joe W.** – "I implemented this on my site and immediately saw an impact. I am very impressed with how simple they have made the entire setup. It works very well and as advertised."

⭐⭐⭐⭐⭐ **Aditya R.** – "Goodbye YouTube Embeds! Incredibly fast, stable and bloat-free!"

### Features

**Speed and performance**

* Conditional script loading can skip pages without detected video, improving page load times and Core Web Vitals (see the FAQ for modes and exceptions)
* Global CDN delivers video from the nearest edge server
* Optional lazy loading defers each player until it scrolls into view
* Responsive output adapts to any theme, screen size, or device

**Your brand, your player**

* Clean, ad-free playback with no third-party branding or related-video overlays
* Custom colors, watermark, poster images, play-button shape, and corner radius
* Playback options: autoplay, loop, mute, hide controls, play inline, speed control
* Optional per-video call-to-action overlay with your own text and link

**Works where you build**

* Native widgets for Gutenberg, Elementor, Beaver Builder, Bricks, Breakdance, Oxygen 6 via the Breakdance element, WPBakery Page Builder, SiteOrigin Widgets Bundle, Visual Composer Website Builder, Zion Builder, Themify Builder, Live Composer, Pagelayer, and Divi 4 and 5
* `[smartvideo]` shortcode for any builder, template, or the classic editor
* Auto-converts existing YouTube and Vimeo embeds sitewide with one setting
* Per-page disable toggle keeps the original embed wherever you want it

**Delivery and extras**

* Video hosting with generous bandwidth, storage, and automatic encoding included in every plan
* Formats: MP4, HLS adaptive streaming (M3U8), MPEG-DASH, WEBM, VP8/9; audio: MP3, AAC, OPUS
* JSON-LD VideoObject schema generated automatically for pages with SmartVideo
* VAST ad tag support if you monetize your videos
* Developer filters and shortcodes for custom integrations

### How it works

Upload a video and SmartVideo encodes it for web delivery automatically. On the page, the plugin swaps in its player and routes playback through the global CDN. With conditional loading enabled, the player script can skip pages without detected video (see the FAQ for modes and exceptions), so the rest of your site stays lean.

Whether you're showcasing product demos, educational content, sales videos, or background visuals, SmartVideo loads fast, looks professional, and keeps visitors on your site.

### Get started

SmartVideo requires a Swarmify account. The WordPress plugin itself is free and open source (AGPL-3.0); every plan starts with a free 14-day trial. Current plans are at [swarmify.com/pricing](https://swarmify.com/pricing/?utm_source=wp-plugin&utm_medium=readme&utm_campaign=signup).

1. Install the SmartVideo plugin from your WordPress dashboard
2. Connect your Swarmify account
3. Watch your existing embeds convert automatically, or upload your first video

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/SmartVideo` directory, or install the plugin through the WordPress plugins screen directly.
1. Activate the plugin through the 'Plugins' screen in WordPress.
1. Open the SmartVideo menu in the WordPress admin sidebar to configure the plugin.
1. You will need to sign up for an account at [Swarmify](https://swarmify.com/?utm_source=wp-plugin&utm_medium=readme&utm_campaign=signup).
1. In the [dashboard](https://dashboard.swarmify.com/), open Account → Profile and click Copy next to API key. Paste it into the SmartVideo settings.

== Frequently Asked Questions ==

= How does SmartVideo speed up my site? =

YouTube and Vimeo embeds pull in hundreds of kilobytes of third-party JavaScript on every page view. SmartVideo replaces them with a lightweight player served from a global CDN, and conditional script loading can skip pages without detected video (see the FAQ for modes and exceptions). Pages load faster, Core Web Vitals improve, and video starts playing sooner.

= Does the player load on every page? =

When SmartVideo is enabled and an API key is saved, **Conditional script loading** controls which front-end pages load the player:

* **Standard** (default) loads on pages with detected SmartVideo content or YouTube/Vimeo/video embeds, as well as when video content or embeds render in block-theme template parts, widgets, hooked elements, or Breakdance documents. It also loads for post-content blocks, whose referenced content cannot be scanned in advance.
* **Strict** loads only where SmartVideo detects content it will enhance (SmartVideo embeds, YouTube/Vimeo embeds with auto-convert enabled, or video elements with background-video optimization enabled), either in stored content or at render time.
* **Off** loads on every page.

Video outside post content can request the script at render time. This includes SmartVideo widgets in sidebars, block-theme template parts, synced patterns, and Breakdance documents and popups. Breakdance alone does not trigger site-wide loading. Developers can force loading on specific pages with the `smartvideo_force_load_script` filter. The per-page disable toggle takes precedence on the published front end. Supported visual-builder edit modes can also load the player because their unsaved content cannot be scanned in advance.

**Lazy loading** (New player) defers each player until it scrolls into view; it does not decide whether the page loads the player script. The separate **poster facade** displays a poster before the player starts and is off by default.

= Can I delay downloading the player until a video is nearby? =

Yes. In Settings → Advanced, turn on **Load the player when a video is near the viewport**. This option is off by default. If the page needs the player, the download starts when a video comes within about 600 pixels of the viewport. A visitor interaction or a 10-second timeout can start it sooner. SmartVideo skips the delay when background-video optimization is on, it detects autoplay, or the player loads in WordPress admin.

= Which page builders does SmartVideo support? =

Native widgets ship for Gutenberg (block editor), Elementor, Beaver Builder, Bricks, Breakdance, Oxygen 6 via the Breakdance element, WPBakery Page Builder, SiteOrigin Widgets Bundle, Visual Composer Website Builder 45.x (including the free edition), Zion Builder, Themify Builder, Live Composer, Pagelayer, and Divi 4 and 5, each with visual editing and a preview in the builder canvas. WPBakery Page Builder and Visual Composer Website Builder are separate integrations. For SiteOrigin Page Builder, install Widgets Bundle and activate SmartVideo under Plugins → SiteOrigin Widgets. The Visual Composer element supports video URLs or Media Library videos, posters, video titles, playback switches, and responsive or fixed dimensions. In Zion Builder, add SmartVideo from the Media category for the same video, poster, title, playback, and sizing controls. Themify Builder's SmartVideo module offers the same controls and uses PHP editor previews. In Pagelayer, add SmartVideo from Media for video URL entry, poster selection, video title, playback switches, and aspect ratios or custom dimensions. The classic widget remains available, and the `[smartvideo]` shortcode covers other builders and templates.

= Can I use SmartVideo in WooCommerce product descriptions? =

Yes. Add a `[smartvideo]` shortcode to the product description. On classic themes, the product short description also supports the shortcode and loads the player. WooCommerce's default block-based product template uses the Product Summary variation of WordPress's Post Excerpt block for the short description; it does not run shortcodes. Put the video in the product description instead when using that template.

= Does strict conditional loading guarantee that the page displays a video? =

No. Strict mode predicts whether the player is needed by scanning stored content, including excerpts on singular pages. An ordinary post's excerpt can trigger loading even if the template never displays it. An excerpt containing a SmartVideo shortcode can also trigger loading when the template displays it without running shortcodes, as WooCommerce's default block-based product template does.

= How does auto-conversion of YouTube and Vimeo embeds work? =

Auto-convert is on by default (Settings → Auto-conversions → **Replace YouTube & Vimeo embeds**). SmartVideo detects YouTube and Vimeo embeds across your site and plays them through the SmartVideo player instead. For Vimeo, the first page view that loads an embed tells SmartVideo to fetch the video, re-encode it and deliver it from our CDN; until then it keeps playing from Vimeo. SmartVideo can import Vimeo videos whose **Who can watch** setting is **Anyone**; password-protected and **Only me** videos stay on Vimeo. Visitors get a clean, ad-free player with no recommended videos or third-party branding, and you never touch the original embeds.

= I use Vimeo today. How do I move my videos over? =

Install the plugin and leave **Replace YouTube & Vimeo embeds** on in the settings. Each Vimeo embed converts the first time a page carrying it loads, as long as the video's **Who can watch** setting on Vimeo is **Anyone** — nothing to re-embed, nothing to republish. For pages behind a login, open each one once while logged in.

= Which video and audio formats are supported? =

Video: MP4, HLS adaptive bitrate streaming (M3U8), MPEG-DASH, WEBM, VP8/9. Audio: MP3, AAC, OPUS.

= Can I use my own videos instead of YouTube or Vimeo? =

Yes. Upload videos through the Media Library — uploads are accelerated and encoded automatically — or point the player at any direct video URL, including Amazon S3.

= Can I turn SmartVideo off on specific pages? =

Yes. Each page and post has a per-page disable toggle in both the Gutenberg editor sidebar and the classic editor, so you can keep the original embed anywhere you want while SmartVideo handles the rest of your site.

= Can I run ads on my videos? =

Yes. SmartVideo supports VAST ad tags so you can serve your own advertising through the player.

= Does SmartVideo work with live video? =

No — SmartVideo currently supports on-demand video only. Contact our support team if you'd like to be notified when live streaming arrives.

= What does SmartVideo cost? =

The WordPress plugin is free and open source. It requires a Swarmify account: every plan includes video hosting, bandwidth, encoding, and CDN delivery, and a 14-day free trial lets you try it before paying. Current plans are at [swarmify.com/pricing](https://swarmify.com/pricing/?utm_source=wp-plugin&utm_medium=readme&utm_campaign=signup).

= Who is SmartVideo for — and not for? =

SmartVideo is built for site owners who want fast, professional video without managing encoders, CDNs, or player configuration — whether hosting your own files or replacing YouTube/Vimeo embeds. If you need a completely free solution and don't mind third-party branding and related-video recommendations, staying on YouTube or Vimeo embeds may suit you better.

= Why choose SmartVideo over Vimeo? =

Vimeo puts its own branding, overlays, and recommendations inside your video experience, which distracts viewers and can send traffic off your site. SmartVideo removes those elements and gives you full control over player appearance and branding.

= Are there content restrictions? =

You may deliver any content that is legal under United States law and for which you hold the appropriate usage and distribution rights. Swarmify follows DMCA procedures and responds to takedown requests.

= Who is Swarmify? =

Swarmify is a video acceleration company making fast, professional video accessible to any website owner. SmartVideo, our flagship product, pairs a clean video player with CDN-powered delivery.

== External services ==

The plugin contacts the services below. Browser requests send normal request data, including the visitor's or editor's IP address, the requested resource URL, and browser headers. Server-side requests originate from your WordPress host instead. Thumbnail and demo requests do not require a Swarmify account.

* **Swarmify player and CDN (`assets.swarmcdn.com`).** On the front end, the browser loads the player when SmartVideo is enabled, an API key is saved, and the loading rules in the FAQ allow it. The block-editor canvas and supported visual-builder previews can also load it with SmartVideo enabled and a saved key. The player provides CDN video playback; eligible front-end pages also advertise connection hints to this host. In admin, the Settings tab's live preview loads a demo player using a public demo key, even without your own account. On the Setup tab, the same demo player loads only after you select **Load the demo player**. The settings status panel probes the player URL with a HEAD request when an API key is present. Sent: browser request data for the player and video resources; the configured key and video URLs are supplied to the player for playback. [Terms](https://swarmify.com/legal/master-services-agreement/) · [Privacy](https://swarmify.com/legal/privacy/).
* **Swarmify plan lookup (`us-central1-deft-computing-220.cloudfunctions.net/plugin-tier`).** WordPress contacts this endpoint server-side when an administrator opens SmartVideo settings, when the block editor opens, or when an authorized settings REST request reads the settings. A saved API key is required; cached results avoid repeat lookups. Sent: the API key in the `X-Swarm-Key` request header. Front-end rendering reads the cached tier without making this request. [Terms](https://swarmify.com/legal/master-services-agreement/) · [Privacy](https://swarmify.com/legal/privacy/).
* **Swarmify demo media (`swarmify.com`).** The admin Settings tab's live preview requests a sample poster image without requiring your own account. On the Setup tab, the demo requests the poster only after you select **Load the demo player**. Bundled block patterns and builder defaults also reference a sample video on this host; previewing or playing that sample can request its media, including metadata previews before an account is connected. Sent: browser request data for the sample image or video. [Terms](https://swarmify.com/legal/master-services-agreement/) · [Privacy](https://swarmify.com/legal/privacy/).
* **YouTube thumbnails (`i.ytimg.com`, `img.youtube.com`).** YouTube video IDs are used in thumbnail URLs for front-end poster facades, VideoObject schema, the Breakdance builder preview, and the classic-editor dialog preview. Browsers request the images when they are displayed; including a URL in schema does not itself fetch the image. These thumbnail features do not require a Swarmify account. Sent: the video ID in the image URL and normal browser request data when an image loads. [Terms](https://www.youtube.com/t/terms) · [Privacy](https://policies.google.com/privacy).
* **Vimeo oEmbed (`vimeo.com/api/oembed.json`).** WordPress makes a cached server-side request to resolve a Vimeo video's thumbnail for front-end poster facades and VideoObject schema. The classic-editor dialog also requests oEmbed directly from the editor's browser when previewing a Vimeo URL. Neither path requires a Swarmify account. Sent: the Vimeo video URL as a query parameter, plus server or browser request data respectively. Displaying the returned thumbnail also makes a browser request to the image URL supplied by Vimeo. [Terms](https://vimeo.com/terms) · [Privacy](https://vimeo.com/privacy).

== Screenshots ==

1. Settings page — Video conversion toggles, player appearance, color picker
2. Gutenberg block editor — Video URL field, poster, playback options in sidebar
3. Elementor widget — SmartVideo widget with live preview in the editor
4. Bricks Builder element — Video source, poster, dimensions, and playback controls
5. Divi 5 Visual Builder — SmartVideo module with playback options
6. Frontend player — Embed video without ads: clean, ad-free player as your visitors see it

== Changelog ==

= 2.5.2 =
* **Player update**
  * Sites using the classic player now switch to Stable when you update. Sites already on Stable or Beta keep their current player. If your site switches, a notice explains how to go back to Legacy under **Player → Version**.
* **Widget fix**
  * A SmartVideo widget saved without a title no longer triggers a PHP warning when the page loads.
* **Page builder fix**
  * In Elementor, Beaver Builder, Divi, Bricks, Breakdance, Oxygen 6 and WPBakery, the "Upgrade at swarmify.com" link on the call-to-action settings now fills in the support request with the site, plugin version and API key on separate lines.

= 2.5.1 =
* **Videos with player controls turned off can be started again**
  * With the poster facade on and the player's controls turned off, the play button could end up behind the player, or disappear after a press that did not start the video, which left no way to play it. The play button now stays on top until the video plays.
* **Fixed-size videos fit their column**
  * A video with a set width and height (Responsive off) could stick out of a narrow column or a flex row, or past the edge of a phone screen. This happened in the block editor, the shortcode and the page builders, with the poster facade on or off. The video now shrinks to the width of its column and keeps its shape. A poster image that fails to load is now hidden instead of showing as a broken image.
* **Block editor fixes**
  * Large players stay inside the editor canvas, and long caption file addresses wrap inside the sidebar. Right-to-left and mixed-language text in the Captions and Call to action fields and in the call-to-action overlay now runs in its own direction. When calls to action are not available on your plan, the panel shows the colors already saved on the block.
* **Settings screen fixes on phones and tablets**
  * Fields no longer make iPhones and iPads zoom in, and phones no longer capitalize the first letter of API keys, Measurement IDs, and links. The watermark's Remove button is visible and tappable on touch screens. Long Measurement IDs, video titles, and status values stay inside their boxes.
* **Classic editor dialog and widget help**
  * The Add SmartVideo dialog shows each error next to its field and no longer scrolls into blank space. Widget help tooltips stay open while you hover them and close with Escape.
* **Loading indicators with reduced motion**
  * When your device is set to reduce motion, the loading indicators on the SmartVideo screen pulse gently instead of freezing.
* **Zion Builder videos placed straight in a section are visible again**
  * A SmartVideo element placed in a Zion section without a column, which is where Zion puts an element added to an empty page, was zero pixels wide, so the video could not be seen. It now fills the section, like Zion's own Video element.

= 2.5.0 =
* **SmartVideo for eight more page builders**
  * WPBakery Page Builder, Visual Composer Website Builder, Themify Builder, SiteOrigin Widgets Bundle, Pagelayer, Zion Builder, Live Composer, and Oxygen 6 now offer a SmartVideo element. Add it like any other element, then set the video, poster, playback, and size in its settings. In WPBakery and Oxygen it also has the call-to-action overlay. For SiteOrigin, first activate SmartVideo under Plugins → SiteOrigin Widgets.
* **Product videos for WooCommerce**
  * Each product's edit screen has a new Product video box in the sidebar. Choose a video from the Media Library or paste a video, YouTube, or Vimeo link, add a poster if you like, and pick where it goes: the first or last slide of the product gallery, or below it. Product videos never autoplay, and while video schema markup is on, search engines see the video as part of the product.
* **Add your own captions and subtitles**
  * Add WebVTT (.vtt) files to a video and set each track's language, label, and type, and which one shows by default. Look for the Captions panel in the block sidebar, or the Captions section of the SmartVideo element in Elementor, Beaver Builder, Bricks, and Breakdance. Your tracks replace captions imported from YouTube or Vimeo. New installs also start with YouTube and Vimeo caption import turned on.
* **Give each video its own title and description for search engines**
  * In the block sidebar, open Search appearance and fill in Video title and Video description. Leave them blank to use the page title and excerpt. Elementor, Bricks, Breakdance, Divi 5, and most of the new builders have a Video title field too. In Elementor, Bricks, and Breakdance it can come from dynamic data, and in Divi 5 the video, poster, and title can all come from dynamic content such as custom fields. The `[smartvideo]` shortcode takes `title` and `description`.
* **Search engines now see your regular YouTube and Vimeo embeds**
  * YouTube and Vimeo videos that WordPress shows itself, from an Embed block, a pasted link, or an embed code, are now included in your page's video structured data, like SmartVideo videos already were. This happens while Replace YouTube & Vimeo embeds and Video schema markup are both on, as they are by default. A video that appears twice on a page is listed once.
* **See which pages have videos on the Setup tab**
  * A new Your videos card counts the published pages with SmartVideo videos or YouTube and Vimeo embeds, links to up to three of them, and tells you whether SmartVideo is playing them. If auto-convert is off, it offers to turn it on. The Getting started checklist now ends with "Add your first video" instead of "Visit the Settings tab", and that step is checked only once SmartVideo is playing a video on your site. If no page has a video three days after you connect your account, a notice on the Dashboard and Plugins screens says so and links to the Add Page screen.
* **Try the player before you have an account**
  * Until you connect a Swarmify account, the Setup tab shows a "See it play" card. Press "Load the demo player" to watch a sample video in the SmartVideo player with your appearance settings. Nothing loads from Swarmify until you press the button.
* **Optional: load the player only when a video is close**
  * Turn on Settings → Advanced → "Load the player when a video is near the viewport" and the player waits to download until a video is about 600 pixels from view, the visitor interacts with the page, or 10 seconds pass. It is off by default. Most pages with an autoplaying video still load the player right away; an autoplaying video added with WPBakery, Zion Builder, or custom HTML starts once the player has loaded. The setting has no effect while Background & HTML5 videos is on.
* **Call-to-action overlays in the block editor, shortcode, and selected builders**
  * The per-video call-to-action overlay is now available in Elementor, Beaver Builder, Bricks, Breakdance, and Divi 4 and 5, joining the block editor and the `[smartvideo]` shortcode. Look for the "Call to action" section in the SmartVideo element's settings.
* **Fixed the SmartVideo widget's controls on the Widgets screen and in the Customizer**
  * The widget's Content, Basic options, and Advanced options tabs did nothing there, all three sets of fields appeared at once, and the "Add video from Media Library" buttons did not open the library. The widget's stylesheet and script only loaded while editing a post in the classic editor. They now load wherever the widget form appears, so the tabs switch and the media buttons work in both places.
* **Refreshed the classic editor dialog and the widget form**
  * Both now use the same colors, shapes, and focus styling as the SmartVideo settings screen, and every button, tab, and switch in them shows a clear keyboard focus outline.
* **The SmartVideo settings screen now has a dark mode**
  * If your computer is set to a dark appearance, the SmartVideo screen follows it. There is nothing to turn on, and the rest of your WordPress admin is left alone.
* **Large uploads no longer fail part-way through when your hosting changes underneath them**
  * An upload through the Upload Accelerator that started before a deploy or hosting change made its temporary folder read-only used to fail mid-way. It now carries on in a folder it can write to. Also fixed: if PHP was interrupted while moving a partly-uploaded file, later pieces could be written into a short copy, leaving a video with a silent gap. The move now either completes in full or not at all.
* **Cleaned up the SmartVideo module in the Divi 4 Visual Builder**
  * A module with no video chosen yet showed a broken `<smartvideo src="undefined">` box on the canvas. It now shows the same "No video selected" placeholder the other builders show. The module's "SmartVideo is disabled" notice now links to the correct settings page on sites where WordPress lives in a subfolder, and its text can be translated.
* **The SmartVideo block now has margin controls**
  * Open the block sidebar and use Dimensions → Margin to set the space around a video. Spacing around a video no longer needs custom CSS. The control appears on block themes (Twenty Twenty-Five and the like); classic themes such as Divi hide WordPress's Dimensions panel for every block.
* **A tidier Settings screen**
  * Groups now collapse and remember which ones you left open, and each group has a link you can share (`#sv-group-<name>`). The live player preview stays in view while you scroll its section, and saving shows a visible status. On the keyboard, arrow keys on the Player version switch now move between options without changing it — press Space or Enter to switch. It used to switch as soon as you pressed an arrow.
* **Uninstalling removes only the plugin's own temporary upload files**
  * Uninstalling SmartVideo now deletes only its own upload temp files and never descends into other folders that happen to sit in its temp directory. It also removes the product video saved on each WooCommerce product and the SmartVideo widget's saved settings, which used to stay behind.
* **The color format menu works on WordPress 7.2**
  * On WordPress 7.2 the HEX, RGB, and HSL buttons under the color pickers on the SmartVideo screen did nothing. The pickers now use WordPress's own format menu there. Older WordPress versions keep the three buttons.
* **A tap on a poster while the player is still loading starts the video**
  * With the poster facade on, a tap made before the player had finished loading could leave the video paused with the poster still on top, and the next tap on the poster did nothing. The first tap now starts the video.
* **The block editor accepts the same YouTube links the shortcode does**
  * Links that start with `//`, links on any YouTube subdomain, mixed-case hosts, and pasted links with spaces around them are now accepted in the block editor exactly as they already were in the shortcode. YouTube playlist and live-stream embed links are no longer cut down to a link that plays nothing.
* **New installs start on the Stable player**
  * Sites that install SmartVideo for the first time now start on the Stable player. Sites that already have SmartVideo keep the player they are on, so nothing changes for them. To switch, set Player → Version in the SmartVideo settings.
* **Fewer, quieter admin notices**
  * The "connect your account" and "SmartVideo is turned off" warnings now appear only to administrators, and only on the Dashboard and Plugins screens instead of every admin screen. You can dismiss the connect reminder for good, and dismissing the auto-convert suggestion now sticks. Two weeks after you connect, once SmartVideo is playing video on your site, it asks once for a WordPress.org review; you can put that off or dismiss it for good.
* **The status bar says whether Swarmify recognizes your API key**
  * The status bar on the SmartVideo screen used to call any key in the right format "Valid". It now checks with Swarmify and shows Recognized, Not recognized, or Couldn't check.
* **Network activation on multisite sets up every site**
  * Network-activating SmartVideo now sets up every site on the network instead of only the main one, and sites created later are set up too while SmartVideo stays network-active. Sites that never had SmartVideo get the new-install defaults, and choices a site has already made are kept.
* **New SmartVideo blocks start empty**
  * A block added from the inserter now opens with the Media Library picker and your site's playback defaults, instead of a demo video you had to replace. Turning on Autoplay in the block also turns on Muted, because browsers block autoplay with sound; turn Autoplay off before you unmute.

= 2.4.9 =
* Google Analytics events now reach sites that load GA4 through Google Tag Manager. A new Measurement ID field sits under the Google Analytics events toggle in Settings. Enter your GA4 ID (G-XXXXXXXXXX) and every video event names it, which is what GA4 needs when Google Tag Manager owns the `gtag` on your pages. Leave it blank and nothing changes.

= 2.4.8 =
* Fixed media uploads from the Elementor editor and the Customizer failing with "Missing or invalid upload ID." when Upload Acceleration is on.

= 2.4.7 =
* Fixed Gutenberg videos that stopped loading after 2.4.6 when the video address in the block's saved HTML differed from the address in its block settings. The saved address is kept again, and it is repaired only when it is missing or a WordPress HTML filter removed its swarmify:// scheme.
* The classic SmartVideo widget no longer shows setup messages to site visitors. Administrators still see them.
* Right-to-left sites now load the plugin's right-to-left stylesheets.

= 2.4.6 =
* Fixed older SmartVideo blocks showing as invalid in the block editor, including blocks saved by 2.0.x and 2.1.x. Saved video sources, dimensions, and playback choices are preserved.
* Restored playback when a WordPress HTML filter removed the swarmify:// scheme from a saved video source, without changing the video's other settings.
* Fixed Elementor re-saves dropping playback choices that matched the current site defaults. Re-save affected widgets to preserve their current choices; settings already omitted from older saves cannot be recovered automatically.
* Fixed opening a saved Gutenberg block with the intro clip replacing its playback choices with today's site defaults.
* The Classic editor dialog now percent-encodes quotes and closing brackets in video and poster URLs so WordPress parses them correctly. URL sanitization is unchanged, including removal of literal backslashes. Previously inserted shortcodes are not changed automatically.

= 2.4.5 =
* Fixed a security issue in call-to-action overlays on sites using the new player. Shortcode `overlay_text` and `overlay_url` fields, and block CTA text and link fields, could carry markup that ran in visitors' browsers. These fields now preserve text safely. Updating is recommended.

= 2.4.4 =
* **Fixed SmartVideos disappearing from pages after they were saved**
  * WordPress strips out HTML it doesn't recognise whenever someone without full editing permissions saves a page, and it was removing the SmartVideo from the saved copy. A single save could take out a whole batch of pages at once, and the video stopped playing for your visitors. WordPress now leaves the video in place when the page is saved.
* **Pages that already lost their video are playing again**
  * Nothing was ever really lost: every setting for the video survived in the saved page, so SmartVideo now rebuilds the player from those settings when the page is displayed. Affected pages started working the moment you updated - there's nothing to edit or re-save.
* **The block editor stops reporting those pages as broken**
  * Affected pages no longer show "This block contains unexpected or invalid content" with an "Attempt Recovery" button. The editor now reads the video's settings straight from the saved page, and the next time you save that page as you normally would, the video is written back into it. SmartVideo never rewrites your saved pages on its own.
* **Stopped publishing the underlying file address for SmartVideo-hosted videos**
  * Video structured data for an embed added by its swarmify:// link included the directly playable file address - the very thing a swarmify:// link exists to keep out of your page's source. Videos added that way no longer publish video structured data.

= 2.4.3 =
* Fixed the SmartVideo block showing an empty space in the block editor. Current WordPress versions draw the editor preview inside a frame of its own, and the player wasn't loading there, so the block looked blank while you were editing it. Published pages were never affected — they played normally throughout. The preview now shows the real player again.

= 2.4.2 =
* **Fixed vertical videos still rendering widescreen on embeds added before 2.4.1**
  * 2.4.1 corrected new embeds only, because the block editor stores the widescreen shape in the saved block and never revisits it. SmartVideo now corrects that shape when the page is displayed, so switching an embed's link to the youtube.com/shorts/... form is enough — you no longer have to remove and re-add the block. Nothing in your saved pages is changed.
* **Removed the `[smartvideo]` shortcode's raw `data-swarm-setup` attribute**
  * WordPress ends a shortcode at the first `]`, so a real player configuration written there was cut off partway — which could stop the video playing, leave stray text on the page, or add bad entries to your video structured data. Use the shortcode's own `overlay_*` attributes for call-to-action overlays. Setting `data-swarm-setup` on a hand-written `<smartvideo>` tag is unaffected and works as before.
* **Housekeeping**
  * The player script no longer loads on classic editor screens in the admin, where it was never used.
  * Fixed deprecation notices on sites running PHP 8.4.

= 2.4.1 =
* Vertical videos keep their true shape. YouTube Shorts and other vertical or 4:3 embeds now render at their real aspect ratio instead of being squeezed into a widescreen 16:9 frame. Embeds added with a youtube.com/shorts/... link pick this up automatically; if a vertical video still shows widescreen after updating, remove that embed block and paste the Shorts link in fresh.

= 2.4.0 =
* **New player, ready when you are**
  * A new, faster player is now available — and entirely opt-in. Your site keeps playing videos on the classic player when you update, so playback stays exactly as it is today. When you're ready, switch under **Player → Version** in the SmartVideo settings — **Legacy** is the classic player, **Stable** is the new one, and **Beta** previews what's next. A later release will make the new player the default.
  * While you stay on the classic player, the new player-only controls appear disabled with a "Legacy player" note. Any values you set are kept and start applying when you switch.
* **New appearance controls** (new player)
  * Secondary color, glass tint, corner radius, and a separate play-button corner radius
  * Watermark opacity and position
* **New playback and behavior controls** (new player)
  * Keyboard shortcuts, with an adjustable arrow-key seek step and individual toggles for mute, fullscreen, number-key jumps, and captions
  * Google Analytics events — optional playback events at a reporting interval you choose
  * Lazy-load player toggle
  * Some player features vary by Swarmify plan; the settings page shows what applies to yours
* **Per-video call-to-action overlay**
  * Add a clickable overlay with your own text and link to individual videos. Available in the block editor and the `[smartvideo]` shortcode for now — support in the other page builders comes in a later release.
* **Breakdance builder support**
  * Native SmartVideo element for Breakdance, joining Gutenberg, Elementor, Beaver Builder, Bricks, and Divi
* **Fixes**
  * Fixed the "iFrame player" setting having no effect on Vimeo embeds on the new player
  * Fixed "Could not save settings" appearing after resetting a settings section
  * YouTube start times (`?t=`/`?start=`) are now preserved in the block editor too
  * The settings status panel now checks the exact player file your site loads, so it can no longer report OK while the player is blocked
  * Fixed SmartVideo elements collapsing to nothing on Bricks 2.x pages
  * Removed a harmless but noisy missing-file error on every Divi 4 page
  * Fixed videos never loading on sites with WP-Optimize's "Delay JavaScript" feature enabled
* **Notes**
  * The poster-first fast-load mode built for this release ships disabled — it depends on player-side support that lands in an upcoming player release, and will be switched on in a later plugin update
  * Tested with WordPress 7.0.2

= 2.3.3 =
* **Fixed uploads failing on hosts where the wp-content folder is not writable**
  * On managed hosts that keep the plugin folder read-only, every media upload since 2.3.0 stopped with "Upload service unavailable". Uploads now fall back to your uploads folder.
* **Fixed large uploads being saved damaged when another plugin also manages uploads**
  * If a second upload or media plugin set its own transfer size, the pieces of the file were reassembled in the wrong places and the finished file was unusable, with no error shown. The pieces are now placed using the size actually sent.
* **Fixed YouTube links that stopped working after 2.3.0**
  * Saved links that were not in the most common form, such as those starting with "//", with capital letters in the address, with extra spaces, or from a channel-specific address, were no longer recognized and the video did not play.
* **Fixed being unable to add Swarmify-hosted videos in the classic editor**
  * The "Add SmartVideo" window rejected swarmify:// addresses as invalid, even though they are the plugin's own format.
* **Fixed slow pages on sites that block outside connections**
  * Where a Vimeo thumbnail could not be fetched, every page view retried and waited. The result is now remembered briefly.
* **Fixed "Reset advanced settings" undoing the 2.3.1 video repair**
  * On a site repaired by 2.3.1 or 2.3.2, resetting that section could switch conditional loading back on and blank the videos again. Reset now leaves that setting alone.

= 2.3.2 =
* **Fixed the 2.3.1 repair being skipped on sites that were deactivated before updating**
  * If you deactivated SmartVideo before updating and reactivated it afterward, the 2.3.1 fix for conditional loading did not run, so videos could still be missing on sites built with WPBakery, Oxygen, ACF, or custom theme templates. Updating to 2.3.2 completes that repair. If videos already came back on 2.3.1, nothing changes for you. If you deliberately set conditional loading to strict, that choice is kept.
* **Housekeeping**
  * Uninstalling now removes one leftover setting it previously left behind.

= 2.3.1 =
* **Fixed video display after updating to 2.3.0**
  * Some videos appeared much smaller than usual, or looked empty, after the 2.3.0 update. This reverts the player-loading change that caused it, so videos display as they did in 2.2.2. Most affected are embeds that do not set an explicit width and height.
* **Fixed conditional loading switching itself on when you update**
  * Updating to 2.3.0 could quietly turn on conditional loading (only load the player on pages where a video is detected) even if you never chose it. On sites that build pages with WPBakery, Oxygen, ACF, or custom theme templates, the detection cannot see those videos, so the player stopped loading and videos did not appear. Updating to 2.3.1 turns conditional loading back off once, so the player loads everywhere as it did in 2.2.2. If you deliberately set conditional loading to strict, that choice is kept. You can change the setting at any time under Settings.

= 2.3.0 =
* **Enhanced Video SEO**
  * JSON-LD VideoObject schema now auto-fills description, thumbnail, duration, page URL, and publisher from your existing content (post excerpts, SEO plugin meta — Yoast, Rank Math, AIOSEO, SEOPress, and more — featured images, Media Library)
  * The classic widget and Divi modules now emit schema too, joining the other builders
  * New `smartvideo_schema_data` developer filter
* **Divi 5 modules go live**
  * Modules now render on the live site (previously editor-only) — modules you've already built start appearing to visitors automatically, no changes needed
  * Responsive modules reserve a 16:9 ratio to prevent layout shift
* **Modernized classic-editor video dialog**
  * Redesigned popup with live YouTube/Vimeo thumbnail preview, a poster-source dropdown, keyboard-navigable tabs, and fields pre-filled from your site defaults
* **Security**
  * Chunked uploads now accumulate in a private, server-only directory (closing an attack vector on shared hosting), with permission and nonce checks before any file handling, bounds-checked chunk indices, and hourly cleanup of stale chunks — nothing changes in how you upload videos
  * REST settings writes hardened — inputs restricted to known settings keys, and every setting now runs both validate and sanitize callbacks
  * `swarmify://` dropped from the global `wp_kses` allowlist; Vimeo oEmbed thumbnails validated and fetched via `wp_safe_remote_get`
  * Broad input-validation, output-escaping, capability-check, and nonce hardening from extensive code review
* **Player loading fixes**
  * Stable player loads `swarmcdn.js` directly (replacing the deprecated `swarmdetect.js` proxy), fixing playback on sites where the proxy was blocked
  * Conditional loading now reads post content from the database (so Divi 5 runtime swaps are detected) and no longer false-loads on non-video iframes such as Google Maps
  * Pages with Beaver Builder videos picked from the Media Library now load the player script, so those videos play
  * Responsive iframe CSS now applies even when YouTube auto-conversion is off, so converted Vimeo embeds are responsive
* **Upload accelerator fixes**
  * Fixed silent corruption on chunk-0 retries and same-filename collisions between browser tabs
  * Added a server-side upload size cap based on free disk space; failed uploads now report a reason
* **Builder & editor fixes**
  * Empty SmartVideo blocks/modules no longer show the "No video selected" placeholder to site visitors — it now appears only in the builder editor (all builders + shortcode)
  * Beaver Builder/Elementor modules missing width/height no longer render 0×0 or trigger PHP 8 warnings
  * YouTube Shorts and live-stream URLs are now recognized, and `?t=`/`?start=` start times are preserved when links are converted via the shortcode or page-builder modules; negative dimensions are clamped
  * The Gutenberg per-page "disable" toggle now saves, and the classic widget's Controls toggle now sticks when unchecked
* **Settings & admin polish**
  * Quick link to your Swarmify dashboard from the plugin settings
  * Unsaved edits persist on navigation, the API key field trims whitespace, the status panel now probes `swarmcdn.js` (the script the player actually loads), the conflict-plugin check covers more plugins, and the dashboard help link is fixed
  * Improved ARIA roles, keyboard navigation, focus management, and contrast across the admin settings and the classic-editor dialog
  * All user-facing strings audited and made translatable; the translation template is now populated
  * Complete data cleanup on uninstall, including multisite
* **Compatibility**
  * Tested with WordPress 7.0; minimum supported version raised to 6.6
* **Notes for existing installs**
  * `[smartvideo]` shortcodes without explicit attributes now follow your site-level defaults (autoplay/muted/loop/controls/playsinline/responsive) instead of fixed built-in values, so existing bare shortcodes may behave differently after updating. Add attributes to any individual shortcode to pin its behavior.
  * Per-module `preload` settings have been removed from all builders — the player now manages preloading itself, and any preload value you previously set in a builder is ignored. The shortcode still accepts an explicit `preload` attribute for backward compatibility.
  * Classic-editor SmartVideo Widget instances saved before the controls setting was tracked now render with player controls enabled, restoring the historical default. Widgets saved with controls explicitly unchecked since 2.x are unaffected.

= 2.2.2 =
* **Beta player toggle**
  * Added beta player toggle in Advanced settings for testing upcoming player builds
  * Hardened build pipeline for more reliable releases

= 2.2.1 =
* **Bug fixes for 2.2.0**
  * Fixed conditional loading edge cases introduced in the 2.2.0 overhaul
  * Fixed block migration issues when editing legacy Gutenberg blocks

= 2.2.0 =
* **Divi 5 + Bricks Builder support**
  * Native SmartVideo module for Divi 5 Visual Builder with live preview
  * Native SmartVideo element for Bricks Builder
  * Divi 5 video blocks detected by conditional loading
* **Conditional loading overhaul**
  * Standard mode: loads on any page with video content (safe default)
  * Strict mode: only loads when features that will convert content are enabled
  * Elementor content scanning rebuilt to read the widget tree directly — eliminates false positives
  * Per-builder native detection for Elementor, Beaver Builder, Bricks, and Divi
  * Builder edit modes (Divi VB, BB editor, Bricks editor, Elementor preview) always load the player
  * `smartvideo_force_load_script` filter for themes/plugins to force-load the player
* **Modernized admin settings**
  * Rebuilt settings page with React — cleaner UI, better defaults display
  * Dashboard widget showing video stats at a glance
  * Reset buttons for each settings section with branded confirm dialog
* **Gutenberg block improvements**
  * Unified video URL field replaces source-type dropdowns
  * Legacy blocks migrate automatically on first edit — no "invalid content" errors
  * Per-page SmartVideo disable toggle in the editor sidebar
  * Responsive auto-converted YouTube/Vimeo iframes scale properly at all widths
* **New features**
  * Preload attribute support across all builders and shortcode
  * Per-page SmartVideo disable via post meta (classic editor + Gutenberg)
  * JSON-LD VideoObject schema auto-generated for pages with SmartVideo
  * Aspect ratio helper class for responsive embeds
* **Security & bug fixes**
  * Fixed XSS vulnerabilities in all builder render paths (URL sanitization, poster escaping)
  * Fixed poster leak when poster source set to "none" but stale URL remained
  * Empty video source now shows placeholder instead of broken tag
  * Invalid YouTube/Vimeo URLs return empty output instead of malformed tags
  * Improved YouTube URL normalization (short URLs, privacy-enhanced, already-embedded)
  * Fixed upload accelerator corrupting temp file paths during chunked uploads
  * Per-page disable meta no longer saved on revisions or autosaves
  * Elementor widget frontend script now loads reliably via proper dependency registration

= 2.1.2 =
* **Fixed Fancybox conflict bug**
  * Fixed a bug where old Fancybox versions were conflicting with SmartVideo
  * Improved BuddyBoss compatibility

= 2.1.1 =
* **Bugfixes for Elementor**
  * Added 'swarmify://' protocol type to allowed list in Elementor
  * Also fixed a broken link to the settings page

= 2.1.0 =
* **Improved New Admin Interface**
  * The same top-notch video playing and CDN, with a more modern admin panel

= 2.0.25 =
* **WordPress 6.3 Updates**
  * Updated for enhanced compatibility with the latest version of WordPress 6.3

= 2.0.24 =
* **WordPress 5.9 Updates**
  * Updated for enhanced compatibility with the latest version of WordPress 5.9.3

= 2.0.23.2 =
* **Welcome Tatum(WP 5.8)**
  * WordPress 5.8 is out with many new and awesome features. SmartVideo fully supports this new version so worry not. Have your cake and eat it too! Yum
  * Fixing an Elementor bug that caused unseemly warnings to appear while in dev mode. Can't have that now.
  * Added some minor fixes for 5.8.1

= 2.0.22 =
* **Fairy dust magic for better PageSpeed Scores (FCP, LCP, CLS)**
  * We're going to be straight with you, this brings some magic pixie dust which will boost your Web Vitals. But you are boosting the score only and not actually changing anything real with the performance of the site. So if the score is important to you, then this will make you happy. But don't fool yourself into thinking anything changed in actual speed, it just tests better and unfortunately a lot of people are judging yours and our works by a number generated by Google which currently doesn't have a basis in reality. Hence us putting out this update because fair or not, people gonna judge.
  * For more reading on the current problems in Web Vitals:
    * [Framehole: PageSpeed 6.0 loophole for easy perfect score](https://buzz.swarmify.com/how-to-get-a-100-score-on-lighthouse-pagespeed-in-one-easy-step/?utm_source=wp-plugin&utm_medium=readme&utm_campaign=docs)
    * [Get a perfect Largest Contentful Paint (LCP) time with a single line of code](https://www.devisedlabs.com/blog/largest-contentful-paint-lcp-hack)
  * Also fixed a minor bug(z-index) in the layout of our Classic Widget causing you to be unable to pick from your Media Library. Sorry about that and hat tip to Mirco for pointing it out!
  * You're among friends here. You are going to update for the PageSpeed Score improvement aren't you? No judgement here, do what you need to do because business is a contact sport.

= 2.0.21 =
* **2020 is nevermore, so it's time for 2.0.21**
  * Look, everyone wants to forget 2020 and move forward to a better future in 2021. But our developers had one problem, Some how, some way, our plugin just happened to be at version 2.0.20. It was like a continuous nightmare where everytime we thought we were done with 2020, there it is again in our face. So what do developers do when faced with a problem......they solve it. We present the fresh new version 2.0.21. And just like the new year brings fresh optimism, so too did this version for our developers. Now they feel cheery, and ready to take on the world. Basically like they just finished a double espresso.
  * Features....well this version brings inspiration, hope, and......some minor housekeeping fixes. Really let's be honest, we are all ready for change, so here it is, version 2.0.21. Can't be any worse than the last one right?

= 2.0.20 =
* **CSS Conflict resolution update**
  * What happens when different plugins have a CSS conflict? If you answered Style Battle Royale, well then you are an interesting person who is probably fun at parties. But if you answered,  "*shrug* things probably break?" You would be correct. Our new release prevents these style sheet conflicts where our player and your theme's video player just couldn't get along. Now they at least they are divided by a wall and can only stare angrily across the room.
  * Namespaced the SmartVideo player CSS styles so that conficts between our video player and those included via your theme or other plugins should be eliminated. But there may be some sneaky conflicts we missed and if you see them, just reach out to support so we can take care of them. Thanks!

= 2.0.19 =
* **No need to fear, dynamic tags are here**
  * Need to template up your massive video archive so that each post displays with the associated video in a SmartVideo tag. Easy breezy if you are an Elementor Pro user. Our SmartVideo widget can now dynamically load both the video source and/or poster image from any Elementor Pro dynamic tag. Quick, efficient, and beautiful
  * Elementor SmartVideo widget supports [dynamic tags](https://elementor.com/help/dynamic-tags-pro/) for Elementor Pro users

= 2.0.18 =
* **Now you see me, now you don't**
  * Sometimes it's fun to revert to our inner child and play games like hide & seek. Try it, we'll wait. You really needed that, right? While games are good for humans, it's not good for our Gutenberg block editor to play hide & seek with your block attributes. Naughty code was hiding the URL you set when you specified direct video URL's in our SmartVideo block. Don't worry we had a talk with the code, and it will never hide this data again. Also, rest assured everything is in there from previous blocks you have inserted, it was just.....hidden.
  * Gutenberg block editor was not showing the URL's you previously set for videos when you chose the "Another source" option. This has been fixed.

= 2.0.17 =
* **Crouching tiger, hidden classic**
  * Fixed issue with SmartVideo Classic widget where you would click to specify a YouTube video and the popup to enter it would never show up
  * For those without that problem, well now is a great time to turn on automatic updates for our plugin if you have the new WordPress 5.5 release. That way if a future update fixes a problem you have, then it gets installed automatically. Like robots, but in the cloud...
  * Adjusted for deprecated jquery functionality

= 2.0.15 =
* **Tested for the fresh WordPress release coming soon ... WP 5.5 Codename: WFH -- Stay Safe & Sane**
  * Updated testing for the latest WordPress builds so you can confidently install and get your video on
  * *Disclaimer: Not responsible for overconfidence or lack there of in the actual videos. That part is up to you. We believe in you though!!!*

= 2.0.14 =
* **Trimming down for speed**
  * Fixed a bug causing extra stylesheets to get included in frontend output. I mean we're stylish, but no need for excess styling!

= 2.0.13 =
* **Pro lovin, for our Pro Customers**
  * All of the Swarmlings: Moved lesser used options to a collapsed `Advanced Options` panel because everyone likes a tidy settings page, right?
  * Pro Customers: Configure a watermark for your video. It can be your logo, your friends logo, or even a disco dancing dog gif if that's your style
  * Pro Customers: Looking to level up your YouTube revenue and take control of your own ads. Well we made that simple with our javascript snippet, but who wants to figure out that gobbledy gook. You are using our WordPress plugin to simplify, and now you can configure your ad platform URL directly in the plugin.

= 2.0.12 =
* **Sometimes you need MOAR POWER**
  * You can now statically configure the Swarmify API key in advance from your 'wp-config.php' file. Just define the constant `SWARMIFY_CDN_KEY` and set it to your key. Config->Done
  * Elementor Pro giving you heartburn when used with our widget, antacid has arrived. We worked out an issue causing Elementor Pro's form widget to run itself out of memory.

= 2.0.11 =
* **WordPress host wants you to upload slower, fine we can make that happen**
  * Added a toggle in the settings to disable our upload acceleration if your WordPress host has issues with it.
  * We wish they would just adjust on their side, but we can be flexible so now you can turn this off in the settings if its giving your web host heartburn ;)

= 2.0.10 =
* **Watch video faster for those who enjoy chipmunk voices**
  * Why would you want the video to play at 1.25x, 1.5x, 2x speeds? Well because you were a fan of those Chipmunk albums where you could listen to popular music sung in a high squeaky voice.
  * Or it may just be your customers enjoy watching at differing paces. That must be the reason because nobody likes chipmunks, right? Alvin, alvin, ALVIN?
  * All SmartVideo players now allow viewers to change the playback speed to suit their preferences.

= 2.0.9 =
* **Too much speed!!!**
  * Some hosts weren't ready for maximum upload acceleration so they put on the brakes and prevented media file uploads. Now we detect these slowpokes and kindly slow down from insanely fast to somewhat crazy fast upload speeds.
  * If you were having trouble with uploads after previous update, that should be fixed now ;)

= 2.0.8 =
* **Closed minded no more**
  * Display closed captions on all YouTube source videos... Or don't. It's up to you with a new plugin setting that enables imported captions from your YouTube videos to be shown at the click of a button. (Don't worry, manual closed caption config is coming soon......)
  * Accelerate your video uploads with new faster, better, stronger video uploading behind the scenes. Uploading videos to use in your WordPress media library will be faster and smoother than ever

= 2.0.6 =
* **Elementary my dear Beaver**
  * Quoting for the SmartVideo widget in Elementor and Beaver Builder was not so smart. But we educated it and all of your quoting issues have been resolved.

= 2.0.5 =
* **Oldie but goodie**
  * Fixed a bug causing WordPress versions < 4.9 to have issues with our plugin. We're sorry Classic, you are still loved!

= 2.0.4 =
* **Hex a Gone?**: Some users have a dislike for 6 sided polygons. We are partial to them ourselves, but realize everyone has the right to the basics of life, liberty, and choice of play button shapes.
* **Change play button shapes**:
  * Hexagon - Our personal favorite
  * Circle - For those inclined to a single side
  * Rectangle - Do you like 4 sides and the golden ratio, then this is for you!

= 2.0.3 =
* **Divi'ded we fall**: If your theme colors weren't working properly in Divi, they are now!

= 2.0.2 =
* **Vime 'ode to our customers**: It would be really neat if this could autoconvert all Vimeo videos like it does for YouTube, you said. Well maybe not you, but some people said this. And our answer, done! Our global autoconvert toggle now handles converting Vimeo and YouTube videos throughout your site. All without needing to get your hands dirty with any pesky template editing.

= 2.0.1 =
* **Classic is still cool**: Fixed a bug with our Classic Editor widget where the edit window wouldn't close when you clicked "Insert into Post". That wasn't very awesome at all. So we fixed it, and now our classic widget is 20% cooler.
* Fixed some minor casing inconsistencies so that we can be more consistent :)

= 2.0.0 =
* **Codename: Van Gogh**
  * All of the pretty native widgets you want
  * Less of those pesky ears!!
  * You wanted modern native widgets for all your favorite page builders, and we are here to deliver.
* **Native widgets for:**
  * **Gutenberg** - For when *blocks* are your thing
  * **Divi Builder** - Fancy style, drag and drop, and now the world's fastest video
  * **Elementor** - Adding the best video is now elemental my dear Watson
  * **Beaver Builder** - Chuck slow wooden, video players out the window. And upgrade your video to the player that will make you say *dam*
* **Automatic Vimeo Import** - All widgets allow for simple import of your legacy Vimeo content. This is of course in addition to our existing support for YouTube, Amazon S3, Media Library, and more!!
* **Easier to find Settings Panel** - If you ever forgot where to configure your account, we feel you. We always lost track of where the settings were at. No more searching in menus for settings. Now it's front and center in your WordPress Admin

= 1.2.1 =
* Awesome Color Picker for video player color customization now in settings

= 1.2.0 =
* Significantly increased Lighthouse & Pagespeed scores with our enhanced embed engine
* Extreme Video Theme Optimization - Automatically optimize and accelerate your theme's background videos. Never face slow loading video again

= 1.1.7 =
Bug fixes

= 1.1.4 =
Adds widgets for standard WP editor, Beaver Builder, Elementor, and KingComposer

= 1.0.2 =
Moves scripts from body to head

= 1.0.1 =
Minor link updates

= 1.0 =
Initial version

== Upgrade Notice ==

= 2.5.2 =
This update switches sites on Legacy to Stable. Sites on Beta stay on Beta. To go back to the classic player, set Player → Version to Legacy.

= 2.5.1 =
Fixes videos with player controls turned off that could not be started, and fixed-size videos that stuck out of narrow columns. Also fixes several settings-screen problems on phones and tablets. Recommended for everyone on 2.5.0.

= 2.5.0 =
Adds SmartVideo to eight more page builders, including WPBakery, Visual Composer and Oxygen 6, plus WooCommerce product videos and your own caption files. Also brings call-to-action overlays to more builders and a dark mode for the settings screen. Recommended for everyone.

= 2.4.8 =
Fixes media uploads from the Elementor editor and the Customizer, which failed with "Missing or invalid upload ID." while Upload Acceleration was on. Recommended for sites that use Upload Acceleration.

= 2.4.7 =
Fixes Gutenberg videos that stopped loading after 2.4.6 when a block's saved video address differed from its block settings. Also hides widget setup messages from visitors and serves right-to-left stylesheets. Recommended for everyone on 2.4.6.

= 2.4.6 =
Restores validation for older SmartVideo blocks, repairs sanitized video sources, and preserves saved playback choices in Gutenberg and Elementor. Also percent-encodes quotes and closing brackets during Classic editor URL insertion, without changing URL sanitization. Updating is recommended.

= 2.4.5 =
Fixes a security issue where shortcode `overlay_text` and `overlay_url`, and block CTA text and link fields, could carry markup that ran in visitors' browsers on sites using the new player. Updating is recommended.

= 2.4.4 =
Stops WordPress's HTML filter deleting SmartVideos when a page is saved without full editing permissions, and makes pages that already lost their video play again automatically - no re-saving needed. Recommended for everyone.

= 2.4.3 =
Restores the SmartVideo block's editor preview, which showed as an empty space on current WordPress versions. Published pages were unaffected. Recommended for everyone on 2.4.x.

= 2.4.2 =
Extends the 2.4.1 vertical-video fix to embeds saved earlier, so correcting a Shorts link no longer means rebuilding the block. Removes the `[smartvideo]` shortcode's raw data-swarm-setup attribute, which WordPress could not pass through intact; the same attribute on a hand-written `<smartvideo>` tag still works. Quiets PHP 8.4 deprecation notices. Recommended for everyone on 2.4.x.

= 2.4.1 =
Fixes vertical videos (like YouTube Shorts) rendering squeezed inside a widescreen frame. Recommended for everyone.

= 2.4.0 =
The new, faster player arrives as an opt-in — your site stays on the classic player until you switch under Player → Version. Adds new appearance and playback controls, per-video call-to-action overlays, and Breakdance builder support. Nothing changes on update day; recommended for all users.

= 2.3.3 =
Fixes media uploads failing on hosts with a read-only plugin folder, large uploads being saved damaged alongside other upload plugins, and some saved YouTube links no longer playing. Recommended for everyone running 2.3.0 or later.

= 2.3.2 =
Completes the 2.3.1 fix for sites that were deactivated before updating, where videos could still be missing. Recommended if you deactivated the plugin before updating, or if videos are still not appearing on 2.3.1.

= 2.3.1 =
Fixes videos appearing small, empty, or not loading after the 2.3.0 update. If you rolled back to 2.2.2, you can safely update. Recommended for everyone running 2.3.0.

= 2.3.0 =
Adds Video SEO schema markup, security hardening (REST settings sanitization, kses scope tightening, Vimeo transient validation), and cache plugin compatibility improvements. Recommended for all users.

= 2.2.0 =
Major release: Divi 5 and Bricks Builder support, conditional script loading overhaul, modernized settings UI, Gutenberg block improvements, per-page disable, security fixes. Recommended for all users.

= 1.2.1 =
* Awesome Color Picker for video player color customization now in settings

= 1.2.0 =
* Significantly increased Lighthouse & Pagespeed scores with our enhanced embed engine
* Extreme Video Theme Optimization - Automatically optimize and accelerate your theme's background videos. Never face slow loading video again

= 1.1.7 =
All users of 1.1.4 should upgrade.

= 1.1.4 =
You should upgrade if you want more control over video parameters, you are using non-YouTube videos, or you are using Beaver Builder, Elementor, or KingComposer.

= 1.0.2 =
You should upgrade if you are experiencing visible delays in the conversions from standard video tags/YouTube to SmartVideo.

= 1.0.1 =
You should upgrade only if you have not signed up for a Swarmify account.

= 1.0 =
You should upgrade from no plugin if you want to accelerate your videos, of course :)
