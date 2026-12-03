# Hùng — backend core notes (handover)

Base: NotesApp-ThanhTai.zip, commit 495124bd261add59afdddf3391ca98224493ac3e.
Scope: backend only, as agreed in the current conversation. Existing UI, account logic, composer/npm locks retained. No push/merge performed. The complete Hùng assignment also needs frontend Grid/List, shared editor, automatic save and confirmation dialogs, tags/images UI and browser PWA/IndexedDB sync; these are NOT implemented in this backend package.

## Apply on Windows
Use a separate development copy and back up MySQL. If using a clone, create a feature branch from the agreed base containing Tài's files, copy changed files (see HUNG_CHANGED_FILES.txt); do not replace your .env/vendor/node_modules or overwrite later commits blindly.

```powershell
composer install
# Only if .env does not exist: Copy-Item .env.example .env
# Only if APP_KEY is empty: php artisan key:generate
# Set MySQL values in .env before migration
php artisan config:clear
php artisan migrate
php artisan route:list --path=api
php artisan route:list --path=advanced-notes
npm.cmd ci
npm.cmd run build
php artisan serve
```

PHP >=8.4.1 and compatible dependencies/extensions required (see original lock). Do not use composer update or migrate:fresh on existing data.

## API contract
Routes use Laravel web sessions, `auth`, CSRF, and rate limiting. Fetch requests should send `Accept: application/json`, `X-CSRF-TOKEN` from the Blade page and same-origin credentials. JSON requests also set `Content-Type: application/json`. For locked notes send `X-Note-Password` only for the current action; never persist it or log it. Use HTTPS in production. Image uploads use multipart FormData (`images[]`), do not set multipart Content-Type manually. Protected image viewing should fetch with password header, then create a short-lived blob URL; revoke it after use.

| Method | URL | Body/query |
|---|---|---|
| GET | /api/notes | q=keyword, tag_ids[]=id (all selected labels must match) |
| POST | /api/notes | title, content, optional client_id UUID |
| GET | /api/notes/{note} | header if locked |
| PATCH | /api/notes/{note} | title and/or content, optional base_revision |
| DELETE | /api/notes/{note} | optional base_revision; confirmation is frontend responsibility |
| PATCH | /api/notes/{note}/pin | is_pinned boolean |
| GET/POST | /api/tags | POST name |
| PATCH/DELETE | /api/tags/{tag} | PATCH name |
| PUT | /api/notes/{note}/tags | tag_ids array (empty removes all) |
| POST | /api/notes/{note}/images | images[] (1–10 per request, max 5 MiB each, JPEG/PNG/WebP/GIF) |
| GET/DELETE | /api/notes/{note}/images/{image} | header if locked |

Note payload contains id/title/content/is_pinned/pinned_at/created_at/updated_at/revision/client_id/locked/shared/tags/images. Locked list entries contain no title/content/tags/images. Locked notes excluded from search and label filtering; direct show after password verification returns content. List only own notes, shared list stays at /advanced-notes/shared. Pin/tag assignment/delete are owner-only; edit recipients may update content and add/remove images. New files stored in storage/app/private/note-images, not public/storage. Old public attachments, if any, require migration/removal before enabling locking; do not expose them. No tag colors, favorites/archive/trash features added. Existing schema fields retained; soft-deleted notes are tombstones (no restore UI).

Offline support is server-side only: use a stable client-generated UUID for repeated POST; replay returns existing note or 409 if deleted. PATCH/DELETE use base_revision to detect conflicting content changes. Revision increments for title/content changes, including advanced-note PATCH. On 409 preserve local changes and resolve against fresh server data, do not blindly overwrite. For replay after successful update whose response was lost, compare fresh content before retrying. Offline queue, local cache, reconnection, auth-user binding, logout purge and excluding locked/shared notes from persistent cache must be implemented in browser frontend. Do not cache API responses or passwords in Service Worker. Changes in permission/lock must be rechecked on sync. Offline creation/edit/delete of text only is the planned scope; attachment/label offline editing is not promised.

## Tests
```powershell
php artisan test --filter=HungNotesTest
php artisan test --filter=AdvancedNotesTest
php artisan test
```
Tests use SQLite memory (pdo_sqlite/sqlite3 required); ensure testing configuration does not target real data. Added 7 Pest tests covering CRUD, revision conflict, replay, ordering, labels, access and image storage. They were NOT run here: environment lacks Composer, dependencies and required PHP extensions. PHP syntax checked using PHP 8.4 CLI. MySQL runtime, integration and browser acceptance remain unverified. Concurrent lock/share revocation versus already in-flight requests and storage cleanup failures need additional testing/hardening before deployment. Existing Quý verified middleware, preferences and UI issues are outside this patch. Tài's shared UI, notification, realtime and deployment also remain outside this patch.
