<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Ses;

use App\Shared\Types;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * A message Amazon SNS posted. Anyone can post to the address it comes to,
 * so nothing in it is to be believed until its signature has been checked.
 */
final readonly class SnsMessage
{
    /**
     * What is signed in each type of message, in the order it is signed.
     */
    private const array SIGNED = [
        'Notification' => ['Message', 'MessageId', 'Subject', 'Timestamp', 'TopicArn', 'Type'],
        'SubscriptionConfirmation' => ['Message', 'MessageId', 'SubscribeURL', 'Timestamp', 'Token', 'TopicArn', 'Type'],
        'UnsubscribeConfirmation' => ['Message', 'MessageId', 'SubscribeURL', 'Timestamp', 'Token', 'TopicArn', 'Type'],
    ];

    /**
     * @param  array<string, string>  $fields
     */
    private function __construct(
        private array $fields,
    ) {}

    public static function fromBody(string $body): self
    {
        $decoded = json_decode($body, true);

        return new self(is_array($decoded) ? array_filter($decoded, fn (mixed $value, int|string $key): bool => is_string($value) && is_string($key), ARRAY_FILTER_USE_BOTH) : []);
    }

    public function type(): string
    {
        return $this->get('Type');
    }

    public function topicArn(): string
    {
        return $this->get('TopicArn');
    }

    /**
     * What was published to the topic, or an empty array when it is not JSON.
     *
     * @return array<string, mixed>
     */
    public function content(): array
    {
        $content = json_decode($this->get('Message'), true);

        return is_array($content) && ! array_is_list($content) ? Types::stringKeyed($content) : [];
    }

    /**
     * Whether Amazon SNS signed this message as it stands.
     *
     * @throws ConnectionException When the certificate cannot be fetched.
     */
    public function isGenuine(): bool
    {
        $signature = base64_decode($this->get('Signature'), true);
        $algorithm = match ($this->get('SignatureVersion')) {
            '1' => OPENSSL_ALGO_SHA1,
            '2' => OPENSSL_ALGO_SHA256,
            default => null,
        };

        if (! isset(self::SIGNED[$this->type()]) || $algorithm === null || $signature === false || $signature === '' || ! self::isFromSns($this->get('SigningCertURL'), '.pem')) {
            return false;
        }

        $key = openssl_pkey_get_public(self::certificate($this->get('SigningCertURL')));

        return $key !== false && openssl_verify($this->signedText(), $signature, $key, $algorithm) === 1;
    }

    /**
     * Tells SNS that this app does want the topic's messages. Only for a
     * message found genuine.
     */
    public function confirmSubscription(): void
    {
        if (self::isFromSns($this->get('SubscribeURL'))) {
            Http::timeout(10)->withoutRedirecting()->get($this->get('SubscribeURL'))->throw();
        }
    }

    private function get(string $field): string
    {
        return $this->fields[$field] ?? '';
    }

    private function signedText(): string
    {
        $text = '';

        foreach (self::SIGNED[$this->type()] ?? [] as $field) {
            if (isset($this->fields[$field])) {
                $text .= "{$field}\n{$this->fields[$field]}\n";
            }
        }

        return $text;
    }

    /**
     * Whether an address is one of SNS's own, over HTTPS. The address comes
     * from the message, so without this anyone could name a certificate, or
     * a page to be fetched, of theirs.
     */
    private static function isFromSns(string $url, string $ending = ''): bool
    {
        $parts = parse_url($url);

        return is_array($parts)
            && ($parts['scheme'] ?? null) === 'https'
            && ! isset($parts['port'])
            && ! isset($parts['user'])
            && preg_match('/\Asns\.[a-z0-9-]+\.amazonaws\.com(\.cn)?\z/', $parts['host'] ?? '') === 1
            && str_ends_with($parts['path'] ?? '', $ending);
    }

    private static function certificate(string $url): string
    {
        return Cache::remember('sns-certificate:'.hash('sha256', $url), now()->addDay(), fn (): string => Http::timeout(10)->withoutRedirecting()->get($url)->throw()->body());
    }
}
