<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CmsRouteResource\Pages\CreateCmsRoute;
use App\Filament\Resources\CmsRouteResource\Pages\EditCmsRoute;
use App\Filament\Resources\CmsRouteResource\Pages\ListCmsRoutes;
use App\Models\Cms\CmsEntity;
use App\Models\Cms\CmsRoute;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\File;

class CmsRouteResource extends Resource
{
    protected static ?string $model = CmsRoute::class;

    protected static ?string $navigationIcon = 'heroicon-o-globe-alt';

    protected static ?string $navigationGroup = 'Dinamik CMS';

    protected static ?string $navigationLabel = 'Routelar';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title')
                ->label('Ad')
                ->required()
                ->maxLength(255),

            Forms\Components\TextInput::make('path')
                ->label('Yol')
                ->prefix('/')
                ->helperText('Meselen: postlarimiz ve ya mehsullar/{slug}')
                ->required()
                ->unique(ignoreRecord: true)
                ->dehydrateStateUsing(function (?string $state): string {
                    $state = trim((string) $state);
                    $state = '/' . trim($state, '/');

                    return $state === '/' ? '/' : rtrim($state, '/');
                }),

            Forms\Components\Select::make('view')
                ->label('Blade sehife')
                ->required()
                ->searchable()
                ->options(fn(): array => self::availableViews()),

            Forms\Components\Select::make('entity_id')
                ->label('Data modeli')
                ->options(CmsEntity::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                ->searchable()
                ->preload()
                ->live()
                ->nullable(),

            Forms\Components\Section::make('Data ayarlari')
                ->schema([
                    Forms\Components\Select::make('config.status')
                        ->label('Status filter')
                        ->options([
                            'all' => 'Hamisi',
                            'draft' => 'Qaralama',
                            'published' => 'Yayimlanib',
                            'archived' => 'Arxiv',
                        ])
                        ->default('all'),

                    Forms\Components\TextInput::make('config.limit')
                        ->label('Limit')
                        ->numeric()
                        ->default(20)
                        ->minValue(1)
                        ->maxValue(500),

                    Forms\Components\Select::make('config.order_by')
                        ->label('Siralama sahesi')
                        ->options([
                            'id' => 'id',
                            'created_at' => 'created_at',
                            'updated_at' => 'updated_at',
                        ])
                        ->default('id'),

                    Forms\Components\Select::make('config.order_direction')
                        ->label('Siralama istiqameti')
                        ->options([
                            'desc' => 'Azalan',
                            'asc' => 'Artan',
                        ])
                        ->default('desc'),

                    Forms\Components\Toggle::make('config.paginate')
                        ->label('Paginate et')
                        ->default(false),
                ])
                ->columns(2)
                ->visible(fn(Forms\Get $get): bool => filled($get('entity_id'))),

            Forms\Components\Section::make('Coxlu model baglantisi')
                ->description('Birden cox modeli eyni blade sehifeye ayri-ayri alias ile oturmek ucundur.')
                ->schema([
                    Forms\Components\Repeater::make('config.bindings')
                        ->label('Model baglantilari')
                        ->defaultItems(0)
                        ->reorderable()
                        ->collapsible()
                        ->itemLabel(fn(array $state): ?string => $state['alias'] ?? null)
                        ->schema([
                            Forms\Components\TextInput::make('alias')
                                ->label('Alias')
                                ->helperText('Blade-de bu adla istifade edeceksiniz. Mes: posts, projects, news')
                                ->required()
                                ->regex('/^[a-zA-Z_][a-zA-Z0-9_]*$/'),

                            Forms\Components\Select::make('entity_id')
                                ->label('Model')
                                ->options(CmsEntity::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                                ->required()
                                ->searchable()
                                ->preload(),

                            Forms\Components\Select::make('status')
                                ->label('Status filter')
                                ->options([
                                    'all' => 'Hamisi',
                                    'draft' => 'Qaralama',
                                    'published' => 'Yayimlanib',
                                    'archived' => 'Arxiv',
                                ])
                                ->default('all'),

                            Forms\Components\TextInput::make('limit')
                                ->label('Limit')
                                ->numeric()
                                ->default(20)
                                ->minValue(1)
                                ->maxValue(500),

                            Forms\Components\Select::make('order_by')
                                ->label('Siralama sahesi')
                                ->options([
                                    'id' => 'id',
                                    'created_at' => 'created_at',
                                    'updated_at' => 'updated_at',
                                ])
                                ->default('id'),

                            Forms\Components\Select::make('order_direction')
                                ->label('Siralama istiqameti')
                                ->options([
                                    'desc' => 'Azalan',
                                    'asc' => 'Artan',
                                ])
                                ->default('desc'),

                            Forms\Components\Toggle::make('paginate')
                                ->label('Paginate et')
                                ->default(false),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),

            Forms\Components\Section::make('Detail sehife ayarlari')
                ->schema([
                    Forms\Components\Toggle::make('config.detail.enabled')
                        ->label('Detail mode')
                        ->helperText('Aktiv olanda path icindeki {slug} kimi parametrle 1 dene kontent acilir')
                        ->default(false)
                        ->live(),

                    Forms\Components\TextInput::make('config.detail.param')
                        ->label('Route parametr adi')
                        ->placeholder('slug')
                        ->default('slug')
                        ->visible(fn(Forms\Get $get): bool => (bool) data_get($get('config'), 'detail.enabled')),

                    Forms\Components\TextInput::make('config.detail.lookup_field')
                        ->label('Modelde axtaris sahesi')
                        ->placeholder('slug')
                        ->default('slug')
                        ->helperText('Meselen: slug ise data.slug ile axtaracaq')
                        ->visible(fn(Forms\Get $get): bool => (bool) data_get($get('config'), 'detail.enabled')),
                ])
                ->columns(2)
                ->visible(fn(Forms\Get $get): bool => filled($get('entity_id'))),

            Forms\Components\Toggle::make('is_active')
                ->label('Aktivdir')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')->label('Ad')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('path')->label('Yol')->copyable()->searchable(),
                Tables\Columns\TextColumn::make('view')->label('View')->searchable(),
                Tables\Columns\TextColumn::make('entity.name')->label('Model')->sortable(),
                Tables\Columns\IconColumn::make('is_active')->label('Aktiv')->boolean(),
                Tables\Columns\TextColumn::make('updated_at')->label('Yenilenme')->dateTime()->sortable(),
            ])
            ->actions([
                Tables\Actions\Action::make('open')
                    ->label('Ac')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn(CmsRoute $record): string => url($record->path))
                    ->openUrlInNewTab(),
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
            'index' => ListCmsRoutes::route('/'),
            'create' => CreateCmsRoute::route('/create'),
            'edit' => EditCmsRoute::route('/{record}/edit'),
        ];
    }

    private static function availableViews(): array
    {
        $base = resource_path('views/front');

        if (!File::exists($base)) {
            return [];
        }

        return collect(File::allFiles($base))
            ->filter(fn($file) => $file->getExtension() === 'php' && str_ends_with($file->getFilename(), '.blade.php'))
            ->mapWithKeys(function ($file) use ($base): array {
                $relative = str_replace([$base . DIRECTORY_SEPARATOR, '.blade.php', DIRECTORY_SEPARATOR], ['', '', '.'], $file->getPathname());
                $view = 'front.' . $relative;

                return [$view => $view];
            })
            ->sortKeys()
            ->all();
    }
}
