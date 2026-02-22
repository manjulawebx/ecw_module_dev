<?php

namespace ApprovalEngine\Services;

use ApprovalEngine\Contracts\HrmResolverInterface;

/**
 * Stub HRM resolver for local testing. Maps role/department codes to user IDs.
 * Configure via config('approval.stub_users') or defaults below.
 */
class StubHrmResolver implements HrmResolverInterface
{
    protected array $roleToUsers = [];

    protected array $departmentToUsers = [];

    protected array $validUserIds = [];

    public function __construct(?array $config = null)
    {
        $config = $config ?? config('approval.stub_users', []);
        $this->roleToUsers = $config['roles'] ?? [
            'MANAGER' => [2],
            'FINANCE_APPROVER' => [2, 3],
            'DIRECTOR' => [3],
            'PRODUCTION_MANAGER' => [4],
            'SALES_MANAGER' => [5]
        ];
        $this->departmentToUsers = $config['departments'] ?? [
            'FIN' => [2, 3],
            'OPS' => [2],
        ];
        $this->validUserIds = array_unique(array_merge(
            array_values(array_merge(...array_values($this->roleToUsers))),
            array_values(array_merge(...array_values($this->departmentToUsers))),
            [1, 2, 3, 4, 5] // Base test users + PRODUCTION_MANAGER (4) + SALES_MANAGER (5)
        ));
    }

    public function resolveUsersByRole(string $roleCode): array
    {
        return $this->roleToUsers[strtoupper($roleCode)] ?? [];
    }

    public function resolveUsersByDepartment(string $departmentCode): array
    {
        return $this->departmentToUsers[strtoupper($departmentCode)] ?? [];
    }

    public function resolveUser(int $userId): ?int
    {
        return in_array($userId, $this->validUserIds) ? $userId : null;
    }
}
