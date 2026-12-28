@props(['sender' => null, 'logoUrl' => null])
<x-mail::layout>
{{-- Header --}}
<x-slot:header>
<x-mail::header :url="config('app.url')" :sender="$sender" :logo-url="$logoUrl" />
</x-slot:header>

{{-- Body --}}
{!! $slot !!}

{{-- Subcopy --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer --}}
<x-slot:footer>
<x-mail::footer>
@if ($sender === null)
© {{ date('Y') }} [{{ config('app.name') }}]({{ config('app.url') }})
@else
{{-- The footer is read as Markdown, so a team's name is escaped: it could otherwise put a link of its own in the email. --}}
{{ __('Sent by :sender with :app', ['sender' => \App\Inbox\InboxMail::plain($sender), 'app' => config('app.name')]) }}
@endif
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
