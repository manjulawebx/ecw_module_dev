<?php

namespace ApprovalEngine\Contracts;

interface HrmResolverInterface
{
    /**
     * Resolve user IDs for a ROLE target.
     *
     * @return array<int> List of user IDs who have the given role
     */
    public function resolveUsersByRole(string $roleCode): array;

    /**
     * Resolve user IDs for a DEPARTMENT target.
     *
     * @return array<int> List of user IDs in the given department
     */
    public function resolveUsersByDepartment(string $departmentCode): array;

    /**
     * Resolve user ID for a USER target (validates user exists).
     *
     * @return int|null The user ID if valid, null otherwise
     */
    public function resolveUser(int $userId): ?int;
}
