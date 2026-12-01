<div class="table-responsive">
    <table class="table table-sm align-middle">
        <thead><tr><th>Policy</th><th>Insurer</th><th>Type</th><th>Start date</th><th>End date</th><th>Vehicle</th></tr></thead>
        <tbody id="riskon-policy-history">
            @forelse ($policies ?? [] as $policy)
                <tr @class(['table-primary' => $policy['id'] == $claim->policy_id])>
                    <td>{{ $policy['number'] ?: '—' }}</td>
                    <td>{{ $policy['company'] ?: '—' }}</td>
                    <td>{{ $policy['type'] ?: '—' }}</td>
                    <td>{{ $policy['start_date'] ?: '—' }}</td>
                    <td>{{ $policy['end_date'] ?: '—' }}</td>
                    <td>{{ $policy['vehicle']['registration'] ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-muted">{{ isset($claim) ? 'No policies found.' : 'Select a party to see their policy history.' }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
