<?php

namespace App\Filament\Resources\Correspondences\Exports;

use App\Enums\CorrespondenceDirection;
use App\Models\Correspondence;
use Filament\Actions\Exports\Downloaders\Contracts\Downloader;
use Filament\Actions\Exports\Enums\Contracts\ExportFormat as ExportFormatContract;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Carbon;

class CorrespondenceExporter extends Exporter
{
    protected static ?string $model = Correspondence::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('direction')->label('Jenis surat')
                ->formatStateUsing(fn (CorrespondenceDirection $state): string => $state->getLabel()),
            ExportColumn::make('agenda_number')->label('Nomor agenda')->preventFormulaInjection(),
            ExportColumn::make('agenda_date')->label('Tanggal agenda')
                ->formatStateUsing(fn (Carbon $state): string => $state->toDateString()),
            ExportColumn::make('letter_number')->label('Nomor surat')
                ->state(fn (Correspondence $record): ?string => $record->official_number ?? $record->sender_number)
                ->preventFormulaInjection(),
            ExportColumn::make('letter_date')->label('Tanggal surat')
                ->formatStateUsing(fn (Carbon $state): string => $state->toDateString()),
            ExportColumn::make('party')->label('Asal / tujuan')
                ->state(fn (Correspondence $record): ?string => $record->sender ?? $record->recipient)
                ->preventFormulaInjection(),
            ExportColumn::make('subject')->label('Perihal')->preventFormulaInjection(),
            ExportColumn::make('sent_on')->label('Tanggal kirim')
                ->formatStateUsing(fn (?Carbon $state): ?string => $state?->toDateString()),
            ExportColumn::make('delivery_method')->label('Metode kirim')->preventFormulaInjection(),
        ];
    }

    public function getFormats(): array
    {
        return [ExportFormat::Csv];
    }

    public static function getDownloader(ExportFormatContract $format): Downloader
    {
        abort_unless($format === ExportFormat::Csv, 404);

        return parent::getDownloader($format);
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Ekspor agenda selesai, '.number_format($export->successful_rows).' baris berhasil diekspor.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.number_format($failedRowsCount).' baris gagal diekspor.';
        }

        return $body;
    }
}
