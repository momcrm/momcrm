<?php

declare(strict_types=1);

namespace App\Portal;

/**
 * Session keys for the customer portal.
 */
final class PortalSession
{
    /**
     * The staff member viewing the portal as a contact. While it is set the
     * portal is read-only.
     */
    public const string VIEWING_AS = 'portal.viewing_as';

    /**
     * When the contact signed in to the portal in this browser, as a Unix
     * time. A sign-in from before the contact's sign-ins were last ended
     * (ContactEloquentModel) no longer counts.
     */
    public const string SIGNED_IN_AT = 'portal.signed_in_at';

    /**
     * The team whose portal someone is on their way in to, from the link that
     * brought them to the log-in page (PortalSignIn).
     */
    public const string SIGNING_IN_TO = 'portal.signing_in_to';
}
