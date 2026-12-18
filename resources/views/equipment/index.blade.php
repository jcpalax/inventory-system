@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<header>
    <div><small>ICT MANAGEMENT</small><h1>Dashboard</h1></div>
    <span class="user">👤 {{ auth()->user()->full_name ?? auth()->user()->name }}</span>
</header>
<section class="overview" aria-labelledby="inventory-overview-title">
    <div class="overview-heading">
        <h2 id="inventory-overview-title">Inventory Overview</h2>
        <p>Equipment count by current status</p>
    </div>
    <div class="overview-grid">
        <article class="overview-card overview-total">
            <span>Total Equipment</span>
            <strong>{{ $total }}</strong>
        </article>
        @foreach ($statusOverview as $status)
            <article class="overview-card {{ $status['class'] }}">
                <span>{{ $status['label'] }}</span>
                <strong>{{ $status['count'] }}</strong>
            </article>
        @endforeach
    </div>
</section>
<section class="panel status-chart" aria-labelledby="status-chart-title">
    <div class="status-chart-heading">
        <h2 id="status-chart-title">Equipment by Status</h2>
        <p>Distribution of all registered equipment</p>
    </div>
    <div class="status-chart-list">
        @foreach ($statusOverview as $status)
            <div class="status-chart-row">
                <div class="status-chart-label">
                    <span>{{ $status['label'] }}</span>
                    <span>{{ $status['count'] }} ({{ number_format($status['percentage'], 1) }}%)</span>
                </div>
                <div
                    class="status-chart-track"
                    role="progressbar"
                    aria-label="{{ $status['label'] }} equipment"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-valuenow="{{ $status['percentage'] }}"
                >
                    <div class="status-chart-bar {{ $status['class'] }}" style="width: {{ $status['percentage'] }}%"></div>
                </div>
            </div>
        @endforeach
    </div>
</section>
@endsection