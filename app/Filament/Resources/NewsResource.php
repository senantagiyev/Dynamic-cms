<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NewsResource\Pages;
use App\Models\Backend\News as NewsModel;
use App\Models\Backend\MediaCategory;
use App\Services\AI\ContentCreationService;
use App\Services\AI\OneImageGenerationService;
use App\Services\AI\ImagesGenerationService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use SolutionForest\FilamentTranslateField\Forms\Component\Translate;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Grid;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Forms\Components\DateTimePicker;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;


class NewsResource extends Resource
{
    protected static ?string $model = NewsModel::class;

    protected static ?string $navigationIcon = 'heroicon-o-newspaper';
    protected static ?string $navigationLabel = 'Xəbərlər';
    protected static ?string $pluralModelLabel = 'Xəbərlər';
    protected static ?string $modelLabel = 'Xəbər';
    protected static ?string $navigationGroup = 'Media';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Translate::make()
                ->label('Çoxdilli sahələr (AZ/EN/RU)')
                ->locales(['az', 'en', 'ru'])
                ->schema([
                    TextInput::make('title')
                        ->label('Başlıq')
                        ->minLength(2)
                        ->required()
                        ->maxLength(255),

                    Textarea::make('short_text')
                        ->label('Qısa təsvir')
                        ->rows(3)
                        ->minLength(2)
                        ->maxLength(255),

                    RichEditor::make('content')
                        ->label('Ətraflı məzmun')
                        ->minLength(2)
                        ->toolbarButtons(['bold', 'italic', 'underline', 'strike', 'bulletList', 'orderedList', 'blockquote', 'codeBlock', 'h2', 'h3', 'undo', 'redo'])
                        ->columnSpanFull(),

                    \Filament\Forms\Components\Actions::make([
                        \Filament\Forms\Components\Actions\Action::make('generate_ai')
                            ->label('Generate with AI')
                            ->icon('heroicon-m-sparkles')
                            ->action(function ($state, \Filament\Forms\Set $set, $get, $livewire) {
                                $activeLocale = $livewire->activeLocale ?? app()->getLocale();
                                $titleData = $get('title');

                                $sourceTitle = $titleData['az'] ?? $titleData[$activeLocale] ?? \Illuminate\Support\Arr::first($titleData);

                                if (empty($sourceTitle) || !is_string($sourceTitle)) {
                                    \Filament\Notifications\Notification::make()
                                        ->title('Xəta')
                                        ->body('Zəhmət olmasa başlıq daxil edin (Azərbaycan dilində tövsiyə olunur).')
                                        ->danger()
                                        ->send();
                                    return;
                                }

                                $contentService = app(ContentCreationService::class);
                                $result = $contentService->generateMultiLanguageContent($sourceTitle);

                                $titleData['az'] = $sourceTitle;

                                if (!empty($result['title']['en'])) {
                                    $titleData['en'] = $result['title']['en'];
                                }
                                if (!empty($result['title']['ru'])) {
                                    $titleData['ru'] = $result['title']['ru'];
                                }

                                $set('title', $titleData);

                                $shortTextData = $get('short_text') ?: [];
                                if (!is_array($shortTextData))
                                    $shortTextData = [];

                                foreach ($result['short_text'] as $locale => $text) {
                                    if (!empty($text)) {
                                        $shortTextData[$locale] = $text;
                                    }
                                }
                                $set('short_text', $shortTextData);

                                $contentData = $get('content') ?: [];
                                if (!is_array($contentData))
                                    $contentData = [];

                                foreach ($result['content'] as $locale => $text) {
                                    if (!empty($text)) {
                                        $contentData[$locale] = $text;
                                    }
                                }
                                $set('content', $contentData);

                                if (empty($result['failed_locales'])) {
                                    \Filament\Notifications\Notification::make()
                                        ->title('Uğurlu')
                                        ->body('Bütün dillər üçün məzmun uğurla yaradıldı.')
                                        ->success()
                                        ->send();
                                } else {
                                    \Filament\Notifications\Notification::make()
                                        ->title('Natamam Uğur')
                                        ->body('Bəzi dillər üçün xəta baş verdi: ' . implode(', ', $result['failed_locales']))
                                        ->warning()
                                        ->send();
                                }
                            }),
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
                                    ->default(fn($get) => $get('content') ? strip_tags($get('content')) : ''),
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
                ])
                ->columnSpanFull(),

            Grid::make(2)->schema([
                FileUpload::make('main_image')
                    ->label('Əsas şəkil')
                    ->disk('public')
                    ->saveUploadedFileUsing(function (TemporaryUploadedFile $file): string {
                            $manager = new ImageManager(new Driver());
                            $image = $manager->read($file->getRealPath());
                            $filename = time() . '_' . uniqid() . '.webp';
                            $path = storage_path('app/public/news/' . $filename);
                            
                            if (!is_dir(dirname($path))) {
                                mkdir(dirname($path), 0755, true);
                            }
                            
                            $image->toWebp(quality: 80)->save($path);
                            
                            return 'news/' . $filename;
                            
                            })
                    ->visibility('public')
                    ->image()
                    ->imageEditor()
                    ->openable()
                    ->downloadable()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/jpg'])
                    ->maxSize(2048)
                    ->required()
                    ->hintAction(
                        \Filament\Forms\Components\Actions\Action::make('generate_main_image')
                            ->label('Generate Main Image AI')
                            ->icon('heroicon-m-photo')
                            ->form([
                                Textarea::make('prompt')
                                    ->label('AI prompt')
                                    ->helperText('Şəklin necə olacağını təsvir edin. (Məsələn: Realistic, 4k, futuristic city)')
                                    ->required()
                                    ->default(function ($get, $livewire) {
                                        $activeLocale = $livewire->activeLocale ?? app()->getLocale();
                                        $titleData = $get('title');
                                        return $titleData['az'] ?? $titleData[$activeLocale] ?? \Illuminate\Support\Arr::first($titleData);
                                    }),
                            ])
                            ->action(function ($data, \Filament\Forms\Set $set) {
                                $prompt = $data['prompt'];

                                if (empty($prompt) || !is_string($prompt)) {
                                    \Filament\Notifications\Notification::make()->title('Xəta')->body('Zəhmət olmasa prompt daxil edin.')->danger()->send();
                                    return;
                                }

                                try {
                                    $imageService = app(OneImageGenerationService::class);
                                    $filename = $imageService->generateImage($prompt, 'news/main');

                                    $set('main_image', [$filename]);

                                    \Filament\Notifications\Notification::make()->title('Uğurlu')->body('Əsas şəkil uğurla yaradıldı.')->success()->send();
                                } catch (\Exception $e) {
                                    \Filament\Notifications\Notification::make()->title('Xəta')->body($e->getMessage())->danger()->send();
                                }
                            })
                    ),

            TextInput::make('slug')
                ->label('Slug')
                ->required()
                ->maxLength(100),

            ]),

            Grid::make(2)->schema([

                FileUpload::make('slider_images')
                    ->label('Slayder şəkilləri')
                    ->disk('public')
                    ->saveUploadedFileUsing(function (TemporaryUploadedFile $file): string {
                        $manager = new ImageManager(new Driver());
                        $image = $manager->read($file->getRealPath());
                        $filename = time() . '_' . uniqid() . '.webp';
                        $path = storage_path('app/public/news/' . $filename);
                        
                        if (!is_dir(dirname($path))) {
                            mkdir(dirname($path), 0755, true);
                        }
                        
                        $image->toWebp(quality: 80)->save($path);
                        
                        return 'news/' . $filename;
                    })
                    ->visibility('public')
                    ->image()
                    ->multiple()
                    ->reorderable()
                    ->imageEditor()
                    ->maxSize(2048)
                    ->hintAction(
                        \Filament\Forms\Components\Actions\Action::make('generate_slider_images')
                            ->label('Generate Slider Images AI')
                            ->icon('heroicon-m-photo')
                            ->form([
                                Textarea::make('prompt')
                                    ->label('AI prompt')
                                    ->helperText('Şəklin necə olacağını təsvir edin. (Məsələn: Realistic, 4k, futuristic city)')
                                    ->required()
                                    ->minLength(10)
                                    ->maxLength(1000)
                                    ->default(function ($get, $livewire) {
                                        $activeLocale = $livewire->activeLocale ?? app()->getLocale();
                                        $titleData = $get('title');
                                        return $titleData['az'] ?? $titleData[$activeLocale] ?? \Illuminate\Support\Arr::first($titleData);
                                    }),
                            ])
                            ->action(function ($data, \Filament\Forms\Set $set, $get) {
                                $prompt = $data['prompt'];

                                if (empty($prompt) || !is_string($prompt)) {
                                    \Filament\Notifications\Notification::make()->title('Xəta')->body('Zəhmət olmasa prompt daxil edin.')->danger()->send();
                                    return;
                                }

                    
                                $currentImages = $get('slider_images') ?? [];
                                if (!is_array($currentImages))
                                    $currentImages = [];

                                try {
                                    $imagesService = app(ImagesGenerationService::class);
                                    $generatedImages = $imagesService->generateImages($prompt, 'news/slider', 2);

                                    $currentImages = array_merge($currentImages, $generatedImages);
                                    $set('slider_images', $currentImages);

                                    \Filament\Notifications\Notification::make()->title('Uğurlu')->body('Slayder şəkilləri uğurla əlavə edildi.')->success()->send();
                                } catch (\Exception $e) {
                                    \Filament\Notifications\Notification::make()->title('Xəta')->body($e->getMessage())->danger()->send();
                                }
                            })
                    ),
            ]),

            Grid::make(2)->schema([
                TextInput::make('video_url')
                    ->label('Video keçidi (YouTube və s.)')
                    ->url()
                    ->maxLength(500)
                    ->nullable(),

                Select::make('category_id')
                    ->label('Kateqoriya')
                    ->options(function () {
                        $locale = app()->getLocale();
                        return MediaCategory::all()->mapWithKeys(fn($cat) => [
                            $cat->id => $cat->name[$locale] ?? $cat->name['az'] ?? '—'
                        ]);
                    })
                    ->required()
                    ->searchable()
                    ->preload(),
            ]),

            Grid::make(2)->schema([
                DatePicker::make('published_at')
                    ->label('Yayımlanma tarixi')
                    ->required()
                    ->displayFormat('d.m.Y'),

                TextInput::make('ordering')
                    ->label('Sıralama')
                    ->numeric()
                    ->default(1)
                    ->minValue(1)
                    ->required(),

                DateTimePicker::make('activate_at')
                    ->label('Avtomatik aktivləşmə tarixi')
                    ->seconds(false)
                    ->nullable()
                    ->helperText('Bu tarixdə xəbər avtomatik aktiv olacaq'),

            ]),

            Toggle::make('is_active')
                ->label('Aktiv')
                ->default(true),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        $locale = app()->getLocale();

        return $table
            ->reorderable('ordering')
            ->defaultSort('ordering')
            ->columns([
                ImageColumn::make('main_image')
                    ->label('Əsas şəkil')
                    ->square()
                    ->height(60),

                TextColumn::make("title.$locale")
                    ->label('Başlıq')
                    ->limit(50)
                    ->searchable()
                    ->sortable(),

                TextColumn::make('category.name.' . $locale)
                    ->label('Kateqoriya')
                    ->sortable(),

                TextColumn::make('published_at')
                    ->label('Tarix')
                    ->date('d.m.Y')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Status')
                    ->boolean(),
            ])
            ->defaultSort('published_at', 'desc')
            ->actions([
                Tables\Actions\EditAction::make()->label('Redaktə et')->visible(fn() => auth()->user()->can('update_news')),
                Tables\Actions\DeleteAction::make()->label('Sil')->visible(fn() => auth()->user()->can('delete_news')),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()->visible(fn() => auth()->user()->can('delete_news')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListNews::route('/'),
            'create' => Pages\CreateNews::route('/create'),
            'edit' => Pages\EditNews::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->can('view_news');
    }

    public static function canView($record): bool
    {
        return auth()->user()->can('view_news');
    }

    public static function canCreate(): bool
    {
        return auth()->user()->can('create_news');
    }

    public static function canEdit($record): bool
    {
        return auth()->user()->can('update_news');
    }

    public static function canDelete($record): bool
    {
        return auth()->user()->can('delete_news');
    }
}
