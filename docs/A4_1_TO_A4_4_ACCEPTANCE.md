# A4.1–A4.4 corrective frontend acceptance

This is restoration of the existing UI, not a redesign. No database migration or Git rewrite.

- A4.1: resolve packaged CSS, JS, and images to the actual `src/css`, `src/js`, `src/images` directories. No duplicate copies or Apache aliases.
- A4.2: deliver public logo/slideshow by database record, own profile via authenticated endpoint. Constrain paths and re-encode raster images. Missing/ambiguous legacy files display packaged fallback images; missing originals are NOT reconstructed. Admin can replace logo/slides through the existing secure branding page. Profile owners can re-upload.
- A4.3: repair obsolete root-relative page links where a real current target exists. Inventory unresolved references; do not guess missing functionality. Preserve security routes and form methods.
- A4.4: run `php tests/frontend_contracts.php`, `python scripts/check_frontend.py`, `php scripts/check_frontend_media.php`, `php tests/security_contracts.php`, `python scripts/check_http.py`. Public checks verify asset MIME and HTTP status, not visual rendering or authenticated behavior.

Manual acceptance: hard refresh homepage, student/teacher/admin login and registration; check original layout, slideshow, navigation, dashboard, course/lesson/task and submission forms, grading, messaging, announcements, profile uploads, admin logo/slideshow replacement, logout. Test student/teacher isolation and direct attachment denial. Review browser DevTools Network and Console. No new features until visual and functional acceptance.
