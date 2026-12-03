@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">{{ __('Dashboard') }}</div>

                <div class="card-body text-center py-5">
                    @if (session('status'))
                        <div class="alert alert-success" role="alert">
                            {{ session('status') }}
                        </div>
                    @endif

                    <p class="mb-4">{{ __('Selamat datang, :name!', ['name' => Auth::user()->name]) }}</p>

                    <a href="{{ route('twibbon.index') }}" class="btn btn-primary btn-lg px-5 py-3">
                        {{ __('Generate Twibbon') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
