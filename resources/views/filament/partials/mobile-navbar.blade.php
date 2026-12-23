{{-- Navbar hijau khusus layar HP (< 1024px): hanya tombol hamburger + logo & nama perusahaan. --}}
@php
    $octaCompanyName = \App\Providers\Filament\AdminPanelProvider::companyName();
    $octaIsAuthPage = request()->routeIs('filament.admin.auth.*');
    $octaIsCustomAuth = request()->routeIs('filament.admin.auth.login');
@endphp

@unless ($octaIsCustomAuth)
<header class="octa-mnav">
    @unless ($octaIsAuthPage)
        <button
            type="button"
            class="octa-mnav-toggle"
            x-data="{}"
            aria-controls="fi-main-sidebar"
            x-bind:aria-expanded="$store.sidebar.isOpen"
            x-on:click="$store.sidebar.open($event.currentTarget)"
            aria-label="Buka menu navigasi"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
    @endunless

    <a href="{{ filament()->getUrl() }}" class="octa-mnav-brand" aria-label="{{ $octaCompanyName }}">
        @include('filament.partials.brand', ['companyName' => $octaCompanyName])
    </a>
</header>
@endunless
