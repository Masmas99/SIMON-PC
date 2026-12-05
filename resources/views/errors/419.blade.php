@extends('errors.layout')

@section('code', '419')
@section('title', 'Sesi Kedaluwarsa')
@section('message', 'Sesi halaman Anda telah habis demi keamanan. Silakan muat ulang halaman lalu coba kembali.')

@section('extra_action')
    <button type="button" class="btn-soft-clay" onclick="window.location.reload()">
        <i class="bi bi-arrow-clockwise"></i> Muat Ulang
    </button>
@endsection
