<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Ses;

use Aws\SesV2\Exception\SesV2Exception;
use Aws\SesV2\SesV2Client;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * A team's tenant in Amazon SES, which keeps the team's standing apart from
 * the others' and can be paused by itself. SES refuses an email that names
 * a tenant it does not have, so the tenant is made before a team's first
 * emails go.
 */
final class SesTenant
{
    /**
     * Whether the team's marketing emails may go now. Asked before any of
     * them is handed over, because an email SES refuses is not tried again:
     * while the team's tenant is paused, or SES cannot be asked, they wait.
     */
    public static function canSend(string $teamId): bool
    {
        if (! SesMarketing::hasTenants()) {
            return true;
        }

        $name = SesMarketing::tenantName($teamId);
        $known = 'ses-tenant:'.hash('sha256', implode('|', [$name, SesMarketing::identityArn(), SesMarketing::configurationSet()]));

        try {
            $client = app(SesV2Client::class);

            if (! Cache::has($known)) {
                self::make($client, $name);
                Cache::forever($known, true);
            }

            $status = $client->getTenant(['TenantName' => $name])->search('Tenant.SendingStatus');
        } catch (SesV2Exception $exception) {
            // Made again next time, in case it is the tenant that is gone.
            Cache::forget($known);
            report($exception);

            return false;
        }

        if ($status === 'DISABLED') {
            Log::warning('Amazon SES has paused a team\'s marketing emails, so they wait.', ['team' => $teamId, 'tenant' => $name]);

            return false;
        }

        return true;
    }

    /**
     * Makes the tenant and lets it use the sending domain and the
     * configuration set. Whatever is there already is left as it is.
     */
    private static function make(SesV2Client $client, string $name): void
    {
        self::unlessThere(fn () => $client->createTenant(['TenantName' => $name]));

        foreach ([(string) SesMarketing::identityArn(), SesMarketing::configurationSetArn()] as $arn) {
            self::unlessThere(fn () => $client->createTenantResourceAssociation(['TenantName' => $name, 'ResourceArn' => $arn]));
        }
    }

    private static function unlessThere(Closure $create): void
    {
        try {
            $create();
        } catch (SesV2Exception $exception) {
            if ($exception->getAwsErrorCode() !== 'AlreadyExistsException') {
                throw $exception;
            }
        }
    }
}
