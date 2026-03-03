<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use App\Models\Brand;
use App\Models\Product;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Forms\Form;
use App\Models\Attribute;
use App\Models\ProductCategory;
use App\Models\ProductAttribute;
use Filament\Resources\Resource;
use Filament\Forms\Components\Actions;
use Filament\Forms\Components\Actions\Action;
use App\Filament\Resources\ProductResource\Pages;
use SolutionForest\FilamentTranslateField\Forms\Component\Translate;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;
    protected static ?string $navigationGroup = 'Catalog';

    public static function form(Form $form): Form
    {
        return $form->schema([

            Forms\Components\Section::make('Product info')
                ->schema([
                    Forms\Components\TextInput::make('name.az')
                        ->label('Name (AZ)')
                        ->required(),

                    Forms\Components\TextInput::make('price')
                        ->numeric()
                        ->required(),

                    Forms\Components\Select::make('product_category_id')
                        ->label('Category')
                        ->options(
                            ProductCategory::query()
                                ->get()
                                ->mapWithKeys(fn($item) => [
                                    $item->id => $item->name['az'] ?? '',
                                ])
                        )
                        ->required(),

                    Forms\Components\Select::make('brand_id')
                        ->label('Brand')
                        ->options(
                            Brand::query()
                                ->get()
                                ->mapWithKeys(fn($item) => [
                                    $item->id => $item->name['az'] ?? '',
                                ])
                        )
                        ->searchable()
                        ->required(),
                ]),


            Actions::make([
                Action::make('createAttribute')
                    ->label('Yeni filtr (xüsusiyyət) əlavə et')
                    ->icon('heroicon-o-plus')
                    ->modalHeading('Yeni filtr yarat')
                    ->modalSubmitActionLabel('Yarat')
                    ->form([
                        Translate::make()
                            ->schema(fn(string $locale) => [
                                Forms\Components\TextInput::make("label.$locale")
                                    ->required($locale === 'az'),
                            ]),

                        Forms\Components\TextInput::make('code')
                            ->required(),

                        Forms\Components\Select::make('type')
                            ->options([
                                'range' => 'Range',
                                'checkbox' => 'Checkbox',
                                'boolean' => 'Boolean',
                            ])
                            ->required(),

                        Forms\Components\Toggle::make('is_visible')
                            ->label('Məhsulda görünsün')
                            ->default(true),

                        Forms\Components\Toggle::make('is_filterable')
                            ->label('Filterdə görünsün')
                            ->default(true),
                    ])
                    ->action(function (array $data, Get $get, Set $set) {

                        $attribute = Attribute::create([
                            'label' => $data['label'],
                            'code' => $data['code'],
                            'type' => $data['type'],
                            'is_visible' => $data['is_visible'],
                            'is_filterable' => $data['is_filterable'],
                        ]);

                        $current = $get('attributes') ?? [];
                        $current[$attribute->id] = null;
                        $set('attributes', $current);
                    }),
            ]),

            Forms\Components\Section::make('Xüsusiyyətlər')
                ->schema(function (Get $get) {

                    $selectedAttributeIds = array_keys($get('attributes') ?? []);

                    $attributes = Attribute::query()
                        ->where('is_visible', true)
                        ->when(
                            !empty($selectedAttributeIds),
                            fn($q) =>
                            $q->orWhereIn('id', $selectedAttributeIds)
                        )
                        ->orderBy('id')
                        ->get();

                    return $attributes->map(function ($attribute) {

                        $rawLabel = $attribute->label['az'] ?? $attribute->code;

                        $label = is_array($rawLabel)
                            ? implode(' ', $rawLabel)
                            : (string) $rawLabel;

                        return match ($attribute->type) {

                            'range' => Forms\Components\TextInput::make(
                                "attributes.{$attribute->id}"
                            )
                                ->numeric()
                                ->label($label)
                                ->placeholder('İstəyə görə'),

                            'checkbox' => Forms\Components\TextInput::make(
                                "attributes.{$attribute->id}"
                            )
                                ->label($label)
                                ->helperText('Vergül ilə ayır'),

                            'boolean' => Forms\Components\Toggle::make(
                                "attributes.{$attribute->id}"
                            )
                                ->label($label),
                        };
                    })->toArray();
                }),
        ]);
    }

    public static function table(Tables\Table $table): Tables\Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('name.az')->label('Name'),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
