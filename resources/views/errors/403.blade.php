@extends('layouts.public')

@section('title', \App\Support\Teks::get('galat.403_judul').' • '.($companyName ?? ''))

@section('meta')
  <meta name="robots" content="noindex, nofollow">
@endsection

@section('content')
  <section class="max-w-xl mx-auto px-6 py-24 text-center">
    <p class="text-5xl font-bold text-[var(--forest)] mb-4">403</p>
    <h1 class="text-2xl sm:text-3xl font-bold text-[var(--forest)] section-title mb-4">
      {{ \App\Support\Teks::get('galat.403_judul') }}</h1>
    <p class="text-slate-600 text-sm leading-relaxed mb-8">
      {{ \App\Support\Teks::get('galat.403_teks') }}</p>
    <a href="{{ \App\Support\Urls::home() }}"
      class="inline-flex items-center px-6 py-3 rounded-full font-semibold text-sm bg-[var(--forest)] text-white hover:bg-[var(--sage-dark)] transition-colors">
      {{ \App\Support\Teks::get('galat.kembali') }}</a>
  </section>
@endsection
