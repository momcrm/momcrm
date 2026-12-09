<?php

declare(strict_types=1);

namespace App\Connector\Types\Imap;

use App\Connector\PublicAddress;
use Mom\Connectors\CouldNotReachConnector;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Symfony\Component\Mime\Email;
use Throwable;
use Webklex\PHPIMAP\ClientManager;
use Webklex\PHPIMAP\Exceptions\AuthFailedException;
use Webklex\PHPIMAP\Exceptions\ConnectionFailedException;
use Webklex\PHPIMAP\Exceptions\ImapBadRequestException;
use Webklex\PHPIMAP\Exceptions\ImapServerErrorException;
use Webklex\PHPIMAP\Exceptions\ResponseException;
use Webklex\PHPIMAP\IMAP;

/**
 * Real IMAP and SMTP servers: IMAP through webklex/php-imap, SMTP through
 * Symfony Mailer. The host is whatever someone typed in, so every connection
 * is made to an address of it that was checked first (PublicAddress).
 */
final class WebklexMailServers implements MailServers
{
    private const int TIMEOUT_IN_SECONDS = 20;

    public function inbox(MailServerSettings $settings): ImapInbox
    {
        $address = self::addressOf($settings->imapHost);

        try {
            $client = new ClientManager(['options' => ['fetch' => IMAP::FT_PEEK]])->make([
                'host' => PublicAddress::forUrl($address),
                // The certificate must still be the one for the name that was typed.
                'ssl_options' => ['peer_name' => $settings->imapHost],
                'port' => $settings->imapPort,
                'protocol' => 'imap',
                'encryption' => $settings->imapEncryption === MailServerSettings::ENCRYPTION_NONE ? false : $settings->imapEncryption,
                'validate_cert' => true,
                'username' => $settings->imapUsername,
                'password' => $settings->imapPassword,
                'timeout' => self::TIMEOUT_IN_SECONDS,
            ]);

            try {
                $client->connect();
            } catch (ConnectionFailedException $exception) {
                throw CouldNotReachConnector::unavailable(ImapConnector::COMPANY, $exception);
            } catch (AuthFailedException|ImapBadRequestException|ImapServerErrorException|ResponseException) {
                // The server was reached and answered the sign-in with a refusal.
                throw CouldNotReachConnector::needsReconnect(ImapConnector::COMPANY);
            }

            $status = (array) $client->getConnection()->examineFolder('INBOX')->validatedData();
            $uidValidity = $status['uidvalidity'] ?? 0;

            return new WebklexImapInbox($client, is_numeric($uidValidity) ? (int) $uidValidity : 0);
        } catch (Throwable $exception) {
            throw WebklexImapInbox::failure($exception);
        }
    }

    public function checkSmtp(MailServerSettings $settings): void
    {
        $transport = self::transport($settings);

        try {
            $transport->start();
            $transport->stop();
        } catch (TransportExceptionInterface $exception) {
            throw self::smtpFailure($exception);
        }
    }

    public function send(MailServerSettings $settings, Email $email): void
    {
        try {
            self::transport($settings)->send($email);
        } catch (TransportExceptionInterface $exception) {
            throw self::smtpFailure($exception);
        }
    }

    /**
     * @throws CouldNotReachConnector
     */
    private static function transport(MailServerSettings $settings): EsmtpTransport
    {
        $address = self::addressOf($settings->smtpHost);

        $transport = new EsmtpTransport(PublicAddress::forUrl($address), $settings->smtpPort, $settings->smtpEncryption === MailServerSettings::ENCRYPTION_SSL);

        match ($settings->smtpEncryption) {
            MailServerSettings::ENCRYPTION_STARTTLS => $transport->setRequireTls(true),
            MailServerSettings::ENCRYPTION_NONE => $transport->setAutoTls(false),
            default => null,
        };

        $stream = $transport->getStream();

        if ($stream instanceof SocketStream) {
            $stream->setTimeout(self::TIMEOUT_IN_SECONDS);
            // The certificate must still be the one for the name that was typed.
            $stream->setStreamOptions(['ssl' => ['peer_name' => $settings->smtpHost]]);
        }

        return $transport->setUsername($settings->smtpUsername)->setPassword($settings->smtpPassword);
    }

    /**
     * The address to connect to for the host: one the name leads to that has
     * been checked, so the connection can't be sent somewhere else between
     * the check and the connection.
     *
     * @throws CouldNotReachConnector
     */
    private static function addressOf(string $host): string
    {
        return PublicAddress::of($host)
            ?? throw CouldNotReachConnector::refused((string) __(':host is not a mail server MomCRM may connect to.', ['host' => $host]));
    }

    private static function smtpFailure(TransportExceptionInterface $exception): CouldNotReachConnector
    {
        return str_starts_with($exception->getMessage(), 'Failed to authenticate')
            ? CouldNotReachConnector::needsReconnect(ImapConnector::COMPANY)
            : CouldNotReachConnector::unavailable(ImapConnector::COMPANY, $exception);
    }
}
