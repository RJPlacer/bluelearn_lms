# B4 — Course and lesson workspace

- Teacher course list and lesson edit use a shared B1/B3-style view. Course creation, update, deletion, pagination, and lesson mutation controllers remain byte-for-byte unchanged before the HTML boundary (apart from the template include).
- Course cards replace the old carousel with a grid. Sorting and records-per-page preferences remain; automatic carousel animation is not used on this redesigned list.
- Teacher lesson/task management and student course/task pages receive a scoped responsive style and scroll regions. Their existing task, grade criteria, upload, download, and deadline logic stays in place. B5 will address deeper assessment redesign.
- No DB or Git changes; no runtime uploads moved. Existing storage and access checks must still pass.

## Live acceptance
1. Teacher: create, update and delete an empty test course; verify occupied courses cannot be deleted; verify correct enrollment code, pagination and sorting.
2. Teacher: open a course, add and edit a lesson, replace/download attachment, create and update a task, add criteria and unlock the task. Test another teacher cannot access it.
3. Student: open an enrolled course, download lesson/task attachments, submit a test file and verify locked/expired/duplicate tasks remain restricted. Test an unenrolled course is denied.
4. Inspect desktop and narrow mobile layout, table scroll, keyboard focus, branding and sidebar navigation.
5. Run existing security and HTTP checks. Static checks and synthetic views are not substitutes for authenticated browser testing.
