<?php

namespace ApprovalEngine\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalHashFieldConfig extends Model
{
    protected $table = 'approval_hash_field_configs';

    protected $fillable = [
        'module',
        'document_type',
        'hash_fields',
    ];

    protected $casts = [
        'hash_fields' => 'array',
    ];

    /**
     * Resolve hash fields for a given module + document_type.
     *
     * Lookup priority:
     *   1. Database table (approval_hash_field_configs)
     *   2. Config file (approval.hash_fields.{module}.{document_type})
     *   3. Config file default (approval.hash_fields.default)
     *   4. Hardcoded fallback
     *
     * @return array<string>
     */
    public static function resolveFields(string $module, string $documentType): array
    {
        // 1. Try the database table
        $config = static::where('module', $module)
            ->where('document_type', $documentType)
            ->first();

        if ($config && ! empty($config->hash_fields)) {
            return $config->hash_fields;
        }

        // 2. Try config file with module.document_type key
        $key = "{$module}.{$documentType}";
        $fromConfig = config("approval.hash_fields.{$key}");

        if (is_array($fromConfig) && ! empty($fromConfig)) {
            return $fromConfig;
        }

        // 3. Config file default
        return config('approval.hash_fields.default', ['amount', 'department_code', 'priority']);
    }
}
