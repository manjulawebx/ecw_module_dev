@extends('approval-admin.layout')

@section('title', 'Hash Field Configs')

@section('content')
    <h1>Hash Field Configs</h1>
    <p style="color: var(--muted); margin-bottom: 1rem;">Define which payload fields are used to compute the document hash for re-approval detection. One config per module + document type.</p>
    <button type="button" class="btn btn-primary" id="btn-add">Add config</button>
    <div id="alert"></div>
    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Module</th>
                    <th>Document Type</th>
                    <th>Hash Fields</th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="configs-tbody">
                <tr><td colspan="4" class="empty">Loading...</td></tr>
            </tbody>
        </table>
    </div>

    <div class="card" id="form-card" style="display:none;">
        <h2 style="margin-top: 0; font-size: 1.1rem;">Add / Edit hash field config</h2>
        <form id="config-form">
            <input type="hidden" id="config-id">
            <div class="form-row">
                <label>Module</label>
                <input type="text" id="module" required maxlength="50" placeholder="e.g. gatepass">
            </div>
            <div class="form-row">
                <label>Document type</label>
                <input type="text" id="document_type" required maxlength="50" placeholder="e.g. jobcard">
            </div>
            <div class="form-row">
                <label>Hash fields (comma-separated)</label>
                <input type="text" id="hash_fields" required placeholder="e.g. jobcard_confirmed, jobcard_prod_status, jobcard_payment" style="max-width: 600px;">
                <small style="color: var(--muted);">Payload field names that determine if a document has changed. Separate with commas.</small>
            </div>
            <button type="submit" class="btn btn-primary">Save</button>
            <button type="button" class="btn btn-secondary" id="btn-cancel">Cancel</button>
        </form>
    </div>
@endsection

@push('scripts')
<script>
(function() {
    const base = window.APPROVAL_API_BASE;
    const tbody = document.getElementById('configs-tbody');
    const alertEl = document.getElementById('alert');
    const formCard = document.getElementById('form-card');
    const form = document.getElementById('config-form');

    function showAlert(msg, isError) {
        alertEl.innerHTML = '<div class="alert ' + (isError ? 'alert-error' : 'alert-success') + '">' + msg + '</div>';
        setTimeout(function() { alertEl.innerHTML = ''; }, 4000);
    }

    function load() {
        tbody.innerHTML = '<tr><td colspan="4" class="empty">Loading...</td></tr>';
        fetch(base + '/hash-field-configs').then(r => r.json()).then(data => {
            const list = data.data || [];
            if (list.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" class="empty">No hash field configs. The engine will use config file defaults.</td></tr>';
                return;
            }
            tbody.innerHTML = list.map(c => {
                const fields = Array.isArray(c.hash_fields) ? c.hash_fields.join(', ') : (c.hash_fields || '');
                return `
                    <tr>
                        <td>${c.module}</td>
                        <td>${c.document_type}</td>
                        <td><code>${fields}</code></td>
                        <td>
                            <button type="button" class="btn btn-secondary btn-sm edit-cfg" data-id="${c.id}">Edit</button>
                            <button type="button" class="btn btn-danger btn-sm del-cfg" data-id="${c.id}">Delete</button>
                        </td>
                    </tr>
                `;
            }).join('');

            tbody.querySelectorAll('.edit-cfg').forEach(btn => {
                btn.addEventListener('click', function() {
                    const id = this.dataset.id;
                    const item = list.find(c => c.id == id);
                    if (!item) return;
                    document.getElementById('config-id').value = item.id;
                    document.getElementById('module').value = item.module;
                    document.getElementById('document_type').value = item.document_type;
                    document.getElementById('hash_fields').value = Array.isArray(item.hash_fields) ? item.hash_fields.join(', ') : '';
                    formCard.style.display = 'block';
                });
            });

            tbody.querySelectorAll('.del-cfg').forEach(btn => {
                btn.addEventListener('click', function() {
                    if (!confirm('Delete this hash field config? The engine will fall back to config file defaults.')) return;
                    fetch(base + '/hash-field-configs/' + this.dataset.id, { method: 'DELETE', headers: { 'Accept': 'application/json' } })
                        .then(() => { showAlert('Config deleted'); load(); })
                        .catch(e => showAlert(e.message, true));
                });
            });
        }).catch(e => { tbody.innerHTML = '<tr><td colspan="4" class="empty">Error: ' + e.message + '</td></tr>'; });
    }

    document.getElementById('btn-add').addEventListener('click', function() {
        document.getElementById('config-id').value = '';
        form.reset();
        formCard.style.display = 'block';
    });

    document.getElementById('btn-cancel').addEventListener('click', function() {
        formCard.style.display = 'none';
    });

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        const id = document.getElementById('config-id').value;
        const hashFieldsRaw = document.getElementById('hash_fields').value.trim();
        const hashFields = hashFieldsRaw.split(',').map(f => f.trim()).filter(f => f.length > 0);

        if (hashFields.length === 0) {
            showAlert('At least one hash field is required', true);
            return;
        }

        const payload = {
            module: document.getElementById('module').value.trim(),
            document_type: document.getElementById('document_type').value.trim(),
            hash_fields: hashFields,
        };

        const method = id ? 'PUT' : 'POST';
        const url = id ? base + '/hash-field-configs/' + id : base + '/hash-field-configs';

        fetch(url, {
            method,
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(payload),
        })
        .then(r => r.json().then(data => ({ ok: r.ok, data })))
        .then(({ ok, data }) => {
            if (ok) {
                showAlert(id ? 'Config updated' : 'Config created');
                formCard.style.display = 'none';
                load();
            } else {
                showAlert(data.message || 'Error', true);
            }
        })
        .catch(e => showAlert(e.message || 'Error', true));
    });

    load();
})();
</script>
@endpush
