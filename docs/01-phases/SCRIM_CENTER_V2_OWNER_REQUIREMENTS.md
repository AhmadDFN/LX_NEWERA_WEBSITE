# LX Scrim Center V2 ? owner requirements (design only)

Not part of the current deployment functionality. Implement in a separate Phase 2B branch after release.

- Store Open Room and Start Game in Asia/Jakarta; default Start Game to Open Room plus 15 minutes, handling midnight. Allow an explicit management override. Do not treat room opening as match start.
- Best-of odd series finish at majority wins; fixed series play all scheduled games. For the owner-provided Warfare BO2, use two fixed games on Ascension, with sides swapped.
- Show negotiation and match statuses including BID, NEGOTIABLE, CONFIRMED, and cancelled/declined states; unscheduled bids belong in the negotiation board.
- Optional opponent PIC and negotiation contacts (WhatsApp, TikTok, other links) are management-private. Do not publish contacts to Discord or public pages.
- Mode accents: Detonation red, Operation blue, Warfare green. Editable map pool with provenance and licensed thumbnails; verify actual platform/custom-room availability.
- Optional expandable screenshots and video links at game and match level; support additions after result verification. YouTube VOD links, not video uploads. Preserve result history.
- Example owner-provided schedule: LX vs PR1ME, 9 Dec 2026, room 20:00 WIB, start 20:15 WIB, Warfare VU 20v20, Ascension, game 1 LX Attack, game 2 PR1ME Attack. Manual webhook announcement is not a Calendar database record.

No schema changes, activation or deployment in this document.
