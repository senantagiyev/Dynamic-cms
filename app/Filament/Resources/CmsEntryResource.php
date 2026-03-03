<?php

namespace App\Filament\Resources;

use App\Cms\Services\DynamicFormSchemaService;
use App\Cms\Services\DynamicTableSchemaService;
use App\Filament\Resources\CmsEntryResource\Pages\CreateCmsEntry;
use App\Filament\Resources\CmsEntryResource\Pages\EditCmsEntry;
use App\Filament\Resources\CmsEntryResource\Pages\ListCmsEntries;
use App\Models\Cms\CmsEntity;
use App\Models\Cms\CmsEntry;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CmsEntryResource extends Resource
{
    protected static ?string $model = CmsEntry::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = "Dinamik CMS";

    protected static ?string $navigationLabel = "Kontentl\u{0259}r";

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('entity_id')
                    ->label('Model')
                    ->options(CmsEntity::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                    ->default(fn() => request()->query('entity_id'))
                    ->disabledOn('edit')
                    ->dehydrated()
                    ->live()
                    ->required()
                    ->searchable()
                    ->preload(),
                Forms\Components\Select::make('status')
                    ->label('Status')
                    ->options([
                        'draft' => 'Qaralama',
                        'published' => 'Yayimlanib',
                        'archived' => 'Arxiv',
                    ])
                    ->default('draft')
                    ->required(),
                Forms\Components\Section::make("Sah\u{0259}l\u{0259}r")
                    ->collapsible()
                    ->schema(function (Forms\Get $get, ?CmsEntry $record): array {
                        $entityId = $record?->entity_id ?: (int) $get('entity_id');

                        if (!$entityId) {
                            return [];
                        }

                        $entity = CmsEntity::query()->with(['fields.relation'])->find($entityId);

                        if (!$entity) {
                            return [];
                        }

                        return app(DynamicFormSchemaService::class)->build($entity->fields);
                    })
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        $entityId = request()->query('entity_id') ?: data_get(request()->query('tableFilters'), 'entity_id.value');
        $entity = $entityId
            ? CmsEntity::query()->with('fields')->find((int) $entityId)
            : null;

        $columns = $entity
            ? app(DynamicTableSchemaService::class)->build($entity->fields)
            : [
                Tables\Columns\TextColumn::make('id')->sortable(),
                Tables\Columns\TextColumn::make('entity.name')->label('Model')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('status')->label('Status')->badge(),
                Tables\Columns\TextColumn::make('updated_at')->label("Yenil\u{0259}nm\u{0259}")->dateTime()->sortable(),
            ];

        return $table
            ->columns($columns)
            ->filters([
                Tables\Filters\SelectFilter::make('entity_id')
                    ->label('Model')
                    ->options(CmsEntity::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')),
            ])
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
            'index' => ListCmsEntries::route('/'),
            'create' => CreateCmsEntry::route('/create'),
            'edit' => EditCmsEntry::route('/{record}/edit'),
        ];
    }
}
