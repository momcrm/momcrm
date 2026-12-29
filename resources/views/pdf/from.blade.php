{{-- Who a PDF is from: the team's logo if it has one, billing name, tax ID and contact details. --}}
@php
    /** @var \App\Team\Team $team */
    $logo = \App\Team\TeamLogo::forPdf($team);
@endphp
@if ($logo !== null)
    <div class="from-logo"><img src="{{ $logo }}" alt=""></div>
@endif
<div class="label">From</div>
<div class="from-name">{{ $team->getNameOnInvoices() }}</div>
@if ($team->getTaxId()->isNotNull())
    <div class="tax-id">{{ $team->getTaxIdLabel()->toString() }} {{ $team->getTaxId()->toString() }}</div>
@endif
<div class="from-details">
    @if ($team->getBillingAddress()->isNotNull())
        <div>{!! nl2br(e($team->getBillingAddress()->toString())) !!}</div>
    @endif
    @if ($team->getBillingEmail()->isNotNull())
        <div>{{ $team->getBillingEmail()->toString() }}</div>
    @endif
    @if ($team->getBillingPhone()->isNotNull())
        <div>{{ $team->getBillingPhone()->toString() }}</div>
    @endif
</div>
