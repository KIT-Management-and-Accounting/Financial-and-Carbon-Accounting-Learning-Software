<?php
// mailer.php
// Zentrale Mail-Funktion über PHPMailer + WEB.DE

// Namespaces von PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// PHPMailer-Klassen einbinden
require __DIR__ . '/vendor/phpmailer/src/Exception.php';
require __DIR__ . '/vendor/phpmailer/src/PHPMailer.php';
require __DIR__ . '/vendor/phpmailer/src/SMTP.php';
require_once __DIR__ . '/config.php';

/**
 * Versendet eine Passwort-Reset-Mail mit Link.
 *
 * @param string $toEmail  Zieladresse (User)
 * @param string $resetUrl Link zum Zurücksetzen
 * @return bool            true bei Erfolg, sonst false
 */
function sendPasswordResetMail(string $toEmail, string $resetUrl): bool
{
    // Neues PHPMailer-Objekt
    $mail = new PHPMailer(true);
    $mailConfig = appConfig()['mail'];

    try {
        // 🔎 DEBUG-OUTPUT AKTIVIEREN (nur lokal!)
        // 0 = aus, 2 = ausführlich
        $mail->SMTPDebug  = 0;
        $mail->Debugoutput = '';

        if (!$mailConfig['host'] || !$mailConfig['username'] || !$mailConfig['password']) {
            throw new RuntimeException('Mail configuration is missing. Create config.local.php or set SMTP_* environment variables.');
        }

        // SMTP-Konfiguration
        $mail->isSMTP();
        $mail->Host       = $mailConfig['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $mailConfig['username'];
        $mail->Password   = $mailConfig['password'];

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $mailConfig['port'];

        // Absender & Empfänger
        $mail->CharSet = 'UTF-8';
        $mail->setFrom($mailConfig['from'] ?: $mailConfig['username'], $mailConfig['from_name']);
        $mail->addAddress($toEmail); // Empfänger

        // Nur Text, kein HTML nötig
        $mail->isHTML(false);
        $mail->Subject = 'Passwort zurücksetzen';
        $mail->Body    =
            "Hallo,\n\n" .
            "für deinen Zugang zur Lernplattform 'Financial Accounting & Corporate Carbon' " .
            "wurde ein Passwort-Reset angefordert.\n\n" .
            "Du kannst dein Passwort über folgenden Link zurücksetzen:\n" .
            $resetUrl . "\n\n" .
            "Dieser Link ist 1 Stunde gültig.\n\n" .
            "Falls du diese Anfrage nicht gestellt hast, kannst du diese E-Mail ignorieren.\n";

        // Mail senden
        $mail->send();
        return true;

    } catch (Exception $e) {
        // Fehlermeldung für Debug-Zwecke ausgeben (nur lokal!)
        echo '<pre>PHPMailer-Fehler: ' . htmlspecialchars($e->getMessage()) . "</pre>";
        return false;
    }
}
