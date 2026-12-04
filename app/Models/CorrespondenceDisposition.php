<?php

namespace App\Models;

use App\Enums\DispositionStatus;
use Database\Factories\CorrespondenceDispositionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

#[Fillable(['staff_id', 'recipients', 'status', 'instructions', 'due_on', 'forwarded_at', 'closed_at', 'completed_on', 'closing_note', 'returned_to', 'returned_on'])]
class CorrespondenceDisposition extends Model
{
    /** @use HasFactory<CorrespondenceDispositionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => DispositionStatus::class,
            'due_on' => 'date',
            'forwarded_at' => 'datetime',
            'closed_at' => 'datetime',
            'completed_on' => 'date',
            'returned_on' => 'date',
        ];
    }

    /** @return list<string> */
    public function recipientNames(): array
    {
        if ($this->recipients !== null) {
            return explode("\n", $this->recipients);
        }

        return $this->staff ? [$this->staff->name] : [];
    }

    public function completionDate(): ?Carbon
    {
        return $this->status === DispositionStatus::Completed
            ? ($this->completed_on ?? $this->closed_at)
            : null;
    }

    /** @return BelongsTo<Correspondence, $this> */
    public function correspondence(): BelongsTo
    {
        return $this->belongsTo(Correspondence::class);
    }

    /** @return BelongsTo<Staff, $this> */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }
}
