<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Ses;

use App\Shared\Types;

/**
 * What an installation that sends its marketing emails through Amazon SES
 * has set for it. Nothing here applies until a configuration set is named,
 * and a team only gets a tenant of its own once the rest is filled in too.
 */
final class SesMarketing
{
    /**
     * The tag that says which team an email is from, in what SES reports back.
     */
    public const string TEAM_TAG = 'team';

    /**
     * The tag that says which of a broadcast's recipients an email is to,
     * or which of a sequence's emails it is.
     */
    public const string RECIPIENT_TAG = 'recipient';

    public static function configurationSet(): ?string
    {
        return Types::nullableString(config('marketing.ses.configuration_set'));
    }

    /**
     * The SNS topic bounces and complaints are taken from.
     */
    public static function topicArn(): ?string
    {
        return Types::nullableString(config('marketing.ses.topic_arn'));
    }

    /**
     * Whether bounces and complaints are heard of at all, so that a
     * broadcast with none can say so.
     */
    public static function reportsFeedback(): bool
    {
        return self::configurationSet() !== null && self::topicArn() !== null;
    }

    /**
     * The ARN of the domain or address marketing emails come from.
     */
    public static function identityArn(): ?string
    {
        return Types::nullableString(config('marketing.ses.identity_arn'));
    }

    /**
     * The configuration set's ARN: it is in the same account and region as
     * the identity (arn:aws:ses:region:account:identity/example.com).
     */
    public static function configurationSetArn(): string
    {
        return implode(':', array_slice(explode(':', (string) self::identityArn()), 0, 5)).':configuration-set/'.self::configurationSet();
    }

    /**
     * The region the identity is in, which is the one to send from.
     */
    public static function region(): string
    {
        return explode(':', (string) self::identityArn())[3] ?? '';
    }

    /**
     * Whether each team sends as a tenant of its own.
     */
    public static function hasTenants(): bool
    {
        return self::configurationSet() !== null
            && self::identityArn() !== null
            && Types::nullableString(config('marketing.ses.key')) !== null
            && Types::nullableString(config('marketing.ses.secret')) !== null;
    }

    public static function tenantName(string $teamId): string
    {
        return "team-{$teamId}";
    }

    /**
     * What a team's marketing email tells SES about itself.
     *
     * @param  ?string  $recipientId  which of a broadcast's recipients, or of a sequence's emails, it is; none for a test
     * @return array<string, string>
     */
    public static function headers(string $teamId, ?string $recipientId = null): array
    {
        $configurationSet = self::configurationSet();

        if ($configurationSet === null) {
            return [];
        }

        return [
            'X-SES-CONFIGURATION-SET' => $configurationSet,
            'X-SES-MESSAGE-TAGS' => self::TEAM_TAG."={$teamId}".($recipientId === null ? '' : ', '.self::RECIPIENT_TAG."={$recipientId}"),
            ...self::hasTenants() ? ['X-SES-TENANT' => self::tenantName($teamId)] : [],
        ];
    }
}
