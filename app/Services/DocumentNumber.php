<?php

namespace App\Services;

/**
 * Human-friendly running numbers: PO-00001, ORD-00001, INV-00001, RC-00001.
 */
class DocumentNumber
{
    public static function next(string $modelClass, string $column, string $prefix): string
    {
        $last = $modelClass::where($column, 'like', $prefix.'-%')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value($column);

        $n = $last ? ((int) substr($last, strlen($prefix) + 1)) + 1 : 1;

        return $prefix.'-'.str_pad((string) $n, 5, '0', STR_PAD_LEFT);
    }
}
