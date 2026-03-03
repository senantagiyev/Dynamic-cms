<?php

namespace App\Filament\Resources;

use Filament\Tables;
use App\Models\StopWord;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use Filament\Forms\Components\TextInput;
use App\Filament\Resources\StopWordResource\Pages;
use SolutionForest\FilamentTranslateField\Forms\Component\Translate;

class StopWordResource extends Resource
{
    protected static ?string $model = StopWord::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Admin';
    protected static ?string $pluralModelLabel = 'Stop sözlər';
    public static function form(Form $form): Form
    {
        return $form->schema([
            Translate::make()
                ->schema(fn(string $locale) => [
                    TextInput::make('words')->label('Söz')->required($locale === 'az'),
                ])
                ->suffixLocaleLabel()
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('words.az')->searchable()->label('Söz'),
            ])->defaultSort('created_at', 'id')
            ->actions([
                Tables\Actions\EditAction::make()
                    ->visible(
                        fn($record) =>
                        auth()->user()->hasRole('super_admin')
                    ),
                Tables\Actions\DeleteAction::make()
                    ->visible(
                        fn($record) =>
                        auth()->user()->hasRole('super_admin')
                    ),
            ])
            ->recordUrl(function ($record) {
                return auth()->user()->hasRole('super_admin')
                    ? route('filament.admin.resources.stop-words.edit', ['record' => $record])
                    : null;
            });
    }
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStopWords::route('/'),
            'create' => Pages\CreateStopWord::route('/create'),
            'edit' => Pages\EditStopWord::route('/{record}/edit'),
        ];
    }

    protected function authorizeAccess(): void
    {
        if (!auth()->check() || !auth()->user()->hasRole('super_admin')) {
            abort(403, 'Bu səhifəyə yalnız super admin daxil ola bilər.');
        }
    }

    public static function canEdit($record): bool
    {
        if (!auth()->user()->hasRole('super_admin') && $record->hasRole('super_admin')) {
            return false;
        }
        return parent::canEdit($record);
    }

    public static function canDelete($record): bool
    {
        if (!auth()->user()->hasRole('super_admin') && $record->hasRole('super_admin')) {
            return false;
        }
        return parent::canDelete($record);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->check() && auth()->user()->hasRole('super_admin');
    }
}
