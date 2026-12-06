<?php

namespace App\Filament\Sisumaku\Resources\SisumakuDispositions;

use App\Filament\Sisumaku\Resources\SisumakuDispositions\Pages\ListSisumakuDispositions;
use App\Filament\Sisumaku\Resources\SisumakuDispositions\Pages\ViewSisumakuDisposition;
use App\Models\Disposition;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SisumakuDispositionResource extends Resource
{
    protected static ?string $model = Disposition::class;

    protected static ?string $slug = 'disposisi';

    protected static ?string $modelLabel = 'Disposisi';

    protected static ?string $pluralModelLabel = 'Disposisi';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $recordTitleAttribute = 'file_index';

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Surat masuk')->columns(2)->columnSpanFull()->schema([
                TextEntry::make('file_index')->label('Indeks berkas'),
                TextEntry::make('incomingLetter.code')->label('Kode surat')->placeholder('—'),
                TextEntry::make('incomingLetter.letter_number')->label('Nomor surat'),
                TextEntry::make('incomingLetter.letter_on')->label('Tanggal surat')->date()->placeholder('—'),
                TextEntry::make('incomingLetter.sender')->label('Asal surat'),
                TextEntry::make('incomingLetter.received_on')->label('Tanggal diterima')->date(),
                TextEntry::make('incomingLetter.subject')->label('Perihal')->columnSpanFull(),
                TextEntry::make('summary')->label('Isi ringkasan')->columnSpanFull(),
            ]),
            Section::make('Isi disposisi')->columns(2)->columnSpanFull()->schema([
                TextEntry::make('instructions')->label('Instruksi')->columnSpanFull(),
                TextEntry::make('recipients')->label('Diteruskan kepada')->listWithLineBreaks()->columnSpanFull(),
                TextEntry::make('issuer.name')->label('Diterbitkan oleh')->placeholder('—'),
                TextEntry::make('issued_at')->label('Waktu terbit')->dateTime(),
            ]),
            Section::make('Tindak lanjut')->columns(2)->columnSpanFull()->schema([
                TextEntry::make('incomingLetter.status')->label('Status')->badge(),
                TextEntry::make('completed_on')->label('Tanggal penyelesaian')->date()->placeholder('—'),
                TextEntry::make('follow_up')->label('Hasil tindak lanjut')->placeholder('—')->columnSpanFull(),
                TextEntry::make('return_to')->label('Dikembalikan kepada')->placeholder('—'),
                TextEntry::make('returned_on')->label('Tanggal pengembalian')->date()->placeholder('—'),
                TextEntry::make('completedBy.name')->label('Pencatat tindak lanjut')->placeholder('—'),
                TextEntry::make('completed_at')->label('Waktu pencatatan')->dateTime()->placeholder('—'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('issued_at', 'desc')
            ->columns([
                TextColumn::make('file_index')->label('Indeks berkas')->searchable(),
                TextColumn::make('incomingLetter.letter_number')->label('Nomor surat')->searchable(),
                TextColumn::make('incomingLetter.subject')->label('Perihal')->searchable()->wrap(),
                TextColumn::make('recipients')->label('Diteruskan kepada')->listWithLineBreaks(),
                TextColumn::make('incomingLetter.status')->label('Status')->badge(),
                TextColumn::make('issued_at')->label('Waktu terbit')->dateTime()->sortable(),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSisumakuDispositions::route('/'),
            'view' => ViewSisumakuDisposition::route('/{record}'),
        ];
    }
}
