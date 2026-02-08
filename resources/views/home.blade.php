@extends('layouts.app')

@section('title', 'Home — ' . config('app.name', 'Humanitarian System'))

@section('content')
    {{-- Hero --}}
    <section class="border-b border-zinc-800 bg-gradient-to-b from-zinc-900 to-zinc-950 py-20 px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-4xl text-center">
            <h1 class="text-4xl font-bold tracking-tight text-white sm:text-5xl">
                Humanitarian System
            </h1>
            <p class="mt-4 text-lg text-zinc-400">
                Welcome to your humanitarian management application. Manage aid, resources, and operations in one place.
            </p>
            <div class="mt-8 flex flex-wrap items-center justify-center gap-4">
                <span class="inline-flex items-center gap-2 rounded-full bg-emerald-500/20 px-4 py-2 text-sm font-medium text-emerald-400 ring-1 ring-emerald-500/30">
                    <span class="h-2 w-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    System running
                </span>
                <span class="text-zinc-500">localhost:8000</span>
            </div>
        </div>
    </section>

    {{-- About --}}
    <section id="about" class="py-16 px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl">
            <h2 class="text-2xl font-semibold text-white">About</h2>
            <p class="mt-3 max-w-2xl text-zinc-400">
                This system provides a central platform for humanitarian operations—tracking resources, coordinating response efforts, and managing beneficiary data.
            </p>
        </div>
    </section>

    {{-- Status / Quick info --}}
    <section id="status" class="border-t border-zinc-800 bg-zinc-900/30 py-16 px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl">
            <h2 class="text-2xl font-semibold text-white">System Status</h2>
            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-4">
                    <p class="text-sm font-medium text-zinc-500">Application</p>
                    <p class="mt-1 text-white">Laravel {{ app()->version() }}</p>
                </div>
                <div class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-4">
                    <p class="text-sm font-medium text-zinc-500">Environment</p>
                    <p class="mt-1 text-white">{{ app()->environment() }}</p>
                </div>
                <div class="rounded-lg border border-zinc-800 bg-zinc-900/50 p-4">
                    <p class="text-sm font-medium text-zinc-500">PHP</p>
                    <p class="mt-1 text-white">{{ PHP_VERSION }}</p>
                </div>
            </div>
        </div>
    </section>
@endsection
