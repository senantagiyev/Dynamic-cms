<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CmsFieldResource\Pages\CreateCmsField;
use App\Filament\Resources\CmsFieldResource\Pages\EditCmsField;
use App\Filament\Resources\CmsFieldResource\Pages\ListCmsFields;
use App\Models\Cms\CmsEntity;
use App\Models\Cms\CmsField;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class CmsFieldResource extends Resource
{
    protected static ?string $model = CmsField::class;

    protected static ?string $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?string $navigationGroup = 'Dinamik CMS';

    protected static ?string $navigationLabel = 'Saheler';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('entity_id')
                    ->label('Model')
                    ->options(CmsEntity::query()->orderBy('name')->pluck('name', 'id'))
                    ->required()
                    ->searchable()
                    ->preload(),

                Forms\Components\TextInput::make('name')
                    ->label('Sahe adi')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn(Forms\Set $set, ?string $state) => $set('slug', Str::slug((string) $state))),

                Forms\Components\TextInput::make('slug')
                    ->label('Slug')
                    ->required()
                    ->maxLength(255),

                Forms\Components\Select::make('type')
                    ->label('Sahe tipi')
                    ->required()
                    ->options(collect(config('cms.field_types', []))->mapWithKeys(fn(string $type) => [$type => $type])->all())
                    ->live(),

                Forms\Components\TextInput::make('sort_order')
                    ->label('Sira')
                    ->numeric()
                    ->default(0)
                    ->required(),

                Forms\Components\Toggle::make('is_required')
                    ->label('Mecburidir')
                    ->default(false),

                Forms\Components\Toggle::make('is_translatable')
                    ->label('Coxdillidir')
                    ->default(false)
                    ->visible(fn(Forms\Get $get): bool => $get('type') !== 'relation' && $get('type') !== 'json'),

                Forms\Components\TextInput::make('default_value.value')
                    ->label('Default deyer')
                    ->visible(fn(Forms\Get $get): bool => $get('type') !== 'relation' && $get('type') !== 'json' && !$get('is_translatable')),

                Forms\Components\Grid::make(3)
                    ->schema([
                        Forms\Components\TextInput::make('default_value.az')->label('Default (AZ)'),
                        Forms\Components\TextInput::make('default_value.en')->label('Default (EN)'),
                        Forms\Components\TextInput::make('default_value.ru')->label('Default (RU)'),
                    ])
                    ->visible(fn(Forms\Get $get): bool => $get('type') !== 'relation' && $get('type') !== 'json' && (bool) $get('is_translatable'))
                    ->columnSpanFull(),

                Forms\Components\TextInput::make('placeholder.value')
                    ->label('Placeholder')
                    ->visible(fn(Forms\Get $get): bool => $get('type') !== 'relation' && $get('type') !== 'json' && !$get('is_translatable')),

                Forms\Components\Grid::make(3)
                    ->schema([
                        Forms\Components\TextInput::make('placeholder.az')->label('Placeholder (AZ)'),
                        Forms\Components\TextInput::make('placeholder.en')->label('Placeholder (EN)'),
                        Forms\Components\TextInput::make('placeholder.ru')->label('Placeholder (RU)'),
                    ])
                    ->visible(fn(Forms\Get $get): bool => $get('type') !== 'relation' && $get('type') !== 'json' && (bool) $get('is_translatable'))
                    ->columnSpanFull(),

                Forms\Components\TagsInput::make('validation_rules')
                    ->label('Validation qaydalari')
                    ->placeholder('required|string|max:255')
                    ->columnSpanFull(),

                Forms\Components\KeyValue::make('options.choices')
                    ->label('Select/Radio secimleri')
                    ->columnSpanFull()
                    ->visible(fn(Forms\Get $get): bool => in_array($get('type'), ['select', 'radio'], true)),

                Forms\Components\Section::make('JSON alt saheleri')
                    ->description('Meselen: features.title, features.desc, features.image')
                    ->schema([
                        Forms\Components\Toggle::make('options.json_repeatable')
                            ->label('Coxlu element (+) destekle')
                            ->default(true)
                            ->helperText('Aktiv olanda bu JSON field icinde birden cox element elave ede bilersiniz.')
                            ->columnSpanFull(),

                        Forms\Components\Repeater::make('options.json_fields')
                            ->label('JSON daxilindeki saheler')
                            ->defaultItems(0)
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(fn(array $state): ?string => $state['label'] ?? $state['key'] ?? null)
                            ->schema([
                                Forms\Components\TextInput::make('key')
                                    ->label('Key')
                                    ->placeholder('title, desc, image')
                                    ->required()
                                    ->regex('/^[a-zA-Z0-9_]+$/'),

                                Forms\Components\TextInput::make('label')
                                    ->label('Label')
                                    ->required(),

                                Forms\Components\Select::make('type')
                                    ->label('Tip')
                                    ->required()
                                    ->options([
                                        'text' => 'text',
                                        'textarea' => 'textarea',
                                        'number' => 'number',
                                        'email' => 'email',
                                        'date' => 'date',
                                        'datetime' => 'datetime',
                                        'boolean' => 'boolean',
                                        'select' => 'select',
                                        'radio' => 'radio',
                                        'checkbox' => 'checkbox',
                                        'image' => 'image',
                                        'file' => 'file',
                                        'gallery' => 'gallery',
                                        'markdown' => 'markdown',
                                        'rich_editor' => 'rich_editor',
                                        'key_value' => 'key_value',
                                        'code_editor' => 'code_editor',
                                    ])
                                    ->live(),

                                Forms\Components\Toggle::make('is_required')
                                    ->label('Mecburidir')
                                    ->default(false),

                                Forms\Components\Toggle::make('is_translatable')
                                    ->label('Coxdillidir')
                                    ->default(false),

                                Forms\Components\TextInput::make('default_value.value')
                                    ->label('Default')
                                    ->visible(fn(Forms\Get $get): bool => !(bool) $get('is_translatable')),

                                Forms\Components\Grid::make(3)
                                    ->schema([
                                        Forms\Components\TextInput::make('default_value.az')->label('Default (AZ)'),
                                        Forms\Components\TextInput::make('default_value.en')->label('Default (EN)'),
                                        Forms\Components\TextInput::make('default_value.ru')->label('Default (RU)'),
                                    ])
                                    ->visible(fn(Forms\Get $get): bool => (bool) $get('is_translatable')),

                                Forms\Components\TextInput::make('placeholder.value')
                                    ->label('Placeholder')
                                    ->visible(fn(Forms\Get $get): bool => !(bool) $get('is_translatable')),

                                Forms\Components\Grid::make(3)
                                    ->schema([
                                        Forms\Components\TextInput::make('placeholder.az')->label('Placeholder (AZ)'),
                                        Forms\Components\TextInput::make('placeholder.en')->label('Placeholder (EN)'),
                                        Forms\Components\TextInput::make('placeholder.ru')->label('Placeholder (RU)'),
                                    ])
                                    ->visible(fn(Forms\Get $get): bool => (bool) $get('is_translatable')),

                                Forms\Components\TagsInput::make('validation_rules')
                                    ->label('Validation qaydalari'),

                                Forms\Components\KeyValue::make('choices')
                                    ->label('Select/Radio secimleri')
                                    ->visible(fn(Forms\Get $get): bool => in_array($get('type'), ['select', 'radio'], true))
                                    ->columnSpanFull(),
                            ])
                            ->columns(2)
                            ->columnSpanFull(),
                    ])
                    ->visible(fn(Forms\Get $get): bool => $get('type') === 'json')
                    ->columnSpanFull(),

                Forms\Components\Section::make('Relation ayarlari')
                    ->schema([
                        Forms\Components\Select::make('options.relation.relation_type')
                            ->label('Relation tipi')
                            ->options(collect(config('cms.relation_types', []))->mapWithKeys(fn(string $type) => [$type => $type])->all())
                            ->default('belongsTo')
                            ->required(),

                        Forms\Components\Select::make('options.relation.target_entity_id')
                            ->label('Elaqeli model')
                            ->options(CmsEntity::query()->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->required(),

                        Forms\Components\TextInput::make('options.relation.display_field_slug')
                            ->label('Gosterilen sutun')
                            ->helperText('Bos saxlasaniz title/name avtomatik secilecek')
                            ->default('title')
                            ->required(),
                    ])
                    ->visible(fn(Forms\Get $get): bool => $get('type') === 'relation')
                    ->columnSpanFull(),

                Forms\Components\Toggle::make('is_active')->label('Aktivdir')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('entity.name')->label('Model')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('name')->label('Sahe')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('slug')->searchable(),
                Tables\Columns\TextColumn::make('type')->label('Tip')->badge(),
                Tables\Columns\IconColumn::make('is_required')->label('Mecburi')->boolean(),
                Tables\Columns\IconColumn::make('is_translatable')->label('Coxdilli')->boolean(),
                Tables\Columns\TextColumn::make('sort_order')->label('Sira')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('entity_id')
                    ->label('Model')
                    ->options(CmsEntity::query()->orderBy('name')->pluck('name', 'id')),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->actions([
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
            'index' => ListCmsFields::route('/'),
            'create' => CreateCmsField::route('/create'),
            'edit' => EditCmsField::route('/{record}/edit'),
        ];
    }
}
