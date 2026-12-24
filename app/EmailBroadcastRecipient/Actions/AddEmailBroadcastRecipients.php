<?php

declare(strict_types=1);

namespace App\EmailBroadcastRecipient\Actions;

use App\EmailBroadcast\EmailBroadcast;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientStatusEnum;
use App\EmailBroadcastRecipient\Properties\BroadcastId;
use App\EmailBroadcastRecipient\Properties\Company;
use App\EmailBroadcastRecipient\Properties\Email;
use App\EmailBroadcastRecipient\Properties\FirstName;
use App\EmailBroadcastRecipient\Properties\Id;
use App\EmailBroadcastRecipient\Properties\LastName;
use App\EmailBroadcastRecipient\Properties\RecordId;
use App\EmailBroadcastRecipient\Properties\RecordType;
use App\EmailBroadcastRecipient\Properties\Status;
use App\EmailBroadcastRecipient\Properties\TeamId;
use App\EmailBroadcastRecipient\Properties\Token;
use App\EmailPreference\Properties\Email as PreferenceEmail;
use App\Shared\MorphMapKeyEnum;
use App\Shared\Table;
use Illuminate\Support\Facades\DB;

/**
 * Makes a batch of people recipients of a broadcast, each waiting to be
 * sent to. An address the broadcast already goes to is left as it is, so
 * the broadcast reaches an address once however many leads and contacts
 * share it, and adding the same people twice changes nothing.
 */
final class AddEmailBroadcastRecipients
{
    /**
     * @param  list<array{id: string, email: string, first_name: ?string, last_name: ?string, company: ?string}>  $people
     */
    public static function fromPeople(EmailBroadcast $broadcast, MorphMapKeyEnum $recordType, array $people): void
    {
        $now = now();
        $rows = [];

        foreach ($people as $person) {
            $email = PreferenceEmail::normalise($person['email']);

            if ($email === null) {
                continue;
            }

            $rows[$email] ??= [
                Id::getDatabaseTableColumnName() => Id::generate()->toString(),
                BroadcastId::getDatabaseTableColumnName() => $broadcast->getId()->toString(),
                TeamId::getDatabaseTableColumnName() => $broadcast->getTeamId()->toString(),
                Email::getDatabaseTableColumnName() => $email,
                FirstName::getDatabaseTableColumnName() => $person['first_name'],
                LastName::getDatabaseTableColumnName() => $person['last_name'],
                Company::getDatabaseTableColumnName() => $person['company'],
                RecordType::getDatabaseTableColumnName() => $recordType->value,
                RecordId::getDatabaseTableColumnName() => $person['id'],
                Token::getDatabaseTableColumnName() => Token::generate(),
                Status::getDatabaseTableColumnName() => EmailBroadcastRecipientStatusEnum::Pending->value,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            DB::table(Table::EmailBroadcastRecipients->value)->insertOrIgnore(array_values($rows));
        }
    }
}
