NOTESAPP – WEB PROGRAMMING FINAL PROJECT (503073)

QUICK START GUIDE

1. REQUIREMENTS

- Docker Desktop with Docker Compose V2.
- Internet connection for the first Docker build.
- Modern web browser.

No separate PHP, MySQL, Composer, Node.js, or XAMPP installation is required.

2. PREPARATION

Extract the submitted ZIP archive.

Open a terminal in the directory containing Dockerfile, compose.yaml, and artisan.

Start Docker Desktop.

3. CREATE ENVIRONMENT CONFIGURATION

Windows PowerShell:

powershell -NoProfile -ExecutionPolicy Bypass -File .\setup-docker.ps1

macOS/Linux:

Copy .env.docker.example to .env.docker and generate the application key, database passwords, and Reverb secrets.

See Section 7 of README.md for detailed instructions.

4. BUILD AND START

docker compose --env-file .env.docker up -d --build

The first build requires Internet access and may take several minutes or longer.

5. CHECK CONTAINERS

docker compose --env-file .env.docker ps

Services: db, app, reverb, web.

6. CREATE DEMO ACCOUNTS

docker compose --env-file .env.docker exec app php artisan db:seed --class=DockerDemoSeeder

7. OPEN THE APPLICATION

http://127.0.0.1:8080

8. DEMO ACCOUNTS

User A:
Email: test@example.com
Password: Test123456

User B:
Email: userb@example.com
Password: Test123456

User C:
Email: userc@example.com
Password: Test123456

9. EMAIL CONFIGURATION

The default mail mode is log.

To enable actual email delivery, configure Gmail SMTP credentials in .env.docker.

See Section 8 of README.md.

10. AUTOMATED TESTING

Windows:

powershell -NoProfile -ExecutionPolicy Bypass -File .\test-docker.ps1

macOS/Linux:

See Section 12 of README.md.

Final reported test result: 28 passed.

11. STOP THE APPLICATION

docker compose --env-file .env.docker down

Do not add -v because it deletes stored application data.

12. START AGAIN

docker compose --env-file .env.docker up -d

13. ADDITIONAL INFORMATION

See README.md for:

- Full installation instructions.
- Docker architecture.
- SMTP configuration.
- Manual testing.
- Real-time collaboration.
- Offline synchronization.
- Security restrictions.
- Troubleshooting.
- Team contributions.

GitHub repository:
https://github.com/QuyNg1006/NotesApp

Deployment method: Docker Compose (local).

Public hosting is not required to run this submitted version.