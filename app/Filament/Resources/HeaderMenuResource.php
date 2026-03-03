<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HeaderMenuResource\Pages;
use App\Models\Backend\HeaderMenu;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use SolutionForest\FilamentTranslateField\Forms\Component\Translate;

class HeaderMenuResource extends Resource
{
    protected static ?string $model = HeaderMenu::class;

    protected static ?string $navigationIcon = 'heroicon-o-bars-3';
    protected static ?string $navigationLabel = 'Header menyular';
    protected static ?string $pluralModelLabel = 'Header menyular';
    protected static ?string $modelLabel = 'Header menyu';
    protected static ?string $navigationGroup = 'Menyular';


    public static function form(Form $form): Form
    {
        return $form->schema([
            Translate::make()
                ->label('Başlıq (AZ/EN/RU)')
                ->locales(['az', 'en', 'ru'])
                ->schema([
                    TextInput::make('title')
                        ->label('Başlıq')
                        ->required()
                        ->minLength(2)
                        ->maxLength(255),
                ])
                ->columnSpanFull(),

            Grid::make(2)->schema([
                TextInput::make('url')
                    ->label('URL')
                    ->required()
                    ->url()
                    ->minLength(2)
                    ->maxLength(100)
                    ->helperText('Məs: https://sizin-sayt.az/haqqimizda və ya /haqqımızda'),

                TextInput::make('ordering')
                    ->required()
                    ->label('Sıralama')
                    ->default(1)
                    ->integer()
                    ->minValue(1)
                    ->maxLength(50),

                Forms\Components\Select::make('parent_id')
                    ->label('Ana menyu')
                    ->options(
                        \App\Models\Backend\HeaderMenu::whereNull('parent_id')
                            ->get()
                            ->mapWithKeys(function ($menu) {
                                $locale = app()->getLocale();
                                return [$menu->id => $menu->title[$locale] ?? ''];
                            })
                    )
                    ->nullable()
                    ->searchable()
                    ->preload(),

                Toggle::make('is_active')
                    ->label('Aktiv')
                    ->default(true),

                Toggle::make('open_in_new_tab')
                    ->label('Yeni tabda aç')
                    ->default(false),
            ]),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        $locale = app()->getLocale();

        return $table
            ->reorderable('ordering')
            ->defaultSort('ordering')
            ->columns([
                TextColumn::make("title.$locale")
                    ->label('Menyu adı')
                    ->limit(60)
                    ->sortable()
                    ->searchable(),



                TextColumn::make('url')
                    ->label('URL')
                    ->limit(70)
                    ->searchable(),

                IconColumn::make('open_in_new_tab')
                    ->label('Yeni tab')
                    ->boolean(),

                TextColumn::make('ordering')
                    ->label('Sıra')
                    ->sortable()
                    ->toggleable(),

                IconColumn::make('is_active')
                    ->label('Status')
                    ->boolean(),

                TextColumn::make('updated_at')
                    ->label('Yenilənib')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')->label('Aktiv?'),
            ])
            ->recordUrl(
                fn($record) =>
                auth()->user()?->can('update_header::menu')
                ? route('filament.admin.resources.header-menus.edit', $record)
                : null
            )
            ->actions([
                Tables\Actions\ViewAction::make()->visible(fn() => auth()->user()->can('view_header::menu')),
                Tables\Actions\EditAction::make()->visible(fn() => auth()->user()->can('update_header::menu')),
                Tables\Actions\DeleteAction::make()->visible(fn() => auth()->user()->can('delete_header::menu')),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()->visible(fn() => auth()->user()->can('delete_header::menu')),
            ]);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['url', 'title->az', 'title->en', 'title->ru'];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListHeaderMenus::route('/'),
            'create' => Pages\CreateHeaderMenu::route('/create'),
            'edit' => Pages\EditHeaderMenu::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->can('view_header::menu');
    }
}
