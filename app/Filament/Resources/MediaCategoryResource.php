<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MediaCategoryResource\Pages;
use App\Models\Backend\MediaCategory;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use SolutionForest\FilamentTranslateField\Forms\Component\Translate;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Grid;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;

class MediaCategoryResource extends Resource
{
    protected static ?string $model = MediaCategory::class;

    protected static ?string $navigationIcon = 'heroicon-o-photo';
    protected static ?string $navigationLabel = 'Media kateqoriyaları';
    protected static ?string $pluralModelLabel = 'Media kateqoriyaları';
    protected static ?string $modelLabel = 'Media kateqoriyası';
    protected static ?string $navigationGroup = 'Media';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Translate::make()
                ->label('Çoxdilli sahələr (AZ/EN/RU)')
                ->schema(fn(string $locale) => [
                    TextInput::make('name')
                        ->label('Kateqoriya adı')
                        ->required($locale === 'az')
                        ->minLength(2)
                        ->maxLength(255),

                    Textarea::make('short_text')->label('Qısa təsvir')->minLength(5)->rows(3)->maxLength(500),
                ])
                ->columnSpanFull(),

            Grid::make(2)->schema([
                // FileUpload::make('image')
                //     ->label('Şəkil')
                //     ->disk('public')
                //     ->directory('media-categories')
                //     ->visibility('public')
                //     ->image()
                //     ->imageEditor()
                //     ->openable()
                //     ->downloadable()
                //     ->acceptedFileTypes(['image/jpeg','image/png','image/webp', 'image/jpg'])
                //     ->maxSize(2048),

                TextInput::make('ordering')
                    ->label('Sıralama')
                    ->numeric()
                    ->minValue(1)
                    ->default(1)
                    ->required(),

                Toggle::make('is_active')
                    ->label('Aktiv')
                    ->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $locale = app()->getLocale();

        return $table
            ->columns([
                TextColumn::make("name.$locale")->label('Kateqoriya adı')->searchable()->sortable(),
                TextColumn::make('ordering')->label('Sıra')->sortable()->visible(fn() => auth()->user()->can('update_media::category')),
                ToggleColumn::make('is_active')->label('Status')->visible(fn() => auth()->user()->can('update_media::category')),
            ])
            ->reorderable('ordering')
            ->defaultSort('ordering')
            ->actions([
                Tables\Actions\EditAction::make()->label('Redaktə et')->visible(fn() => auth()->user()->can('update_media::category')),
                Tables\Actions\DeleteAction::make()->label('Sil')->visible(fn() => auth()->user()->can('delete_media::category')),
            ])
            ->recordUrl(
                fn($record) =>
                auth()->user()?->can('update_media::category')
                ? route('filament.admin.resources.media-categories.edit', $record)
                : null
            )
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()->visible(fn() => auth()->user()->can('delete_media::category')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMediaCategories::route('/'),
            'create' => Pages\CreateMediaCategory::route('/create'),
            'edit' => Pages\EditMediaCategory::route('/{record}/edit'),
        ];
    }
    public static function shouldRegisterNavigation(): bool
    {
        return auth()->check() && auth()->user()->can('view_media::category');
    }
}
