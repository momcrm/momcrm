<?php

declare(strict_types=1);

namespace App\EmailPreference\Controllers;

use App\EmailPreference\EmailPreferencePage;
use App\EmailPreference\Exceptions\CouldNotFindEmailPreference;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The page where someone says whether they want a team's marketing emails,
 * for whoever has their link. Opening it changes nothing, so a mail scanner
 * that follows the link does not unsubscribe anyone.
 */
final class ShowEmailPreferencesController
{
    /**
     * @throws CouldNotFindEmailPreference
     */
    public function __invoke(string $token): Response
    {
        return Inertia::render('email-preferences/show', [
            ...EmailPreferencePage::props(EmailPreferencePage::preference($token)),
            'token' => $token,
        ]);
    }
}
