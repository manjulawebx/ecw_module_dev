@extends('approval-admin.layout')

@section('title', 'Dashboard')

@section('content')
    <h1>Approval Engine – Admin</h1>
    <p style="color: var(--muted); margin-bottom: 1.5rem;">Manage approval rules, policies, steps, and delegations. All data is loaded and saved via the API.</p>
    <div class="card">
        <h2 style="margin-top: 0; font-size: 1.1rem;">Quick links</h2>
        <p><a href="{{ route('approval.admin.policies') }}" class="btn btn-primary">Policies</a> – Define approval policies, conditions, steps, and approver targets.</p>
        <p><a href="{{ route('approval.admin.delegations') }}" class="btn btn-secondary">Delegations</a> – Manage approval delegations (who can act for whom).</p>
        <p><a href="{{ route('approval.admin.requests') }}" class="btn btn-secondary">Requests</a> – View approval requests and status.</p>
    </div>
    <div class="card">
        <h2 style="margin-top: 0; font-size: 1.1rem;">API base</h2>
        <p style="color: var(--muted); font-family: monospace; font-size: 0.9rem;">{{ $approvalApiBase }}</p>
        <p style="color: var(--muted); font-size: 0.875rem;">This admin UI uses the above API for all reads and writes. You can test the API directly and reuse it in your current system.</p>
    </div>
@endsection
