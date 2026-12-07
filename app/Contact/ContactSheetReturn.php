<?php

declare(strict_types=1);

namespace App\Contact;

use Illuminate\Support\Uri;

/**
 * Where a change made in a contact's sheet goes back to: the Contacts page
 * as the person left it, with its filters, sort and page, when they came from
 * there, and otherwise the contact's company's Contacts tab.
 */
final class ContactSheetReturn
{
    /**
     * The page as it was, naming the contact to open there or, without one,
     * opening none.
     */
    public static function to(string $customerId, ?string $openContactId = null): string
    {
        $previous = Uri::of(url()->previous());
        $list = Uri::of(route('contacts.index'));
        $tab = Uri::of(route('customers.contacts', $customerId));
        $back = (in_array($previous->path(), [$list->path(), $tab->path()], true) ? $previous : $tab)->withoutQuery(['contact']);

        return ($openContactId === null ? $back : $back->withQuery(['contact' => $openContactId]))->value();
    }
}
