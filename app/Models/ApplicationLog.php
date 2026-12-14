<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['application_id', 'user_id', 'aksi', 'status_dari', 'status_ke', 'catatan'];

    protected function casts(): array
    {
        return [
            'status_dari' => ApplicationStatus::class,
            'status_ke' => ApplicationStatus::class,
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
