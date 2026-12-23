# DESIGN.md · Laudi Maison

> If this file and the code disagree, the code wins until the person decides. Note the conflict under Open questions.

## Product

Portuguese-language Laudi Maison platform for selling and reading beauty, makeup and skincare Ebooks in Kwanza. Readers use the catalogue and web reader; admin and developer use the Filament panel at `/painel`. For Ebook management, the main job is to move a book from PDF upload through processing and editorial setup to publication without guessing the next action.

## Audience and voice

Readers and staff in Angola. Staff users are admins or developers; the panel must not expose reader data beyond existing permissions. Use concise Portuguese (Portugal) labels and help text, Kz for prices and Africa/Luanda time. Explain what happened and the next step without blame.

## Mood

Words: editorial, calm, practical. Never like: a generic SaaS dashboard, neon-heavy UI, or a redesigned panel unrelated to the existing product.

## Brand

Brand: Laudi Maison. Design system source: `resources/css/filament/admin/theme.css` and Filament 5 components. Panel palette from that theme: ivory `#F9F5E9`, sand `#EFDFC6`, cocoa `#513B2D`, dark `#2A1C13`. Keep Filament surfaces and controls; use colour as an accent, never the only state signal. The app CSS currently uses Figtree; public-page typography documented elsewhere is not to be introduced into the panel without an explicit decision.

## References

- `docs/product/ui-ux-map.md`, §§5.3–5.5 — take the documented Ebook lifecycle, current fields, actions and states; avoid inventing data or publishing rules.
- `docs/design/painel.md` — take the restrained Filament surface treatment and existing four-colour palette; avoid a broad panel redesign or a second visual identity.

## Constraints

- Keep the existing Filament panel, routes and admin/developer permissions.
- Preserve PDF privacy and server-authoritative publication rules.
- Show processing status, validation errors and publish blockers in text near the relevant controls; do not rely on tooltip or colour alone.
- Retain responsive Filament behaviour and keyboard accessibility; respect the existing component patterns.
- Scope this work to Ebook create/edit/view and publication flow, not the full redesign in #193.

## Decisions log

- 2026-12-23 — Use the UI/UX map and panel specification as references for #195 — confirmed by the user; preserve existing Filament and brand rather than redesigning the panel.
- 2026-12-23 — Declined importing the existing code design system into a design tool; implement directly in the Filament codebase.
- 2026-12-23 — Put editorial actions in the existing Filament record header and show blockers/next step inline on edit and view pages; this keeps the issue flow discoverable without changing panel navigation.

## Open questions

- MySQL-backed processing states and a real staff login will need validation in CI or the configured local MySQL environment; do not invent production data for visual examples.
