@extends('layouts.base')

@section('title', 'Masuk Admin')

@section('body')
<div class="flex min-h-screen flex-col items-center justify-center gap-6 bg-blue-950 p-4">
    <div class="card w-full max-w-sm !p-6">
        <div class="mb-5 text-center">
            @if ($instansi['agency_logo'])
                <img src="{{ asset('storage/'.$instansi['agency_logo']) }}" alt="Logo" class="mx-auto mb-3 h-16 w-auto">
            @endif
            <h1 class="text-lg font-bold">Admin Kepegawaian</h1>
            <p class="text-sm text-slate-500">{{ $instansi['agency_name'] }}</p>
        </div>

        @error('email')
            <p role="alert" class="mb-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ $message }}</p>
        @enderror

        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
            @csrf
            <x-field name="email" label="Email" type="email" required autofocus autocomplete="username" />
            <x-field name="password" label="Kata sandi" type="password" required autocomplete="current-password" />
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1"> Ingat saya
            </label>
            <button class="btn-primary w-full">Masuk</button>
        </form>

        <a href="{{ route('kiosk') }}" class="mt-4 block text-center text-sm text-blue-800 hover:underline">Kembali ke halaman presensi</a>
    </div>

    <x-copyright class="text-blue-200" />
</div>
@endsection
