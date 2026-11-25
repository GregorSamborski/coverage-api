@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
<div class="container">
    <header class="page-header">
        <div>
            <h1>Coverage API Admin</h1>
            <p class="subtitle">
                Logged in as {{ auth()->user()->email }}
            </p>
        </div>

        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit">Logout</button>
        </form>
    </header>


    <main>
        <section class="card">
            @if (session('success'))
                <p class="notice-success">{{ session('success') }}</p>
            @endif

            @error('directory')
                <p class="error">{{ $message }}</p>
            @enderror
            <h2>Available datasets</h2>

            @forelse ($directories as $directory)
                <div class="dataset-row">
                    <div>
                        <strong>{{ $directory['name'] }}</strong>
                        <p class="subtitle">
                            {{ $directory['files'] }} CSV files
                        </p>
                    </div>

                    <span class="subtitle">Ready</span>
                </div>
                <form method="POST" action="{{ route('admin.imports.start') }}">
                    @csrf

                    <input
                        type="hidden"
                        name="directory"
                        value="{{ $directory['name'] }}"
                    >

                    <button type="submit">
                        Start import
                    </button>
                </form>
            @empty
                <p class="subtitle">
                    No dataset directories found.
                </p>
            @endforelse
        </section>


        <section class="card section-spacing">
            <h2>Import history</h2>

            <div
                id="import-history"
                data-status-url="{{ route('admin.imports.status', [], false) }}"
                data-active="{{ $imports->contains(
                    fn ($import) => in_array(
                        $import->status,
                        ['pending', 'running'],
                        true
                    )
                ) ? '1' : '0' }}"
            >
                @include('admin.partials.import-history')
            </div>
        </section>

    </main>

</div>
@endsection
