# BlueLearn profile settings

The student `src/pages/account_settings.php` and teacher
`src/pages/teacher_account_settings.php` routes now render a common view,
using the same sidebar, toolbar, cards, form controls and navy visual system
as the portal dashboards. The personal details use a responsive form grid,
and identity, photo upload and account security are separate panels.

- Edit profile enables only the existing editable fields; Cancel editing restores
  their original values. Save changes submits the same protected endpoint.
- The upload forms retain their respective student and teacher field names and
  the existing server-side CSRF, authorization, and raster validation.
- Sign-in information is read-only. Passwords and hashes are never rendered;
  the existing role-specific change-password page remains linked.
- The administrator has a separate administration dashboard, not a student/
  teacher profile route. Its functionality and layout are unchanged.

No migration, configuration, or dependency update is required.

Test: `python scripts/check_visual_consistency.py --php E:\xampp\php\php.exe`
and (if the mobile patch is installed) `python scripts/check_mobile_layout.py --php E:\xampp\php\php.exe`.
Manually verify student and teacher profile photos, Edit profile / Cancel editing,
Save changes, and the Change password link at 320, 390, 768 and 1440 pixels.
