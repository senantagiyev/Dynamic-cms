<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CmsEntityResource\Pages\CreateCmsEntity;
use App\Filament\Resources\CmsEntityResource\Pages\EditCmsEntity;
use App\Filament\Resources\CmsEntityResource\Pages\ListCmsEntities;
use App\Models\Cms\CmsEntity;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class CmsEntityResource extends Resource
{
    protected static ?string $model = CmsEntity::class;

    protected static ?string $navigationIcon = 'heroicon-o-square-3-stack-3d';

    protected static ?string $navigationGroup = "Dinamik CMS";

    protected static ?string $navigationLabel = "Modell\u{0259}r";

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Model adi')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn(Forms\Set $set, ?string $state) => $set('slug', Str::slug((string) $state))),
                Forms\Components\TextInput::make('slug')
                    ->label('Slug')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                Forms\Components\TextInput::make('icon')
                    ->label('Ikon')
                    ->maxLength(255)
                    ->placeholder('heroicon-o-document-text'),
                Forms\Components\Textarea::make('description')
                    ->label('Tesvir')
                    ->columnSpanFull(),
                Forms\Components\Toggle::make('is_active')
                    ->label('Aktivdir')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Model')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('slug')->label('Slug')->searchable()->copyable(),
                Tables\Columns\TextColumn::make('fields_count')->label('Sahe sayi')->counts('fields'),
                Tables\Columns\IconColumn::make('is_active')->label('Aktiv')->boolean(),
                Tables\Columns\TextColumn::make('updated_at')->label('Yenilenme')->dateTime()->sortable(),
            ])
            ->actions([
                Tables\Actions\Action::make('fields')
                    ->label('Saheler')
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->url(fn(CmsEntity $record): string => CmsFieldResource::getUrl('index', ['tableFilters' => ['entity_id' => ['value' => $record->id]]])),
                Tables\Actions\Action::make('entries')
                    ->label('Kontent')
                    ->icon('heroicon-o-rectangle-stack')
                    ->url(fn(CmsEntity $record): string => CmsEntryResource::getUrl('index', ['tableFilters' => ['entity_id' => ['value' => $record->id]], 'entity_id' => $record->id])),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCmsEntities::route('/'),
            'create' => CreateCmsEntity::route('/create'),
            'edit' => EditCmsEntity::route('/{record}/edit'),
        ];
    }
}
