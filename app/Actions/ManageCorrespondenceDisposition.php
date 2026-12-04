<?php

namespace App\Actions;

use App\Enums\CorrespondenceDirection;
use App\Enums\DispositionStatus;
use App\Models\Correspondence;
use App\Models\CorrespondenceDisposition;
use App\Models\Staff;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManageCorrespondenceDisposition
{
    public function __construct(private NotifyCorrespondence $notifications) {}

    /** @param list<int|string> $staffIds */
    public function assign(Correspondence $letter, array $staffIds, string $instructions, ?string $dueOn): void
    {
        Gate::authorize('manageDisposition', $letter);

        Validator::make(['staff_ids' => $staffIds], [
            'staff_ids' => ['required', 'array', 'list'],
            'staff_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ])->validate();

        DB::transaction(function () use ($letter, $staffIds, $instructions, $dueOn): void {
            $letter = $this->lockIncomingLetter($letter);
            $instructions = Str::trim($instructions);

            if ($instructions === '') {
                throw ValidationException::withMessages(['instructions' => 'Instruksi wajib diisi.']);
            }

            if ($letter->dispositions()->whereNull('closed_at')->lockForUpdate()->first()) {
                throw ValidationException::withMessages(['disposition' => 'Selesaikan atau batalkan disposisi yang masih aktif sebelum membuat disposisi baru.']);
            }

            $staffNames = Staff::query()->where('is_active', true)->whereKey(array_map('intval', $staffIds))
                ->lockForUpdate()->pluck('name', 'id');

            if ($staffNames->count() !== count($staffIds)) {
                throw ValidationException::withMessages(['staff_ids' => 'Pilih guru atau pegawai yang masih aktif.']);
            }

            $disposition = $letter->dispositions()->create([
                'recipients' => implode("\n", array_map(fn (int|string $id): string => $staffNames->get((int) $id), $staffIds)),
                'instructions' => $instructions,
                'due_on' => $dueOn,
                'status' => DispositionStatus::Pending,
            ]);

            $this->logStatus($disposition);
            $this->notifications->dispositionAssigned($letter);
        });
    }

    public function transition(Correspondence $letter, int $dispositionId, DispositionStatus $status, ?string $note = null, ?string $completedOn = null): void
    {
        Gate::authorize($status === DispositionStatus::Cancelled ? 'manageDisposition' : 'followUpDisposition', $letter);

        DB::transaction(function () use ($letter, $dispositionId, $status, $note, $completedOn): void {
            $letter = $this->lockIncomingLetter($letter);
            $disposition = $letter->dispositions()->whereNull('closed_at')->lockForUpdate()->find($dispositionId);

            $allowed = match ($status) {
                DispositionStatus::Pending => false,
                DispositionStatus::Forwarded => $disposition?->status === DispositionStatus::Pending,
                DispositionStatus::Completed => $disposition?->status === DispositionStatus::Forwarded,
                DispositionStatus::Cancelled => $disposition !== null,
            };

            if (! $allowed) {
                throw ValidationException::withMessages(['disposition' => 'Status disposisi sudah berubah. Muat ulang detail surat.']);
            }

            $note = Str::trim($note ?? '');

            if ($status !== DispositionStatus::Forwarded && $note === '') {
                throw ValidationException::withMessages(['closing_note' => 'Catatan hasil atau alasan pembatalan wajib diisi.']);
            }

            if ($status === DispositionStatus::Completed) {
                $this->validateActualDate('completed_on', $completedOn, 'Tanggal penyelesaian');
            }

            $disposition->update($status === DispositionStatus::Forwarded
                ? ['status' => $status, 'forwarded_at' => now()]
                : [
                    'status' => $status,
                    'closed_at' => now(),
                    'closing_note' => $note,
                    'completed_on' => $status === DispositionStatus::Completed ? $completedOn : null,
                ]);

            $this->logStatus($disposition);
        });
    }

    public function recordReturn(Correspondence $letter, int $dispositionId, string $returnedTo, string $returnedOn): void
    {
        Gate::authorize('followUpDisposition', $letter);

        $returnedTo = Str::trim($returnedTo);

        if ($returnedTo === '' || mb_strlen($returnedTo) > 255) {
            throw ValidationException::withMessages(['returned_to' => 'Isi nama atau jabatan penerima pengembalian, maksimal 255 karakter.']);
        }

        $this->validateActualDate('returned_on', $returnedOn, 'Tanggal pengembalian');

        DB::transaction(function () use ($letter, $dispositionId, $returnedTo, $returnedOn): void {
            $letter = $this->lockIncomingLetter($letter);
            $disposition = $letter->dispositions()->whereNotNull('forwarded_at')->lockForUpdate()->find($dispositionId);

            if (! $disposition) {
                throw ValidationException::withMessages(['disposition' => 'Pilih disposisi surat ini yang sudah diteruskan.']);
            }

            $disposition->update(['returned_to' => $returnedTo, 'returned_on' => $returnedOn]);

            if ($disposition->wasChanged(['returned_to', 'returned_on'])) {
                activity()
                    ->performedOn($disposition)
                    ->event('return_recorded')
                    ->log('Pengembalian berkas dicatat');
            }
        });
    }

    private function validateActualDate(string $field, ?string $date, string $label): void
    {
        Validator::make([$field => $date], [$field => ['required', 'date_format:Y-m-d', 'before_or_equal:today']], [
            $field.'.required' => "$label wajib diisi.",
            $field.'.date_format' => "$label tidak valid.",
            $field.'.before_or_equal' => "$label tidak boleh setelah hari ini.",
        ])->validate();
    }

    private function lockIncomingLetter(Correspondence $letter): Correspondence
    {
        $letter = Correspondence::query()->lockForUpdate()->findOrFail($letter->getKey());

        if ($letter->direction !== CorrespondenceDirection::Incoming) {
            throw ValidationException::withMessages(['disposition' => 'Hanya surat masuk yang dapat didisposisikan.']);
        }

        return $letter;
    }

    private function logStatus(CorrespondenceDisposition $disposition): void
    {
        activity()
            ->performedOn($disposition)
            ->event($disposition->status->value)
            ->withProperties(['status' => $disposition->status->value])
            ->log('Status disposisi diperbarui');
    }
}
