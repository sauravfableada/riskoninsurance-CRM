@extends('layouts.app')
@section('page_title', 'Riskon Claim')
@section('content')
<div class="container-fluid p-0">
    <div class="card shadow-sm border-0 rounded-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center gap-3 p-3">
            <h1 class="h4 mb-0">Riskon Claim</h1>
            <a class="btn btn-dark-blue" href="{{ route('riskon-claim.create') }}">Add Claim</a>
        </div>
        <div class="card-body">
            @include('riskon-claim._messages')
            <form class="row g-3 align-items-end mb-4" method="GET" action="{{ route('riskon-claim.index') }}">
                <div class="col-sm-auto">
                    <label class="form-label" for="from">Incident date from</label>
                    <input class="form-control" id="from" type="date" name="from" value="{{ request('from') }}">
                </div>
                <div class="col-sm-auto">
                    <label class="form-label" for="to">Incident date to</label>
                    <input class="form-control" id="to" type="date" name="to" value="{{ request('to') }}">
                </div>
                <div class="col-sm-auto">
                    <button class="btn btn-dark-blue">Filter</button>
                    <a class="btn btn-outline-secondary" href="{{ route('riskon-claim.index') }}">Clear</a>
                </div>
            </form>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Incident date</th><th>Party</th><th>Policy</th><th>Claim reference</th><th>Vehicle</th><th>Action</th></tr></thead>
                    <tbody>
                        @forelse ($claims as $claim)
                            <tr>
                                <td>{{ $claim->incident_date->format('d M Y') }}</td>
                                <td>{{ $claim->customer?->name }}</td>
                                <td>{{ $claim->policy?->policy_number_no }}</td>
                                <td>{{ $claim->reference ?: '—' }}</td>
                                <td>{{ $claim->vehicle['registration'] ?? '—' }}</td>
                                <td><a href="{{ route('riskon-claim.show', $claim) }}">View claim</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No claims found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $claims->links() }}
        </div>
    </div>
</div>
@endsection
