@extends('layouts.app')

@section('title', 'Superadmin Portal — SMKN 2 Jember')

@section('content')
<div class="flex min-h-screen bg-slate-100 font-sans text-slate-800">
    <!-- LEFT SIDEBAR -->
    @include('superadmin.partials.sidebar')

    <!-- MAIN WORKSPACE -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- TOP HEADER BAR -->
        @include('superadmin.partials.header')

        <!-- PAGE CONTENT -->
        <main class="p-6 lg:p-8 space-y-6">
            @if ($menu === 'dashboard')
                @include('superadmin.partials.dashboard')
            @elseif ($menu === 'guru')
                @include('superadmin.daftarGuru.index')
            @elseif ($menu === 'siswa')
                @include('superadmin.daftarSiswa.index')
            @endif
        </main>
    </div>
</div>

<!-- MODALS & SCRIPTS -->
@include('superadmin.partials.modals')
@endsection