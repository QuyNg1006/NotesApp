# Local final fixes

Based on NotesApp-Local-Completed(1).zip. Deployment deferred; no changes to video or rubric. Existing .env retained, only mail settings edited. Original APP_KEY, DB and Reverb settings retained. This ZIP is private because it contains .env. Do not commit or distribute that file publicly.

## SMTP
Set in .env:
```ini
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-sender@gmail.com
MAIL_PASSWORD=your-google-app-password
MAIL_FROM_ADDRESS=your-sender@gmail.com
```
Use an actual sender account with an App Password (not regular password). Recipient is assumed to be lehung1521@gmail.com. The recipient need not be the sender. Until credentials are available, set MAIL_MAILER=log to continue testing registration/reset locally.

```powershell
php artisan config:clear
php artisan notes:mail-test lehung1521@gmail.com
```
Check inbox/spam. Verification and reset links use APP_URL; use the same hostname for local browsing. Local links only work on the machine running the server. SMTP test attempted in build environment; stopped by missing sender credentials, no message sent.

## Test
- Owner shares unlocked note, goes offline, opens/edits note, closes editor, reconnects: pending sync then persisted.
- Recipient cannot use received note offline; locked owner note cannot be cached. Remote lock while device is offline cannot be applied until reconnect.
- Concurrent revision conflict: retain server version, review pending changes.
- Search Shared with me by a unique word in body of unlocked note; locked note must not match or expose title/body. Locked shared card still shows owner, permission and share time.
- Run php artisan test; PHP syntax and JS syntax checked, runtime tests blocked in build environment by missing DOMDocument.
- Refresh online before testing offline to activate updated Service Worker v4. Do not clear browser data if unsynced drafts exist.

Changed files: .env, .env.example, public/hung-notes.js, public/sw.js, app/Http/Controllers/NoteController.php, app/Http/Controllers/AdvancedNoteController.php, routes/console.php, tests/Feature/HungNotesTest.php, tests/Feature/AdvancedNotesTest.php, README.md, readme.txt, LOCAL_FIXES.md.
