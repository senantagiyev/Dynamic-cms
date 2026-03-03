<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LanguageResource\Pages;
use App\Models\Language;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class LanguageResource extends Resource
{
    protected static ?string $model = Language::class;

    protected static ?string $navigationIcon = 'heroicon-o-language';
    protected static ?string $navigationGroup = 'Admin';
    protected static ?string $label = 'Dillər';
    protected static ?string $pluralLabel = 'Dillər';

 
    public static function canViewAny(): bool
    {
        return Auth::user()?->hasRole('super_admin');
    }

    public static function canAccess(): bool
    {
        return Auth::user()?->hasRole('super_admin');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('Dil adı')
                ->disabled()
                ->dehydrated(true),

            Forms\Components\TextInput::make('code')
                ->label('Dil kodu (ISO)')
                ->disabled()
                ->dehydrated(true),

            Forms\Components\Toggle::make('status')
                ->label('Aktiv')
                ->inline(false),

            Forms\Components\Radio::make('default')
                ->label('Default dil')
                ->options([true => 'Bəli', false => 'Xeyr'])
                ->inline()
                ->afterStateUpdated(function ($state, $set, $get) {
                    if ($state) {
                        Language::where('id', '!=', $get('id'))->update(['default' => false]);
                    }
                }),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Dil'),
                Tables\Columns\TextColumn::make('code')->label('Kod'),
                Tables\Columns\IconColumn::make('default')->boolean()->label('Default'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->visible(fn () => Auth::user()?->hasRole('super_admin')),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListLanguages::route('/'),
            'edit'   => Pages\EditLanguage::route('/{record}/edit'),
        ];
    }
}
