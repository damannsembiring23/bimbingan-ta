@extends('errors.layout')

@section('code', '401')
@section('title', 'Perlu masuk terlebih dahulu')
@section('message', 'Sesi Anda belum dimulai atau sudah berakhir. Silakan masuk kembali untuk melanjutkan.')
@section('actions')
    <a class="btn primary" href="{{ url('/login') }}">Masuk</a>
@endsection
