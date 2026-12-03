<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'unit_kerja', 'jam'])]
class Presensi extends Model
{
    /**
     * @return BelongsTo<User, Presensi>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
