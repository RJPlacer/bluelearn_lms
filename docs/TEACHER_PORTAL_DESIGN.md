# Teacher portal visual alignment

This design-only pass consolidates remaining legacy teacher screens into the
same BlueLearn sidebar, page header, cards, typography, actions and responsive
spacing used by the dashboard:

- Students: responsive enrollment directory with scoped search and grade links.
- Announcements: compose form and announcement cards, with owner-only editing
  and deletion. Existing unassigned and other-author entries stay read-only.
- Course list preferences: clear form, saved notice and explanatory panel.
- Change password: consistent security form and existing validation and endpoint.
- Manage lessons & tasks: organized lists, add forms, populated task edit form,
  and locked-task actions. Existing named inputs, CSRF tokens and endpoints remain.
- Student progress tracker: consistent cards and accessible tables.

Course and gradebook routes now retain the authenticated username in the top bar.
Mobile portal header spacing is corrected on short pages; complex tables can
scroll inside their region rather than stretching the page.

No schema migration or dependencies are required.

Run the local syntax/contract test:
```powershell
python scripts/check_teacher_portal.py --php E:\xampp\php\php.exe
python scripts/check_visual_consistency.py --php E:\xampp\php\php.exe
python scripts/check_b8.py
```

Optional integration uses Playwright, Chromium and a **disposable** MySQL-compatible
schema on loopback. Run with `--mysql`, `--port`, and optionally `--chromium`.
The test seeds and drops only its randomly named fixture schema and checks actual
teacher routes, responsive widths, announcement CRUD, preference persistence,
student filtering, task editor and password field controls.
