# Changelog

All notable changes to the Xophz Magic Hat theme are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2026-12-24]

### Changed
- **Slim cookie notice on phones (`assets/css/consent-banner.css`, `inc/class-magic-hat-consent-banner.php`, #8140)**: up to 600px wide, the notice is a bar along the bottom edge with one short sentence and one row of buttons. The choices are the same, and wider screens keep the full notice. Test: `tests/consent-banner.test.mjs`.
- **Cookie notice styles are printed in the page (`inc/class-magic-hat-consent-banner.php`, #8141)**: theme files are cached for years without a version in their address, so the slim notice did not reach visitors as a separate stylesheet.

### Fixed
- **Opening section fits very small phones (`inc/hero.php`, #8145)**: its columns could not go below 320px (300px in the second layout), so text was cut off and the page slid sideways on screens narrower than about 368px. Test: `tests/hero-small-phones.test.mjs`.
- **Theme files carry Magic Hat's own version (`xophz_magic_hat_version()`, #8143)**: under a child theme they carried the child's version, and the fonts and canvas files a fixed 1.0.0, so browsers and Cloudflare kept old copies after an update. Test: `tests/asset-versions.test.mjs`.
- **Phone headers fit the screen (`assets/css/header-footer.css`, #8142)**: in header styles that keep the button beside the menu button, such as Aurora, a long site name pushed the menu button off the screen. Up to 600px wide the button moves to the menu drawer, which already had it, and a long name wraps.
- **Hall pages no longer answer 404 (`inc/class-magic-hat-app-mode.php`, #8126)**: `/pacts`, `/sprints`, a single Pact, `/forge`, `/works` and `/gods` opened fine but were sent with a "not found" status, which hurts link previews and search. Test: `tests/hall-routes.test.mjs`.

## [2026-12-23]

### Added
- **Child themes can ship their own App Mode bundle (`inc/class-magic-hat-app-mode.php`, `app-shell.php`, #8091)**: five filters, `magic_hat_app_bundle`, `magic_hat_app_icons`, `magic_hat_app_webmanifest`, `magic_hat_app_boot_data` and `magic_hat_app_shell_template`. Without a child theme everything resolves to this theme's own files, as before. The Hall of the Gods child theme (`xophz-hall-of-the-gods`) uses them.

## [2026-12-21]

### Added
- **Forum signatures (`assets/app`, #8086)**: Members write a two-line signature in the profile editor, with a preview, and it shows under each of their forum posts. Links in it are clickable. It needs the Bulletin Board plugin's signature field.
- **Character screen (`assets/app`, #8082)**: Profiles, your own and other members', are now one JRPG-style status screen with STATUS, EQUIP, TECHS and LOG tabs, real attributes from the XP plugin, arrow-key menus and count-up numbers. Compare shows how you stack up on each stat.
- **Install panel (`assets/app`, `assets/icons`, `inc/class-magic-hat-app-mode.php`, `app-shell.php`, #8076)**: The Hall has a panel that installs the site as an app, with manual steps for browsers that give no install prompt. Every member sees it once at the top of the right column, and closing it sticks. The app now has its own 192px, 512px, maskable and Apple icons.
- **In-app signup (`inc/class-magic-hat-signup.php`, `inc/class-magic-hat-turnstile.php`, `inc/class-magic-hat-app-mode.php`, `functions.php`, #8074)**: The Hall login panel has a Sign Up view, so visitors no longer leave the app for `wp-signup.php`. `POST magic-hat/v1/auth/register` runs WordPress's own network signup validation, including WP Defender's Turnstile check, and WordPress sends its usual activation email. It refuses when the network's registration setting does not allow new users.

### Changed
- **Character screen look (`assets/app`, #8085)**: The screen uses the Hall's own section style, like the board directory. The panel's metal shows through, with no blue gradient fills.
- **Avatars, numbers and frames (`assets/app`, #8080, #8081)**: Avatars show whole, never cropped into a circle. Every number on screen follows the viewer's locale (20,925, not 20925). Panel edges are darker gunmetal instead of bright trim.

### Fixed
- **The Hall could not be installed (`inc/class-magic-hat-app-mode.php`, #8076)**: The live host answers missing `.js` and `.json` URLs with its own 404, so the manifest and service worker never loaded. They are now served from `/magic-hat.webmanifest` and `/magic-hat-sw`. This turns on the service worker on the live site for the first time.
- **START FREE tile left the app (`assets/app`, #8075)**: The gold tile in the Gladsheim panel sent guests to `wp-login.php`. It now opens the Hall's own login and signup panel.
- **App-mode login blocked by Turnstile (`inc/class-magic-hat-turnstile.php`, `inc/class-magic-hat-app-mode.php`, `functions.php`, #8073)**: The Hall login panel now shows the Turnstile widget when WP Defender guards login, and `POST magic-hat/v1/auth/login` passes its token to Defender. Before, every sign-in failed the captcha, and WordPress reported it as "invalid application password". Application passwords no longer apply to this endpoint, and passwords containing quotes or backslashes now match.

## [2026-12-15]

### Added
- **Social Network SVG Registry & Expanded Platforms (`inc/social-networks.php`, `functions.php`, `inc/header-footer.php`, `inc/customizer/sections/section-footer.php`, `assets/css/header-footer.css`, #7984)**: Added a canonical `mh_get_social_networks()` registry with crisp inline SVG brand icons for **Nextdoor**, **Yelp**, **Google Maps**, **TikTok**, and **X (Twitter)** alongside Facebook, Instagram, LinkedIn, YouTube, and GitHub; replaced legacy footer Dashicons and duplicated inline Customizer SVGs, wired `mh_get_social_theme_mod_keys()` into selective refresh, and enforced `44px` coarse-pointer touch targets on footer social buttons.

### Fixed
- **Missing Spacing Preset Tokens (`theme.json`, `assets/css/variables.css`, `style.css`, #7989)**: Defined missing `0` (`0px`), `5` (`1.25rem`), and `10` (`2.5rem`) spacing presets in `theme.json` and matching `--mh-spacing-0`, `--mh-spacing-5`, and `--mh-spacing-10` custom properties in `variables.css` so Magic Wand and CTA sections (`spacing|10` / `--mh-spacing-10`) render intended vertical padding instead of collapsing to `0px`.
- **Consent Banner Color Tokens (`assets/css/consent-banner.css`, #7977)**: Replaced stale undefined variables (`--mh-color-surface`, `--mh-color-text`, `--mh-color-accent`) with canonical Magic Hat tokens (`--mh-color-main`, `--mh-color-section`, `--mh-color-text-heading`, `--mh-color-text-main`, `--mh-color-text-inverse`, `--mh-color-cta-base`, `--mh-color-link`, `--mh-color-brand-base`, `--mh-color-border-base`), added dynamic WCAG button contrast (`color(from ... xyz)` and `contrast-color()`), themed preference checkboxes via `accent-color`, and enforced `44px` coarse touch targets so the cookie banner always matches each site's palette and remains readable.

## [2026-12-10]

### Added
- **Multi-Level Submenu Support (`inc/header-footer.php`, `assets/css/header-footer.css`)**: Raised header/mobile nav depth from `2` to `4` (including recursive submenu rendering in `mh_render_split_nav_items()`), raised footer column nav depth from `1` to `3`, and added desktop level 2+ flyout positioning (with horizontal hover bridge, right-chevron indicator, and right-edge viewport flip), nested mobile drawer indentation, and nested footer sub-list styling so sub-child categories are navigable by users and crawlable by search engines.

## [2026-12-03]

### Fixed
- **Consent Banner Policy Link Guard (`inc/class-magic-hat-consent-banner.php`)**: Guarded Privacy Policy and Cookie Policy link rendering via `resolve_policy_url()` (`get_privacy_policy_url()` and published `get_page_by_path()` checks with `magic_hat_privacy_policy_url` / `magic_hat_cookie_policy_url` filters) so unpublished or missing policy pages no longer emit 404 hrefs in the site footer.

## [2026-12-01]

### Fixed
- **Root Horizontal Padding for Block & WooCommerce Pages (`theme.json`, `templates/page.html`, `assets/css/page-layout.css`, #7924)**: Defined `styles.spacing.padding` (`left`/`right: clamp(1rem, 4vw, 2rem)`) in `theme.json` so `useRootPaddingAwareAlignments: true` populates `--wp--style--root--padding-left/right` on `.has-global-padding` across standard and WooCommerce block templates (`page-cart`, `page-checkout`, `archive-product`, `single-product`) while keeping `alignfull` sections edge-to-edge; removed redundant `width:100%` from `<main>` in `templates/page.html`; restored container padding for classic `.woocommerce-page .mh-content-container.mh-layout-no_sidebar`.

## [2026-11-27]

### Added
- **Full-Width Page Block Template (`templates/page-full-width.html`, `theme.json`)**: Registered `Full Width (No Title)` (`page-full-width`) custom template for pages using `mh-front-page-main` and `default` post-content layout so full-bleed subpages render at 100% width without the constrained title wrapper.

### Changed
- **Global Content & Page Layout Width (`theme.json`, `templates/page.html`, #7876)**: Widened `settings.layout.contentSize` from `840px` to `1280px` and `wideSize` from `1340px` to `1440px`, and added `align: "full"` to `<main>` and `wp:post-content` in `templates/page.html` so standard pages and sections are no longer clamped to `840px`.

### Fixed
- **Default Contact menu placeholder removal (`functions.php`, #7869)**: Replaced placeholder `+1 (234) 567-890` and `hello@youmeos.com` items with `x@mycompassconsulting.com`.

## [2026-11-26]

### Added
- Magic Hat App Mode (`inc/customizer/sections/section-app-mode.php`, `inc/class-magic-hat-app-mode.php`, `app-shell.php`, `functions.php`): Added Customizer `Site Mode` (`Classic` | `App`, default `Classic`) under Brand Settings > App Mode, registered the `realms` menu location, added `GET /wp-json/magic-hat/v1/resolve` with safe relative `restPath` validation, and added `app-shell.php` with SSR first paint, `window.__MAGIC_HAT__` boot JSON, dynamic PWA manifest (`/magic-hat-manifest.json`), and scoped service worker delivery (`/magic-hat-sw.js` with `Service-Worker-Allowed`).

## [2026-10-10]

### Security
- Gemini key out of the URL (`inc/class-magic-hat-ai-architect.php`): the direct Gemini REST call sends the key in the `x-goog-api-key` header instead of a `?key=` query parameter, so it cannot land in provider, proxy or HTTP debug logs.
- One credential resolver (`inc/class-magic-hat-connectors.php`): the Google, Anthropic, OpenAI, OpenRouter and Ollama endpoint settings all resolve through `Magic_Hat_Connectors::get_key()`, which reads only the connector's declared env var, constant and option. The hand-rolled constant, `getenv`, `$_ENV` and option tiers are deleted, including the `GEMINI_API_KEY` names and the AiClient registry read.
- New connectors `openrouter_api_key` and `ollama_url` register on `wp_connectors_init`, so they appear under Settings > Connectors. Google, Anthropic and OpenAI use the core connectors.

## [2026-09-23]

### Added
- Page Builder Customizer Save Fallback (`inc/customizer/sections/section-page-builder.php`): Added `mh_sync_sections_on_save()` hooked to `customize_save_after` to ensure `mh_page_sections` theme mod is synchronized to front page post meta upon Customizer publish when the Magic Wand plugin is absent.

## [2026-09-21]

### Changed
- Hero Mobile Phone iFrame Mockup Dimensions and Ratio (`inc/hero.php`, `assets/css/sections/hero-overlap.css`, `assets/js/customizer-preview-header-footer.js`): Expanded phone mockup maximum width from 340px to 400px (providing 376px inner screen width) and updated default screen aspect ratio to 9:16 with 500px min-height, eliminating cramped text layouts and vertical distortion.
- Hero Vertical Top Padding Reduction (`inc/hero.php`, `assets/css/sections/hero-overlap.css`): Reduced top padding from 60px down to 20px when the iframe preview is active (`.mh-hero-has-iframe .mh-hero-split-grid`) and to 28px in centered layout, ensuring the phone frame remains above the fold.

### Added
- Wide Phone Apps Iframe Slider Section (`assets/css/sections/phone-slider.css`, `assets/js/phone-slider.js`, `patterns/phone-slider.php`, `functions.php`): Added a dedicated modular page section for showcasing mobile phone applications. Features realistic smartphone hardware bezels with obsidian chassis styling, top speaker notch, volume and power buttons, glass glare overlays, and borderless responsive iframes. Configured in wide phone aspect ratio (4:3) with smooth track transitions, previous and next navigation buttons, dot pagination, and touch or keyboard accessibility.
- Customizer Phone Aspect Ratio Selector (`inc/hero.php`, `assets/js/customizer-preview-header-footer.js`): Added `mh_hero_phone_ratio` control with selective refresh and live postMessage synchronization, supporting 9:16 (Wider Mobile), 9:17 (Modern Mobile), and 9:19.5 (Tall Slender).

## [26.9.11] - 2026-09-07

### Added
- Hero App iFrame Padded Card Border and Phone Ratio (`inc/hero.php`, `assets/css/sections/hero-overlap.css`, `assets/js/customizer-preview-header-footer.js`): Enhanced hero iframe mockup presentation with a dark padded card frame border matching the showcase card style. Removed raw browser iframe borders, enforced 9:19.5 mobile phone aspect ratio with 560px min-height, added flex centering in split and centered hero layouts, excluded phone mockup elements from in-canvas contenteditable mode, and added live `wp.customize` postMessage synchronization for `mh_hero_iframe_url`.
- Customizer Footer Navigation Menu Selector (`inc/customizer/sections/section-footer.php`, `inc/header-footer.php`, `assets/css/header-footer.css`, `assets/js/customizer-preview-header-footer.js`): Added `mh_footer_menu` setting and select control in Customizer Footer Settings with selective refresh. Users can choose any user-created navigation menu or default to theme location fallbacks (Primary, Footer 1, Footer 2, Footer 3, Footer 4). Implemented `mh_render_footer_nav_menu()` helper to dynamically render WordPress menus across all 20 footer archetypes, replacing hardcoded static links in terminal, status, and colophon layouts while preserving horizontal flex alignment and list resets.
- Hero Mobile Phone iFrame Mockup Option (`inc/hero.php`, `assets/css/sections/hero-overlap.css`): Added `mh_hero_media_type` (`image` vs `iframe`) and `mh_hero_iframe_url` controls to Customizer Front Page Hero settings and selective refresh. Embedded an interactive 9:19.5 mobile phone mockup frame with speaker notch, front camera lens, sensor, screen, and home indicator. Implemented responsive styling to automatically hide the mobile phone iframe mockup and media container on screens 768px and smaller.
- Transparent Hero Background Option (`inc/hero.php`): Added `transparent` choice to `mh_hero_bg_type` in the Customizer Front Page Hero controls and render template, allowing background canvas animations and global body gradients to display cleanly through the hero section without solid surface interference.
- 20 Bespoke Header Archetypes (`inc/header-footer.php`, `inc/customizer/sections/section-header.php`, `assets/css/header-footer.css`, `assets/js/customizer-preview-header-footer.js`, `assets/js/customizer-layout-modal.js`): Expanded header layouts to 20 unique archetypes. New additions include:
  - Console App Header (`app_header`): Developer console bar with workspace environment pill, live notification beacon, and user menu action.
  - Mega Menu Directory (`mega_menu_bar`): Enterprise directory navigation with section indicators, sales telephone link, and action CTA.
  - Center Feature Badge (`badge_highlight`): Centered glowing launch announcement badge pill flanked by primary navigation and conversion CTA.
  - Direct Contact Telephone (`contact_tel`): Emergency utility bar with telephone hotlink, live status beacon, and booking button.
  - Store and Live Cart (`ecommerce_cart`): E-commerce navigation bar with currency and region selector, live shopping bag counter badge, and checkout button.
  - Documentation Subnav (`docs_subnav`): Two-tier technical header with version selector pill, docs breadcrumb trail, and GitHub star counter badge.
  - Vertical Sidebar Dock (`vertical_sidebar`): Left-aligned vertical dock rail for web applications with vertical icons, links, and avatar action.
  - Aurora Glass Ribbon (`glass_blur_gradient`): High-end translucent glassmorphic bar with ambient aurora gradient glow and frosted backdrop filter.
  - Social Creator Bar (`social_prominent`): Creator header prioritizing social channel buttons, subscriber follower count badge, and newsletter action.
  - Swiss Monospace Grid (`minimal_underline`): Architectural Swiss graphic design layout with clean uppercase monospace labels and crisp line dividers.
- 20 Bespoke Footer Archetypes (`inc/header-footer.php`, `inc/customizer/sections/section-footer.php`, `assets/css/header-footer.css`, `assets/js/customizer-preview-header-footer.js`, `assets/js/customizer-layout-modal.js`): Expanded footer layouts to 20 unique archetypes (400 total header and footer combinations). New additions include:
  - Mobile App Showcase (`app_download`): Footer with native App Store and Google Play download badges alongside interactive QR code scan card.
  - Trust and Compliance Badges (`award_trust`): Enterprise security credentials with SOC-2 Type II, ISO 27001, HIPAA, and 256-Bit SSL trust cards.
  - Interactive CLI Terminal (`developer_terminal`): Developer console footer with interactive copyable terminal command line and live latency ping monitor.
  - Store Care and Payment Rails (`ecommerce_store`): E-commerce footer with payment method badges (Visa, Mastercard, Amex, Apple Pay) and customer care highlights.
  - Multi-Location HQ Cards (`contact_cards`): Global office directory cards for San Francisco, London, Tokyo, and Cyberspace with local time clocks.
  - Manifesto Quote Display (`editorial_quote`): High-impact display manifesto quotation card with author attribution above minimalist legal navigation.
  - Live System Status Beacon (`status_incident`): Real-time platform operational health panel with 99.998% uptime badge and direct link to status dashboard.
  - Accordion FAQ Panel (`interactive_faq`): Integrated collapsible FAQ question drawer panel for rapid objection handling before user navigates away.
  - Podcast and Audio Player (`podcast_media`): Rich media footer spotlighting latest podcast episode with play controls, audio wave bars, and streaming links.
  - Swiss Monospace Colophon (`minimal_colophon`): Swiss editorial colophon with typographic specifications, coordinates, timestamp, and legal navigation columns.
- Customizer Layout Library 40-Template Catalog (`assets/js/customizer-layout-modal.js`): Added 20 new handcrafted vector SVG wireframes for all new archetypes, updated catalog count badges to 40 total templates (20 headers, 20 footers), and aligned preview canvas mockups.
- Standard WordPress Page Layout and Sidebar Architecture (`inc/page-layout.php`, `functions.php`, `page.php`, `front-page.php`, `index.php`, `inc/customizer/sections/section-page-builder.php`, `assets/css/page-layout.css`):
  - Aligned theme architecture with WordPress industry standards (Astra, GeneratePress, Kadence), completely decoupling the masthead (`header.php`) and colophon (`footer.php`) from page layout and sidebars.
  - Registered standard dynamic widget areas `mh-sidebar-left` (Left Sidebar) and `mh-sidebar-right` (Right Sidebar) in `functions.php`.
  - Created `inc/page-layout.php` providing layout query helpers (`mh_get_page_layout`, `mh_has_left_sidebar`, `mh_has_right_sidebar`, `mh_render_sidebar`, `mh_get_content_container_classes`).
  - Added Page Layout selector (`no_sidebar`, `left_sidebar`, `right_sidebar`, `three_column`) and desktop sidebar width slider to Customizer `🪄 Page Settings`.
  - Implemented scoped grid styling in `assets/css/page-layout.css` for `.mh-content-container` with zero styling hacks on `body`.
  - Added responsive mobile stacking (< 1024px) ensuring page content displays first before sidebar widgets.
  - Formatted layout 16 as App Dock Bar with high-contrast capsule navigation, live status beacon, and action dock.
  - Clean widget empty states with zero mock synthetic data, displaying direct admin links when editable.

### Fixed
- CLI Terminal Command Copy to Clipboard (`assets/js/header-footer.js`, `assets/js/customizer-preview-header-footer.js`, `inc/header-footer.php`, `functions.php`): Fixed clipboard copy failure where the button failed to write terminal text to the clipboard. Replaced asynchronous gesture-delayed fallback with synchronous in-gesture `execCommand` execution, direct `window.mhCopyCliText` button binding, parent window delegation, dynamic extraction of text from `.mh-cli-text` / `.mh-terminal-code`, and `filemtime` cache busting on script enqueues.
- Developer Terminal CLI Copy Button and Footer Hierarchy (`inc/header-footer.php`, `assets/js/header-footer.js`, `assets/js/customizer-preview-header-footer.js`): Fixed an issue where the developer terminal copy button used an inline `onclick` handler containing an arrow function (`=>`). WordPress `wptexturize` treated the `>` character as the end of the button HTML tag, texturizing subsequent code and quotes into entities (`&#8217;`, `&#8221;`) and leaving the `onclick` attribute unclosed in the browser. This caused the closing tags of the terminal card to be swallowed and appended the entire footer navigation row (brand logo, links, and copyright text) inside the copy button within the mock terminal box. Extracted clipboard copy logic into an unobtrusive event listener in `header-footer.js` with fallback support, converted the copy button to use `data-copy-text` with an explicit `aria-label`, and synchronized Customizer live preview bindings.
- In-Canvas Button Text and Link Editing (`assets/js/customizer-preview-header-footer.js`): Fixed an issue where clicking an in-canvas button opened the URL popover and immediately stole focus away from the button, blocking users from focusing or editing the button's text. Expanded `.mh-canvas-url-popover` into a dual-field button editor supporting both "Button Text" and "Target URL", eliminated aggressive focus-stealing on button click, preserved inline text caret focus on the canvas button, and enabled real-time bidirectional synchronization between in-canvas typing and overlay inputs.
- Customizer Preview Hover and Edit Style Isolation (`assets/css/header-footer.css`, `assets/js/customizer-preview-header-footer.js`): Removed bleeding `[data-mh-focus]` outline rules and `.mh-canvas-url-popover` classes from global production stylesheet `header-footer.css`. Relocated URL popover styles to `handleCss` in `customizer-preview-header-footer.js`, ensuring edit outlines and inspector popovers strictly render within the Customizer preview iframe (`customize_preview_init`) and never on live front-end pages.
- Hero and Template Inline Cursor Cleanup (`inc/hero.php`, `index.php`): Removed inline `cursor: text` and `cursor: pointer` attributes from hero headlines, subtitles, badges, and images across editorial, app, split, and video layouts. Removed static dashed outline from the main dropzone container in `index.php`.

## [26.9.10] - 2026-09-07

### Added
- 10 Bespoke Header Archetypes (`inc/header-footer.php`, `inc/customizer/sections/section-header.php`, `assets/css/header-footer.css`, `assets/js/customizer-preview-header-footer.js`, `assets/js/customizer-layout-modal.js`): Expanded header layouts to 10 unique archetypes. Added Announcement Ticker (`announcement_ticker`) featuring a top notification strip with active pill badge and direct link above the navbar, and Dual Converter (`dual_cta`) pairing a ghost login link with a high-converting primary CTA button.
- 10 Bespoke Footer Archetypes (`inc/header-footer.php`, `inc/customizer/sections/section-footer.php`, `assets/css/header-footer.css`, `assets/js/customizer-preview-header-footer.js`, `assets/js/customizer-layout-modal.js`): Expanded footer layouts to 10 unique archetypes (100 total header and footer combinations). Added 5-Column Enterprise Sitemap (`sitemap_dense`) with high-density directory columns and an active system status beacon, and Interactive Social Hub (`social_hub`) with bespoke community cards for GitHub, X, YouTube, and LinkedIn alongside an integrated newsletter form.
- In-Canvas Floating URL Popover and Direct Component Editing (`assets/js/customizer-preview-header-footer.js`, `assets/css/header-footer.css`, `inc/header-footer.php`): Implemented floating target URL inspector `.mh-canvas-url-popover` for in-canvas buttons and links (`[data-mh-btn-url]`). Users can edit button URLs directly on the canvas without sidebar navigation. Enabled `contenteditable` inline editing on Big Statement and Newsletter footer elements with live `wp.customize` postMessage synchronization.
- Layout Catalog 20-Template SVG Wireframes (`assets/js/customizer-layout-modal.js`): Added custom vector SVG wireframes for all 4 new archetypes, updated catalog count badges to 20 total templates (10 headers, 10 footers), and aligned preview canvas mockups.

### Fixed
- Hamburger Menu Alignment and Collision (`assets/css/header-footer.css`): Resolved CSS layout bug where hamburger toggle bars collided into the "Menu" text. Set explicit zero horizontal offsets, flexible shrink guards, and inline flex alignment on `.mh-hamburger-focus`, `.mh-hamburger-box`, and `.mh-hamburger-inner`.

## [26.9.9] - 2026-09-07

### Added
- Expanded Layout Archetypes (`inc/header-footer.php`, `inc/customizer/sections/section-header.php`, `inc/customizer/sections/section-footer.php`, `assets/css/header-footer.css`): Expanded theme from 4 to 8 header layouts and from 4 to 8 footer layouts (16 total modern internet archetypes). New headers include Floating Glass Island (`floating_pill`), Stacked Utility (`stacked_utility`), Inline Search and Commands (`inline_search`), and Off-Canvas Minimal (`offcanvas_focus`). New footers include Bento Grid (`bento`), Big Statement CTA (`big_statement`), Newsletter Lead-In (`newsletter_first`), and Floating Dock (`floating_dock`).
- Brand Display Mode and Logo Height Sliders (`functions.php`, `inc/header-footer.php`, `inc/customizer/sections/section-header.php`, `inc/customizer/sections/section-footer.php`): Added `add_theme_support('custom-logo')` and configurable brand display controls (`mh_header_brand_display` and `mh_footer_brand_display` with options: `both`, `logo_only`, `title_only`, `none`). Sites can now display pure image logos without redundant site title text for cleaner, modern navigation bars. Added granular logo height range sliders (`mh_header_logo_height`, `mh_footer_logo_height`, 20px-120px) controlling CSS custom properties `--mh-logo-h`.
- Customizer Layout Library Modal (`inc/customizer/controls/class-layout-picker-control.php`, `assets/js/customizer-layout-modal.js`, `inc/customizer/controls-ui.php`): Replaced layout dropdown selects with an interactive visual picker card showing the active layout and a "Browse Layouts" modal trigger button. The full-screen layout catalog features category filtering (All, Headers, Footers), real-time search filtering, SVG wireframe mockups for all 16 layouts, responsive viewport previews (desktop, tablet, mobile), and 1-click apply sync to `wp.customize`.
- Native Search with Autocomplete and Keyboard Shortcuts (`inc/header-footer.php`, `assets/js/header-footer.js`, `assets/js/customizer-preview-header-footer.js`): Implemented a zero-dependency search bar for the Inline Search header with standard WordPress `/?s=` search fallback, `⌘K` / `Ctrl+K` keyboard shortcut autofocus, and client-side menu item autocomplete indexing active navigation links.
- In-Canvas Layout Browsing (`assets/js/customizer-preview-header-footer.js`): Added a direct "Browse" button alongside the layout cycler inside the Customizer preview canvas, allowing instant modal activation from either the preview iframe or the sidebar controls.

## [26.9.8] - 2026-09-07

### Fixed
- Customizer Preview Inline Field Cursor Jumping (`assets/js/customizer-preview-header-footer.js`, `inc/hero.php`): Removed disruptive 750ms keyup debounce timer that previously committed settings mid-typing and caused selective refresh DOM destruction and caret jump to index 0. Replaced granular server-side selective refresh partials on text settings with direct `wp.customize` postMessage bindings, guaranteeing uninterrupted native typing in-canvas and instant 0ms latency updates from the sidebar.
- Style.css Header Conflict Markers (`style.css`): Removed unresolved git conflict markers and bumped theme version to 26.9.8.

## [26.5.41] - 2026-09-06

### Added
- Google AI Studio Conversational Interface (`inc/customizer/controls/class-ai-architect-control.php`, `assets/js/customizer-ai-architect.js`): Re-architected the Customizer panel into an interactive AI Studio conversational workspace. Users chat with the Architect in an active message thread, review zero-token thought process telemetry in expandable drawers, and iteratively build, modify, and refine Gutenberg layouts in real time.
- Multi-Turn Contextual Refinement (`inc/class-magic-hat-ai-architect.php`): Updated `handle_page_generation()` and `build_page_ai_prompt()` to accept existing Gutenberg blocks (`current_blocks`) and conversation context. When follow-up prompts are dispatched (such as adding pricing sections or refining headlines), Gemini performs surgical block additions and adjustments while preserving existing layout sections and circadian tokens.
- Customizer Wide Studio Mode (`inc/customizer/controls-ui.php`, `assets/js/customizer-ai-architect.js`): Added an "Expand" toggle button that smoothly widens the Customizer controls pane from 300px to 480px, providing a spacious AI Studio reading and prompt drafting workspace alongside the live preview canvas.
- Floating Live Studio HUD in Preview Canvas (`assets/js/customizer-preview-ai.js`): Injected an interactive glassmorphic HUD badge (`🪄 AI Studio: Live Synced`) inside the preview iframe that reflects live synchronization state and allows 1-click focus back to the AI Studio section.

### Changed
- HTTP 429 Quota Resiliency & Faster Timeouts (`inc/class-magic-hat-ai-architect.php`): Optimized connector execution timeouts from 45s to 20s. Added immediate detection for HTTP 429 rate limits to prevent prolonged UI delays, gracefully cascading to alternative models (`gemini-3.5-flash-lite`, `gemini-2.0-flash`) or returning clear quota guidance.
- Prioritized Post Content Injection Targets (`assets/js/customizer-preview-ai.js`): Refined container selectors to target `main.mh-front-page-main .entry-content` and `.entry-content` first, ensuring clean block insertion within the Full Site Editing front page template.

## [26.5.40] - 2026-09-06

### Added
- Auto-Publish Direct to Website (`inc/customizer/controls/class-ai-architect-control.php`, `assets/js/customizer-ai-architect.js`): Added an active "Publish directly to live website" option that defaults the target destination page to the active Front Page (`page_on_front`) and sends `action: apply_to_page`. Concurrently writes synthesized Gutenberg block trees directly to the WordPress post content in the database while live-updating the preview canvas so changes appear immediately on `http://localhost:8000/`.
- Dynamic Script Enqueue Cache Busting (`inc/customizer/controls-ui.php`, `functions.php`): Enforced `filemtime()` version query parameters on `customizer-ai-architect.js` and `customizer-preview-ai.js` alongside theme version bump to `26.9.6-804`, preventing stale browser cache execution across Customizer reloads.
- Direct Iframe DOM Injection Fallback (`assets/js/customizer-ai-architect.js`): Added immediate same-origin DOM replacement on `#mw-front-content` and `.mh-front-page-main` to ensure instant visual updates inside the preview canvas alongside postMessage channels.

## [26.5.39] - 2026-09-06

### Added
- Zero-Token Real-Time AI Thought Stream (`assets/js/customizer-ai-architect.js`, `inc/class-magic-hat-ai-architect.php`): Implemented interactive architectural telemetry and live stepped pipeline visualization in the Customizer status box. Displays intent coordinates, circadian token binding, generative block synthesis, and quantum canvas injection without incurring extra prompt or reasoning tokens. Each conjured layout in the session stores its Thought Stream for historical review.
- Server-Side Block Rendering for Live Canvas (`inc/class-magic-hat-ai-architect.php`): Passed generated Gutenberg blocks through `do_blocks()` to return `rendered_html` alongside raw `blocks_html`, ensuring Gutenberg dynamic blocks, groups, and layout classes render cleanly in the browser iframe.

### Fixed
- Customizer Live Preview Block Injection (`assets/js/customizer-preview-ai.js`): Fixed event listener desynchronization where `wp.customize.bind('mh-ai-page-rendered')` failed to receive postMessage events from the controls window. Bound to `wp.customize.preview.bind('mh-ai-page-rendered')`, added direct window method `window.mhInjectAiBlocks()`, added `wp.customize('mh_ai_generated_blocks')` setting sync, and explicitly targeted front page container `#mw-front-content` for smooth DOM replacement and scroll handling.
- Gutenberg Block Slashing in Save Endpoint (`inc/class-magic-hat-ai-architect.php`): Wrapped `post_content` in `wp_slash()` within `handle_save_page()` to prevent unslashing and JSON corruption of Gutenberg block attribute comments during database updates.

### Changed
- Section Icons and Fallback Prompt Intelligence (`inc/customizer/sections/section-ai-page-architect.php`, `inc/customizer/sections/reorder-hierarchy.php`, `inc/class-magic-hat-ai-architect.php`): Updated AI Page Architect section title to `🪄 AI Page Architect` with Magic Wand branding, and added intelligent fallback archetype prompt synthesis when the prompt vision input is left blank so the AI always generates a coherent page structure.

## [26.5.38] - 2026-09-06

### Added
- Circadian-Aware Page Generation Prompts (`inc/class-magic-hat-ai-architect.php`): Updated `build_page_ai_prompt()` and the generator system instruction with explicit rules requiring all AI-generated Gutenberg layouts to use semantic design tokens (`has-surface-body-background-color`, `has-brand-base-color`, `has-text-heading-color`, `var(--mh-color-*)`) instead of static hex colors, ensuring all generated blocks seamlessly adapt to the 24-hour astronomical circadian lighting curve.

## [26.5.37] - 2026-09-06

### Changed
- Overlapable Four Boxes Gutenberg Column Support (`assets/css/sections/hero-overlap.css`): Added `.mh-section-overlap-four-boxes .wp-block-columns` selector to apply card background, border, border radius, box shadow, and flexbox grouping to native Gutenberg column blocks alongside legacy `.about-four-boxes-innerrow` markup.

## [26.5.36] - 2026-09-06

### Added
- Golden Hour Twilight Color Architecture (`inc/stylebook-template.php`, `inc/class-magic-hat-ai-architect.php`): Upgraded the AI system prompt and token generator to establish Twilight mode as an intentional, high-chroma Golden Hour chromatic bridge (warm atmospheric dusk surfaces with Lightness 18-28%, radiant sunset amber/gold/coral Brand and CTA accents, and warm ivory text). This resolves the "muted / muddy middle" problem during continuous OKLCH circadian interpolation between Light and Dark.
- Smart Model Cascading for Color Conjuring (`inc/class-magic-hat-ai-architect.php`): Implemented resilient model cascading in `handle_palette_generation`, attempting preferred smart reasoning models (`gemini-3.1-pro-preview`, `gemini-pro-latest`) before gracefully cascading to `gemini-3.8-flash` and `gemini-3.7-flash` when encountering rate limits or quota boundaries.
- Instant Stylebook CSS Hydration (`inc/stylebook-template.php`): In `applyPaletteToCustomizer()`, immediately injects updated CSS custom properties directly onto `:root` and triggers the daylight slider recalculation for instantaneous visual feedback without waiting on Customizer iframe reloads.

### Changed
- Canonical Default Twilight Tokens (`inc/customizer/helpers.php`): Refreshed default canonical tokens in `mh_get_color_definitions()` to provide a true Golden Hour Twilight palette with warm dusk indigo-bronze surfaces (`#181524`, `#221d33`), radiant sunset amber CTA (`#f59e0b`, `#fbbf24`), and warm golden ivory text (`#fef3c7`).
- Procedural Fallback Synthesis (`inc/class-magic-hat-ai-architect.php`): Upgraded `generate_procedural_palette()` to parse prompt keywords (purple, royal, luxury, green, emerald, starship) and generate authentic Golden Hour Twilight palettes with distinctive atmospheric dusk surfaces and warm complementary accents.

### Fixed
- Missing Twilight Export Tokens (`inc/stylebook-template.php`): Fixed `FULL_COLOR_KEYS` definition by including all 28 `_twilight` keys alongside Light and Dark keys, restoring complete 84-token palette export and import functionality.
- Circadian Slider & Mode Tab Desync (`inc/stylebook-template.php`): Updated `updateFromSlider()` to dynamically calculate the active daylight phase and synchronize the `Light`, `Twilight`, and `Dark` mode tabs as well as `window.currentEditMode` as the slider is scrubbed across the 24-hour astronomical clock. Swatch clicks now open the correct phase-specific Customizer control corresponding to what is currently visible on screen.

## [26.5.35] - 2026-09-06

### Added
- Official Google WP Connector (`WordPress\AiClient\AiClient`): Integrated the official WordPress 7.0 native AI client and `ai-provider-for-google` plugin provider in `Magic_Hat_AI_Architect`.
- Multi-Model Selection: Added support for modern Gemini models (`gemini-3.8-flash` default, `gemini-3.7-flash`, `gemini-3.6-flash`, `gemini-3.5-flash`, `gemini-3.5-flash-lite`, `gemini-3.1-pro-preview`, `gemini-flash-latest`, `gemini-pro-latest`) plus Anthropic Claude (3.7 Sonnet, 3.5 Sonnet, 3.5 Haiku) and OpenAI (GPT-4o, GPT-4o Mini, o3-mini) with dedicated selector dropdowns in Customizer AI Architect and Magic Wand editor.
- Automated Reliability Cascade: Added automatic single-attempt fallback retry from `gemini-3.8-flash` to `gemini-3.6-flash` and secondary fallback to direct Google Generative Language REST API when transient 503 capacity limits or network errors occur.

### Changed
- Comprehensive API Key Discovery: Expanded `get_api_key()` to automatically resolve keys across `GOOGLE_API_KEY`, `GEMINI_API_KEY`, environment variables, WordPress options (`connectors_ai_google_api_key`, `ai_google_api_key`, `compass_gemini_api_key`, `xophz_gemini_api_key`), `wp_get_connectors()`, and active `AiClient` default registry.
- AI Generation Timeout Filter: Implemented automatic `http_request_args` 45-second timeout override for Google API calls within `WP_AI_Client_HTTP_Client` to prevent cURL 28 timeouts during rich Gutenberg block synthesis.
- Customizer AI Architect UI: Modernized Customizer panel with connector selector, model selector, clear status indicators, and transparent warning/error feedback badges when procedural fallback occurs.
- Page Settings Section Icon (`inc/customizer/sections/section-page-builder.php` & `reorder-hierarchy.php`): Updated section icon from 🏗️ to 🪄 (Magic Wand) for cohesive theme branding.
- Page Settings Direct Section Layout (`inc/customizer/sections/section-page-builder.php`, `inc/customizer/sections/reorder-hierarchy.php`, `inc/customizer/controls/class-page-builder-control.php`): Configured Page Settings (`mh_page_builder`) as a direct root section at priority 60 to eliminate multi-level clicks. Added a native WordPress Customizer sub-navigation row (`#mh-nav-to-homepage-settings`) at the top of the section that seamlessly focuses core Homepage Settings (`static_front_page`) with automatic back navigation chaining, presenting normal page controls and active page indicator directly underneath.
- Customizer Section & Menu Emoji Sizing (`inc/customizer/controls-ui.php`): Added automatic text node parsing and MutationObserver in Customizer controls to isolate leading emojis across accordion section titles, panel headers, and navigation items into `.mh-section-emoji`, scaling them to 1.45em with subtle depth drop shadow and interactive hover scale.

### Fixed
- Procedural Fallback Default Bug: Fixed silent 404 failure caused by deprecated `gemini-2.5-flash` model endpoint that triggered unwanted fallbacks to procedural mock synthesis.

## [26.5.34] - 2026-09-06

### Added
- Dynamic Quantum Atom Gutenberg Block (`xophz-magic-hat/quantum-atom`): Registered dynamic Gutenberg block in `assets/js/editor-blocks.js` with server-side render fallback (`wp.serverSideRender`) and `save: () => null`, keeping `post_content` as the single source of truth without duplicating Vue component templates in PHP.
- PHP Dynamic Block Registration (`inc/header-footer.php`): Registered `xophz-magic-hat/quantum-atom` server-side with custom `render_callback` producing hydration markup `<x-atom-mount data-atom="..." data-props="...">` for seamless frontend client hydration by `XophzAtoms`.

### Changed
- Brand Settings Panel (`inc/customizer/sections/panel-brand-settings.php`, `inc/customizer/sections/reorder-hierarchy.php`): Transformed the top-level "General Settings" Customizer panel into "Brand Settings" (`magic_hat_brand_settings`, titled "👁️ Brand Settings") consolidating Site Identity, Site Colors, Background & Canvas, Typography, Spacing, Buttons, and Custom CSS with full backward compatibility for legacy panel callers.
- Chakra-Aligned Customizer Hierarchy (`inc/customizer/sections/reorder-hierarchy.php`, `inc/hero.php`): Reordered the Customizer into a coherent descending Crown-to-Root spatial hierarchy: Header Settings (10 - Crown), Brand Settings (20 - Third Eye with 👁️), Menu Settings (30 - Throat), Hero Settings (40 - Heart with 💚), AI Page Architect (50 - Solar Plexus), Page Settings (60 - Form/Anatomy), Shop Settings (70 - Sacral), and Footer Settings (80 - Root).
- Page Settings Panel Architecture (`inc/customizer/sections/section-page-builder.php`, `inc/customizer/sections/reorder-hierarchy.php`): Converted "🏗️ Page Settings" into a parent panel (`magic_hat_page_settings`) containing native clickable sections for "🏠 Homepage Settings" (`static_front_page`, priority 10) and "🏗️ Page Sections" (`mh_page_builder`, priority 20), cleanly relocating front page routing out of Brand Settings without arbitrary inline UI hacks.

## [26.5.34] - 2026-09-07

### Added
- Animated Canvases Expansion (`assets/js/canvases/magic-hat-canvases.js`, `assets/js/canvases/canvases-manifest.json`): Integrated 6 new generative canvas engines (`nimbus`, `helios`, `welcome-u`, `cafeteria`, `nexos`, `noosphere`), bringing total canvas suite to 27 procedural presets.
- Dynamic Canvas Manifest (`assets/js/canvases/canvases-manifest.json`): Generated compile-time JSON manifest containing complete metadata for all 27 generative canvas presets.

### Changed
- Customizer Canvas Selector Ingestion (`inc/customizer/sections/section-background.php`): Updated `mh_get_canvas_preset_choices()` to dynamically load canvas options from `canvases-manifest.json` with robust fallback defaults, establishing Single Source of Truth synchronization across Vue applets, the theme Customizer, and companion plugins.

## [26.5.33] - 2026-09-06

### Added
- Modular Section Stylesheets (`assets/css/sections/`): Created 6 decomposed category stylesheets (`hero-overlap.css`, `content-about.css`, `features-numbers.css`, `team-testimonials.css`, `cta-contact.css`, `pricing-portfolio.css`) referencing central Magic Hat design tokens (`var(--mh-color-*)`, `var(--wp--preset--*)`) with zero raw hex color codes and zero unreferenced WebGradients.
- Editor Styles for Block Sections (`functions.php`): Registered all 6 section stylesheets in `add_editor_style()` for WYSIWYG Gutenberg Site Editor parity.
- Native Gutenberg Block Pattern Styling: Configured all category stylesheets to style 100% native Gutenberg core block markup under scoped `.mh-section-*` wrapper classes.

### Changed
- Modernized Section Enqueues (`functions.php`): Replaced legacy `magic-hat-ope-sections` enqueue with dynamic iteration over the 6 modular category section stylesheets.

### Fixed
- Gutenberg Block Support in Site Editor (`assets/js/editor-blocks.js`, `functions.php`, `inc/header-footer.php`, `inc/hero.php`): Fixed issue where Gutenberg Site Editor displayed "Your site doesn't include support for the block" error for `xophz-magic-hat/header`, `xophz-magic-hat/hero`, and `xophz-magic-hat/footer`. Created dedicated block editor script registering all three dynamic block types in Gutenberg runtime (`wp.blocks.registerBlockType`) with `wp.serverSideRender` support. Enqueued editor script and styles via `enqueue_block_editor_assets` and linked `editor_script` in PHP block registrations.

### Removed
- Monolithic Stylesheet Purge: Permanently removed the 5,307-line legacy monolith `assets/css/one-page-express-sections.css`.

## [26.5.32] - 2026-09-06

### Changed
- Hero Template Clean Restoration (`inc/hero.php`, `inc/customizer.php`): Restored hero template to standard surface card layout, eliminating full-bleed site logo background coverage and bottom separator SVGs.

### Removed
- Purged Alien Stock Photos and Separator Assets: Removed `assets/images/` and `assets/separators/`, preserving pure design token styling.

## [26.5.31] - 2026-09-06

### Added
- Accordion Toggle Control (`inc/customizer/controls/class-accordion-control.php`): Introduced `Magic_Hat_Accordion_Toggle_Control` enabling collapsible groups inside Customizer sections.
- General Settings Panel (`inc/customizer/sections/panel-general-settings.php`): Registered unified `magic_hat_general_settings` parent panel consolidating Site Identity, Homepage Settings, Site Colors, and design system sections.

### Changed
- Customizer Hierarchy Streamlining (`inc/customizer/sections/reorder-hierarchy.php`): Consolidated top-level navigation into a 7-item spatial structure: Header (10), General Settings (20), Shop Settings (30), Menu Settings (40), Hero (50), Page Settings / AI Architect (60 / 65), and Footer (70).
- Accordion Site Colors Section (`inc/customizer/sections/section-site-colors.php`): Converted Site Colors from a standalone top-level panel into a streamlined section inside General Settings with 8 collapsible accordion rows (Schedule Mode, Brand, Action CTA, Links, Text, Surfaces, Borders, Status, Editor Settings).
- Design System Sections Reparenting (`inc/customizer/sections/section-*.php`): Reparented Background, Typography, Spacing, Buttons, and Custom CSS into the General Settings panel.
- Controls UI Accordion Interactions (`inc/customizer/controls-ui.php`): Added accordion header CSS styling and animated toggle folding handlers with accessibility aria-expanded support.
- Stylebook Deep-Linking Updates (`inc/stylebook-template.php`): Updated Colors navigation target to `magic_hat_colors` and expanded panel checks for `magic_hat_general_settings`.

### Fixed
- Page Sections JSON Sanitization (`inc/customizer/sections/section-page-builder.php`): Replaced `sanitize_text_field` on the `mh_page_sections` Customizer setting with safe JSON validation. `sanitize_text_field` stripped newlines and corrupted multiline item lists (such as pricing features); the custom validator verifies valid JSON arrays while preserving item formatting.
- Accordion Child DOM Resolution (`inc/customizer/controls-ui.php`): Resolved accordion collapse failure by switching child control resolution to jQuery `nextUntil('.customize-control-mh_accordion_toggle')`. WordPress core `WP_Customize_Color_Control` ignores `input_attrs`, causing selector lookups to fail. Also added focus detection to auto-expand accordion groups on deep-link.
- Accordion Initial Fold State (`inc/customizer/sections/section-site-colors.php` & `inc/customizer/controls-ui.php`): Configured all 8 color accordion groups to start closed by default (`is_open => false`) and added default folded CSS rules on child controls, eliminating initial expansion and flash of uncollapsed content.

## [26.5.30] - 2026-09-06

### Changed
- Customizer Page Sections Transport (`inc/customizer/sections/section-page-builder.php`): Switched `mh_page_sections` setting transport from `refresh` to `postMessage`, preventing jarring full-page iframe reloads during section customization and content saves.

### Fixed
- Debounced Keyup Text Saving (`assets/js/customizer-preview-header-footer.js`): Added 750ms keyup debounce delay to inline text editing (`[data-mh-focus]`), preventing instantaneous saves and partial re-renders from interrupting typing mid-word. Implemented caret offset tracking and automatic restoration across selective refresh cycles.
- In-Canvas Inline Text Focus Retention (`assets/js/customizer-preview-header-footer.js`): Prevented `[data-mh-focus]` click handlers from unconditionally stealing browser focus and forcing sidebar control focus on direct text element clicks. In-place content editing now retains focus directly within the preview canvas, reserving sidebar navigation for Shift-click interactions or explicit settings buttons.

## [26.5.29] - 2026-09-06

### Changed
- Customizer Anatomical Reordering (`inc/customizer/sections/*` & `inc/hero.php`): Reordered Customizer sections and panels to model the website as a person from head to toe with the Hat on top (`🎩 Header Settings` at priority 10) and Boots anchoring the bottom (`🥾 Footer Settings` at priority 100).
- Section Hierarchy Priorities: Standardized priorities across standard and late hooks: Header Settings (10), Site Identity (15), Homepage Settings (20), Shop Settings (25), Menu Settings (30), Hero Settings (35), Page Settings (40), AI Page Architect (45), Site Colors (50), Site Styles (55), and Footer Settings (100).
- Stylebook Customizer Toggle Icon (`inc/customizer/controls-ui.php`): Changed the `#mh-toggle-sb` header shortcut button icon from `🎩` to the open book `📖`, resolving visual conflict with Header Settings.
- Section Nomenclature (`inc/customizer/sections/section-page-builder.php` & `reorder-hierarchy.php`): Renamed "🏗️ Page Builder" to "🏗️ Page Settings".

### Fixed
- Tracking Script Fallback Stubs (`inc/customizer/helpers.php`): Added early safe fallback definitions for `window.rdt` and `window.snaptr`, eliminating uncaught "Function rdt not implemented" and "Function snaptr not implemented" errors from WooCommerce tracking plugins in development and ad-blocker environments.

## [26.5.28] - 2026-09-06

### Added
- Visual Identity Refresh (`screenshot.png`, `icon.svg`, `icon.png`): Replaced legacy crude graphics with modern starship-aesthetic theme screenshot showcase (Concept A FSE dashboard card with circadian wave and glowing insignia) and circular vector emblem logo (Option 3 with glowing neon cyan ring, crescent moon buckle, and transparent perimeter).

### Changed
- Quantum Customizer Architecture Refactoring (`inc/customizer.php` & `inc/customizer/*`): Refactored monolithic 2,167-line Customizer file into a clean 63-line Table-of-Contents entrypoint delegating to an isolated, modular `inc/customizer/` capsule.
- Dedicated Customizer Controls (`inc/customizer/controls/*`): Extracted `Magic_Hat_Range_Slider_Control`, `Magic_Hat_Font_Control`, `Magic_Hat_AI_Architect_Control`, `Magic_Hat_Page_Builder_Control`, and `Magic_Hat_Group_Title_Control` into dedicated class files strictly under 185 lines each.
- Modular Panels and Sections (`inc/customizer/sections/*`): Decomposed section registration across single-responsibility modules: AI Page Architect, Page Builder, Site Styles panel, Site Colors panel (with dedicated sub-sections), Background & Canvas, Typography, Spacing, Buttons, Header, Footer, and Hierarchy Reordering.
- Dedicated CSS, UI Scripts, Circadian, and Canvas Engines (`inc/customizer/*`): Extracted runtime subsystems into `css-generator.php`, `controls-ui.php`, `circadian.php`, and `ambient-canvas.php`, achieving 100% compliance with file line limits (all files under 300 lines) with zero regressions to Customizer settings or identifiers.
- Restored Dedicated Site Colors Panel (`inc/customizer/sections/panel-site-colors.php` & `inc/stylebook-template.php`): Maintained "🎨 Site Colors" as its own top-level Customizer panel with its full set of individual sub-sections intact, ensuring seamless Stylebook navigation and preview synchronization.

### Removed
- Redundant Customize Submenu (`functions.php`): Removed `xophz_magic_hat_add_customize_menu()` manual registration of `customize.php` under Appearance, eliminating duplicate Customize entries in WP Admin.

## [26.5.27] - 2026-09-05

### Changed
- Core Customizer Nomenclature and Icons (`inc/customizer.php`): Renamed Menus to "🧭 Menu Settings" and assigned dedicated emojis across all core top-level items including "🆔 Site Identity" and "🏠 Homepage Settings" with persistent late adjustment overrides.

## [26.5.26] - 2026-09-05

### Added
- Custom Background Image Support (`inc/customizer.php`): Introduced "Custom Background Image" mode with full image upload control, sizing options (cover, contain, auto), repeat/tile settings, alignment positioning, parallax/fixed scroll toggle, and fallback background color.

### Changed
- Refreshed Customizer Emojis (`inc/customizer.php`): Updated Site Styles to use artist emoji (🧑‍🎨 Site Styles), Site Colors to use palette emoji (🎨 Site Colors), and Site Background & Canvas to use frame emoji (🖼️ Site Background & Canvas).

## [26.5.25] - 2026-09-05

### Changed
- Customizer Menus Priority (`inc/customizer.php`): Set `nav_menus` panel priority to 115 across standard registration and late adjustments hooks, placing Menus after Footer Settings in the hierarchy.

## [26.5.24] - 2026-09-05

### Changed
- Contextual Background Controls Visibility (`inc/customizer.php`): Added `active_callback` helpers (`mh_is_bg_mode_solid`, `mh_is_bg_mode_gradient`, `mh_is_bg_mode_canvas`) and client-side reactive bindings ensuring solid, gradient, and animated canvas controls only display when their corresponding Background Mode is active.

## [26.5.23] - 2026-09-05

### Changed
- Standardized Customizer Appearance (`inc/customizer.php`): Removed custom dark gradient background and colored borders from `Site Styles`, restoring 100% native WordPress Customizer styling uniformity across all sidebar items.
- Native Nested Hierarchy for Site Colors (`inc/customizer.php` & `inc/stylebook-template.php`): Converted "🎭 Site Colors" into a native Customizer section (`magic_hat_colors`) nested directly inside "🎨 Site Styles" with clean category headings (`Magic_Hat_Group_Title_Control`), eliminating the orphaned top-level row and removing obsolete DOM manipulation scripts.

## [26.5.22] - 2026-09-05

### Added
- Site Styles Parent Panel (`inc/customizer.php`): Created unified "🎨 Site Styles" parent panel (priority 30) grouping Site Background & Canvas, Typography, Spacing & Layout, Buttons, and Additional CSS.
- Nested Site Colors Sub-Panel (`inc/customizer.php`): Implemented seamless nested panel navigation embedding "🎭 Site Colors" inside Site Styles with smooth back navigation.

### Changed
- Reordered Top-Level Customizer Hierarchy (`inc/customizer.php` & `inc/hero.php`): Consolidated top-level navigation into 10 clean areas: AI Page Architect (10), Site Identity (20), Site Styles (30), Homepage Settings (40), Shop Settings (50), Menus (60), Header Settings (70), Hero Settings (80), Page Builder (90), Footer Settings (100).

## [26.5.21] - 2026-09-05

### Changed
- Uniform Settings Nomenclature (`inc/customizer.php` & `inc/hero.php`): Renamed all customizer sections containing "Options" to "Settings" for consistent naming: "🎩 Header Settings", "🌟 Hero Settings", and "🦶 Footer Settings".
- WooCommerce Renamed to Shop Settings (`inc/customizer.php`): Renamed WooCommerce panel and section title to "🛍️ Shop Settings" at priority 95, with late adjustment hook ensuring third-party registration priority compatibility.

## [26.5.20] - 2026-09-05

### Changed
- Live Typography Token Binding (`inc/stylebook-template.php` & `page-styleguide.php`): Updated `.type-preview` headings H1-H6 and paragraphs to consume live Customizer CSS properties (`--mh-font-size-h1` through `--mh-font-size-h6`, `--mh-font-size`, `--mh-heading-weight`, `--mh-heading-line-height`, `--mh-line-height`) instead of hardcoded fallback tokens.
- Customizer PostMessage Transport for Typography and Spacing (`inc/customizer.php`): Enabled `'transport' => 'postMessage'` on base font family, font size, line height, heading weight, heading line height, all H1-H6 size controls, and spacing tokens. Added `change` trigger in `Magic_Hat_Range_Slider_Control` for 60fps responsiveness.
- Global Element Typography Rules (`inc/customizer.php`): Bound `h1`-`h6`, `.wp-block-heading`, and paragraph elements in `xophz_magic_hat_customizer_css()` to their respective CSS variables across the theme.
- Customizer Live Preview Synchronizer (`assets/js/customizer-preview-header-footer.js` & `inc/stylebook-template.php`): Added real-time CSS variable and dynamic Google Fonts link updating in the preview iframe for all typography and layout adjustments.

## [26.5.19] - 2026-09-05

### Added
- Single Page Template (`page.php`): Created dedicated template supporting optional Hero Options (`mh_render_hero_markup()`) and clean semantic page content.

### Changed
- Customizer Hierarchy and Prioritization (`inc/customizer.php` & `inc/hero.php`): Reordered Customizer sections into intuitive flow: AI Page Architect (10), Site Identity (20), Site Background & Canvas (30), Site Colors (40), Typography (50), Spacing & Layout (60), Buttons (70), Additional CSS (80), Homepage Settings (90), WooCommerce (95), Menus (100), Header Options (110), Hero Options (120), Page Builder (130), Footer Options (140).
- Renamed Hero Section to Hero Options (`inc/hero.php` & `front-page.php`): Renamed section to "🌟 Hero Options", updated control labels to "Enable Hero Options", and added dynamic page title fallbacks for non-front pages.

### Fixed
- Magic Wand Detection in Customizer (`inc/customizer.php`): Resolved undefined `$is_active` variable in `Magic_Hat_Page_Builder_Control::render_content()` that caused a false "Magic Wand Required" warning and disabled the "+ Add Section" button.
- Preview Content Filter Scoping (`inc/customizer.php`): Scoped "+ Add Section" preview append helper to canvas mode and pages with sections to prevent polluting standard Gutenberg pages.

## [26.5.18] - 2026-09-05

### Fixed
- Horizontal Layout Overflow and Scrollbar Elimination (`assets/css/header-footer.css`): Resolved horizontal overflow caused by `.mh-mobile-nav-drawer` translating 320px off-screen inside `.mh-header-sticky`. Moved `backdrop-filter` from `.mh-header-sticky` to a pseudo-element (`::before`) to prevent the header from becoming an unintended containing block for `position: fixed` elements, added `overflow: hidden` to `.mh-mobile-nav`, and ensured sticky header functionality within Full Site Editing template parts (`.wp-block-template-part:has(.mh-header-sticky)`).

## [26.5.17] - 2026-09-05

### Added
- In-Canvas Header and Footer Layout Cycling (`assets/js/customizer-preview-header-footer.js`): Added "Cycle Layout" action buttons on both `#mw-header` and `#mw-footer` floating preview badges. Users can instantly cycle through Header layouts (Standard, Centered, Split, Minimal) and Footer layouts (4-Column Mega, 3-Column, Centered Minimal, Split Modern) with instant Selective Refresh re-rendering directly in the Customizer canvas.

### Changed
- Default WordPress Color Selectors (`inc/customizer.php`): Reverted custom CSS overrides and row header controls in Site Colors panel. Restored native WordPress `WP_Customize_Color_Control` selectors with standard full-width layout, default "Select Color" swatches, and clean inline Iris color pickers.

## [26.5.16] - 2026-09-05

### Added
- Dedicated Front Page Hero Section (`inc/hero.php` & `templates/front-page.html`): One Page Express style prominent hero banner placed immediately beneath the header with 5 configurable layouts (Split, Centered, Editorial, App Showcase, Ambient Media), section width controls (Boxed vs Full Width), height presets, badge pills, dual action CTAs, media showcases, and instant Selective Refresh.
- Shortcode `[magic_hat_hero]`: Registered native shortcode executing `mh_render_hero_markup()` for clean placement in block templates.

### Fixed
- Front Page Page Title Removal: Created dedicated `templates/front-page.html` with unconstrained layout (`{"type":"default"}`) and zero `wp:post-title` block, permanently eliminating the intrusive "Homepage" heading from the front page canvas.
- AI Page Architect Empty Model Dropdown: Pre-populated `<select id="mh-ai-model">` server-side in `Magic_Hat_AI_Architect_Control::render_content()` and embedded `window.mhAiConnectors` inline so model options are instantly rendered on page load and protected against accidental erasure.
- AI Page Architect Button Interactions: Refactored `assets/js/customizer-ai-architect.js` with top-level document-delegated event listeners for Vibe pills, Archetype pills, Preset builders, and the Conjure button.
- Browser `window.crypto.randomUUID` Polyfill: Added early polyfill at priority 0 to `customize_controls_print_scripts`, `admin_print_scripts`, `admin_head`, and `wp_head` in `inc/customizer.php`, eliminating uncaught TypeErrors from tracking scripts on local unencrypted HTTP origins.

## [26.5.15] - 2026-09-05

### Added
- Universal Animated Canvas Background Library (`assets/js/canvases/magic-hat-canvases.js`): High-performance, zero-dependency HTML5 2D canvas engine with 21 animated generative presets synchronized from YouMeOS and Project COMPASS:
  - `electric-wave` (Harmonic sine waves and energy sparks)
  - `aurora-smoke` (Ethereal drifting mist and orbital particles)
  - `celestial-cosmos` (Starfield, constellations, cosmic dust, shooting stars)
  - `quantum-particles` (Interactive connected nodes responding to mouse proximity)
  - `cyber-matrix` (Cyberpunk digital glyph stream)
  - `tesseract-4d` (4D wireframe hypercube matrix with pulse lines)
  - `bubblegum` (Bouncing pastel elastic bubbles)
  - `alphabet-soup` (Floating typography noodles with water ripples)
  - `midnight-nerd` (Retro synthwave horizon grid)
  - `wormhole` (High-speed space warp tunnel)
  - `sun-corona` (Radiant solar flares and energy corona)
  - `saturn-rings` (Orbital particle ring system)
  - `fluid-mesh` (Ambient morphing gradient blobs)
  - `wizards-tower` (Arcane runes, mystic orbs, and hovering energy particles)
  - `magic-formula` (Bubbling potion flask with popping bubbles and reactive fizz)
  - `enchiridion` (Neural knowledge web with pulsed synaptic nodes)
  - `omega-source` (Gravitational particle vortex and energetic solar tendrils)
  - `telescope` (Deep space star parallax field)
  - `logos` (Crystalline magnetic constellation mesh)
  - `nucleos` (Multi-layer atomic orbital ring system)
  - `jupiter-gravity` (Gravitational lensing and cosmic accretion flow)
- Monorepo Canvas Sync Script (`scripts/sync-canvases.mjs`): Automatically validates, packages, and syncs canvas components across `apps/youmeos`, `src/components/primitives`, and `wp-content/themes/xophz-magic-hat`.
- Customizer Site Background & Canvas Section (`magic_hat_background`): Configure background surface style with 4 modes (Default Circadian Surface, Solid Color, Linear Gradient, Animated Generative Canvas), full 21-preset selector, accent tint color, opacity, and animation speed multiplier.
- Customizer Day / Night Schedule & Color Mode Section (`mh_colors_schedule`): Toggle between dynamic 24-hour astronomical circadian rhythm synchronization or permanent 24/7 locked Light, Twilight, or Dark modes.
- PostMessage Live Preview Integration (`assets/js/customizer-preview-header-footer.js`): Real-time live background updates and animated canvas preset switching without reloading the preview frame.

### Fixed
- Customizer Site Colors 3-to-a-Row Triad Layout: Resolved selector mismatch by targeting `ul[id*="sub-accordion-section-mh_colors_"]` and `.control-section[id*="mh_colors_"] .accordion-section-content` with flexbox layout (`width: calc(33.333% - 4px)`), row header labels, compact pick buttons, and non-clipping color picker popovers (`z-index: 999999`).
- Gutenberg Site Editor Contrast: Resolved invisible text on white canvas by binding editor palette dynamically to active circadian mode and loading high-contrast typography styles via `assets/css/editor-style.css` and `add_editor_style()`.

## [26.5.14] - 2026-09-05

### Added
- Unified Dynamic Header & Footer Engine (`inc/header-footer.php`): Registered dynamic Gutenberg blocks `xophz-magic-hat/header` and `xophz-magic-hat/footer` unifying FSE block templates (`parts/header.html`, `parts/footer.html`) and classic PHP templates (`header.php`, `footer.php`).
- Customizer Header Options (`magic_hat_header`): Select between Standard, Centered, Split, and Minimal layouts, toggle sticky header on scroll, select container width (contained vs full), pick navigation menu, and customize CTA action button.
- Customizer Footer Options (`magic_hat_footer`): Select between 4-Column Mega, 3-Column, Centered Minimal, and Split Modern layouts, configure background surface styles, and customize copyright text.
- Responsive Mobile Hamburger Navigation Drawer: Animated hamburger toggle button (`#mh-hamburger`) with off-canvas slide-out drawer (`#mh-mobile-nav`), backdrop overlay, keyboard trapping (ESC to close), and touch-friendly tap targets.
- One Page Express Style In-Canvas Interactive Shortcuts (`assets/js/customizer-preview-header-footer.js`): Injected direct floating hover badges on `#mw-header` and `#mw-footer` in Customizer preview iframe allowing 1-click navigation to layout controls and navigation menus.
- Selective Refresh Partials: Registered `mh_header_partial` and `mh_footer_partial` with native WordPress edit shortcuts and instant live updates without full page reloads.

### Fixed
- Navigation Menu Spillover: Eliminated Gutenberg unconfigured `wp:navigation` fallback that dumped all 25+ published site pages into the header and footer, strictly honoring user-assigned menus (`primary` and `footer_1` through `footer_4`).
- Purged hardcoded legacy dark inline styles from `header.php` and `footer.php` in favor of design tokens on clean white canvas.

## [26.5.13] - 2026-09-05

### Added
- Default Blank White Canvas baseline: Pristine `#ffffff` canvas surface, `#0f172a` slate headings, `#334155` body copy, and `#2563eb` modern primary accent.
- 1-Click Front Page Template Switcher in Customizer Page Builder: Toggle between modular Magic Hat Canvas and standard WordPress Blog Posts.
- Multi-Provider WP Connectors & Model Selection in AI Page Architect: Dynamically queries registered AI connectors (Google Gemini, Anthropic Claude, OpenAI, OpenRouter, and Local Ollama) allowing users to choose their preferred provider and model with live configuration indicators.

### Changed
- Refactored `theme.json` and `assets/css/variables.css` root design tokens to default to bright, clean white surfaces with subtle border elevations.
- Updated core block patterns (`hero.php`, `features.php`, `cta.php`, `header.php`, `footer.php`) to render cleanly with high contrast on white canvas.
- Modernized Customizer color palette matrix defaults to reflect the universal light baseline.
- Unlocked `magic_hat_colors_panel`, `magic_hat_typography`, `magic_hat_spacing`, and `magic_hat_buttons` in the standard Customizer view by removing stylebook-only restrictions.

### Fixed
- Post title and archive title electric blue bleed: Switched `wp:post-title` text color from `brand-base` to `text-heading` (`#0f172a`) and added global anchor inheritance rules.
- Post card border visibility on white canvas: Replaced invisible `rgba(255,255,255,0.06)` border with `#e2e8f0` and soft elevation shadow.
- Header CTA button squashing: Added `flex-shrink: 0` and `white-space: nowrap` preventing "Get Started" from wrapping vertically.
- Purged legacy `#c3a486` tan accents and dark card border artifacts from theme files.

## [26.5.12] - 2026-09-04

### Added
- Full Site Editing (FSE) block templates:
  - `templates/index.html`: Default site template with site header, post query loop, and footer.
  - `templates/page.html`: Standard static page template.
  - `templates/single.html`: Single post detail template.
  - `templates/archive.html`: Category and archive listing template.
  - `templates/404.html`: Custom 404 error template with search.
  - `templates/blank.html`: Clean canvas template for page builders.
- FSE template parts:
  - `parts/header.html`: Semantic site header with navigation and branding.
  - `parts/footer.html`: Multi-column site footer with copyright.
- Block patterns (`patterns/`):
  - `patterns/hero.php`: Bold headline with action buttons.
  - `patterns/features.php`: 3-column glassmorphic feature card grid.
  - `patterns/cta.php`: Call-to-action banner with subscription input.
  - `patterns/header.php`: Standard header block pattern.
  - `patterns/footer.php`: Standard footer block pattern.
- WordPress `theme.json`:
  - Curated color palette including neon cyan, starship deep space, and ambient accents.
  - Typography scales (small through xx-large) and font families.
  - Spacing steps and content/wide layout sizes.
- Magic Hat AI Page Architect (`inc/class-magic-hat-ai-architect.php`):
  - Customizer section priority 5 with vibe and archetype selection.
  - REST API endpoint `/xophz/v1/magic-hat/ai-generate` bridging to Gemini and local layout synthesizer.
  - Live preview scripts `customizer-preview-ai.js` and controls `customizer-ai-architect.js`.
- GitHub Actions CI/CD workflow (`.github/workflows/compass.yml`) calling `HalloftheGods/.github/.github/workflows/master.yml@main` for automated versioning and theme release packaging.

### Changed
- Extended `functions.php` to declare theme support for `align-wide`, `wp-block-styles`, `block-templates`, `block-template-parts`, and `editor-styles`.
