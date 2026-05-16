<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FileResource\Pages;
use App\Models\File;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Schemas\Components\Section;

class FileResource extends Resource
{
    protected static ?string $model = File::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-paper-clip';

    protected static string|\UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('File Details')
                    ->schema([
                        Forms\Components\TextInput::make('original_name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('filename')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('mime_type')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('size')
                            ->required()
                            ->numeric()
                            ->suffix('bytes'),
                        Forms\Components\Select::make('related_type')
                            ->options([
                                'note' => 'Note',
                                'event' => 'Event',
                                'metadata' => 'Metadata',
                            ])
                            ->required(),
                        Forms\Components\TextInput::make('related_id')
                            ->required(),
                        Forms\Components\Select::make('upload_source')
                            ->options([
                                'api' => 'API',
                                'web' => 'Web',
                            ])
                            ->default('api'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('original_name')
                    ->searchable()
                    ->limit(30)
                    ->sortable(),
                Tables\Columns\TextColumn::make('mime_type')
                    ->searchable()
                    ->badge(),
                Tables\Columns\TextColumn::make('size')
                    ->formatStateUsing(fn ($state) => self::formatFileSize($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('related_type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'note' => 'info',
                        'event' => 'warning',
                        'metadata' => 'gray',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('upload_source')
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('related_type')
                    ->options([
                        'note' => 'Note',
                        'event' => 'Event',
                        'metadata' => 'Metadata',
                    ]),
                Tables\Filters\SelectFilter::make('upload_source')
                    ->options([
                        'api' => 'API',
                        'web' => 'Web',
                    ]),
            ])
            ->actions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    private static function formatFileSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2).' KB';
        }

        return $bytes.' B';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFiles::route('/'),
            'create' => Pages\CreateFile::route('/create'),
            'edit' => Pages\EditFile::route('/{record}/edit'),
        ];
    }
}
