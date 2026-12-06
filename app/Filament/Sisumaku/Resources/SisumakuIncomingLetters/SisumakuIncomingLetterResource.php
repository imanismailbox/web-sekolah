<?php

namespace App\Filament\Sisumaku\Resources\SisumakuIncomingLetters;

use App\Enums\SisumakuIncomingLetterStatus;
use App\Filament\Sisumaku\Resources\SisumakuIncomingLetters\Pages\CreateSisumakuIncomingLetter;
use App\Filament\Sisumaku\Resources\SisumakuIncomingLetters\Pages\EditSisumakuIncomingLetter;
use App\Filament\Sisumaku\Resources\SisumakuIncomingLetters\Pages\ListSisumakuIncomingLetters;
use App\Filament\Sisumaku\Resources\SisumakuIncomingLetters\Pages\ViewSisumakuIncomingLetter;
use App\Filament\Sisumaku\SisumakuArchiveFields;
use App\Models\IncomingLetter;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SisumakuIncomingLetterResource extends Resource
{
    protected static ?string $model = IncomingLetter::class;

    protected static ?string $slug = 'surat-masuk';

    protected static ?string $modelLabel = 'Surat Masuk';

    protected static ?string $pluralModelLabel = 'Surat Masuk';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?string $recordTitleAttribute = 'subject';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            DatePicker::make('received_on')->label('Tanggal diterima')->required()->default(today()),
            TextInput::make('letter_number')->label('Nomor surat')->required()->maxLength(255),
            DatePicker::make('letter_on')->label('Tanggal surat'),
            TextInput::make('sender')->label('Asal surat')->required()->maxLength(255),
            TextInput::make('code')->label('Kode surat')->maxLength(50),
            TextInput::make('subject')->label('Perihal')->required()->maxLength(255)->columnSpanFull(),
            Textarea::make('notes')->label('Keterangan')->maxLength(5000)->columnSpanFull(),
            SisumakuArchiveFields::attachment('surat-masuk')->columnSpanFull(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextEntry::make('received_on')->label('Tanggal diterima')->date(),
            TextEntry::make('status')->label('Status')->badge(),
            TextEntry::make('forwarded_to')->label('Diteruskan kepada')
                ->state(fn (IncomingLetter $record): ?string => $record->forwardedTo())
                ->placeholder('—'),
            TextEntry::make('letter_number')->label('Nomor surat'),
            TextEntry::make('letter_on')->label('Tanggal surat')->date()->placeholder('—'),
            TextEntry::make('sender')->label('Asal surat'),
            TextEntry::make('code')->label('Kode surat')->placeholder('—'),
            TextEntry::make('subject')->label('Perihal')->columnSpanFull(),
            TextEntry::make('notes')->label('Keterangan')->placeholder('—')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('received_on', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('disposition:id,incoming_letter_id,recipients'))
            ->columns([
                TextColumn::make('row_number')->label('No.')->rowIndex(),
                TextColumn::make('received_on')->label('Tanggal diterima')->date()->sortable(),
                TextColumn::make('letter_number')->label('Nomor surat')->searchable(),
                TextColumn::make('sender')->label('Asal surat')->searchable(),
                TextColumn::make('subject')->label('Perihal')->searchable()->wrap(),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('forwarded_to')->label('Diteruskan kepada')
                    ->state(fn (IncomingLetter $record): ?string => $record->forwardedTo())
                    ->placeholder('—')->wrap(),
            ])
            ->filters([
                SisumakuArchiveFields::dateFilter('received_on'),
                SelectFilter::make('status')->label('Status')->options(SisumakuIncomingLetterStatus::class),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSisumakuIncomingLetters::route('/'),
            'create' => CreateSisumakuIncomingLetter::route('/create'),
            'view' => ViewSisumakuIncomingLetter::route('/{record}'),
            'edit' => EditSisumakuIncomingLetter::route('/{record}/edit'),
        ];
    }
}
