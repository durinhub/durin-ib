Implement an admin-only messaging system in this existing Laravel (PHP 8.5) application.
Follow the project's existing stack, routing, auth, and styling.

## Goal
Let admins with the proper rights exchange short messages on a new
/chat page, with restricted deletion, reachable from /admin.

## Requirements
1. New route/page at /chat.
2. Access: ONLY authenticated admins with the "chat" right.
   All others → 403.
3. Layout: outer div = message list; inner div = composer
   (target picker + message body field).
4. Styling follows the existing design system.
5. Each message box visually matches the existing "post" div.
6. Message max length: 500 characters.
7. Each message has a "Delete" button.
8. Delete: sender-only, except "DoAll" right can delete any.
9. /admin page: add a button linking to /chat.

## Security & Validation
- Use Laravel Form Requests for all server-side validation.
- Message body: valid UTF-8, max 500 chars, no control chars.
  Reject anything else.
- Render user content with {{ }} (auto-escape) — never {!! !!}
  for user input. Prevents XSS.
- Target admin ID: must exist AND hold the "chat" right.
- CSRF on all mutating requests (Laravel default, keep it).
- Rate-limit send/delete endpoints (e.g., 30 req/min/user).
- Log all sends and deletes (admin_id, timestamp, target_id).
- Use Eloquent only; no raw SQL with user input.

## Data
- Model: id, sender_id, target_id, body (text), created_at.
- Load current admin's messages on page load.

## Constraints
- Minimal changes; only /admin page gets the new button.
- Reuse existing permission helpers.
- Match existing code style.

## Non-goals
- No attachments, or message editing.
- No new rights beyond "chat" and existing "DoAll". Admin righs are defined in app\Enums\AdminRightsEnum

## Definition of done
- Authorized admin sees /chat with their messages.
- 500-char limit, UTF-8 validation, and delete rules enforced.
- XSS payloads render as plain text.
- Unauthorized users get 403.
- /admin button works; page matches site styling.   