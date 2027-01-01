@extends('layouts.app')
@section('title', 'Special BCS Candidate Result')
@section('page-header')
    <div class="d-flex justify-content-between align-items-center">
        <h2 class="page-title">Special BCS Candidate Result</h2>
        <a class="btn btn-outline-primary" href="{{ $merit ? route('merit.pdf', $merit) : route('tabulation.pdf', $scores) }}">Export PDF</a>
    </div>
@endsection
@section('content')
    <div class="card">@include('special-bcs._individual-scores')</div>
@endsection
