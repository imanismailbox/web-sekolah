<?php

namespace App\Filament\Resources\Correspondences\Schemas;

use App\Enums\CorrespondenceDirection;
use App\Models\Correspondence;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Arr;

class CorrespondenceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data surat')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Select::make('direction')
                        ->label('Jenis surat')
                        ->options(CorrespondenceDirection::class)
                        ->default(CorrespondenceDirection::Incoming->value)
                        ->required()
                        ->disabledOn('edit')
                        ->live(),
                    TextInput::make('agenda_number')->label('Nomor agenda')->required()->maxLength(100),
                    TextInput::make('sender_number')->label('Nomor surat pengirim')->maxLength(150)
                        ->visible(self::isIncoming(...)),
                    TextInput::make('official_number')->label('Nomor surat resmi')->required()->maxLength(150)
                        ->visible(fn (Get $get): bool => ! self::isIncoming($get)),
                    DatePicker::make('letter_date')->label('Tanggal surat')->required(),
                    DatePicker::make('received_on')->label('Tanggal diterima')->required()
                        ->visible(self::isIncoming(...)),
                    TextInput::make('sender')->label('Asal surat')->required()->maxLength(255)
                        ->visible(self::isIncoming(...)),
                    TextInput::make('recipient')->label('Tujuan surat')->required()->maxLength(255)
                        ->visible(fn (Get $get): bool => ! self::isIncoming($get)),
                    TextInput::make('subject')->label('Perihal')->required()->maxLength(255)->columnSpanFull(),
                    DatePicker::make('sent_on')->label('Tanggal kirim')->live()
                        ->visible(fn (Get $get): bool => ! self::isIncoming($get)),
                    TextInput::make('delivery_method')->label('Metode kirim')->maxLength(255)
                        ->required()
                        ->visible(fn (Get $get): bool => ! self::isIncoming($get) && filled($get('sent_on'))),
                ]),
            Section::make('Lembar disposisi')
                ->columnSpanFull()
                ->columns(2)
                ->visible(self::isIncoming(...))
                ->schema([
                    TextInput::make('file_index')->label('Indeks berkas')->maxLength(100),
                    TextInput::make('filing_code')->label('Kode')->maxLength(100),
                    Textarea::make('summary')->label('Isi ringkasan')->rows(3)->maxLength(5000)->columnSpanFull(),
                ]),
            Section::make('Lampiran privat')
                ->columnSpanFull()
                ->schema([
                    FileUpload::make('attachment_upload')
                        ->label(fn (?Correspondence $record): string => $record?->attachment_path ? 'Ganti lampiran PDF' : 'Unggah lampiran PDF')
                        ->helperText('Opsional. Satu berkas PDF, maksimal 10 MB.')
                        ->disk('local')
                        ->visibility('private')
                        ->storeFiles(false)
                        ->mutateStateForValidationUsing(fn (mixed $state): array => Arr::wrap($state))
                        ->preventFilePathTampering()
                        ->acceptedFileTypes(['application/pdf'])
                        ->maxSize(10240),
                    Toggle::make('remove_attachment')
                        ->label('Hapus lampiran yang tersimpan')
                        ->visible(fn (?Correspondence $record): bool => filled($record?->attachment_path)),
                ]),
        ]);
    }

    private static function isIncoming(Get $get): bool
    {
        return in_array($get('direction'), [CorrespondenceDirection::Incoming, CorrespondenceDirection::Incoming->value], true);
    }
}
