<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ErpSyncLog extends Model
{
    public const MAX_SUCCESS_LOGS = 30;
    public const MAX_ISSUE_LOGS = 50;

    protected $fillable = [
        'entity',
        'direction',
        'status',
        'records_processed',
        'records_failed',
        'message',
        'context',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'records_processed' => 'integer',
            'records_failed' => 'integer',
            'context' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (self $log): void {
            self::pruneExcess($log->status);
        });
    }

    /**
     * Mantém o histórico cíclico: últimos 30 logs de sucesso e últimos 50 de falha/parcial.
     */
    public static function pruneAll(): void
    {
        self::pruneExcess('success');
        self::pruneExcess('failed');
    }

    public static function pruneExcess(?string $status = null): void
    {
        $isSuccess = $status === 'success';
        $limit = $isSuccess ? self::MAX_SUCCESS_LOGS : self::MAX_ISSUE_LOGS;

        $cutoffQuery = self::query()->orderByDesc('id')->skip($limit);
        $deleteQuery = self::query();

        if ($isSuccess) {
            $cutoffQuery->where('status', 'success');
            $deleteQuery->where('status', 'success');
        } else {
            $cutoffQuery->where('status', '!=', 'success');
            $deleteQuery->where('status', '!=', 'success');
        }

        $cutoffId = $cutoffQuery->value('id');
        if ($cutoffId !== null) {
            $deleteQuery->where('id', '<=', $cutoffId)->delete();
        }
    }
}
