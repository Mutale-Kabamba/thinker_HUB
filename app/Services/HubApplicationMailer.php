<?php

namespace App\Services;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Testing\Fakes\MailFake;

/**
 * Sends hub application emails immediately (not queued), falling back to the SMTP
 * mailer when the primary mailer fails. Never throws: returns whether it was sent.
 */
class HubApplicationMailer
{
    public static function send(string $toEmail, Mailable $mailable, string $context, string $referenceCode): bool
    {
        $toEmail = trim($toEmail);
        if ($toEmail === '') {
            return false;
        }

        try {
            Mail::to($toEmail)->send($mailable);
            Log::info("Hub application email sent [{$context}]", [
                'to' => $toEmail,
                'reference' => $referenceCode,
                'mailer' => config('mail.default'),
            ]);

            return true;
        } catch (\Throwable $primaryException) {
            Log::warning("Primary mailer failed for [{$context}] ({$referenceCode}): {$primaryException->getMessage()}", [
                'to' => $toEmail,
                'mailer' => config('mail.default'),
            ]);

            $isFake = Mail::getFacadeRoot() instanceof MailFake;
            $smtpHost = trim((string) config('mail.mailers.smtp.host', ''));

            if (! $isFake && config('mail.default') !== 'smtp' && $smtpHost !== '') {
                try {
                    Mail::mailer('smtp')->to($toEmail)->send($mailable);
                    Log::info("Hub application email sent via SMTP failover [{$context}]", [
                        'to' => $toEmail,
                        'reference' => $referenceCode,
                    ]);

                    return true;
                } catch (\Throwable $fallbackException) {
                    Log::error("SMTP failover also failed for [{$context}] ({$referenceCode}): {$fallbackException->getMessage()}", [
                        'to' => $toEmail,
                    ]);
                }
            }

            return false;
        }
    }
}
