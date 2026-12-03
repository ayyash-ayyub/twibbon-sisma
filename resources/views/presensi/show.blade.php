@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">{{ __('Presensi') }}</div>

                <div class="card-body text-center">
                    @if (session('status'))
                        <div class="alert alert-success" role="alert">
                            {{ session('status') }}
                        </div>
                    @endif

                    <p class="mb-1 text-muted">{{ __('Nama') }}</p>
                    <h4 class="mb-3">{{ $user->name }}</h4>

                    <p class="mb-1 text-muted">{{ __('Unit Kerja') }}</p>
                    <h5 class="mb-4">{{ $user->unit_kerja }}</h5>

                    <form method="POST" action="{{ route('presensi.store', $user) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-lg px-5">
                            {{ __('Presensi') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
