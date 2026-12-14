# B8 — Responsive and accessibility stabilization

Additive CSS for the B1–B7 unified components, and scoped opt-in styling for remaining legacy public, authentication, administration and portal pages. The legacy portal script provides keyboard-operable navigation/profile image controls, expanded state, a skip link and scrollable data-table regions. No forms, field names, access rules, attachment endpoints, database schema or Git history are changed. The legacy teacher progress tracker is styled only; its older grade behavior is not certified by this phase.

## Local acceptance (required)
- Run `python scripts/check_b8.py`, `python scripts/check_frontend.py`, `python scripts/check_http.py`, and `php tests/security_contracts.php` with your XAMPP executable. B6 migration 005 is separate.
- At desktop, 768px and 375px widths (DevTools device mode), inspect homepage, about/contact, login/registration, admin branding/reports, both role dashboards, profile settings, announcements, student directory, course/task workspace, grades and messages. Check no clipped controls or page-wide horizontal scroll; wide data tables may scroll within their container.
- Use Tab/Shift+Tab, Enter/Space and Escape on legacy navigation/account controls; verify the visible focus, skip link, and readable content. Check dark mode, zoom, 200% browser zoom, reduced motion, upload previews, form validation, and account sign-out. No formal WCAG conformance claim.
- Verify role restrictions, CSRF, protected downloads, grade transactions and messaging using authorized test accounts. Do not proceed to C1 until failures are resolved.

The original homepage carousel still uses its existing timer; reduced-motion CSS suppresses animations, not the timer. The diagnostic is a static contract check, not browser automation or a full accessibility audit. No database/Git writes during installation.
