<?php

namespace App\Filament\Resources\Correspondences\Schemas;

use App\Enums\CorrespondenceDirection;
use App\Models\Correspondence;
use App\Models\CorrespondenceDisposition;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class CorrespondenceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data surat')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('direction')->label('Jenis surat')->badge(),
                    TextEntry::make('agenda_number')->label('Nomor agenda'),
                    TextEntry::make('sender_number')->label('Nomor surat pengirim')->placeholder('Tidak tercantum')
                        ->visible(self::isIncoming(...)),
                    TextEntry::make('official_number')->label('Nomor surat resmi')
                        ->visible(fn (Correspondence $record): bool => ! self::isIncoming($record)),
                    TextEntry::make('letter_date')->label('Tanggal surat')->date('d/m/Y'),
                    TextEntry::make('received_on')->label('Tanggal diterima')->date('d/m/Y')
                        ->visible(self::isIncoming(...)),
                    TextEntry::make('sender')->label('Asal surat')->visible(self::isIncoming(...)),
                    TextEntry::make('recipient')->label('Tujuan surat')
                        ->visible(fn (Correspondence $record): bool => ! self::isIncoming($record)),
                    TextEntry::make('subject')->label('Perihal')->columnSpanFull(),
                    TextEntry::make('sent_on')->label('Tanggal kirim')->date('d/m/Y')->placeholder('Belum dikirim')
                        ->visible(fn (Correspondence $record): bool => ! self::isIncoming($record)),
                    TextEntry::make('delivery_method')->label('Metode kirim')
                        ->visible(fn (Correspondence $record): bool => filled($record->sent_on)),
                    TextEntry::make('attachment')
                        ->label('Lampiran privat')
                        ->state(fn (Correspondence $record): ?string => $record->attachment_path ? 'Unduh PDF' : null)
                        ->placeholder('Tidak ada lampiran')
                        ->url(fn (Correspondence $record): ?string => $record->attachment_path ? route('correspondences.attachment', $record) : null),
                ]),
            Section::make('Lembar disposisi digital')
                ->columnSpanFull()
                ->columns(2)
                ->visible(self::isIncoming(...))
                ->schema([
                    TextEntry::make('file_index')->label('Indeks berkas')->placeholder('Belum diisi'),
                    TextEntry::make('filing_code')->label('Kode')->placeholder('Belum diisi'),
                    TextEntry::make('summary')->label('Isi ringkasan')->placeholder('Belum diisi')->columnSpanFull(),
                    RepeatableEntry::make('dispositions')
                        ->columnSpanFull()
                        ->hiddenLabel()
                        ->state(fn (Correspondence $record): Collection => $record->dispositions()->with('staff')->oldest('id')->get())
                        ->placeholder('Belum ada disposisi.')
                        ->columns(2)
                        ->schema([
                            TextEntry::make('recipients')->label('Diteruskan kepada')
                                ->state(fn (CorrespondenceDisposition $record): array => $record->recipientNames())
                                ->listWithLineBreaks(),
                            TextEntry::make('status')->label('Status')->badge(),
                            TextEntry::make('created_at')->label('Ditetapkan')->dateTime('d/m/Y H:i'),
                            TextEntry::make('due_on')->label('Tenggat')->date('d/m/Y')->placeholder('—'),
                            TextEntry::make('instructions')->label('Instruksi')->columnSpanFull(),
                            TextEntry::make('forwarded_at')->label('Diteruskan')->dateTime('d/m/Y H:i')->placeholder('—'),
                            TextEntry::make('completion_date')->label('Tanggal penyelesaian')
                                ->state(fn (CorrespondenceDisposition $record): ?Carbon => $record->completionDate())
                                ->date('d/m/Y')->placeholder('Belum selesai'),
                            TextEntry::make('closing_note')->label('Hasil / alasan pembatalan')->placeholder('—')->columnSpanFull(),
                            TextEntry::make('returned_to')->label('Dikembalikan kepada')->placeholder('Belum dicatat'),
                            TextEntry::make('returned_on')->label('Tanggal pengembalian')->date('d/m/Y')->placeholder('Belum dicatat'),
                        ]),
                ]),
        ]);
    }

    private static function isIncoming(Correspondence $record): bool
    {
        return $record->direction === CorrespondenceDirection::Incoming;
    }
}
