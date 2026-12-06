<?php
/**
 * Kirim email sederhana. Di lingkungan lokal, isi email juga ditulis ke storage/mail.log
 * supaya alur seperti reset password bisa dicoba tanpa server email.
 */
function app_mail(string $to, string $subject, string $body): bool
{
    if (config('env') !== 'production') {
        app_log('mail.log', "KEPADA: $to | SUBJEK: $subject\n$body\n" . str_repeat('-', 40));
    }
    $headers = 'From: ' . config('mail.from') . "\r\nContent-Type: text/plain; charset=UTF-8";
    return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
}
