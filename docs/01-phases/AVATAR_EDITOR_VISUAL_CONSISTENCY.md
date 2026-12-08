# Phase 1B.7 — Avatar Editor & Visual Consistency

Owner approved implementation and deployment on 2026-12-08. ASTRA foundation-only adjustment: preserve original Blade 4:5 portraits, existing cyan/gold/black layout and management card animation. Normalize all landing and roster portrait frames to centered 4:5, no per-person overrides or hover zoom. No new animation stage.

Reusable browser PhotoEditor supports new JPEG/PNG/WebP up to 4 MB/4096px per side; personal editor can reopen the current private avatar. Crop rectangle 4:5, drag, keyboard-accessible horizontal/vertical sliders, 1–3x zoom, 90-degree rotation, reset, landing gradient and square avatar previews. Native modal supports Escape and focus management. Apply produces an 800x1000 image locally; save existing profile form to upload. Admin editor can crop new uploads without widening private-avatar read access. Existing original is unchanged until successful authorized save. Recropping an already saved image cannot recover discarded pixels; reselect the original to recover them. Server-side validation, audit, feature flags, role and consent checks are unchanged. No schema/dependency changes, no live data edits or new public exposure. Only main auto-deploy with verified artifact.

## Verification

- Local SQLite: 112 passed (1248 assertions), 2 engine-only skips. Svelte typecheck, lint, Prettier and Vite build passed; existing chunk-size advisory remains.
- Disposable authenticated Chromium test: zoom/pan/rotate/reset, cancel without upload, drag, apply and save to 800x1000 WebP, public image framing centered, reopen existing private avatar, mobile modal 375px no horizontal overflow, Escape closes; zero browser JS errors.
- Admin editor crops new files; existing private photo re-edit is available to the linked account only. No permissions or data changes.
