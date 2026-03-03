<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use Filament\Forms\Form;
use App\Models\Attribute;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use App\Filament\Resources\AttributeResource\Pages;
use SolutionForest\FilamentTranslateField\Forms\Component\Translate;

class AttributeResource extends Resource
{
    protected static ?string $model = Attribute::class;
    protected static ?string $navigationGroup = 'Catalog';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Translate::make()
                ->label('Mətn sahələri (AZ/EN/RU)')
                ->schema(fn(string $locale) => [
                    Forms\Components\TextInput::make('label')
                        ->required($locale === 'az'),
                ]),
            Forms\Components\TextInput::make('code')
                ->required()
                ->unique(ignoreRecord: true),



            Forms\Components\Select::make('type')
                ->options([
                    'range' => 'Range',
                    'checkbox' => 'Checkbox',
                    'boolean' => 'Boolean',
                ])
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('code')->searchable(),
            Tables\Columns\TextColumn::make('label'),
            Tables\Columns\TextColumn::make('type'),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAttributes::route('/'),
            'create' => Pages\CreateAttribute::route('/create'),
            'edit' => Pages\EditAttribute::route('/{record}/edit'),
        ];
    }
}
