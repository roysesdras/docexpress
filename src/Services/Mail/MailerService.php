<?php

declare(strict_types=1);

namespace App\Services\Mail;

use PHPMailer\PHPMailer\PHPMailer;
use Throwable;

final class MailerService
{
    public function send(string $toEmail, string $toName, string $subject, string $htmlBody, string $textBody = ''): bool
    {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->CharSet = 'UTF-8';
            $mail->Host = (string) ($_ENV['MAIL_HOST'] ?? 'mailpit');
            $mail->Port = (int) ($_ENV['MAIL_PORT'] ?? 1025);

            $username = (string) ($_ENV['MAIL_USERNAME'] ?? '');
            $password = (string) ($_ENV['MAIL_PASSWORD'] ?? '');
            $encryption = (string) ($_ENV['MAIL_ENCRYPTION'] ?? '');

            if ($username !== '') {
                $mail->SMTPAuth = true;
                $mail->Username = $username;
                $mail->Password = $password;
            } else {
                $mail->SMTPAuth = false;
            }

            if ($encryption === 'tls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } elseif ($encryption === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } else {
                $mail->SMTPAutoTLS = false;
            }

            $fromAddress = trim((string) ($_ENV['MAIL_FROM_ADDRESS'] ?? ''));
            if ($fromAddress === '') {
                $fromAddress = $username !== '' ? $username : 'no-reply@docexpress.local';
            }
            $fromName = trim((string) ($_ENV['MAIL_FROM_NAME'] ?? '')) ?: 'DocExpress';

            $mail->setFrom($fromAddress, $fromName);
            $mail->addAddress($toEmail, $toName);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = $textBody !== '' ? $textBody : strip_tags($htmlBody);

            return $mail->send();
        } catch (Throwable $e) {
            error_log('[MailerService] Erreur envoi email : ' . $e->getMessage());
            return false;
        }
    }

    public function sendEmailVerification(string $toEmail, string $toName, string $verifyUrl): bool
    {
        $safeName = e($toName);
        $safeUrl = e($verifyUrl);
        $html = <<<HTML
            <div style="font-family:Arial,sans-serif;max-width:560px;margin:0 auto;color:#1e293b;line-height:1.6;">
                <h2 style="color:#1e3a8a;">Bienvenue sur DocExpress</h2>
                <p>Bonjour {$safeName},</p>
                <p>Merci pour votre inscription. Cliquez sur le bouton ci-dessous pour confirmer votre adresse email :</p>
                <p style="margin:24px 0;">
                    <a href="{$safeUrl}" style="display:inline-block;background:#1e3a8a;color:#ffffff;padding:12px 20px;border-radius:8px;text-decoration:none;font-weight:bold;">
                        Vérifier mon adresse email
                    </a>
                </p>
                <p style="font-size:13px;color:#64748b;">Ce lien expire dans 24 heures. Si vous n'êtes pas à l'origine de cette demande, ignorez ce message.</p>
            </div>
        HTML;

        return $this->send($toEmail, $toName, 'Vérifiez votre adresse email sur DocExpress', $html);
    }

    public function sendPasswordReset(string $toEmail, string $toName, string $resetUrl): bool
    {
        $safeName = e($toName);
        $safeUrl = e($resetUrl);
        $html = <<<HTML
            <div style="font-family:Arial,sans-serif;max-width:560px;margin:0 auto;color:#1e293b;line-height:1.6;">
                <h2 style="color:#1e3a8a;">Réinitialisation de votre mot de passe</h2>
                <p>Bonjour {$safeName},</p>
                <p>Vous avez demandé à réinitialiser le mot de passe de votre compte DocExpress. Utilisez le lien ci-dessous :</p>
                <p style="margin:24px 0;">
                    <a href="{$safeUrl}" style="display:inline-block;background:#1e3a8a;color:#ffffff;padding:12px 20px;border-radius:8px;text-decoration:none;font-weight:bold;">
                        Définir un nouveau mot de passe
                    </a>
                </p>
                <p style="font-size:13px;color:#64748b;">Ce lien est valable pendant 1 heure. Si vous n'avez pas fait cette demande, vous pouvez ignorer cet email.</p>
            </div>
        HTML;

        return $this->send($toEmail, $toName, 'Réinitialisation de votre mot de passe DocExpress', $html);
    }

    public function sendPaymentConfirmation(
        string $toEmail,
        string $toName,
        string $planName,
        string $amountFormatted,
        string $expiresFormatted
    ): bool {
        $safeName = e($toName);
        $safePlan = e($planName);
        $safeAmount = e($amountFormatted);
        $safeExpires = e($expiresFormatted);
        $html = <<<HTML
            <div style="font-family:Arial,sans-serif;max-width:560px;margin:0 auto;color:#1e293b;line-height:1.6;">
                <h2 style="color:#065f46;">Paiement confirmé sur DocExpress</h2>
                <p>Bonjour {$safeName},</p>
                <p>Votre paiement de <strong>{$safeAmount}</strong> via FedaPay a bien été confirmé.</p>
                <p>Votre offre <strong>{$safePlan}</strong> est désormais active jusqu'au <strong>{$safeExpires}</strong>. Tous les documents et l'export Word sont débloqués dans votre espace.</p>
                <p style="font-size:13px;color:#64748b;">Merci pour votre confiance. L'équipe DocExpress.</p>
            </div>
        HTML;

        return $this->send($toEmail, $toName, "Confirmation de votre offre {$planName} sur DocExpress", $html);
    }

    public function sendDocumentPdf(
        string $toEmail,
        string $toName,
        string $subject,
        string $messageText,
        string $pdfBytes,
        string $pdfFilename,
        ?string $replyToEmail = null,
        ?string $replyToName = null
    ): bool {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->CharSet = 'UTF-8';
            $mail->Host = (string) ($_ENV['MAIL_HOST'] ?? 'mailpit');
            $mail->Port = (int) ($_ENV['MAIL_PORT'] ?? 1025);

            $username = (string) ($_ENV['MAIL_USERNAME'] ?? '');
            $password = (string) ($_ENV['MAIL_PASSWORD'] ?? '');
            $encryption = (string) ($_ENV['MAIL_ENCRYPTION'] ?? '');

            if ($username !== '') {
                $mail->SMTPAuth = true;
                $mail->Username = $username;
                $mail->Password = $password;
            } else {
                $mail->SMTPAuth = false;
            }

            if ($encryption === 'tls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } elseif ($encryption === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } else {
                $mail->SMTPAutoTLS = false;
            }

            $fromAddress = trim((string) ($_ENV['MAIL_FROM_ADDRESS'] ?? ''));
            if ($fromAddress === '') {
                $fromAddress = $username !== '' ? $username : 'no-reply@docexpress.local';
            }
            $fromName = trim((string) ($_ENV['MAIL_FROM_NAME'] ?? '')) ?: 'DocExpress';

            $mail->setFrom($fromAddress, $fromName);
            $mail->addAddress($toEmail, $toName);

            if ($replyToEmail !== null && filter_var($replyToEmail, FILTER_VALIDATE_EMAIL)) {
                $mail->addReplyTo($replyToEmail, $replyToName ?: $fromName);
            }

            $mail->addStringAttachment($pdfBytes, $pdfFilename, PHPMailer::ENCODING_BASE64, 'application/pdf');

            $safeBody = nl2br(e($messageText));
            $safeSender = e($replyToName ?: $fromName);
            $html = <<<HTML
                <div style="font-family:Arial,sans-serif;max-width:580px;margin:0 auto;color:#1e293b;line-height:1.6;">
                    <div style="border-left:4px solid #065f46;padding-left:14px;margin-bottom:18px;">
                        <p style="margin:0;font-size:15px;font-weight:bold;color:#065f46;">{$safeSender}</p>
                    </div>
                    <div style="font-size:14px;">{$safeBody}</div>
                    <p style="margin-top:22px;font-size:12px;color:#64748b;border-top:1px solid #e2e8f0;padding-top:10px;">
                        Document joint au format PDF ({$pdfFilename}). Envoyé via DocExpress.
                    </p>
                </div>
            HTML;

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $html;
            $mail->AltBody = $messageText;

            return $mail->send();
        } catch (Throwable $e) {
            error_log('[MailerService::sendDocumentPdf] Erreur envoi email : ' . $e->getMessage());
            return false;
        }
    }
}
