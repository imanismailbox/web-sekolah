<?php

namespace App\Actions;

use App\Enums\SisumakuIncomingLetterStatus;
use App\Filament\Sisumaku\Resources\SisumakuDispositions\SisumakuDispositionResource;
use App\Filament\Sisumaku\Resources\SisumakuIncomingLetters\SisumakuIncomingLetterResource;
use App\Models\Disposition;
use App\Models\IncomingLetter;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ManageSisumakuDisposition
{
    public function submit(IncomingLetter $letter, User $actor): void
    {
        DB::transaction(function () use ($letter, $actor): void {
            $letter = $this->lockLetter($letter->getKey());
            Gate::forUser($actor)->authorize('submit', $letter);
            $letter->status = SisumakuIncomingLetterStatus::AwaitingDisposition;
            $letter->save();

            DB::afterCommit(function () use ($letter): void {
                $url = SisumakuIncomingLetterResource::getUrl('view', ['record' => $letter], panel: 'sisumaku');

                User::role(User::SISUMAKU_ISSUER_ROLES)->eachById(
                    fn (User $recipient) => $this->notify($recipient, 'Surat masuk menunggu disposisi', $url),
                );
            });
        });
    }

    /**
     * @param  array{file_index: string, summary: string, instructions: string, recipients: list<string>}  $data
     */
    public function issue(IncomingLetter $letter, User $actor, array $data): Disposition
    {
        return DB::transaction(function () use ($letter, $actor, $data): Disposition {
            $letter = $this->lockLetter($letter->getKey());
            Gate::forUser($actor)->authorize('issueDisposition', $letter);

            $disposition = new Disposition(Arr::only($data, ['file_index', 'summary', 'instructions', 'recipients']));
            $disposition->issuer()->associate($actor);
            $disposition->issued_at = now();
            $letter->disposition()->save($disposition);

            $letter->status = SisumakuIncomingLetterStatus::Disposed;
            $letter->save();

            DB::afterCommit(function () use ($letter, $disposition): void {
                $recipient = $letter->recorder;

                if ($recipient?->hasRole('tu')) {
                    $this->notifyDisposition($recipient, 'Disposisi baru perlu ditindaklanjuti', $disposition);
                }
            });

            return $disposition;
        });
    }

    /**
     * @param  array{follow_up: string, completed_on: string, return_to?: ?string, returned_on?: ?string}  $data
     */
    public function complete(Disposition $disposition, User $actor, array $data): void
    {
        DB::transaction(function () use ($disposition, $actor, $data): void {
            $letter = $this->lockLetter($disposition->incoming_letter_id);
            $disposition = $letter->disposition()->findOrFail($disposition->getKey());
            $disposition->setRelation('incomingLetter', $letter);
            Gate::forUser($actor)->authorize('followUp', $disposition);

            $disposition->fill(Arr::only($data, ['follow_up', 'completed_on', 'return_to', 'returned_on']));
            $disposition->completedBy()->associate($actor);
            $disposition->completed_at = now();
            $disposition->save();

            $letter->status = SisumakuIncomingLetterStatus::Completed;
            $letter->save();

            DB::afterCommit(function () use ($disposition): void {
                $recipient = $disposition->issuer;

                if ($recipient?->hasAnyRole(User::SISUMAKU_ROLES)) {
                    $this->notifyDisposition($recipient, 'Tindak lanjut disposisi selesai', $disposition);
                }
            });
        });
    }

    private function lockLetter(int $id): IncomingLetter
    {
        return IncomingLetter::query()->lockForUpdate()->findOrFail($id);
    }

    private function notifyDisposition(User $recipient, string $title, Disposition $disposition): void
    {
        $this->notify($recipient, $title, SisumakuDispositionResource::getUrl('view', ['record' => $disposition], panel: 'sisumaku'));
    }

    private function notify(User $recipient, string $title, string $url): void
    {
        $recipient->notifyNow(Notification::make()
            ->title($title)
            ->actions([Action::make('view')->label('Lihat detail')->url($url)->markAsRead()])
            ->toDatabase());
    }
}
