<?php

namespace App\Filament\Resources\Correspondences\Pages;

use App\Actions\ManageCorrespondenceDisposition;
use App\Enums\CorrespondenceDirection;
use App\Enums\DispositionStatus;
use App\Filament\Resources\Correspondences\CorrespondenceResource;
use App\Models\Correspondence;
use App\Models\CorrespondenceDisposition;
use App\Models\Staff;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Validation\ValidationException;

class ViewCorrespondence extends ViewRecord
{
    protected static string $resource = CorrespondenceResource::class;

    protected function getHeaderActions(): array
    {
        $letter = $this->getRecord();
        $actions = [EditAction::make()];

        if ($letter->direction !== CorrespondenceDirection::Incoming) {
            return $actions;
        }

        $lastForwardedId = $letter->dispositions()->whereNotNull('forwarded_at')->latest('id')->value('id');

        if ($lastForwardedId !== null) {
            $actions[] = $this->returnAction($letter, $lastForwardedId);
        }

        $active = $letter->dispositions()->whereNull('closed_at')->latest('id')->first();

        if (! $active) {
            $actions[] = Action::make('assignDisposition')
                ->label('Buat disposisi')
                ->authorize('manageDisposition')
                ->schema([
                    Select::make('staff_ids')->label('Diteruskan kepada')
                        ->multiple()
                        ->searchable()
                        ->options(fn (): array => Staff::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                        ->helperText('Pilih satu atau beberapa guru dan pegawai aktif.')
                        ->required(),
                    Textarea::make('instructions')->label('Instruksi')->required()->maxLength(3000),
                    DatePicker::make('due_on')->label('Tenggat'),
                ])
                ->action(fn (Action $action, array $data) => $this->runDispositionAction($action, fn () => app(ManageCorrespondenceDisposition::class)->assign(
                    $letter,
                    $data['staff_ids'],
                    $data['instructions'],
                    $data['due_on'] ?? null,
                )));

            return $actions;
        }

        $actions[] = $active->status === DispositionStatus::Pending
            ? $this->transitionAction('forwardDisposition', 'Tandai diteruskan', $active->id, DispositionStatus::Forwarded)
            : $this->transitionAction('completeDisposition', 'Selesaikan disposisi', $active->id, DispositionStatus::Completed);
        $actions[] = $this->transitionAction('cancelDisposition', 'Batalkan disposisi', $active->id, DispositionStatus::Cancelled)
            ->color('danger');

        return $actions;
    }

    private function transitionAction(string $name, string $label, int $dispositionId, DispositionStatus $status): Action
    {
        $isCancellation = $status === DispositionStatus::Cancelled;
        $action = Action::make($name)
            ->label($label)
            ->authorize($isCancellation ? 'manageDisposition' : 'followUpDisposition')
            ->arguments(['disposition' => $dispositionId])
            ->action(fn (Action $action, array $arguments, array $data) => $this->runDispositionAction($action, fn () => app(ManageCorrespondenceDisposition::class)->transition(
                $this->getRecord(),
                (int) ($arguments['disposition'] ?? 0),
                $status,
                $data['closing_note'] ?? null,
                $data['completed_on'] ?? null,
            )));

        return $status === DispositionStatus::Forwarded
            ? $action->requiresConfirmation()
            : $action->schema([
                ...($isCancellation ? [] : [
                    DatePicker::make('completed_on')->label('Tanggal penyelesaian')->maxDate(today())->required(),
                ]),
                Textarea::make('closing_note')
                    ->label($isCancellation ? 'Alasan pembatalan' : 'Catatan hasil')
                    ->required()
                    ->maxLength(3000),
            ]);
    }

    private function returnAction(Correspondence $letter, int $lastForwardedId): Action
    {
        return Action::make('recordReturn')
            ->label('Catat pengembalian')
            ->authorize('followUpDisposition')
            ->schema([
                Select::make('disposition_id')->label('Disposisi')
                    ->options(fn (): array => $letter->dispositions()->whereNotNull('forwarded_at')->with('staff')->latest('id')->get()
                        ->mapWithKeys(fn (CorrespondenceDisposition $disposition): array => [
                            $disposition->id => $disposition->created_at->format('d/m/Y H:i').' — '.implode(', ', $disposition->recipientNames()),
                        ])->all())
                    ->default($lastForwardedId)
                    ->required(),
                TextInput::make('returned_to')->label('Dikembalikan kepada')->required()->maxLength(255),
                DatePicker::make('returned_on')->label('Tanggal pengembalian')->maxDate(today())->required(),
            ])
            ->action(fn (Action $action, array $data) => $this->runDispositionAction($action, fn () => app(ManageCorrespondenceDisposition::class)->recordReturn(
                $letter,
                (int) $data['disposition_id'],
                $data['returned_to'],
                $data['returned_on'],
            )));
    }

    private function runDispositionAction(Action $action, Closure $operation): void
    {
        try {
            $operation();
        } catch (ValidationException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            $action->halt();
        }

        Notification::make()->success()->title('Disposisi diperbarui')->send();

        $this->redirect(CorrespondenceResource::getUrl('view', ['record' => $this->getRecord()]));
    }
}
