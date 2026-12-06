<?php

namespace App\Filament\Sisumaku;

use App\Models\IncomingLetter;
use App\Models\OutgoingLetter;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SisumakuArchiveFields
{
    public static function attachment(string $directory): FileUpload
    {
        return FileUpload::make('attachment_path')
            ->label('Lampiran (PDF, JPG, PNG; maks. 10 MB)')
            ->disk('local')
            ->directory('sisumaku/'.$directory)
            ->visibility('private')
            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
            ->maxSize(10240)
            ->preventFilePathTampering()
            ->previewable(false)
            ->getUploadedFileUsing(self::attachmentMetadata(...));
    }

    /**
     * Give FilePond a source identifier without exposing a URL to the stored file.
     *
     * @return array{name: string, size: int, type: string, url: string}
     */
    private static function attachmentMetadata(string $file): array
    {
        return [
            'name' => basename($file),
            'size' => Storage::disk('local')->size($file),
            'type' => 'application/octet-stream',
            'url' => 'data:application/octet-stream,#'.rawurlencode(basename($file)),
        ];
    }

    public static function downloadAttachment(): Action
    {
        return Action::make('downloadAttachment')
            ->label('Unduh lampiran')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->authorize('view')
            ->visible(fn (IncomingLetter|OutgoingLetter $record): bool => filled($record->attachment_path))
            ->action(function (IncomingLetter|OutgoingLetter $record): StreamedResponse {
                Gate::authorize('view', $record);

                $disk = Storage::disk('local');
                abort_unless($record->attachment_path && $disk->exists($record->attachment_path), 404);

                return $disk->download($record->attachment_path);
            });
    }

    public static function dateFilter(string $column): Filter
    {
        return Filter::make($column)
            ->label('Rentang tanggal')
            ->schema([
                DatePicker::make('from')->label('Dari tanggal'),
                DatePicker::make('until')->label('Sampai tanggal'),
            ])
            ->query(fn (Builder $query, array $data): Builder => $query
                ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->where($column, '>=', $date))
                ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->where($column, '<=', $date)));
    }
}
