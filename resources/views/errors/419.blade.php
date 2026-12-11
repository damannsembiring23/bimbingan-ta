@extends('errors.layout')

@section('code', '419')
@section('title', 'Sesi kedaluwarsa')
@section('message', 'Halaman terlalu lama dibiarkan terbuka sehingga sesi keamanannya berakhir. Muat ulang halaman, lalu ulangi tindakan Anda.')
@section('actions')
    <a class="btn primary" href="javascript:location.reload()">Muat ulang</a>
    <a class="btn secondary" href="{{ url('/login') }}">Ke halaman masuk</a>
@endsection
