<?php

namespace App\Filament\Resources;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use App\Models\Backend\Translation;
use Filament\Forms\Components\Grid;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Actions\DeleteAction;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Actions\DeleteBulkAction;
use App\Filament\Resources\TranslationResource\Pages;
use SolutionForest\FilamentTranslateField\Forms\Component\Translate;

class TranslationResource extends Resource
{
    protected static ?string $model = Translation::class;

    protected static ?string $navigationIcon = 'heroicon-o-language';
    protected static ?string $navigationLabel = 'Tərcümələr';
    protected static ?string $pluralModelLabel = 'Tərcümələr';
    protected static ?string $navigationGroup = 'Admin';

    protected static ?string $modelLabel = 'Tərcümə';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Grid::make(2)->schema([
                TextInput::make('key')->label('Açar (key)')->required()
                    ->unique(ignorable: fn($record) => $record)->maxLength(255)->minLength(2),

                TextInput::make('dummy')->hidden(),
            ]),

            Translate::make()->label('Dəyərlər')->locales(['az', 'en', 'ru'])
                ->schema([
                   RichEditor::make('value')
                        ->toolbarButtons([
                            'attachFiles',
                            'blockquote',
                            'bold',
                            'bulletList',
                            'codeBlock',
                            'h1', 
                            'h2',
                            'h3',
                            'italic',
                            'link',
                            'orderedList',
                            'redo',
                            'strike',
                            'underline',
                            'undo',
                        ])
                ])
                ->columnSpanFull(),
            \Filament\Forms\Components\Actions::make([
                \Filament\Forms\Components\Actions\Action::make('translate_ai')
                    ->label('Translate with AI')
                    ->icon('heroicon-m-language')
                    ->action(function ($state, \Filament\Forms\Set $set, $get, $livewire) {
                        $activeLocale = $livewire->activeLocale ?? app()->getLocale();
                        $valueData = $get('value');
                        
                        $sourceText = $valueData['az'] ?? $valueData[$activeLocale] ?? \Illuminate\Support\Arr::first($valueData);

                        if (empty($sourceText) || !is_string($sourceText)) {
                             \Filament\Notifications\Notification::make()
                                ->title('Xəta')
                                ->body('Zəhmət olmasa tərcümə üçün mətn daxil edin (AZ dilində).')
                                ->danger()
                                ->send();
                            return;
                        }

                        \Filament\Notifications\Notification::make()
                            ->title('Tərcümə edilir...')
                            ->body('Zəhmət olmasa gözləyin...')
                            ->info()
                            ->send();

                        $service = app(\App\Services\AI\TranslationAiService::class);
                        $translations = $service->translate($sourceText);

                        if (!empty($translations)) {
                            $newValue = array_merge($valueData ?? [], $translations);
                            $set('value', $newValue);

                            \Filament\Notifications\Notification::make()
                                ->title('Uğurlu')
                                ->body('Tərcümə tamamlandı.')
                                ->success()
                                ->send();
                        } else {
                            \Filament\Notifications\Notification::make()
                                ->title('Xəta')
                                ->body('Tərcümə zamanı xəta baş verdi.')
                                ->danger()
                                ->send();
                        }
                    })
            ]),

            \Filament\Forms\Components\Actions::make([
                        \Filament\Forms\Components\Actions\Action::make('check_text_ai')
                            ->label('Check Text AI')
                            ->icon('heroicon-m-check-badge')
                            ->modalHeading('Mətn Yoxlanışı (AI)')
                            ->modalWidth('4xl')
                            ->form([
                                \Filament\Forms\Components\Textarea::make('article_input')
                                    ->label('Yoxlanacaq Mətn')
                                    ->rows(6)
                                    ->required()
                                    ->default(fn ($get) => $get('content') ? strip_tags($get('content')) : ''),
                                \Filament\Forms\Components\Actions::make([
                                    \Filament\Forms\Components\Actions\Action::make('analyze_text')
                                        ->label('Yoxla (Check)')
                                        ->icon('heroicon-m-bolt')
                                        ->action(function ($get, \Filament\Forms\Set $set) {
                                            $text = $get('article_input');
                                            if (!$text) {
                                                return;
                                            }
                                            
                                            \Filament\Notifications\Notification::make()->title('Yoxlanılır...')->info()->send();
                                            
                                            $service = app(\App\Services\AI\TextCheckAiService::class);
                                            $result = $service->checkText($text);
                                            
                                            if (isset($result['status']) && $result['status'] === 'success') {
                                                $editedArticle = $result['edited_article'];
                                                $parts = $result['edited_parts'] ?? [];
                                                
                                                foreach ($parts as $part) {
                                                    $corrected = $part['corrected'];
                                                   
                                                    $highlighted = '<span style="background-color: #fef08a; color: #854d0e; padding: 2px 4px; border-radius: 4px; font-weight: 500;" title="Original: ' . htmlspecialchars($part['original']) . '">' . $corrected . '</span>';
                                                    
                                                    $editedArticle = str_replace($corrected, $highlighted, $editedArticle);
                                                }
                                                
                                                $set('edited_article', $result['edited_article']);
                                                $set('result_output', $editedArticle);
                                                
                                                \Filament\Notifications\Notification::make()->title('Tamamlandı')->success()->send();
                                            } else {
                                                \Filament\Notifications\Notification::make()->title('Xəta baş verdi')->danger()->send();
                                            }
                                        })
                                ])->alignCenter(),
                                
                                \Filament\Forms\Components\RichEditor::make('edited_article')
                                    ->label('Düzəldilmiş Mətn (Clean)')
                                    ->columnSpanFull(),
                                    
                                \Filament\Forms\Components\RichEditor::make('result_output')
                                    ->label('Nəticə (Düzəlişlər qeyd olunub)')
                                    ->disabled() 
                                    ->toolbarButtons([]) 
                                    ->columnSpanFull(),
                            ])
                            ->action(function ($data, \Filament\Forms\Set $set) {
                                
                            })
                            ->modalSubmitAction(false) 
                            ->modalCancelActionLabel('Bağla')
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')->label('Key')->searchable(),

                TextColumn::make('value.az')->label('AZ')->limit(40)->toggleable()
                    ->searchable(
                        query: function (Builder $query, string $search): Builder {
                            return $query->orWhere('value->az', 'like', "%{$search}%");
                        }
                    ),

                TextColumn::make('value.en')->label('EN')->limit(40)->toggleable()
                    ->searchable(
                        query: function (Builder $query, string $search): Builder {
                            return $query->orWhere('value->en', 'like', "%{$search}%");
                        }
                    ),

                TextColumn::make('value.ru')->label('RU')->limit(40)->toggleable()
                    ->searchable(
                        query: function (Builder $query, string $search): Builder {
                            return $query->orWhere('value->ru', 'like', "%{$search}%");
                        }
                    ),

                TextColumn::make('updated_at')->label('Yenilənib')->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->recordUrl(
                fn($record) =>
                auth()->user()?->can('update_translation')
                ? route('filament.admin.resources.translations.edit', $record)
                : null
            )
            
            ->bulkActions([
                DeleteBulkAction::make()->visible(),
            ]);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['key', 'value->az', 'value->en', 'value->ru'];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTranslations::route('/'),
            'create' => Pages\CreateTranslation::route('/create'),
            'edit' => Pages\EditTranslation::route('/{record}/edit'),
        ];
    }

    // public static function shouldRegisterNavigation(): bool
    // {
    //     return auth()->user()->can('view_translation');
    // }

    // public static function canCreate(): bool
    // {
    //     return auth()->user()->can('create_translation');
    // }

    // public static function canView($record): bool
    // {
    //     return auth()->user()->can('view_translation');
    // }

    // public static function canEdit($record): bool
    // {
    //     return auth()->user()->can('update_translation');
    // }

    // public static function canDelete($record): bool
    // {
    //     return auth()->user()->can('delete_translation');
    // }
}
