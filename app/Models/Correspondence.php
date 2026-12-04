<?php

namespace App\Models;

use App\Enums\CorrespondenceDirection;
use Database\Factories\CorrespondenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['direction', 'agenda_number', 'sender_number', 'official_number', 'letter_date', 'received_on', 'sender', 'recipient', 'subject', 'file_index', 'filing_code', 'summary', 'sent_on', 'delivery_method', 'attachment_path'])]
#[Hidden(['attachment_path'])]
class Correspondence extends Model
{
    /** @use HasFactory<CorrespondenceFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (self $correspondence): void {
            if ($correspondence->direction === CorrespondenceDirection::Incoming) {
                $correspondence->agenda_date = $correspondence->received_on;
                $correspondence->official_number = null;
                $correspondence->recipient = null;
                $correspondence->sent_on = null;
                $correspondence->delivery_method = null;
            } else {
                $correspondence->agenda_date = $correspondence->letter_date;
                $correspondence->sender_number = null;
                $correspondence->sender = null;
                $correspondence->received_on = null;
                $correspondence->file_index = null;
                $correspondence->filing_code = null;
                $correspondence->summary = null;
            }

            $correspondence->agenda_year = $correspondence->agenda_date?->year;
        });
    }

    protected function casts(): array
    {
        return [
            'direction' => CorrespondenceDirection::class,
            'agenda_year' => 'integer',
            'agenda_date' => 'date',
            'letter_date' => 'date',
            'received_on' => 'date',
            'sent_on' => 'date',
        ];
    }

    /** @return HasMany<CorrespondenceDisposition, $this> */
    public function dispositions(): HasMany
    {
        return $this->hasMany(CorrespondenceDisposition::class);
    }

    /** @return HasOne<CorrespondenceDisposition, $this> */
    public function latestDisposition(): HasOne
    {
        return $this->hasOne(CorrespondenceDisposition::class)->latestOfMany();
    }
}
