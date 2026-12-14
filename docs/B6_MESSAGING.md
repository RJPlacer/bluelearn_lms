# B6 — Messaging and unread indicators

Four existing message pages now share a role-specific responsive inbox and conversation view. The existing send endpoint, course relationship checks, blocked/verified account checks, CSRF, rate limits and 100-message history pages remain in use. Search is username-only and contacts are paginated 40 at a time. No administrator access or public conversation endpoint is introduced.

## Database migration 005 (optional but needed for persistent unread counts)
Back up lmsdb in phpMyAdmin; then import `config/database/migrations/005_b6_message_read_state.sql` once. Fresh installations using `schema.sql` already contain the new column and index; do not re-import the migration there. Verify with `SHOW COLUMNS FROM messages LIKE 'read_at';`. Existing messages begin unread because historical read status is unknown; no old message content changes. `active_user` is not interpreted as a read flag. Without migration 005, messaging remains functional but the unread feature is disabled.

Unread counts are private to each recipient and eligible contact. Open a conversation, then explicitly mark messages as read through the last incoming message displayed on the page. Older messages through that boundary are also marked. A GET never updates read state. New incoming messages after the boundary remain unread. No automatic polling, push notification, email notification or sender-facing read receipt is introduced. Reload to see new messages. No message deletion or attachment functionality is added.

## Acceptance
- Sign in with a teacher and a student sharing a course. Confirm search, pagination, sent and received messages, older history, and mobile layout.
- Send a new message; refresh the recipient inbox and verify its unread badge; mark through the current page and verify the count falls; send another message and verify it stays unread until marked.
- Check an unrelated account, blocked account, missing CSRF, forged recipient/cutoff, wrong-role page and a message containing HTML are rejected or rendered as text as appropriate.
- Run `php tests/security_contracts.php`, `php tests/frontend_contracts.php`, and `python scripts/check_http.py`. Authenticated and database acceptance remain manual.
