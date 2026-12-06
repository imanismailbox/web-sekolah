<?php

namespace App\Models;

use App\Enums\SisumakuIncomingLetterStatus;
use Database\Factories\IncomingLetterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['received_on', 'letter_number', 'letter_on', 'sender', 'subject', 'code', 'notes', 'attachment_path'])]
class IncomingLetter extends Model
{
    /** @use HasFactory<IncomingLetterFactory> */
    use HasFactory;

    protected $attributes = ['status' => SisumakuIncomingLetterStatus::Recorded->value];

    protected function casts(): array
    {
        return [
            'letter_on' => 'date',
            'received_on' => 'date',
            'status' => SisumakuIncomingLetterStatus::class,
        ];
    }

    /** @return HasOne<Disposition, $this> */
    public function disposition(): HasOne
    {
        return $this->hasOne(Disposition::class, 'incoming_letter_id');
    }

    public function forwardedTo(): ?string
    {
        return match ($this->status) {
            SisumakuIncomingLetterStatus::Recorded => null,
            SisumakuIncomingLetterStatus::AwaitingDisposition => 'Kepala Madrasah / Kepala TU',
            SisumakuIncomingLetterStatus::Disposed, SisumakuIncomingLetterStatus::Completed => $this->disposition
                ? implode(', ', $this->disposition->recipients)
                : null,
        };
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
