@extends('layouts.public')

@section('title', $page->metaTitle())

@push('styles')
  @include('public.partials.css-team')
@endpush

@php
  $bagian = $sections->firstWhere('type', 'people_list');
  $isExpert = $group === \App\Models\PersonPlacement::GROUP_EXPERT;
  $urutanKartu = 0;
  $delay = fn ($i) => $i > 0 ? ' animate-delay-'.min($i, 4) : '';
@endphp

@section('content')

  <!-- ==================== HERO ==================== -->
  <section class="py-12 bg-gradient-to-b from-white to-[var(--sage-light)] text-center">
    <p class="text-[11px] font-semibold tracking-[0.25em] uppercase mb-2 text-[var(--sage-dark)] animate-on-scroll">
      {{ $bagian?->t('eyebrow') }}</p>
    <h1 class="text-2xl sm:text-3xl font-bold text-[var(--forest)] section-title animate-on-scroll animate-delay-1">
      {{ $bagian?->t('heading') }}</h1>
  </section>

  <!-- ==================== DAFTAR ORANG ==================== -->
  <section class="max-w-5xl mx-auto px-6 py-12 team-page team-page-{{ $group }}">
    @foreach ($levels as $level => $penempatan)
      <div class="team-level" data-tingkat="{{ $level }}">
        @foreach ($penempatan as $p)
          @php
            $orang = $p->person;
            $foto = $p->photo_override_path ?: $orang->photo_path;
            $nama = $orang->name;

            if ($isExpert) {
                // Tim Ahli: badge memakai pendidikan orang (kalau jabatan kosong).
                $role = null;
                $badge = $p->t('position_title') ?: $orang->t('education');
            } else {
                // Manajemen: "Founder, Board of Director" -> jabatan "Founder" + badge "Board of Director".
                ['role' => $role, 'badge' => $badge] = $p->roleParts();
            }
          @endphp
          <div class="team-card animate-on-scroll{{ $delay($urutanKartu++) }}">
            <div class="team-img-wrapper">
              <img src="{{ \App\Support\Urls::media($foto) }}" alt="{{ $nama }}"
                class="{{ $orang->photo_position === 'top' ? 'object-top' : '' }}" loading="lazy">
            </div>
            <h3 class="{{ $isExpert ? 'text-lg' : 'text-xl' }} font-bold text-[var(--forest)]">{{ $nama }}</h3>
            @if ($role)
              <p class="text-gray-600 text-sm mt-2">{{ $role }}</p>
            @endif
            @if ($badge)
              <span class="{{ $isExpert ? 'major-badge' : 'role-badge' }}">{{ $badge }}</span>
            @endif
          </div>
        @endforeach
      </div>
    @endforeach
  </section>

@endsection
