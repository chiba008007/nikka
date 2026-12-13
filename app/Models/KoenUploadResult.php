<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KoenUploadResult extends Model
{
    protected $fillable = [
        'koen_participant_id',
        'announcenumber',
        'file_path',
        'status',
        'error_message',
    ];

    public const STATUS_PENDING = 0;
    public const STATUS_SUCCESS = 1;
    public const STATUS_FAILED = 2;
    public const STATUS_NO_FILE = 3;

    public function koenParticipant()
    {
        return $this->belongsTo(KoenParticipant::class);
    }
    public function getStatusLabelAttribute(): string
    {
        return match ((int) $this->status) {
            self::STATUS_SUCCESS => '表記可',
            self::STATUS_FAILED => '表記不可',
            self::STATUS_NO_FILE => 'PDF未登録',
            default => '未処理',
        };
    }

    public function getStatusClassAttribute(): string
    {
        return match ((int) $this->status) {
            self::STATUS_SUCCESS => 'text-success',
            self::STATUS_FAILED => 'text-danger',
            default => 'text-muted',
        };
    }
}
