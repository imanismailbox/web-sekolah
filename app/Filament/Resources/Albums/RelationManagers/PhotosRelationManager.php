<?php

namespace App\Filament\Resources\Albums\RelationManagers;

use App\Models\Album;
use App\Models\AlbumPhoto;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;

class PhotosRelationManager extends RelationManager
{
    protected static string $relationship = 'photos';

    protected static ?string $title = 'Foto & Video';

    protected static ?string $modelLabel = 'Media';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                FileUpload::make('image')
                    ->label('Foto / Video (MP4)')
                    ->acceptedFileTypes(['image/*', 'video/mp4'])
                    ->maxSize(51200)
                    ->helperText('Format yang didukung: gambar (JPG, PNG, WebP, dll.) atau video MP4 maksimal 50 MB.')
                    ->disk('public')
                    ->directory('albums')
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('caption')
                    ->label('Keterangan')
                    ->maxLength(255)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('caption')
            ->reorderable('sort')
            ->defaultSort('sort')
            ->columns([
                ViewColumn::make('image')
                    ->label('Pratinjau')
                    ->view('filament.tables.columns.album-media-preview'),
                TextColumn::make('media_type')
                    ->label('Jenis')
                    ->badge()
                    ->state(fn (AlbumPhoto $record): string => match (true) {
                        $record->isYoutube() => 'YouTube',
                        $record->isVideo() => 'Video',
                        default => 'Foto',
                    })
                    ->color(fn (string $state): string => $state === 'Foto' ? 'gray' : 'info'),
                TextColumn::make('caption')
                    ->label('Keterangan')
                    ->placeholder('-'),
            ])
            ->headerActions([
                Action::make('addYoutubeLink')
                    ->label('Tambah Link YouTube')
                    ->icon(Heroicon::OutlinedPlayCircle)
                    ->schema([
                        TextInput::make('youtube_url')
                            ->label('Link YouTube')
                            ->required()
                            ->url()
                            ->maxLength(255)
                            ->placeholder('https://www.youtube.com/watch?v=...')
                            ->helperText('Video publik dari youtube.com atau youtu.be. Playlist tidak didukung.')
                            ->rule(function (): \Closure {
                                return function (string $attribute, mixed $value, \Closure $fail): void {
                                    if (! AlbumPhoto::parseYoutubeVideoId((string) $value)) {
                                        $fail('Link harus berupa video YouTube yang valid.');
                                    }
                                };
                            }),
                        TextInput::make('caption')
                            ->label('Keterangan')
                            ->maxLength(255),
                    ])
                    ->action(function (array $data): void {
                        /** @var Album $album */
                        $album = $this->getOwnerRecord();

                        $album->photos()->create([
                            'youtube_url' => $data['youtube_url'],
                            'caption' => $data['caption'] ?? null,
                            'sort' => (int) $album->photos()->max('sort') + 1,
                        ]);

                        Notification::make()
                            ->title('Link YouTube berhasil ditambahkan')
                            ->success()
                            ->send();
                    }),
                Action::make('uploadPhotos')
                    ->label('Unggah Foto / Video')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->schema([
                        FileUpload::make('images')
                            ->label('Foto / Video (MP4)')
                            ->acceptedFileTypes(['image/*', 'video/mp4'])
                            ->maxSize(51200)
                            ->helperText('Bisa pilih beberapa foto dan/atau video MP4 sekaligus (maksimal 50 MB per berkas).')
                            ->multiple()
                            ->reorderable()
                            ->disk('public')
                            ->directory('albums')
                            ->maxFiles(50)
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        /** @var Album $album */
                        $album = $this->getOwnerRecord();
                        $sort = (int) $album->photos()->max('sort');

                        foreach ($data['images'] as $image) {
                            $album->photos()->create([
                                'image' => $image,
                                'sort' => ++$sort,
                            ]);
                        }

                        Notification::make()
                            ->title(count($data['images']).' media berhasil diunggah')
                            ->success()
                            ->send();
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
