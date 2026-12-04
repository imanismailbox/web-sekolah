<?php

namespace App\Actions;

use App\Filament\Resources\Correspondences\CorrespondenceResource;
use App\Models\Correspondence;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Notification as NotificationSender;

class NotifyCorrespondence
{
    public function incomingRecorded(Correspondence $letter): void
    {
        $this->send($letter, ['kepala_madrasah', 'kepala_tu'], 'Surat masuk baru', 'Buka detail surat untuk meninjau dan membuat disposisi.');
    }

    public function dispositionAssigned(Correspondence $letter): void
    {
        $this->send($letter, ['tu'], 'Disposisi baru', 'Buka detail surat untuk menindaklanjuti disposisi.');
    }

    /** @param list<string> $roles */
    private function send(Correspondence $letter, array $roles, string $title, string $description): void
    {
        $notification = Notification::make()
            ->title($title)
            ->body($description)
            ->actions([
                Action::make('viewCorrespondence')
                    ->label('Buka detail surat')
                    ->url(CorrespondenceResource::getUrl('view', ['record' => $letter], panel: 'admin'))
                    ->markAsRead(),
            ])
            ->toDatabase();

        User::role($roles)->chunkById(100, function (Collection $users) use ($notification): void {
            NotificationSender::sendNow($users, $notification);
        });
    }
}
