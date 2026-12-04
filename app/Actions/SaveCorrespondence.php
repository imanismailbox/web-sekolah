<?php

namespace App\Actions;

use App\Enums\CorrespondenceDirection;
use App\Models\Correspondence;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;
use Throwable;

class SaveCorrespondence
{
    public function __construct(private NotifyCorrespondence $notifications) {}

    /** @param array<string, mixed> $data Validated Filament form state. */
    public function handle(array $data, ?Correspondence $record = null): Correspondence
    {
        Gate::authorize($record ? 'update' : 'create', $record ?? Correspondence::class);

        $upload = $data['attachment_upload'] ?? null;
        $newPath = null;

        if ($upload !== null) {
            if (! $upload instanceof TemporaryUploadedFile) {
                throw ValidationException::withMessages(['data.attachment_upload' => 'Pilih berkas PDF yang akan diunggah.']);
            }

            $newPath = 'correspondence/'.Str::uuid().'.pdf';
            $stream = $upload->readStream();

            try {
                if (! is_resource($stream)) {
                    throw new RuntimeException('Lampiran surat tidak dapat dibaca.');
                }

                $sample = fread($stream, 8192);

                if (! is_string($sample) || ! str_starts_with($sample, '%PDF-') || $upload->getSize() > 10 * 1024 * 1024) {
                    throw ValidationException::withMessages(['data.attachment_upload' => 'Lampiran harus berupa PDF dengan ukuran maksimal 10 MB.']);
                }

                rewind($stream);

                if (! Storage::disk('local')->put($newPath, $stream)) {
                    throw new RuntimeException('Lampiran surat tidak dapat disimpan.');
                }
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }

        try {
            return DB::transaction(function () use ($record, $data, $newPath): Correspondence {
                $letter = $record ? Correspondence::query()->lockForUpdate()->findOrFail($record->getKey()) : new Correspondence;
                $oldPath = $letter->attachment_path;
                $letter->fill(Arr::only($data, [
                    'agenda_number', 'sender_number', 'official_number', 'letter_date', 'received_on',
                    'sender', 'recipient', 'subject', 'file_index', 'filing_code', 'summary', 'sent_on', 'delivery_method',
                ]));

                if (! $record) {
                    $letter->direction = $data['direction'];
                }

                if (blank($letter->sent_on)) {
                    $letter->delivery_method = null;
                }

                if ($newPath !== null || ($data['remove_attachment'] ?? false)) {
                    $letter->attachment_path = $newPath;
                }

                $letter->save();

                $changedFields = array_keys(Arr::except($record ? $letter->getChanges() : $letter->getAttributes(), ['id', 'created_at', 'updated_at']));

                if (! $record || $changedFields !== []) {
                    activity()
                        ->performedOn($letter)
                        ->event($record ? 'updated' : 'created')
                        ->withProperties(['changed_fields' => $changedFields])
                        ->log($record ? 'Agenda surat dikoreksi' : 'Surat dicatat');
                }

                if (! $record && $letter->direction === CorrespondenceDirection::Incoming) {
                    $this->notifications->incomingRecorded($letter);
                }

                if ($oldPath && $oldPath !== $letter->attachment_path) {
                    DB::afterCommit(fn () => Storage::disk('local')->delete($oldPath));
                }

                return $letter;
            });
        } catch (Throwable $exception) {
            if ($newPath !== null && ! Correspondence::query()->where('attachment_path', $newPath)->exists()) {
                Storage::disk('local')->delete($newPath);
            }

            if ($exception instanceof UniqueConstraintViolationException) {
                $constraintMessage = $exception->errorInfo[2] ?? '';
                $officialNumberConflict = str_contains($constraintMessage, 'correspondence_official_unique')
                    || str_contains($constraintMessage, 'correspondences.official_number');

                throw ValidationException::withMessages($officialNumberConflict
                    ? ['data.official_number' => 'Nomor surat keluar sudah digunakan pada tahun surat ini.']
                    : ['data.agenda_number' => 'Nomor agenda sudah digunakan untuk jenis dan tahun agenda ini.']);
            }

            throw $exception;
        }
    }
}
