<x-mail::message :sender="$sender ?? null" :logo-url="$logoUrl ?? null">
{{-- Greeting --}}
@if (! empty($greeting))
# {{ $greeting }}
@else
@if ($level === 'error')
# @lang('Something went wrong')
@else
# @lang('Hello!')
@endif
@endif

{{-- Highlight --}}
@isset($highlight)
<x-mail::highlight :label="$highlight['label']" :value="$highlight['value']" :detail="$highlight['detail']" :is-code="$highlight['isCode']" />

@endisset
{{-- Intro Lines --}}
@foreach ($introLines as $line)
{{ $line }}

@endforeach

{{-- Action Button --}}
@isset($actionText)
<?php
    $color = match ($level) {
        'success', 'error' => $level,
        default => 'primary',
    };
?>
<x-mail::button :url="$actionUrl" :color="$color" align="left">
{{ $actionText }}
</x-mail::button>
@endisset

{{-- Outro Lines --}}
@foreach ($outroLines as $line)
{{ $line }}

@endforeach

{{-- Salutation --}}
@if (! empty($salutation))
{{ $salutation }}
@else
@lang('Thanks,')<br>
{{ isset($sender) ? \App\Inbox\InboxMail::plain($sender) : config('app.name') }}
@endif

{{-- Subcopy --}}
@isset($actionText)
<x-slot:subcopy>
@lang(
    "Button not working? Copy this link into your browser:",
) <span class="break-all">[{{ $displayableActionUrl }}]({{ $actionUrl }})</span>
</x-slot:subcopy>
@endisset
</x-mail::message>
