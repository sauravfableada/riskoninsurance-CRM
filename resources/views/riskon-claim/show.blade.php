@extends('layouts.app')
@section('page_title', 'Riskon Claim')
@section('content')
<div class="container-fluid p-0">
    @include('riskon-claim._messages')
    <div class="card shadow-sm border-0 rounded-4 mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center p-3">
            <h1 class="h4 mb-0">Riskon Claim #{{ $claim->id }}</h1>
            <a class="btn btn-outline-secondary" href="{{ route('riskon-claim.index') }}">Back</a>
        </div>
        <div class="card-body">
            <div class="row g-4 mb-3">
                <section class="col-md-4">
                    <h2 class="h5">Party details</h2>
                    <div>{{ $claim->customer?->name }}</div>
                    <div>{{ $claim->customer?->phone }}</div>
                    <div>{{ $claim->customer?->email }}</div>
                    <div>{{ $claim->customer?->address }}</div>
                </section>
                <section class="col-md-4">
                    <h2 class="h5">Vehicle details</h2>
                    <dl class="mb-0">
                        @foreach ($vehicleFields as $field => $label)
                            <dt>{{ $label }}</dt>
                            <dd>{{ $claim->vehicle[$field] ?? '—' }}</dd>
                        @endforeach
                    </dl>
                </section>
                <section class="col-md-4">
                    <h2 class="h5">Claim details</h2>
                    <dl class="mb-0">
                        <dt>Incident date</dt><dd>{{ $claim->incident_date->format('d M Y') }}</dd>
                        <dt>Claim reference</dt><dd>{{ $claim->reference ?: '—' }}</dd>
                        <dt>Policy</dt><dd>{{ $claim->policy?->policy_number_no ?: '—' }}</dd>
                    </dl>
                </section>
            </div>
            <h2 class="h5">Policy history preview</h2>
            @include('riskon-claim._policy-history')
        </div>
    </div>
    <section class="card shadow-sm border-0 rounded-4 mb-4">
        <div class="card-header bg-white p-3"><h2 class="h5 mb-0">Claim timeline</h2></div>
        <div class="list-group list-group-flush">
            @foreach ($claim->entries as $entry)
                <article class="list-group-item p-3">
                    <div class="d-flex flex-wrap align-items-center gap-3 mb-2">
                        <h3 class="h6 mb-0">{{ $entry->entry_date->format('d M Y') }}</h3>
                        <span class="badge bg-secondary">{{ $entry->status }}</span>
                        @if ($entry->amount !== null)
                            <span>Claim amount {{ number_format($entry->amount, 2) }}</span>
                        @endif
                    </div>
                    @if ($entry->received_date || $entry->submitted_date)
                        <p class="small text-muted mb-2">
                            @if ($entry->received_date)
                                <span class="me-3">File received {{ $entry->received_date->format('d M Y') }}</span>
                            @endif
                            @if ($entry->submitted_date)
                                <span>File submitted {{ $entry->submitted_date->format('d M Y') }}</span>
                            @endif
                        </p>
                    @endif
                    @if ($entry->notes)
                        <div class="text-break">{!! \Illuminate\Support\Str::markdown($entry->notes, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
                    @endif
                    @foreach (['documents' => 'Documents', 'folder' => 'Claim document folder', 'photos' => 'Accident vehicle photos'] as $kind => $heading)
                        @php($files = collect($entry->attachments)->where('kind', $kind))
                        @if ($files->isNotEmpty())
                            <h4 class="h6 mt-3">{{ $heading }}</h4>
                            <ul @class(['mb-2', 'list-unstyled d-flex flex-wrap gap-3' => $kind === 'photos'])>
                                @foreach ($files as $index => $file)
                                    @php($download = route('riskon-claim.attachments.download', [$claim, $entry->id, $index]))
                                    <li class="text-break">
                                        <a href="{{ $download }}">
                                            @if ($kind === 'photos')
                                                <img class="d-block rounded border mb-1" src="{{ $download }}?preview=1" alt="" width="160" height="110" style="object-fit: cover" loading="lazy">
                                            @endif
                                            {{ $file['relative_path'] ?? $file['name'] }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    @endforeach
                </article>
            @endforeach
        </div>
    </section>
    <section class="card shadow-sm border-0 rounded-4">
        <div class="card-header bg-white p-3"><h2 class="h5 mb-0">Add dated update</h2></div>
        <div class="card-body">
            <form method="POST" action="{{ route('riskon-claim.entries.store', $claim) }}" enctype="multipart/form-data">
                @csrf
                @include('riskon-claim._entry-form')
                <div class="text-end mt-3"><button class="btn btn-dark-blue">Save Update</button></div>
            </form>
        </div>
    </section>
</div>
@endsection
