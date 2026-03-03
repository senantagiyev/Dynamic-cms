<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BannerResource\Pages;
use App\Models\Backend\Banner;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use SolutionForest\FilamentTranslateField\Forms\Component\Translate;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class BannerResource extends \Filament\Resources\Resource
{
    protected static ?string $model = Banner::class;

    protected static ?string $navigationIcon = 'heroicon-o-photo';
    protected static ?string $navigationGroup = 'Səhifə elementləri';

    protected static ?string $navigationLabel = 'Bannerlər';
    protected static ?string $pluralModelLabel = 'Bannerlər';
    protected static ?string $modelLabel = 'Banner';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Translate::make()
                ->label('Mətn sahələri (AZ/EN/RU)')
                ->locales(['az', 'en', 'ru'])
                ->schema([
                    TextInput::make('title')
                        ->label('Başlıq')
                        ->minLength(5)
                        ->maxLength(100)
                        ->required(),

                    RichEditor::make('short_description')
                        ->label('Qısa təsvir')
                        ->minLength(5)
                        ->toolbarButtons(['bold', 'italic', 'underline', 'strike', 'bulletList', 'orderedList', 'undo', 'redo'])
                        ->maxLength(150)
                        ->columnSpanFull(),

                    RichEditor::make('description')
                        ->label('Tam təsvir')
                        ->minLength(5)
                        ->toolbarButtons(['bold', 'italic', 'underline', 'strike', 'bulletList', 'orderedList', 'blockquote', 'codeBlock', 'h2', 'h3', 'undo', 'redo'])
                        ->columnSpanFull(),

                    TextInput::make('button_text')
                        ->label('Düymə mətni')
                        ->minLength(3)
                        ->maxLength(50),
                ])
                ->columnSpanFull(),

            Grid::make(2)->schema([
                FileUpload::make('image')
                    ->label('Şəkil')
                    ->image()
                    ->directory('banners')
                    ->imageEditor()
                    ->acceptedFileTypes([
                        'image/jpeg',
                        'image/jpg',
                        'image/png',
                        'image/webp',
                    ])
                    ->maxSize(2048)
                    ->saveUploadedFileUsing(function (TemporaryUploadedFile $file): string {
                        $manager = new ImageManager(new Driver());
                        $image = $manager->read($file->getRealPath());
                        $filename = time() . '_' . uniqid() . '.webp';
                        $path = storage_path('app/public/banners/' . $filename);

                        if (!is_dir(dirname($path))) {
                            mkdir(dirname($path), 0755, true);
                        }

                        $image->toWebp(quality: 80)->save($path);

                        return 'banners/' . $filename;
                    })
                    ->required(),

                TextInput::make('link')
                    ->label('Keçid (URL)')
                    ->url()
                    ->maxLength(255),

                TextInput::make('ordering')
                    ->label('Sıralama')
                    ->helperText('Menyu/siyahı sırası üçün rəqəm yazın.')
                    ->integer()
                    ->minValue(1)
                    ->default(1)
                    ->maxLength(50),

                Toggle::make('is_active')
                    ->label('Aktiv')
                    ->default(true),

                Toggle::make('open_in_new_tab')
                    ->label('Yeni tabda aç')
                    ->default(false),
            ]),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        $locale = app()->getLocale();

        return $table
            ->reorderable('ordering')
            ->defaultSort('ordering')
            ->columns([
                ImageColumn::make('image')->label('Şəkil')->square(),
                TextColumn::make("title.$locale")->label('Başlıq')->limit(50)->searchable()->sortable(),
                TextColumn::make('ordering')->label('Sıra')->sortable()->toggleable(),
                TextColumn::make('link')->label('Keçid')->limit(30)->toggleable(),
                IconColumn::make('open_in_new_tab')->label('Yeni tab')->boolean(),
                IconColumn::make('is_active')->label('Status')->boolean(),
                TextColumn::make('updated_at')->label('Yenilənib')->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')->label('Aktiv?'),
            ])
            ->recordUrl(
                fn($record) =>
                auth()->user()?->can('update_banner')
                ? route('filament.admin.resources.banners.edit', $record)
                : null
            )
            ->actions([
                Tables\Actions\ViewAction::make()->visible(fn() => auth()->user()->can('view_banner')),
                Tables\Actions\EditAction::make()->visible(fn() => auth()->user()->can('update_banner')),
                Tables\Actions\DeleteAction::make()->visible(fn() => auth()->user()->can('delete_banner')),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()->visible(fn() => auth()->user()->can('delete_banner')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBanners::route('/'),
            'create' => Pages\CreateBanner::route('/create'),
            'edit' => Pages\EditBanner::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->can('view_banner');
    }
}
