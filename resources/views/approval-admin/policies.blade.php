@extends('approval-admin.layout')

@section('title', 'Policies')

@section('content')
    <h1>Policies</h1>
    <p style="color: var(--muted); margin-bottom: 1rem;">Approval policies define when and how documents are approved.</p>
    <p><a href="{{ route('approval.admin.policy.edit', ['id' => 'new']) }}" class="btn btn-primary">Add policy</a></p>
    <div id="alert"></div>
    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Module</th>
                    <th>Document type</th>
                    <th>Name</th>
                    <th>Active</th>
                    <th>Steps</th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="policies-tbody">
                <tr><td colspan="7" class="empty">Loading…</td></tr>
            </tbody>
        </table>
    </div>
@endsection

@push('scripts')
<script>
(function() {
    const base = window.APPROVAL_API_BASE;
    const tbody = document.getElementById('policies-tbody');
    const alertEl = document.getElementById('alert');

    function showAlert(msg, isError) {
        alertEl.innerHTML = '<div class="alert ' + (isError ? 'alert-error' : 'alert-success') + '">' + msg + '</div>';
        setTimeout(function() { alertEl.innerHTML = ''; }, 4000);
    }

    function load() {
        tbody.innerHTML = '<tr><td colspan="7" class="empty">Loading…</td></tr>';
        fetch(base + '/policies')
            .then(r => r.json())
            .then(data => {
                const policies = data.data || [];
                if (policies.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="7" class="empty">No policies. Add one to get started.</td></tr>';
                    return;
                }
                tbody.innerHTML = policies.map(p => `
                    <tr>
                        <td><code>${p.policy_code}</code></td>
                        <td>${p.module}</td>
                        <td>${p.document_type}</td>
                        <td>${p.name}</td>
                        <td><span class="badge ${p.is_active ? 'badge-active' : 'badge-inactive'}">${p.is_active ? 'Active' : 'Inactive'}</span></td>
                        <td>${(p.steps || []).length}</td>
                        <td>
                            <a href="{{ url('approval-admin/policies') }}/${p.id}/edit" class="btn btn-secondary btn-sm">Edit</a>
                            <button type="button" class="btn btn-danger btn-sm" data-id="${p.id}" data-code="${p.policy_code}">Delete</button>
                        </td>
                    </tr>
                `).join('');
                tbody.querySelectorAll('button[data-id]').forEach(btn => {
                    btn.addEventListener('click', function() {
                        if (!confirm('Delete policy "' + this.dataset.code + '"?')) return;
                        fetch(base + '/policies/' + this.dataset.id, { method: 'DELETE', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                            .then(r => r.json())
                            .then(() => { showAlert('Policy deleted'); load(); })
                            .catch(e => showAlert(e.message, true));
                    });
                });
            })
            .catch(e => {
                tbody.innerHTML = '<tr><td colspan="7" class="empty">Error: ' + e.message + '</td></tr>';
            });
    }
    load();
})();
</script>
@endpush
