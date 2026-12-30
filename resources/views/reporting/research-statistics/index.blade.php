@extends('layouts.app')
@section('title', 'Research & Statistics')

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col">
            <div class="page-pretitle">{{ $examination->name }}</div>
            <h2 class="page-title">Research &amp; Statistics</h2>
        </div>
        <div class="col-auto"><a href="{{ route('examination-reports.index') }}" class="btn btn-outline-secondary">Back to Reporting</a></div>
    </div>
@endsection

@section('content')
    <div class="row row-cards">
        @foreach($catalog as $key => $category)
            @php
                $group = config('statistics-report-settings.groups.'.$key);
                $ready = $availability[$key]['ready'];
            @endphp
            <div class="col-lg-6 {{ $key === 'recommended' ? 'col-xl-12' : '' }}">
                <section class="card h-100">
                    <header class="card-header d-flex flex-wrap justify-content-between gap-2">
                        <h3 class="card-title">{{ $group['label'] }}</h3>
                        <span class="badge {{ $ready ? 'bg-green-lt' : 'bg-yellow-lt' }}">{{ $ready ? 'Ready' : 'Not Ready' }}</span>
                    </header>
                    @if($ready)
                        <div class="list-group list-group-flush">
                            @foreach($category['reports'] as $reportKey => $title)
                                <a class="list-group-item list-group-item-action d-flex align-items-center gap-2" href="{{ route('examination-reports.research-statistics.show', $reportKey) }}">
                                    <span>{{ $title }}</span>
                                    <span class="ms-auto text-secondary" aria-hidden="true">›</span>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div class="card-body text-secondary">{{ $availability[$key]['reason'] }}</div>
                    @endif
                </section>
            </div>
        @endforeach
    </div>
@endsection
