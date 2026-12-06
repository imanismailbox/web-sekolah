<?php

namespace App\Models;

use Database\Factories\DispositionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['file_index', 'summary', 'instructions', 'recipients', 'follow_up', 'completed_on', 'return_to', 'returned_on'])]
class Disposition extends Model
{
    /** @use HasFactory<DispositionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'recipients' => 'array',
            'completed_on' => 'date',
            'returned_on' => 'date',
            'issued_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<IncomingLetter, $this> */
    public function incomingLetter(): BelongsTo
    {
        return $this->belongsTo(IncomingLetter::class);
    }

    /** @return BelongsTo<User, $this> */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /** @return BelongsTo<User, $this> */
    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }
}
