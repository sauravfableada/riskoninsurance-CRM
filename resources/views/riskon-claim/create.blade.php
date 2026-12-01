@extends('layouts.app')
@section('page_title', 'Add Riskon Claim')
@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
@endpush
@section('content')
<div class="container-fluid p-0">
    <div class="card shadow-sm border-0 rounded-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center p-3">
            <h1 class="h4 mb-0">Add Riskon Claim</h1>
            <a href="{{ route('riskon-claim.index') }}" class="btn btn-outline-secondary">Back</a>
        </div>
        <div class="card-body">
            @include('riskon-claim._messages')
            <form id="riskon-claim-form" method="POST" action="{{ route('riskon-claim.store') }}" enctype="multipart/form-data">
                @csrf
                <section class="mb-4" aria-labelledby="party-heading">
                    <h2 class="h5" id="party-heading">Party details</h2>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label" for="customer_id">Party</label>
                            <select class="form-select" id="customer_id" name="customer_id" required>
                                <option value="">Select party</option>
                                @foreach ($parties as $party)
                                    <option value="{{ $party->id }}" @selected(old('customer_id') == $party->id)>{{ $party->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="policy_id">Claim policy</label>
                            <select class="form-select" id="policy_id" name="policy_id" required>
                                <option value="">Select party first</option>
                            </select>
                        </div>
                    </div>
                    <p id="riskon-party-preview" class="text-muted" aria-live="polite" hidden></p>
                    <h3 class="h6">Policy history preview</h3>
                    @include('riskon-claim._policy-history')
                </section>
                <section class="border-top pt-3 mb-4" aria-labelledby="vehicle-heading">
                    <h2 class="h5" id="vehicle-heading">Vehicle details</h2>
                    <div class="row g-3">
                        @foreach ($vehicleFields as $field => $label)
                            <div class="col-sm-6 col-xl-3">
                                <label class="form-label" for="vehicle-{{ $field }}">{{ $label }}</label>
                                <input class="form-control" id="vehicle-{{ $field }}" name="vehicle[{{ $field }}]" value="{{ old('vehicle.'.$field) }}" maxlength="255">
                            </div>
                        @endforeach
                    </div>
                </section>
                <section class="border-top pt-3 mb-4" aria-labelledby="claim-heading">
                    <h2 class="h5" id="claim-heading">Claim details</h2>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label" for="incident_date">Incident date</label>
                            <input class="form-control" id="incident_date" name="incident_date" type="date" value="{{ old('incident_date') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="reference">Claim reference</label>
                            <input class="form-control" id="reference" name="reference" value="{{ old('reference') }}" maxlength="255">
                        </div>
                    </div>
                    @include('riskon-claim._entry-form')
                </section>
                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('riskon-claim.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    <button id="riskon-save" type="submit" class="btn btn-dark-blue">Save Claim</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    (() => {
        const party = document.getElementById('customer_id');
        const policy = document.getElementById('policy_id');
        const preview = document.getElementById('riskon-party-preview');
        const history = document.getElementById('riskon-policy-history');
        const submit = document.getElementById('riskon-save');
        const historyUrl = @json(route('riskon-claim.history', ['customer' => '__party__']));
        const vehicleFields = @json(array_keys($vehicleFields));
        let previousPolicy = @json(old('policy_id'));
        let policies = [];
        let pending;

        function showHistoryMessage(message) {
            const row = document.createElement('tr');
            const cell = row.insertCell();
            cell.colSpan = 6;
            cell.className = 'text-muted';
            cell.textContent = message;
            history.replaceChildren(row);
        }

        function selectPolicy(fillVehicle) {
            const selected = policies.find(item => String(item.id) === policy.value);
            for (const row of history.rows) {
                row.classList.toggle('table-primary', row.dataset.policyId === policy.value);
            }
            if (fillVehicle) {
                for (const field of vehicleFields) {
                    document.getElementById('vehicle-' + field).value = selected?.vehicle[field] || '';
                }
            }
        }

        async function loadParty(restore = false) {
            pending?.abort();
            pending = null;
            policies = [];
            policy.replaceChildren(new Option(party.value ? 'Loading policies...' : 'Select party first', ''));
            policy.disabled = true;
            submit.disabled = true;
            preview.hidden = true;
            if (!restore) selectPolicy(true);

            if (!party.value) {
                showHistoryMessage('Select a party to see their policy history.');
                return;
            }

            showHistoryMessage('Loading policy history...');
            const request = new AbortController();
            pending = request;

            try {
                const response = await fetch(historyUrl.replace('__party__', encodeURIComponent(party.value)), {
                    headers: { Accept: 'application/json' },
                    signal: request.signal,
                });
                if (!response.ok) throw new Error('Party history request failed');
                const data = await response.json();
                if (pending !== request) return;
                policies = data.policies;
                preview.textContent = [data.party.name, data.party.phone, data.party.email, data.party.address].filter(Boolean).join(' | ');
                preview.hidden = false;
                policy.replaceChildren(new Option(policies.length ? 'Select policy' : 'No policies found', ''));
                history.replaceChildren();

                for (const item of policies) {
                    policy.add(new Option([item.number || 'Policy #' + item.id, item.company, item.end_date].filter(Boolean).join(' | '), item.id));
                    const row = history.insertRow();
                    row.dataset.policyId = item.id;
                    for (const value of [item.number, item.company, item.type, item.start_date, item.end_date, item.vehicle.registration]) {
                        row.insertCell().textContent = value || '—';
                    }
                }

                if (!policies.length) showHistoryMessage('No policies found for this party.');
                policy.disabled = !policies.length;
                submit.disabled = !policies.length;
                if (restore && previousPolicy) policy.value = previousPolicy;
                if (!policy.value) policy.selectedIndex = 0;
                previousPolicy = null;
                selectPolicy(false);
            } catch (error) {
                if (pending !== request || error.name === 'AbortError') return;
                policy.replaceChildren(new Option('Policies unavailable', ''));
                showHistoryMessage('Could not load policy history. Select the party again to retry.');
            }
        }

        if (window.jQuery?.fn.select2) {
            jQuery(party).select2({ width: '100%' }).on('change', () => loadParty());
        } else {
            party.addEventListener('change', () => loadParty());
        }
        policy.addEventListener('change', () => selectPolicy(true));
        loadParty(true);
    })();
</script>
@endpush
