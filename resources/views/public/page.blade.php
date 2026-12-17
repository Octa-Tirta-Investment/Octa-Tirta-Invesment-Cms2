@extends('layouts.public')

@section('title', $page->metaTitle())

@push('styles')
  @include('public.partials.css-page')
@endpush

@section('content')

  <!-- ==================== JUDUL HALAMAN ==================== -->
  <section class="py-12 bg-gradient-to-b from-white to-[var(--sage-light)] text-center">
    <h1 class="text-2xl sm:text-3xl font-bold text-[var(--forest)] section-title animate-on-scroll">
      {{ $page->t('title') }}</h1>
  </section>

  <!-- ==================== BLOK ISI HALAMAN ==================== -->
  @foreach ($sections as $bagian)
    @if ($bagian->type === \App\Models\PageSection::TYPE_RICH_TEXT)
      @include('public.partials.blocks.rich_text', ['bagian' => $bagian])
    @elseif ($bagian->type === \App\Models\PageSection::TYPE_TEXT_IMAGE)
      @include('public.partials.blocks.text_image', ['bagian' => $bagian])
    @endif
  @endforeach

@endsection
