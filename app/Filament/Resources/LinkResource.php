<?php

namespace App\Filament\Resources;

use Filament\Forms;
use App\Models\Link;
use Filament\Tables;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Filament\Resources\Resource;
use Illuminate\Support\Facades\DB;
use Filament\Forms\Components\TextInput;
use App\Filament\Resources\LinkResource\Pages;
use SolutionForest\FilamentTranslateField\Forms\Component\Translate;

class LinkResource extends Resource
{
    protected static ?string $model = Link::class;
    protected static ?string $pluralModelLabel = 'Faydalı linklər';
    protected static ?string $navigationGroup = 'Səhifə elementləri';
    protected static ?string $navigationIcon = 'heroicon-o-link';


    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Translate::make()
                    ->schema(fn(string $locale) => [
                        TextInput::make('title')->label('Title')->required($locale === 'az'),
                    ])->suffixLocaleLabel()->columnSpan('full'),
                Forms\Components\TextInput::make('link')->required()->label('Link'),
                Forms\Components\TextInput::make('link_title')->required()->label('Görünən link'),
                Forms\Components\TextInput::make('ordering')->numeric()->default(1)->minValue(1)->required()->label('Sıra nömrəsi'),
                Forms\Components\Hidden::make('user_id')->default(auth()->id())->required(),
                Forms\Components\Toggle::make('status')->default(true)->label('Status'),
                Forms\Components\Toggle::make('open_in_new_tab')->default(false)->label('Yeni tabda aç'),
            ]);
    }


    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title.az')
                    ->label('Title')
                    ->getStateUsing(fn($record) => Str::limit($record->getTranslatedAttribute('title', app()->getLocale()), 50))
                    ->searchable(query: function ($query, $search) {
                        $locale = app()->getLocale();
                        $query->where(DB::raw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(title, '$.\"{$locale}\"')))"), 'like', '%' . strtolower($search) . '%');
                    }),
                Tables\Columns\TextColumn::make('link')->label('Link'),
                Tables\Columns\IconColumn::make('open_in_new_tab')->label('Yeni tab')->boolean(),
                Tables\Columns\TextInputColumn::make('ordering')->rules(['integer', 'min:1'])->default(1)->sortable()->label('Sıra')->visible(fn() => auth()->user()->can('update_link')),
                Tables\Columns\ToggleColumn::make('status')->label('Status')->visible(fn() => auth()->user()->can('update_link')),
            ])->defaultSort('created_at', 'DESC')
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->visible(fn() => auth()->user()->can('update_link')),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn() => auth()->user()->can('delete_link')),
            ])
            ->recordUrl(
                fn($record) =>
                auth()->user()?->can('update_link')
                ? route('filament.admin.resources.links.edit', $record)
                : null
            )

            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn() => auth()->user()->can('delete_link')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLinks::route('/'),
            'create' => Pages\CreateLink::route('/create'),
            'edit' => Pages\EditLink::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->can('view_link');
    }
}
