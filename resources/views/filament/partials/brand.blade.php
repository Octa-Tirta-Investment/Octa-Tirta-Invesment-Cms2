@php($companyName = $companyName ?? 'PT. OCTA TIRTA INVESTMENT')

<div class="octa-brand">
    <img
        src="{{ asset('images/logo-octa.png') }}"
        alt=""
        class="octa-brand-logo"
    >
    <span class="octa-brand-name">{{ $companyName }}</span>
</div>
