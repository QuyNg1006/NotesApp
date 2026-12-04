# NotesApp – Web-Based Note Management System

## 1. Project Overview

NotesApp is a web-based note management application developed for the Web Programming Final Project (503073).

The application allows users to create, organize, search, protect, and share personal notes. It supports real-time collaboration, user preferences, email-based account management, and offline functionality through Progressive Web App (PWA) technologies.

The project uses Docker Compose to provide a consistent execution environment and simplify installation across different operating systems.

## 2. Technologies

| Component | Technology |
|---|---|
| Backend | PHP 8.4.1+, Laravel 13 |
| Frontend | Blade, Bootstrap 5, JavaScript |
| Database | MySQL 8.4 |
| Web Server | Nginx |
| PHP Runtime | PHP-FPM 8.4 |
| Frontend Build | Node.js 24, Vite |
| Real-time Communication | Laravel Reverb, WebSocket |
| Offline Storage | IndexedDB |
| PWA | Service Worker |
| Email Service | Gmail SMTP |
| Testing | Pest / PHPUnit |
| Containerization | Docker, Docker Compose |
| Version Control | Git, GitHub |

## 3. Main Features

### 3.1. Account Management

- User registration.
- Login and logout.
- Email verification.
- Forgot password and password recovery.
- View and update user profiles.
- Upload, replace, and remove profile avatars.
- Change account password.
- Email re-verification after changing email address.
- User preferences, including note font size, note color, and light/dark themes.

### 3.2. Simple Notes

- Create, read, update, and delete notes.
- Grid view and list view.
- Automatic note saving.
- Multiple image attachments.
- Pin and unpin notes.
- Live search by note title and content.
- Create, rename, and delete labels.
- Attach multiple labels to notes.
- Filter notes by labels.
- Offline note creation and text editing.
- Automatic synchronization when the connection is restored.

### 3.3. Advanced Notes

- Enable and disable password protection.
- Change note passwords.
- Secure password hashing.
- Share notes with registered users.
- Read and Edit sharing permissions.
- Revoke sharing permissions.
- Shared with me workspace.
- Real-time note collaboration.
- Revision-based conflict detection.
- Protection against unauthorized note access.

### 3.4. Progressive Web App

- Service Worker registration.
- IndexedDB-based offline storage.
- Offline application access.
- Pending synchronization.
- Automatic synchronization after reconnection.
- Account-specific offline data isolation.

### 3.5. User Interface

- Responsive layout.
- Desktop, tablet, and mobile support.
- Light and dark themes.
- Integrated note editor.
- Dynamic updates without unnecessary full-page reloads.

## 4. Docker Architecture

The application consists of four Docker Compose services:

| Service | Description |
|---|---|
| db | MySQL 8.4 database server |
| app | Laravel application and PHP-FPM |
| reverb | Laravel Reverb WebSocket server |
| web | Nginx web server and reverse proxy |

Docker named volumes are used for persistent storage:

- db_data: stores MySQL database records.
- app_storage: stores application files, uploaded images, avatars, and Laravel storage data.

Nginx serves the application directly at the root URL and proxies WebSocket connections to the Reverb service.

The database and internal application services are not directly published to external network interfaces.

## 5. System Requirements

Before running the application, install:

- Docker Desktop with Docker Compose V2, or Docker Engine with the Compose plugin on Linux.
- Git, if downloading the source code from GitHub.
- A modern web browser.
- An Internet connection for the initial Docker build.

Docker Desktop must be running before executing Docker commands.

Separate installation of PHP, Composer, MySQL, Node.js, npm, and XAMPP is not required.

## 6. Download the Source Code

Clone the repository:

```bash
git clone https://github.com/QuyNg1006/NotesApp.git
cd NotesApp
```

Select the branch containing the final Docker submission if it has not yet been merged into main.

Alternatively, extract the submitted ZIP archive and open the directory containing:

- Dockerfile
- compose.yaml
- artisan
- .env.docker.example
- setup-docker.ps1

All commands below must be executed from this project directory.

## 7. Environment Configuration

### 7.1. Windows

Open PowerShell in the project directory and execute:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\setup-docker.ps1
```

The script automatically creates the .env.docker file with:

- Laravel application key.
- MySQL database password.
- MySQL root password.
- Reverb application key.
- Reverb application secret.

If .env.docker already exists, the script preserves the existing configuration.

### 7.2. macOS and Linux

Run the following commands in the terminal:

```bash
cp -n .env.docker.example .env.docker
```

Generate an application key:

```bash
openssl rand -base64 32
```

Open .env.docker and set APP_KEY to base64: followed by the generated value.

Generate separate secrets using:

```bash
openssl rand -hex 32
```

Run the command separately for each of the following variables:

```ini
DB_PASSWORD=
MYSQL_ROOT_PASSWORD=
REVERB_APP_KEY=
REVERB_APP_SECRET=
```

Paste the generated values into the corresponding variables.

Do not overwrite existing environment credentials if the application already contains important data.

### 7.3. Default Docker Configuration

```ini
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
```

The application key and database passwords must be generated as described above.

Do not replace Docker-specific settings with the configuration of a previously installed local MySQL server.

## 8. Email Configuration

By default, the application uses:

```ini
MAIL_MAILER=log
```

This mode writes outgoing email messages to Laravel logs instead of sending actual emails.

To enable real email verification and password recovery, update .env.docker:

```ini
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your_email@gmail.com
MAIL_PASSWORD=your_google_app_password
MAIL_FROM_ADDRESS=your_email@gmail.com
MAIL_FROM_NAME=NotesApp
```

For Gmail SMTP:

1. Enable two-step verification on the sender's Google account.
2. Generate a Google App Password if the account supports this feature.
3. Enter the App Password without spaces.
4. Ensure MAIL_USERNAME and MAIL_FROM_ADDRESS use the correct sender address.

Never commit actual SMTP credentials to GitHub.

## 9. Build and Run the Application

Verify Docker:

```bash
docker --version
docker compose version
docker info
```

Validate the Docker Compose configuration:

```bash
docker compose --env-file .env.docker config --quiet
```

Build and start all services:

```bash
docker compose --env-file .env.docker up -d --build
```

The initial build automatically performs the following operations:

- Downloads the required Docker images.
- Installs PHP extensions.
- Installs Composer dependencies.
- Installs npm dependencies.
- Builds frontend assets.
- Initializes the MySQL database.
- Runs Laravel database migrations.
- Starts PHP-FPM.
- Starts Laravel Reverb.
- Starts Nginx.

The first build may take several minutes or longer depending on hardware and Internet speed.

Subsequent starts are usually faster because Docker can reuse previously built images and cached layers.

## 10. Verify Container Status

Execute:

```bash
docker compose --env-file .env.docker ps
```

Expected service status:

| Service | Expected Status |
|---|---|
| db | Up (healthy) |
| app | Up (healthy) |
| reverb | Up (healthy) |
| web | Up |

Open the application in a web browser:

http://127.0.0.1:8080

The application is served directly at the root URL.

If port 8080 is already occupied, update WEB_PORT and APP_URL together in .env.docker, then recreate the affected containers.

## 11. Demo Accounts

Create the demonstration accounts:

```bash
docker compose --env-file .env.docker exec app php artisan db:seed --class=DockerDemoSeeder
```

The following accounts are available on a newly seeded Docker database:

| Account | Email | Password |
|---|---|---|
| User A | test@example.com | Test123456 |
| User B | userb@example.com | Test123456 |
| User C | userc@example.com | Test123456 |

These accounts are provided for demonstration and local testing only.

The seeder creates demo accounts but does not automatically create all demonstration notes. Users can create notes and share them through the application interface.

The Docker database is independent of any previously installed local database.

## 12. Automated Testing

### 12.1. Windows PowerShell

Execute:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\test-docker.ps1
```

### 12.2. macOS and Linux

Execute:

```bash
docker compose --env-file .env.docker exec -e APP_ENV=testing -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= -e SESSION_DRIVER=array -e CACHE_STORE=array -e MAIL_MAILER=array -e BROADCAST_CONNECTION=null -e QUEUE_CONNECTION=sync app php vendor/bin/pest
```

The testing environment uses SQLite in-memory and isolated session, cache, mail, and broadcasting settings.

The automated tests do not use the main MySQL database containing application records.

### 12.3. Test Results

The final Docker build was successfully tested on Windows.

| Test Suite | Passed |
|---|---:|
| Unit ExampleTest | 1 |
| Feature ExampleTest | 1 |
| AdvancedNotesTest | 5 |
| HungNotesTest | 12 |
| QuyAccountTest | 7 |
| TaiRealtimeTest | 2 |
| Total | 28 |

Final reported result:

```text
Tests: 28 passed
```

The test suite covers account management, note operations, labels, image authorization, password protection, sharing permissions, offline synchronization, and real-time collaboration rules.

## 13. Manual Testing Guide

### 13.1. Account Management

1. Register a new account.
2. Verify the account through email if SMTP is enabled.
3. Log in and log out.
4. Test the forgot password function.
5. Update the profile and avatar.
6. Change the account password.
7. Change font size, note color, and theme preferences.

### 13.2. Simple Notes

1. Log in using User A.
2. Create a new note.
3. Edit its title and content.
4. Verify automatic saving.
5. Upload multiple images.
6. Create and attach labels.
7. Test live search and label filtering.
8. Pin and unpin the note.
9. Switch between grid and list views.
10. Delete a test note.

### 13.3. Password Protection and Sharing

1. Create a note using User A.
2. Enable password protection.
3. Verify that access requires the correct password.
4. Change and remove the note password.
5. Share a note with User B using Read permission.
6. Verify that User B cannot edit the note.
7. Change the permission to Edit.
8. Verify that User B can edit the note.
9. Revoke User B's permission.
10. Verify that User B can no longer access the note.

### 13.4. Real-time Collaboration

1. Open a normal browser window and an incognito window.
2. Log in as User A and User B separately.
3. Create a note using User A.
4. Share the note with User B using Edit permission.
5. Open the shared note in both windows.
6. Modify the note in one window.
7. Verify that the changes are reflected in the other window without a manual page reload.

Revision checking is used to prevent stale updates from silently overwriting newer content.

### 13.5. Offline Functionality

1. Log in using User A.
2. Create an unlocked note.
3. Open Chrome DevTools.
4. Select Network.
5. Change No throttling to Offline.
6. Create or edit an unlocked note owned by User A.
7. Verify the pending synchronization state.
8. Restore the connection by selecting No throttling.
9. Verify that the changes synchronize successfully.
10. Reload the page and verify that the changes remain available.

For shared notes, repeat the test using User B as the recipient.

Received shared notes are unavailable offline by design, even when the recipient has Edit permission.

### 13.6. Offline Limitations

The following restrictions are intentional security and consistency measures:

- Users can read and edit unlocked notes that they own, including notes shared with other users.
- Received shared notes require an online connection.
- Password-protected notes require an online connection.
- Image uploads, label changes, pin operations, and sharing changes require an online connection.
- Offline text updates require ownership and revision validation.
- Conflicting updates must not silently overwrite newer server data.
- Remote permission changes cannot be received by a disconnected device until it reconnects.

Because the Docker application runs on localhost, disconnecting Wi-Fi alone may not simulate an unavailable server.

Use the browser's Network Offline mode for reliable offline testing.

## 14. Email Testing

After configuring SMTP, execute:

```bash
docker compose --env-file .env.docker exec app php artisan notes:mail-test your_email@gmail.com
```

Check the recipient's inbox and spam folder to confirm delivery.

Email delivery requires valid SMTP credentials and an available Internet connection.

If SMTP credentials are unavailable, the application can still run using MAIL_MAILER=log, but real email delivery will not be available.

## 15. Docker Management

### Start the application

```bash
docker compose --env-file .env.docker up -d
```

### Rebuild after source changes

```bash
docker compose --env-file .env.docker up -d --build
```

### Stop services temporarily

```bash
docker compose --env-file .env.docker stop
```

### Start stopped services

```bash
docker compose --env-file .env.docker start
```

### Stop and remove containers

```bash
docker compose --env-file .env.docker down
```

### View service logs

```bash
docker compose --env-file .env.docker logs --tail=100 app reverb web db
```

### Apply environment configuration changes

```bash
docker compose --env-file .env.docker up -d
docker compose --env-file .env.docker exec app php artisan config:clear
```

### Data Persistence

Database records and uploaded application files are stored in Docker named volumes.

Normal container stopping, restarting, or recreation does not intentionally remove these volumes.

WARNING: Do not execute the following command unless you intentionally want to delete the stored application data:

```bash
docker compose --env-file .env.docker down -v
```

## 16. Project Structure

```text
NotesApp/
├── app/
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── docker/
│   ├── nginx.conf
│   ├── php.ini
│   └── start-app.sh
├── public/
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
├── routes/
├── storage/
├── tests/
├── .dockerignore
├── .env.example
├── .env.docker.example
├── .gitignore
├── artisan
├── compose.yaml
├── Dockerfile
├── composer.json
├── composer.lock
├── package.json
├── package-lock.json
├── phpunit.xml
├── setup-docker.ps1
├── test-docker.ps1
├── vite.config.js
└── README.md
```

Additional handover documents describe the implementation and contribution of individual team members.

## 17. Team Contributions

| Member | Responsibilities |
|---|---|
| Quý | Account management, authentication, email verification, password recovery, profile management, user preferences, and responsive interface |
| Hùng | Note CRUD, autosave, labels, image attachments, pinning, live search, PWA, offline storage, synchronization, and integration |
| Tài | Password-protected notes, sharing permissions, real-time collaboration, and revision conflict detection |

The final integrated version uses a common note editor and consistent authorization rules across the main workspace and shared notes.

## 18. Security

The application implements:

- Password hashing.
- CSRF protection.
- Session-based authentication.
- Server-side authorization.
- Input validation.
- Private note image storage.
- Password-protected notes.
- Read and Edit sharing permissions.
- Account-specific offline storage.
- Revision-based conflict detection.
- Environment-based secret management.

Never commit the following files or sensitive information:

- .env
- .env.docker
- Actual SMTP credentials.
- Database passwords.
- Laravel application keys.
- Reverb secrets.
- Private user uploads.

Dependencies and generated frontend assets are installed or built automatically during the Docker build.

## 19. Troubleshooting

### Docker Engine is not running

Start Docker Desktop and verify the connection using:

```bash
docker info
```

### Website cannot be accessed

Check the container status:

```bash
docker compose --env-file .env.docker ps
```

Inspect application logs:

```bash
docker compose --env-file .env.docker logs --tail=100 app web
```

### Cannot log in using demo accounts

Run the demo seeder:

```bash
docker compose --env-file .env.docker exec app php artisan db:seed --class=DockerDemoSeeder
```

Check that the email address and password are entered correctly.

### HTTP 419 during automated testing

Use test-docker.ps1 on Windows or the isolated Pest command provided in Section 12.

The automated testing environment must use APP_ENV=testing.

Do not disable CSRF protection to solve testing configuration problems.

### Email is not delivered

Verify the Gmail App Password, sender address, SMTP configuration, and Internet connection.

Check Laravel application logs for additional error information.

### Real-time updates are not working

Verify that the Reverb service is running:

```bash
docker compose --env-file .env.docker logs --tail=100 reverb
```

Ensure that REVERB_BROWSER_SAME_ORIGIN is enabled in .env.docker.

### Offline functionality is not working

Load the application while online first and allow the Service Worker to initialize.

Check Service Workers and IndexedDB under the Application tab in Chrome DevTools.

Use the Network Offline option to simulate a disconnected browser.

## 20. Deployment Status

The project is delivered using Docker Compose as a reproducible local deployment solution.

Application URL:

http://127.0.0.1:8080

The project does not require paid hosting or an external database server.

Public cloud hosting, public HTTPS access, and production uptime monitoring are not included in the current submission.

The Docker build and automated test suite were successfully executed on Windows. Instructions for macOS and Linux are also provided; compatibility on those platforms should be verified on the target machine.

## 21. Repository

https://github.com/QuyNg1006/NotesApp

## 22. License and Educational Purpose

This project was developed for educational purposes as part of the Web Programming Final Project (503073).

The project demonstrates full-stack web development, database management, account security, real-time communication, progressive web application functionality, automated testing, and containerized deployment.