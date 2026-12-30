<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Hvem gjorde hva i administrasjonen. */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string $action): void
    {
        (new self)->forceFill(['user_id' => auth()->id(), 'action' => mb_substr($action, 0, 255)])->save();
    }
}
