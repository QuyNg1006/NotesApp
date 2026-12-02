# NotesApp

A web-based note management application built with Laravel. NotesApp provides account management, email verification, password recovery, profile customization, and avatar management.

## 1. Technologies

Backend: PHP 8.3+, Laravel 13

Database: MySQL

Frontend: Blade, Bootstrap 5

Build Tool: Vite 8

Testing: Pest 5

## 2. Main Features

Account Management

User registration

Login and logout

Email verification

Forgot password and password reset

Session-based authentication

Profile Management

Update name and email address

Email re-verification after changing email

Upload profile avatar

Replace existing avatar

Remove profile avatar

Automatic deletion of replaced avatar files

Note Management

The application includes the initial database structure for notes, tags, note images, and their relationships.

## 3. Requirements

PHP 8.3 or later

Composer

Node.js and npm

MySQL

Git

## 4. Installation

Clone the repository:

git clone <YOUR_REPOSITORY_URL>
cd NotesApp

Install PHP dependencies:

composer install

Install frontend dependencies:

npm install

Create the environment file:

Copy-Item .env.example .env

Generate the application key:

php artisan key:generate

## 5. Database Configuration

Create a MySQL database named notes_app.

Update .env:

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=notes_app
DB_USERNAME=your_database_username
DB_PASSWORD=your_database_password

Run migrations:

php artisan migrate

## 6. Storage Configuration

Create the public storage symbolic link:

php artisan storage:link

Uploaded profile avatars are stored using Laravel's public storage disk.

## 7. Email Configuration

The default .env.example uses:

MAIL_MAILER=log

In this configuration, verification and password reset emails are written to:

storage/logs/laravel.log

For real email delivery, configure SMTP settings in .env.

## 8. Run the Application

Start the Laravel development server:

php artisan serve

Start Vite in another terminal:

npm run dev

Open:

http://127.0.0.1:8000

## 9. Production Frontend Build

npm run build

## 10. Run Tests

php artisan test

## 11. Project Structure

NotesApp/
├── app/
│   ├── Http/Controllers/
│   └── Models/
├── bootstrap/
├── config/
├── database/
│   ├── migrations/
│   └── seeders/
├── public/
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
├── routes/
├── storage/
├── tests/
├── .env.example
├── composer.json
├── composer.lock
├── package.json
├── package-lock.json
└── vite.config.js

## 12. Security Notes

Never commit the .env file.

Do not publish database passwords or SMTP credentials.

Use appropriate environment settings for production.

Keep uploaded user files outside the source code repository.

## 13. License

This project is developed for educational purposes.