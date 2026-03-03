<?php

namespace App\Filament\Resources;

use Closure;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use App\Models\Backend\Page;
use Filament\Tables\Actions\Action;
use Filament\Tables\Filters\Filter;
use Filament\Forms\Components\Group;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\KeyValue;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Validation\Rules\Unique;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Filament\Forms\Components\Placeholder;
use Filament\Tables\Filters\TernaryFilter;
use Illuminate\Contracts\Support\Htmlable;
use Z3d0X\FilamentFabricator\View\ResourceSchemaSlot;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\PageResource\Pages\ListPages;
use Z3d0X\FilamentFabricator\Facades\FilamentFabricator;
use App\Filament\Resources\PageResource\Pages\CreatePage;
use Z3d0X\FilamentFabricator\Forms\Components\PageBuilder;
use Filament\Forms\Components\Actions\Action as FormAction;
use Z3d0X\FilamentFabricator\Models\Contracts\Page as PageContract;
use SolutionForest\FilamentTranslateField\Forms\Component\Translate;
use Z3d0X\FilamentFabricator\Resources\PageResource as BasePageResource;

class PageResource extends BasePageResource
{
    protected static ?string $navigationLabel = 'Səhifələr';
    protected static ?string $pluralModelLabel = 'Səhifələr';
    protected static ?string $modelLabel = 'Səhifə';
    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    public static function getModel(): string
    {
        return FilamentFabricator::getPageModel();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->columns(3)
            ->schema([
                Group::make()
                    ->schema([
                        Group::make()->schema(FilamentFabricator::getSchemaSlot(ResourceSchemaSlot::BLOCKS_BEFORE)),

                        PageBuilder::make('blocks')
                            ->label('Kontent Blokları'),

                        Group::make()->schema(FilamentFabricator::getSchemaSlot(ResourceSchemaSlot::BLOCKS_AFTER)),
                    ])
                    ->columnSpan(2),

                Group::make()
                    ->columnSpan(1)
                    ->schema([
                        Group::make()->schema(FilamentFabricator::getSchemaSlot(ResourceSchemaSlot::SIDEBAR_BEFORE)),

                        Section::make('Səhifə Məlumatları')
                            ->schema([
                                Placeholder::make('page_url')
                                    ->label('Səhifə linki')
                                    ->visible(fn(?PageContract $record) => config('filament-fabricator.routing.enabled') && filled($record))
                                    ->content(fn(?PageContract $record) => FilamentFabricator::getPageUrlFromId($record?->id)),

                                Translate::make()
                                    ->label('Çoxdilli sahələr (AZ/EN/RU)')
                                    ->schema(fn(string $locale) => [
                                        TextInput::make('title')->live(debounce: 500)->required($locale === 'az')
                                            ->afterStateUpdated(function (Get $get, Set $set, ?string $operation, ?string $old, ?string $state, ?PageContract $record) {
                                                if ($operation === 'edit') {
                                                    return;
                                                }
                                                $oldSlug = $get('slug') ?? '';
                                                $pageSlugBase = Str::slug($state);
                                                if ($oldSlug !== $pageSlugBase) {
                                                    $slug = $pageSlugBase;
                                                    $counter = 1;
                                                    while (
                                                        Page::where('slug', $slug)
                                                            ->when($record?->id, fn($q) => $q->where('id', '!=', $record->id))
                                                            ->exists()
                                                    ) {
                                                        $slug = $pageSlugBase . '-' . $counter++;
                                                    }

                                                    $set('slug', $slug);
                                                }
                                            }),
                                    ])
                                    ->columnSpanFull(),

                                TextInput::make('slug')
                                    ->label('Slug')
                                    ->maxLength(100)
                                    ->readOnly(fn(?PageContract $record) => filled($record))
                                    ->helperText('Məsələn: haqqimizda və ya ana-sehife')
                                    ->rule(function ($state) {
                                        return function (string $attribute, $value, Closure $fail) use ($state) {
                                            if ($state !== '/' && (Str::startsWith($value, '/') || Str::endsWith($value, '/'))) {
                                                $fail('Slug başlanğıcda və ya sonda "/" ola bilməz.');
                                            }
                                        };
                                    })
                                    ->unique(
                                        ignoreRecord: true,
                                        modifyRuleUsing: fn(Unique $rule, Get $get) => $rule->where('parent_id', $get('parent_id'))
                                    )
                                    ->required(),
                                Select::make('layout')
                                    ->label('Səhifə Şablonu (Layout)')
                                    ->options(FilamentFabricator::getLayouts())
                                    ->default(fn() => FilamentFabricator::getDefaultLayoutName())
                                    ->live()
                                    ->required(),

                                Select::make('parent_id')
                                    ->label('Ana Səhifə')
                                    ->searchable()
                                    ->preload()
                                    ->reactive()
                                    ->suffixAction(
                                        fn($get, $context) => FormAction::make($context . '-parent')
                                            ->icon('heroicon-o-arrow-top-right-on-square')
                                            ->url(fn() => PageResource::getUrl($context, ['record' => $get('parent_id')]))
                                            ->openUrlInNewTab()
                                            ->visible(fn() => filled($get('parent_id')))
                                    )
                                    ->relationship(
                                        'parent',
                                        'title',
                                        function (Builder $query, ?PageContract $record) {
                                            if (filled($record)) {
                                                $query->where('id', '!=', $record->id);
                                            }
                                        }
                                    )
                                    ->getOptionLabelFromRecordUsing(fn(Model $record) => is_array($record->title) ? ($record->title['az'] ?? '') : $record->title),
                            ]),

                        Section::make('SEO Məlumatları')
                            ->schema([
                                Translate::make()
                                    ->label('Meta tagları (Çoxdilli)')
                                    ->schema(fn(string $locale) => [
                                        KeyValue::make('meta')
                                            ->label('Meta tagları')
                                            ->keyLabel('Açar')
                                            ->valueLabel('Dəyər')
                                            ->default([
                                                'title' => '',
                                                'robots' => '',
                                                'keywords' => '',
                                                'author' => '',
                                                'description' => '',
                                            ])
                                            ->disableEditingKeys()
                                            ->disableAddingRows()
                                            ->disableDeletingRows(),
                                    ])
                                    ->columnSpanFull(),
                            ]),

                        Group::make()->schema(FilamentFabricator::getSchemaSlot(ResourceSchemaSlot::SIDEBAR_AFTER)),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        $locale = app()->getLocale();
        return $table
            ->columns([
                TextColumn::make("title.$locale")->label('Başlıq')->limit(50)->searchable()->sortable(),

                TextColumn::make('slug')
                    ->label('Səhifə Linki')
                    ->toggleable()
                    ->searchable()
                    ->getStateUsing(function (?PageContract $record) {
                        if (!$record)
                            return null;

                        $locale = app()->getLocale();
                        $url = FilamentFabricator::getPageUrlFromId($record->id) ?: null;

                        return $url ? url('/' . ltrim(parse_url($url, PHP_URL_PATH), '/')) : null;
                    })
                    ->url(function (?PageContract $record) {
                        if (!$record)
                            return null;

                        $locale = app()->getLocale();
                        $url = FilamentFabricator::getPageUrlFromId($record->id) ?: null;

                        return $url ? url('/' . ltrim(parse_url($url, PHP_URL_PATH), '/')) : null;
                    }, true)
                    ->visible(config('filament-fabricator.routing.enabled')),

                TextColumn::make('layout')->label('Şablon')->badge()->toggleable()->sortable(),

                TextColumn::make("parent.title.$locale")
                    ->label('Ana Səhifə')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->formatStateUsing(fn($state) => $state ? (is_array($state) ? ($state['az'] ?? '-') : $state) : '-')
                    ->url(fn(?PageContract $record) => filled($record->parent_id) ? PageResource::getUrl('edit', ['record' => $record->parent_id]) : null),
            ])
            ->filters([
                SelectFilter::make('layout')->label('Şablon')->options(FilamentFabricator::getLayouts()),
                TernaryFilter::make('is_active')->label('Aktiv?'),

                Filter::make('created_at')
                    ->label('Yaradılma tarixi')
                    ->form([
                        DatePicker::make('created_from')->label('Yaradılma — başlanğıc tarix'),
                        DatePicker::make('created_until')->label('Yaradılma — son tarix'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when($data['created_from'], fn($q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['created_until'], fn($q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),

                Filter::make('updated_at')
                    ->label('Yenilənmə tarixi')
                    ->form([
                        DatePicker::make('updated_from')->label('Yenilənmə — başlanğıc tarix'),
                        DatePicker::make('updated_until')->label('Yenilənmə — son tarix'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when($data['updated_from'], fn($q, $date) => $q->whereDate('updated_at', '>=', $date))
                            ->when($data['updated_until'], fn($q, $date) => $q->whereDate('updated_at', '<=', $date));
                    }),
            ])
            ->recordUrl(
                fn($record) =>
                auth()->user()?->can('update_page')
                ? route('filament.admin.resources.pages.edit', $record)
                : null
            )
            ->actions([
                ViewAction::make()->label('Bax')->visible(config('filament-fabricator.enable-view-page')),
                EditAction::make()->label('Redaktə et')->visible(fn() => auth()->user()->can('update_page')),
                Action::make('visit')
                    ->label('Saytda aç')
                    ->url(function (?PageContract $record) {
                        if (!$record)
                            return null;

                        $locale = app()->getLocale();
                        $url = FilamentFabricator::getPageUrlFromId($record->id, true) ?: null;

                        if (!$url)
                            return null;

                        $path = parse_url($url, PHP_URL_PATH);
                        return url($locale . '/' . ltrim($path, '/'));
                    })
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->openUrlInNewTab()
                    ->color('success')
                    ->visible(config('filament-fabricator.routing.enabled')),
                DeleteAction::make()->label('Sil')->visible(fn() => auth()->user()->can('delete_page')),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        if (!$record) {
            return null;
        }

        $title = $record->title;

        if (is_array($title)) {
            return $title['az'] ?? $title['en'] ?? $title['ru'] ?? null;
        }

        return $title;
    }

    public static function getModelLabel(): string
    {
        return 'Səhifə';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Səhifələr';
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->can('view_page');
    }
}