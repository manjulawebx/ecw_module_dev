<?php

namespace App\Http\Controllers;

class ApprovalAdminController extends Controller
{
    public function index()
    {
        return view('approval-admin.index', $this->viewData());
    }

    public function policies()
    {
        return view('approval-admin.policies', $this->viewData());
    }

    public function policyEdit(string $id = null)
    {
        $policyId = ($id === 'new' || $id === '' || $id === null) ? null : (int) $id;
        return view('approval-admin.policy-edit', $this->viewData(['policyId' => $policyId]));
    }

    public function delegations()
    {
        return view('approval-admin.delegations', $this->viewData());
    }

    public function requests()
    {
        return view('approval-admin.requests', $this->viewData());
    }

    public function hashFieldConfigs()
    {
        return view('approval-admin.hash-field-configs', $this->viewData());
    }

    public function escalations()
    {
        return view('approval-admin.escalations', $this->viewData());
    }

    protected function viewData(array $merge = []): array
    {
        $prefix = config('approval.api_prefix', 'api/approval');
        $base = rtrim(url($prefix), '/');

        return array_merge([
            'approvalApiBase' => $base,
        ], $merge);
    }
}
