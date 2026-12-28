{{-- A broadcast as HTML: what the team wrote, in the frame of the app's other emails. --}}
<x-mail::layout>
<x-slot:header>
<x-mail::header :url="config('app.url')" :sender="$sender" :logo-url="$logoUrl" />
</x-slot:header>

{{-- Already HTML, made from the team's Markdown with any HTML of theirs escaped. --}}
{!! $bodyHtml !!}

<x-slot:footer>
<x-mail::footer>
{{-- The footer is read as Markdown, so the team's name and address are escaped. --}}
{{ __('You are getting this marketing email because you agreed to hear from :sender.', ['sender' => \App\Inbox\InboxMail::plain($sender)]) }} [{{ __('Unsubscribe') }}]({{ $preferencesUrl }})
@if ($address)

{{ \App\Inbox\InboxMail::plain(preg_replace('/\s*\R\s*/', ', ', trim($address))) }}
@endif
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
