<?php

namespace App\Models\Concerns;

/**
 * Nomor dokumen otomatis, mis. ASG-2026-0001.
 * Model mendefinisikan: protected static string $numberColumn = 'assignment_no';
 *                       protected static string $numberPrefix = 'ASG';
 */
trait HasNumber
{
    protected static function bootHasNumber(): void
    {
        static::creating(function ($model) {
            $column = static::$numberColumn;
            if (empty($model->{$column})) {
                $model->{$column} = static::nextNumber();
            }
        });
    }

    public static function nextNumber(): string
    {
        $column = static::$numberColumn;
        $prefix = static::$numberPrefix.'-'.now()->format('Y').'-';

        $last = static::query()
            ->when(in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive(static::class)), fn ($q) => $q->withTrashed())
            ->where($column, 'like', $prefix.'%')
            ->orderByDesc($column)
            ->value($column);

        $seq = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
