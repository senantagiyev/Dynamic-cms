<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FooterMenuResource\Pages;
use App\Models\Backend\FooterMenu;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\IconColumn;
use Filament\Forms\Components\FileUpload;
use Filament\Tables\Columns\TextColumn;
use SolutionForest\FilamentTranslateField\Forms\Component\Translate;

class FooterMenuResource extends Resource
{
    protected static ?string $model = FooterMenu::class;

    protected static ?string $navigationIcon = 'heroicon-o-link';
    protected static ?string $navigationLabel = 'Footer menyular';
    protected static ?string $pluralModelLabel = 'Footer menyular';
    protected static ?string $modelLabel = 'Footer menyu';
    protected static ?string $navigationGroup = 'Menyular';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Translate::make()
                ->label('Mətn sahələri (AZ/EN/RU)')
                ->locales(['az', 'en', 'ru'])
                ->schema([
                    TextInput::make('title')
                        ->label('Menyu adı')
                        ->minLength(5)
                        ->required()
                        ->maxLength(255),
                ])
                ->columnSpanFull(),

            Grid::make(2)->schema([
                TextInput::make('url')
                    ->label('URL')
                    ->required()
                    ->url()
                    ->maxLength(500)
                    ->helperText('Məs: /haqqimizda və ya https://sizin-sayt.az/haqqimizda'),

                FileUpload::make('icon')
                    ->label('Ikon')
                    ->disk('public')
                    ->directory('footer')
                    ->visibility('public')
                    ->image()
                    ->imageEditor()
                    ->acceptedFileTypes([
                        'image/jpeg',
                        'image/jpg',
                        'image/png',
                        'image/webp',
                    ])
                    ->maxSize(2048),

                TextInput::make('ordering')
                    ->label('Sıralama')
                    ->default('0')
                    ->integer()
                    ->required()
                    ->minLength(0)
                    ->minValue(1)
                    ->maxLength(50),

                Toggle::make('is_active')
                    ->label('Aktiv')
                    ->default(true),

                Toggle::make('open_in_new_tab')
                    ->label('Yeni tabda aç')
                    ->default(false),

                Select::make('parent_id')
                    ->label('Parent menyu')
                    ->options(
                        \App\Models\Backend\FooterMenu::whereNull('parent_id')
                            ->get()
                            ->mapWithKeys(function ($menu) {
                                $locale = app()->getLocale();
                                return [$menu->id => $menu->title[$locale] ?? ''];
                            })
                    )
                    ->nullable()
                    ->searchable()
                    ->preload(),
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
                    ->searchable()
                    ->sortable(),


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
                auth()->user()?->can('update_footer::menu')
                ? route('filament.admin.resources.footer-menus.edit', $record)
                : null
            )
            ->actions([
                Tables\Actions\ViewAction::make()->visible(fn() => auth()->user()->can('view_footer::menu')),
                Tables\Actions\EditAction::make()->visible(fn() => auth()->user()->can('update_footer::menu')),
                Tables\Actions\DeleteAction::make()->visible(fn() => auth()->user()->can('delete_footer::menu')),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()->visible(fn() => auth()->user()->can('delete_footer::menu')),
            ]);
    }


    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFooterMenus::route('/'),
            'create' => Pages\CreateFooterMenu::route('/create'),
            'edit' => Pages\EditFooterMenu::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->can('view_footer::menu');
    }
}
