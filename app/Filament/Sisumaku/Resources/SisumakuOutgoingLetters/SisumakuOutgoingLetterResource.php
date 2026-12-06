<?php

namespace App\Filament\Sisumaku\Resources\SisumakuOutgoingLetters;

use App\Filament\Sisumaku\Resources\SisumakuOutgoingLetters\Pages\CreateSisumakuOutgoingLetter;
use App\Filament\Sisumaku\Resources\SisumakuOutgoingLetters\Pages\EditSisumakuOutgoingLetter;
use App\Filament\Sisumaku\Resources\SisumakuOutgoingLetters\Pages\ListSisumakuOutgoingLetters;
use App\Filament\Sisumaku\Resources\SisumakuOutgoingLetters\Pages\ViewSisumakuOutgoingLetter;
use App\Filament\Sisumaku\SisumakuArchiveFields;
use App\Models\OutgoingLetter;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SisumakuOutgoingLetterResource extends Resource
{
    protected static ?string $model = OutgoingLetter::class;

    protected static ?string $slug = 'surat-keluar';

    protected static ?string $modelLabel = 'Surat Keluar';

    protected static ?string $pluralModelLabel = 'Surat Keluar';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperAirplane;

    protected static ?string $recordTitleAttribute = 'subject';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('letter_number')->label('Nomor surat')->required()->maxLength(255),
            DatePicker::make('letter_on')->label('Tanggal surat')->required()->default(today()),
            TextInput::make('recipient')->label('Tujuan')->required()->maxLength(255),
            TextInput::make('code')->label('Kode surat')->maxLength(50),
            TextInput::make('subject')->label('Perihal')->required()->maxLength(255)->columnSpanFull(),
            Textarea::make('notes')->label('Keterangan')->maxLength(5000)->columnSpanFull(),
            SisumakuArchiveFields::attachment('surat-keluar')->columnSpanFull(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextEntry::make('letter_number')->label('Nomor surat'),
            TextEntry::make('letter_on')->label('Tanggal surat')->date()->placeholder('—'),
            TextEntry::make('recipient')->label('Tujuan'),
            TextEntry::make('code')->label('Kode surat')->placeholder('—'),
            TextEntry::make('subject')->label('Perihal')->columnSpanFull(),
            TextEntry::make('notes')->label('Keterangan')->placeholder('—')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('letter_on', 'desc')
            ->columns([
                TextColumn::make('letter_on')->label('Tanggal surat')->date()->sortable(),
                TextColumn::make('letter_number')->label('Nomor surat')->searchable(),
                TextColumn::make('recipient')->label('Tujuan')->searchable(),
                TextColumn::make('subject')->label('Perihal')->searchable()->wrap(),
            ])
            ->filters([
                SisumakuArchiveFields::dateFilter('letter_on'),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSisumakuOutgoingLetters::route('/'),
            'create' => CreateSisumakuOutgoingLetter::route('/create'),
            'view' => ViewSisumakuOutgoingLetter::route('/{record}'),
            'edit' => EditSisumakuOutgoingLetter::route('/{record}/edit'),
        ];
    }
}
