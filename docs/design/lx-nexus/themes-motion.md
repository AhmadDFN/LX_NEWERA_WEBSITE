# REF-16 / REF-17 — Light mode, low-effects and motion
## Light variant
Off-white surfaces and navy type, old-gold CTA, teal/cyan focus. Keep LX geometry, art strip with local dark gradient, no full-screen high-contrast illustration behind dense forms. Draw Lobby and Calendar plus a Command table in light mode; test text and focus contrast, no simply inverted dark screenshot.
## Reduced effects
Static image or solid navy/off-white fallback; remove parallax, blur-heavy surfaces and moving glows. Same controls and information. Save preference via existing Appearance capability if/when implementation approved. No autoplay sound/video.
## Motion storyboard
Idle → hover/focus (100–160 ms border) → select (150–220 ms subtle emphasis) → module art crossfade (200–350 ms) → stable content. Drawer open/close 160–240 ms, return focus; skeleton holds dimensions, no fake delay. Arrow moves focus only; click/Enter activates. Error/success announced, no color-only animation. Reduced motion removes translations/scale and gives instant state. No required controller.
Generation prompt: produce separate light/low-effects frame of REF-01 and one dense workspace; a component-state strip of tile idle/focus/active/disabled, drawer closed/open and skeleton/loaded. No code/video, show storyboard as labelled static frames. Future runtime audit only after owner approval.
