@php($companyName = $companyName ?? 'PT. OCTA TIRTA INVESTMENT')

@once
    <style>
        .octa-brand {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            height: 100%;
            min-width: 0;
        }
        .octa-brand-logo {
            height: 2.25rem;
            width: auto;
            flex-shrink: 0;
            object-fit: contain;
        }
        .octa-brand-name {
            color: #1E4B33;
            font-size: 0.8rem;
            font-weight: 800;
            letter-spacing: 0.01em;
            line-height: 1.2;
        }
        .dark .octa-brand-name {
            color: #fff;
        }
        @media (max-width: 1023px) {
            .octa-brand-logo {
                height: 1.9rem;
            }
            .octa-brand-name {
                font-size: 0.72rem;
            }
        }
    </style>
@endonce

<div class="octa-brand">
    <img
        src="{{ asset('images/logo-octa.png') }}"
        alt=""
        class="octa-brand-logo"
    >
    <span class="octa-brand-name">{{ $companyName }}</span>
</div>
