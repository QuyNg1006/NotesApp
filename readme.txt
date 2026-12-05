NOTESAPP – WEB PROGRAMMING FINAL PROJECT (503073)
INSTALLATION AND RUNNING GUIDE
================================================

NotesApp is a web-based note management application with authentication,
note CRUD, labels, images, password protection, sharing, real-time
collaboration, and offline synchronization.

Repository: https://github.com/QuyNg1006/NotesApp
Deployment: Docker Compose (local)
Default application URL: http://127.0.0.1:8080

1. SYSTEM REQUIREMENTS
----------------------
- Docker Desktop with Docker Compose V2 (Windows/macOS), or Docker Engine
  with the Compose plugin (Linux).
- Internet connection for the initial build.
- Modern web browser.
- Git is optional if using the submitted ZIP archive.
- OpenSSL is needed for the manual macOS/Linux configuration below.

Docker Desktop download:
https://www.docker.com/products/docker-desktop/

No separate installation of PHP, Composer, MySQL, Node.js, npm or XAMPP
is required. Docker installs the required dependencies automatically.

2. PREPARE THE SOURCE CODE
--------------------------
Extract the submitted ZIP archive. Open a terminal in the project
directory containing these files:

  Dockerfile
  compose.yaml
  artisan
  .env.docker.example
  setup-docker.ps1
  test-docker.ps1

Alternatively, download the final source from GitHub:

  git clone https://github.com/QuyNg1006/NotesApp.git
  cd NotesApp

Use the final Docker submission branch if it is not already in main.

Start Docker Desktop and wait until the Docker Engine is running.
Verify Docker using:

  docker --version
  docker compose version
  docker info

Run ALL subsequent commands from the project directory.

3. CREATE THE ENVIRONMENT FILE
------------------------------

A. Windows (PowerShell)

  powershell -NoProfile -ExecutionPolicy Bypass -File .\setup-docker.ps1

This creates .env.docker and generates the Laravel application key,
database passwords and Reverb credentials. An existing .env.docker is
preserved. Do not manually copy an old non-Docker .env into this file.

B. macOS / Linux (Terminal)

  cp -n .env.docker.example .env.docker

For a new installation, generate the Laravel application key:

  openssl rand -base64 32

Open .env.docker in a text editor and set APP_KEY to base64: followed
immediately by the generated value.

Generate a separate random secret for each of the following four fields
by running this command four times:

  openssl rand -hex 32

  DB_PASSWORD=
  MYSQL_ROOT_PASSWORD=
  REVERB_APP_KEY=
  REVERB_APP_SECRET=

Paste one different generated value after each equals sign.
Save the file. Do not regenerate existing credentials on a working
installation, especially if the database already contains data.

C. Verify the default Docker settings

  APP_ENV=local
  APP_DEBUG=false
  APP_URL=http://127.0.0.1:8080
  WEB_PORT=8080
  DB_CONNECTION=mysql
  DB_HOST=db
  DB_PORT=3306
  DB_DATABASE=notes_app
  DB_USERNAME=notes_app
  BROADCAST_CONNECTION=reverb
  REVERB_HOST=reverb
  REVERB_PORT=8081
  REVERB_SCHEME=http
  REVERB_BROWSER_SAME_ORIGIN=true

Keep the other settings from the template. Do not leave generated
secrets empty or replace DB_HOST with localhost.

4. BUILD AND START THE APPLICATION
----------------------------------

  docker compose --env-file .env.docker config --quiet

If this command succeeds, build and start the services:

  docker compose --env-file .env.docker up -d --build

The first build may take several minutes or longer. Docker downloads
images, installs dependencies, builds frontend assets, initializes
MySQL, runs migrations and starts Laravel, Reverb and Nginx.

Wait for this command to complete before proceeding.

5. CHECK CONTAINER STATUS
-------------------------

  docker compose --env-file .env.docker ps

Expected services:
  db      - Up (healthy)
  app     - Up (healthy)
  reverb  - Up (healthy)
  web     - Up

If services are still starting, wait and run the command again.

6. CREATE DEMO ACCOUNTS
----------------------

  docker compose --env-file .env.docker exec app php artisan db:seed --class=DockerDemoSeeder

This creates the demonstration accounts. The Docker database is
independent of any local MySQL installation. Demo notes can be created
through the web interface.

7. OPEN THE WEBSITE AND LOG IN
-----------------------------
Open the following address in your browser:

  http://127.0.0.1:8080

Demo accounts:

  User A (owner)
  Email: test@example.com
  Password: Test123456

  User B (recipient)
  Email: userb@example.com
  Password: Test123456

  User C (additional test user)
  Email: userc@example.com
  Password: Test123456

Use a normal browser window and an incognito window to test two accounts
simultaneously. These accounts are for local demonstration only.

The website can run without configuring Gmail SMTP.

8. OPTIONAL: ENABLE REAL EMAIL DELIVERY
--------------------------------------
By default MAIL_MAILER=log. Outgoing email is written to Laravel logs
rather than delivered to a real inbox. To test actual email verification
and password recovery, configure Gmail SMTP in .env.docker:

  MAIL_MAILER=smtp
  MAIL_SCHEME=smtp
  MAIL_HOST=smtp.gmail.com
  MAIL_PORT=587
  MAIL_USERNAME=your_email@gmail.com
  MAIL_PASSWORD=your_google_app_password
  MAIL_FROM_ADDRESS=your_email@gmail.com
  MAIL_FROM_NAME=NotesApp

Enable Google two-step verification and generate an App Password if
supported by the sender account. Replace the placeholders with your
own credentials. Enter the App Password without spaces, not your normal
Gmail password. MAIL_USERNAME and MAIL_FROM_ADDRESS should match.

After saving .env.docker, apply the changes:

  docker compose --env-file .env.docker up -d
  docker compose --env-file .env.docker exec app php artisan config:clear

Send a test email (replace the recipient address with a real address):

  docker compose --env-file .env.docker exec app php artisan notes:mail-test your_email@gmail.com

Check the recipient inbox and spam folder. If SMTP is unavailable, keep
MAIL_MAILER=log and use the demo accounts for the other features.

Never commit .env.docker, .env or real credentials to GitHub.

9. AUTOMATED TESTING (OPTIONAL)
------------------------------
Windows PowerShell:

  powershell -NoProfile -ExecutionPolicy Bypass -File .\test-docker.ps1

macOS/Linux (run as one line):

  docker compose --env-file .env.docker exec -e APP_ENV=testing -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= -e SESSION_DRIVER=array -e CACHE_STORE=array -e MAIL_MAILER=array -e BROADCAST_CONNECTION=null -e QUEUE_CONNECTION=sync app php vendor/bin/pest

The tests use an isolated SQLite in-memory database and do not use the
main MySQL database.

Final reported result on Windows: 28 passed.
  Unit ExampleTest: 1
  Feature ExampleTest: 1
  AdvancedNotesTest: 5
  HungNotesTest: 12
  QuyAccountTest: 7
  TaiRealtimeTest: 2

10. QUICK MANUAL DEMONSTRATION
----------------------------
- Account: login, profile, avatar, preferences and password change;
  register, verify email and recover password with SMTP configured.
- Notes: create, edit, autosave, delete, attach images, pin, search,
  manage labels and filter by labels.
- Advanced notes: enable/change/disable note passwords and test access.
- Sharing: share a note from User A to User B; verify Read and Edit
  permissions. Change or revoke permissions.
- Real-time: open the shared note in both browser sessions, grant Edit
  permission, then edit as User B. User A should receive the update
  without a manual page reload.
- Offline: load the application online first. Open Chrome DevTools >
  Network > Offline. Create or edit an unlocked note owned by User A.
  Verify Pending Sync, restore No throttling, and check synchronization.
  Use Application > IndexedDB and Service Workers to inspect storage.

Offline restrictions:
  Received shared notes and password-protected notes require a network
  connection. Owners can edit their own unlocked notes offline.
  Image uploads, label/pin operations and sharing changes require
  an online connection. Revision checks protect against stale updates.
  Use DevTools Offline mode rather than merely disconnecting Wi-Fi
  because the application runs on localhost.

11. STOP, RESTART AND REBUILD
----------------------------
Stop and remove containers while retaining stored data:

  docker compose --env-file .env.docker down

Start again:

  docker compose --env-file .env.docker up -d

Rebuild after source code changes:

  docker compose --env-file .env.docker up -d --build

Temporarily stop and resume existing containers:

  docker compose --env-file .env.docker stop
  docker compose --env-file .env.docker start

WARNING: Do not add -v to the down command. It deletes named volumes
and can permanently remove database records and uploaded files.

12. TROUBLESHOOTING
-------------------
Docker Engine unavailable:
  Start Docker Desktop and run docker info again.

Missing .env.docker:
  Return to Section 3. Make sure the terminal is in the project folder.

Website unavailable or containers not running:
  docker compose --env-file .env.docker ps
  docker compose --env-file .env.docker logs --tail=100 app reverb web db

Port 8080 already in use:
  Change WEB_PORT and APP_URL together in .env.docker, for example:
    WEB_PORT=8082
    APP_URL=http://127.0.0.1:8082
  Run docker compose --env-file .env.docker up -d again.
  Open the new URL in the browser.

Demo login fails:
  Run the seeder from Section 6 and verify the email/password.

HTTP 419 during automated testing:
  Use the isolated test commands in Section 9. Do not disable CSRF.

Email not delivered:
  Verify SMTP credentials, Internet access and the sender address.
  Apply the environment changes as described in Section 8.

Real-time updates not working:
  docker compose --env-file .env.docker logs --tail=100 reverb
  Check REVERB_BROWSER_SAME_ORIGIN=true.

Offline not working:
  Load the application online first and check Service Worker and
  IndexedDB in Chrome DevTools.

13. TECHNICAL INFORMATION
-------------------------
Backend: PHP 8.4.1+, Laravel 13
Frontend: Blade, Bootstrap 5, JavaScript, Vite
Database: MySQL 8.4
Web server: Nginx, PHP-FPM 8.4
Frontend build: Node.js 24
Real-time: Laravel Reverb / WebSocket
Offline: IndexedDB / Service Worker
Testing: Pest / PHPUnit

Docker services:
  db      MySQL
  app     Laravel and PHP-FPM
  reverb  WebSocket server
  web     Nginx and reverse proxy

Persistent volumes:
  db_data      MySQL records
  app_storage  Application storage and uploaded files

Team contributions:
  Quy: Authentication, account management, email and user preferences.
  Hung: Notes, labels, images, PWA, offline storage and synchronization.
  Tai: Note password protection, sharing, real-time collaboration
       and revision conflict detection.

This submission uses reproducible local Docker deployment. Public
hosting, HTTPS access over the Internet and production uptime monitoring
are not included. The Docker build and tests were reported successful on
Windows; macOS/Linux compatibility should be verified on the target
machine.

Demo link : https://youtu.be/h4j-2Ee4iPU?si=u08rRuz3LKUq8-s3
