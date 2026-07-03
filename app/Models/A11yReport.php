<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class A11yReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'target_url',
        'status',
        'score',
        'issues',
    ];

    protected function casts(): array
    {
        return [
            'issues' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
