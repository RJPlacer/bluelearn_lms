# Phase B1 — Design system foundation and audit

B1 is additive. The existing login, teacher, student, admin and public pages are not redesigned by this phase. Do not treat this as acceptance of A4.4. Run the repaired frontend check and existing authenticated acceptance checklist first.

## Design direction

- Retain the current navy `#134B70` brand; use a readable blue action color and neutral surfaces.
- Scope all component rules to `.bl-ui`; existing pages opt in explicitly in future phases.
- Use responsive grids, a 44px minimum control height, visible keyboard focus, text status labels, and reduced-motion support.
- No new third-party assets, CDN dependencies, real student records or database modifications in the preview.
- B2 will adopt the system in the administrator dashboard only after preview approval. B3 will handle student and teacher portals.

## Local review

1. `python scripts/check_frontend.py` (corrected URL encoding required).
2. `python scripts/audit_ui.py` (read-only heuristic inventory).
3. Open `/bluelearnlms/src/pages/design_system_preview.html` on localhost; check desktop and narrow mobile widths, keyboard focus, table scrolling and text legibility.
4. Confirm existing portals remain unchanged and complete the A4.4 authenticated browser tests.

Do not publish until the outstanding privacy concerns, including credential rotation, are addressed. No Git or database changes are performed by B1.
