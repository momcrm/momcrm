{{-- A broadcast as plain text, for mail programs that show no HTML. --}}
<x-mail::layout>
<x-slot:header>
{{ $sender }}
</x-slot:header>

{!! $body !!}

<x-slot:footer>
<x-mail::footer>
{{ __('You are getting this marketing email because you agreed to hear from :sender.', ['sender' => $sender]) }}
{{ __('Unsubscribe') }}: {{ $preferencesUrl }}
@if ($address)

{{ preg_replace('/\s*\R\s*/', ', ', trim($address)) }}
@endif
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
