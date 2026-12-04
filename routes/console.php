<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


Artisan::command('notes:mail-test {recipient}', function () {
    $recipient = $this->argument('recipient');
    if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        $this->error('Invalid recipient email address.'); return 1;
    }
    if (config('mail.default') !== 'smtp' || !config('mail.mailers.smtp.username') || !config('mail.mailers.smtp.password') || config('mail.from.address') !== config('mail.mailers.smtp.username')) {
        $this->error('Configure SMTP sender, App Password and matching MAIL_FROM_ADDRESS in .env; run php artisan config:clear.'); return 1;
    }
    try {
        \Illuminate\Support\Facades\Mail::raw('NotesApp SMTP test. This message confirms the application can submit mail to the SMTP server.', function ($message) use ($recipient) {
            $message->to($recipient)->subject('NotesApp SMTP test');
        });
        $this->info('SMTP accepted the message. Check the recipient inbox and spam folder.'); return 0;
    } catch (\Throwable $e) {
        $this->error('SMTP delivery failed ('.get_class($e).'). Check sender credentials, network and TLS.'); return 1;
    }
})->purpose('Send a single SMTP test message');
