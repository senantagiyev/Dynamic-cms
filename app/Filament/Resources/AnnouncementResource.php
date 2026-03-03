<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AnnouncementResource\Pages;
use App\Models\Backend\Announcement;
use App\Models\Backend\MediaCategory;
use App\Services\AI\ContentCreationService;
use App\Services\AI\OneImageGenerationService;
use App\Services\AI\ImagesGenerationService;
use App\Services\AI\TextCheckAiService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;   
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use SolutionForest\FilamentTranslateField\Forms\Component\Translate;
use Illuminate\Support\Str;
use Filament\Forms\Components\DateTimePicker;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class AnnouncementResource extends Resource
{
    protected static ?string $model = Announcement::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';
    protected static ?string $navigationLabel = 'Elanlar';
    protected static ?string $pluralModelLabel = 'Elanlar';
    protected static ?string $modelLabel = 'Elan';
    protected static ?string $navigationGroup = 'Media';


    public static function form(Form $form): Form
    {
        return $form->schema([
            Translate::make()
                ->label('Çoxdilli məzmun')
                ->locales(['az','en','ru'])
                ->schema([
                    TextInput::make('title')
                        ->label('Başlıq')
                        ->required()
                        ->minLength(5)
                        ->maxLength(100),

                    Textarea::make('short_text')
                        ->label('Qısa mətn')
                        ->minLength(5)
                        ->maxLength(250),

                    RichEditor::make('content')
                        ->label('Ətraflı mətn')
                        ->toolbarButtons(['bold', 'italic', 'underline', 'strike', 'bulletList', 'orderedList', 'blockquote', 'codeBlock', 'h2', 'h3', 'undo', 'redo'])
                        ->columnSpanFull(),
                    
                    \Filament\Forms\Components\Actions::make([
                        \Filament\Forms\Components\Actions\Action::make('check_text_ai')
                            ->label('Check Text AI')
                            ->icon('heroicon-m-check-badge')
                            ->modalHeading('Mətn Yoxlanışı (AI)')
                            ->modalWidth('4xl')
                            ->form([
                                Textarea::make('article_input')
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
                                            
                                            $service = app(TextCheckAiService::class);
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
                                
                                RichEditor::make('edited_article')
                                    ->label('Düzəldilmiş Mətn (Clean)')
                                    ->columnSpanFull(),
                                    
                                RichEditor::make('result_output')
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
                                $set('short_text', $result['short_text']);
                                $set('content', $result['content']);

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
                ])
                ->columnSpanFull(),

            FileUpload::make('main_image')
                ->label('Ana şəkil')
                ->disk('public')
                ->saveUploadedFileUsing(function (TemporaryUploadedFile $file): string {
                        $manager = new ImageManager(new Driver());
                        $image = $manager->read($file->getRealPath());
                        $filename = time() . '_' . uniqid() . '.webp';
                        $path = storage_path('app/public/announcements/main/' . $filename);
                        
                        if (!is_dir(dirname($path))) {
                            mkdir(dirname($path), 0755, true);
                        }
                        
                        $image->toWebp(quality: 80)->save($path);
                        
                        return 'announcements/main/' . $filename;
                    })
                ->visibility('public')
                ->image()
                ->required()
                ->imageEditor()
                ->acceptedFileTypes(['image/jpeg','image/png','image/webp', 'image/jpg'])
                ->maxSize(2048)
                ->hintAction(
                    \Filament\Forms\Components\Actions\Action::make('generate_main_image')
                        ->label('Generate Main Image AI')
                        ->icon('heroicon-m-photo')
                        ->form([
                            Textarea::make('prompt')
                                ->label('AI prompt')
                                ->minLength(10)
                                ->maxLength(1000)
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
                                 $filename = $imageService->generateImage($prompt, 'announcements/main');
                                 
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

            FileUpload::make('slider_images')
                ->label('Slayder şəkilləri')
                ->disk('public')
                 ->saveUploadedFileUsing(function (TemporaryUploadedFile $file): string {
                        $manager = new ImageManager(new Driver());
                        $image = $manager->read($file->getRealPath());
                        $filename = time() . '_' . uniqid() . '.webp';
                        $path = storage_path('app/public/announcements/slider/' . $filename);
                        
                        if (!is_dir(dirname($path))) {
                            mkdir(dirname($path), 0755, true);
                        }
                        
                        $image->toWebp(quality: 80)->save($path);
                        
                        return 'announcements/slider/' . $filename;
                    })
                ->visibility('public')
                ->multiple()
                ->reorderable()
                ->image()
                ->imageEditor()
                ->acceptedFileTypes(['image/jpeg','image/png','image/webp', 'image/jpg'])
                ->maxSize(2048)
                ->hintAction(
                    \Filament\Forms\Components\Actions\Action::make('generate_slider_images')
                        ->label('Generate Slider Images AI')
                        ->icon('heroicon-m-photo')
                        ->form([
                            Textarea::make('prompt')
                                ->label('AI prompt')
                                ->minLength(10)
                                ->maxLength(1000)
                                ->helperText('Şəklin necə olacağını təsvir edin. (Məsələn: Realistic, 4k, futuristic city)')
                                ->required()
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
                             if (!is_array($currentImages)) $currentImages = [];

                             try {
                                 $imagesService = app(ImagesGenerationService::class);
                                 $generatedImages = $imagesService->generateImages($prompt, 'announcements/slider', 2);
                                 
                                 $currentImages = array_merge($currentImages, $generatedImages);
                                 $set('slider_images', $currentImages);
                                 
                                 \Filament\Notifications\Notification::make()->title('Uğurlu')->body('Slayder şəkilləri uğurla əlavə edildi.')->success()->send();
                             } catch (\Exception $e) {
                                 \Filament\Notifications\Notification::make()->title('Xəta')->body($e->getMessage())->danger()->send();
                             }
                        })
                ),

            TextInput::make('video_url')
                ->label('Video link')
                ->url()
                ->nullable(),

            Select::make('category_id')
                ->label('Kateqoriya')
                ->options(function () {
                    $locale = app()->getLocale();
                    return MediaCategory::all()->mapWithKeys(fn ($cat) => [
                        $cat->id => $cat->name[$locale] ?? $cat->name['az'] ?? '—'
                    ]);
                })
                ->required()
                ->searchable()
                ->preload(),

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
                    ->helperText('Bu tarixdə avtomatik aktiv olacaq'),

            Toggle::make('is_active')
                ->label('Status')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        $locale = app()->getLocale();

        return $table
            ->reorderable('ordering')
            ->defaultSort('ordering')
            ->columns([
                ImageColumn::make('main_image')
                    ->label('Ana şəkil')
                    ->disk('public')
                    ->width(100),

                TextColumn::make("title.$locale")
                    ->label('Başlıq')
                    ->limit(60)
                    ->sortable()
                    ->searchable(),

                TextColumn::make('category_id')
                    ->label('Kateqoriya')
                    ->formatStateUsing(fn ($state, $record) => $record->category?->name[$locale] ?? '-'),

                TextColumn::make('published_at')
                    ->label('Tarix')
                    ->date('d.m.Y'),

                IconColumn::make('is_active')
                    ->label('Status')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')->label('Aktiv?'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->visible(fn() => auth()->user()->can('update_announcement')),
                Tables\Actions\DeleteAction::make()->visible(fn() => auth()->user()->can('delete_announcement')),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()->visible(fn() => auth()->user()->can('delete_announcement')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAnnouncements::route('/'),
            'create' => Pages\CreateAnnouncement::route('/create'),
            'edit' => Pages\EditAnnouncement::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->can('view_announcement');
    }

    public static function canView($record): bool
    {
        return auth()->user()->can('view_announcement');
    }

    public static function canCreate(): bool
    {
        return auth()->user()->can('create_announcement');
    }

    public static function canEdit($record): bool
    {
        return auth()->user()->can('update_announcement');
    }

    public static function canDelete($record): bool
    {
        return auth()->user()->can('delete_announcement');
    }
}
