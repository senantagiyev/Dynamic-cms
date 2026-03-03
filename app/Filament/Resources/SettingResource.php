<?php

namespace App\Filament\Resources;
use App\Filament\Resources\SettingResource\Pages;
use App\Models\Setting;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Cheesegrits\FilamentGoogleMaps\Fields\Map;

class SettingResource extends Resource
{
    protected static ?string $model = Setting::class;
    protected static ?string $pluralModelLabel = 'Tənzimləmələr';
    protected static ?string $navigationGroup = 'Admin';
    protected static ?string $navigationIcon = 'heroicon-o-cog';
    protected static ?string $modelLabel = 'Ayarlar';

    public static function form(Form $form): Form
    {
        $usedKeys = Setting::pluck('key')->toArray();
        $allKeys = config('keys.keys');

        $record = $form->getRecord();
        $availableKeys = $record
            ? array_merge([$record->key => $allKeys[$record->key] ?? $record->key], array_diff_key($allKeys, array_flip($usedKeys)))
            : array_diff_key($allKeys, array_flip($usedKeys));

        return $form->schema([
            Forms\Components\Select::make('key')
                ->label('Key')
                ->options($availableKeys)
                ->required()
                ->reactive()
                ->afterStateUpdated(fn(callable $set) => $set('value', null))
                ->rules(fn($get) => $get('id') ? [] : ['unique:settings,key']),

            Forms\Components\TextInput::make('value2')
                ->label('Value')
                ->required(fn(callable $get) => !in_array($get('key'), ['key_map', 'key_map_view', 'key_address_2']))
                ->reactive()
                ->visible(fn(callable $get) => !in_array($get('key'), ['key_logo_header_white', 'key_logo_header_dark', 'key_logo_header_video', 'key_logo_footer', 'key_favicon', 'key_map', 'key_map_view', 'key_address_2', 'key_muraciet_form']))
                ->afterStateHydrated(function ($set, $get, $record) {
                    if ($record && !in_array($record->key, ['key_logo_header_white', 'key_logo_header_dark', 'key_logo_header_video', 'key_logo_footer', 'key_favicon', 'key_map', 'key_map_view', 'key_address_2', 'key_muraciet_form'])) {
                        $value = $record->value2;
                        $set('value2', $value);
                    }
                }),

            Map::make('value2')
                ->label('Value')
                ->height('400px')
                ->draggable()
                ->geolocate()
                ->autocomplete('value2')
                ->defaultLocation(['lat' => 40.3769, 'lng' => 49.2675])
                ->defaultZoom(15)
                ->mapControls([
                    'mapTypeControl' => true,
                    'scaleControl' => true,
                    'streetViewControl' => true,
                    'rotateControl' => true,
                    'fullscreenControl' => true,
                    'searchBoxControl' => true,
                ])
                ->clickable()
                ->reactive()
                ->columnSpanFull()
                ->visible(fn(callable $get) => in_array($get('key'), ['key_map', 'key_map_view', 'key_address_2']))
                ->afterStateHydrated(function ($set, $get, $record) {
                    if ($record && in_array($record->key, ['key_map', 'key_map_view', 'key_address_2'])) {
                        $value = $record->value2;
                        if (is_string($value)) {
                            try {
                                $decoded = json_decode($value, true);
                                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                    $set('value2', $decoded);
                                    return;
                                }
                            } catch (\Exception $e) {
                                
                            }
                        }
                        $set('value2', $value);
                    }
                })
                ->afterStateUpdated(function (callable $set, $state) {
                    if ($state && isset($state['lat'], $state['lng'])) {
                        $instance = new SettingResource();
                        $address = $instance->getAddressFromCoordinates($state['lat'], $state['lng']);
                        // Koordinatları JSON olarak kaydet
                        $set('value2', json_encode($state));
                    }
                }),

            Forms\Components\FileUpload::make('value1')
                ->label('Value (Logo/Favicon)')
                ->directory('SettingFiles')
                ->disk('public')->maxSize(2048)
                ->saveUploadedFileUsing(function (TemporaryUploadedFile $file): string {
                            $manager = new ImageManager(new Driver());
                            $image = $manager->read($file->getRealPath());
                            $filename = time() . '_' . uniqid() . '.webp';
                            $path = storage_path('app/public/settings/' . $filename);
                            
                            if (!is_dir(dirname($path))) {
                                mkdir(dirname($path), 0755, true);
                            }
                            
                            $image->toWebp(quality: 80)->save($path);
                            
                            return 'settings/' . $filename;
                            
                            })
                ->required(fn(callable $get) => in_array($get('key'), ['key_logo_header_white', 'key_logo_header_dark', 'key_logo_header_video', 'key_logo_footer', 'key_favicon', 'key_muraciet_form']))
                ->visible(fn(callable $get) => in_array($get('key'), ['key_logo_header_white', 'key_logo_header_dark', 'key_logo_header_video', 'key_logo_footer', 'key_favicon', 'key_muraciet_form']))
                ->afterStateHydrated(function ($set, $get, $record) {
                    if ($record && in_array($record->key, ['key_logo_header_white', 'key_logo_header_dark', 'key_logo_header_video', 'key_logo_footer', 'key_favicon', 'key_muraciet_form'])) {
                        $value = $record->value1;
                        if (is_string($value) && !empty($value)) {
                            $decoded = json_decode($value, true);
                            if (json_last_error() === JSON_ERROR_NONE) {
                                $set('value1', $decoded);
                            } else {
                                $set('value1', [$value]);
                            }
                        } else {
                            $set('value1', $value);
                        }
                    }
                }),

            Forms\Components\Toggle::make('status')
                ->label('Status')
                ->default(true)
                ->required(),

            Forms\Components\Hidden::make('user_id')
                ->default(auth()->id())
                ->required(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('key')
                ->label('Key')
                ->formatStateUsing(function ($state) {
                    $keys = config('keys.keys');
                    return $keys[$state] ?? $state;
                }),

            Tables\Columns\ToggleColumn::make('status')
                ->label('Status')
                ->visible(),
        ])->defaultSort('created_at', 'DESC')
            ->actions([
                Tables\Actions\EditAction::make()->visible(),
                Tables\Actions\DeleteAction::make()->visible(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()->visible(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSettings::route('/'),
            'create' => Pages\CreateSetting::route('/create'),
            'edit' => Pages\EditSetting::route('/{record}/edit'),
        ];
    }

    // public static function shouldRegisterNavigation(): bool
    // {
    //     return auth()->user()->can('view_setting');
    // }

    public function getAddressFromCoordinates($lat, $lng)
    {
        if (!$lat || !$lng) {
            return '';
        }

        $apiKey = env('GOOGLE_MAPS_API_KEY');
        if (!$apiKey) {
            return "$lat,$lng";
        }

        try {
            $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lat},{$lng}&key={$apiKey}";
            $response = @file_get_contents($url);
            
            if ($response) {
                $data = json_decode($response, true);
                if ($data['status'] === 'OK' && !empty($data['results'])) {
                    return $data['results'][0]['formatted_address'];
                }
            }
        } catch (\Exception $e) {
            
        }

        return "$lat,$lng";
    }

    // public static function canView($record): bool
    // {
    //     return auth()->user()->can('view_setting');
    // }

    // public static function canCreate(): bool
    // {
    //     return auth()->user()->can('create_setting');
    // }

    // public static function canEdit($record): bool
    // {
    //     return auth()->user()->can('update_setting');
    // }

    // public static function canDelete($record): bool
    // {
    //     return auth()->user()->can('delete_setting');
    // }
}
