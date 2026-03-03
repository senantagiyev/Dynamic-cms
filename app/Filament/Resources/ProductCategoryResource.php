<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use App\Models\ProductCategory;
use Filament\Resources\Resource;
use App\Filament\Resources\ProductCategoryResource\Pages;
use SolutionForest\FilamentTranslateField\Forms\Component\Translate;

class ProductCategoryResource extends Resource
{
    protected static ?string $model = ProductCategory::class;
    protected static ?string $navigationGroup = 'Catalog';

    public static function form(Forms\Form $form): Forms\Form
    {
        return $form->schema([
             Translate::make()
                ->label('Mətn sahələri (AZ/EN/RU)')
                ->schema(fn(string $locale) => [
                    Forms\Components\TextInput::make('name')
                        ->required($locale === 'az'),
                ]),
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
            'index' => Pages\ListProductCategories::route('/'),
            'create' => Pages\CreateProductCategory::route('/create'),
            'edit' => Pages\EditProductCategory::route('/{record}/edit'),
        ];
    }
}
