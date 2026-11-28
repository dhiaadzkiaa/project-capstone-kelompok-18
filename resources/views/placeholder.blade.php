@extends('layouts.app')

@section('content')
<div class="page-heading"><div><p class="eyebrow">CIRCLEST WORKSPACE</p><h1>{{ $title }}</h1><p class="page-subtitle">{{ $description }}</p></div></div>
<section class="card placeholder-card"><div class="placeholder-symbol">✦</div><h2>{{ $title }} segera hadir</h2><p>Halaman ini sudah disiapkan dan siap dikembangkan bersama fitur berikutnya.</p><a class="button button-primary" href="{{ route('dashboard') }}">Kembali ke dashboard</a></section>
@endsection
