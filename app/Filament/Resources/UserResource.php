<?php

namespace App\Filament\Resources;

use App\Models\User;
use Filament\Tables;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\Rules\Password;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\Resources\UserResource\Pages;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $pluralModelLabel = 'Adminlər';
    protected static ?string $navigationGroup = 'Admin';



    public static function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('name')->label('Ad Soyad')->required()->maxLength(255),

            TextInput::make('email')->label('Email')->email()->unique(ignoreRecord: true)->required(),


            TextInput::make('password')
                ->label('Parol')
                ->password()
                ->revealable()
                ->required(fn($livewire) => $livewire instanceof CreateRecord)
                ->live(onBlur: true)
                ->visible(fn($livewire) => $livewire instanceof CreateRecord)
                ->dehydrated(fn($state) => filled($state))
                ->dehydrateStateUsing(fn($state) => filled($state) ? bcrypt($state) : null)
                ->rule(
                    Password::min(12)
                        ->mixedCase()
                        ->letters()
                        ->numbers()
                        ->symbols()
                        ->uncompromised()
                )
                ->afterStateUpdated(function ($state, callable $set) {
                    if (empty($state)) {
                        $set('password_strength', null);
                        return;
                    }

                    $rule = Password::min(12)
                        ->mixedCase()
                        ->letters()
                        ->numbers()
                        ->symbols()
                        ->uncompromised();

                    $validator = validator(
                        ['password' => $state],
                        ['password' => [$rule]]
                    );

                    if ($validator->fails()) {
                        $strength = strlen($state) < 8 ? 'very_weak' : 'medium';
                    } else {
                        $strength = 'strong';
                    }

                    $set('password_strength', $strength);
                })
                ->extraInputAttributes(fn(callable $get) => match ($get('password_strength')) {
                    'very_weak' => [
                        'class' => 'border-red-500 focus:border-red-500 focus:ring-red-500 bg-red-50',
                        'style' => 'box-shadow: 0 0 0 1px rgb(239 68 68 / 0.5);',
                    ],
                    'medium' => [
                        'class' => 'border-yellow-500 focus:border-yellow-500 focus:ring-yellow-500 bg-yellow-50',
                        'style' => 'box-shadow: 0 0 0 1px rgb(245 158 11 / 0.5);',
                    ],
                    'strong' => [
                        'class' => 'border-green-500 focus:border-green-500 focus:ring-green-500 bg-green-50',
                        'style' => 'box-shadow: 0 0 0 1px rgb(34 197 94 / 0.5);',
                    ],
                    default => [],
                })
                ->helperText(fn(callable $get) => match ($get('password_strength')) {
                    'very_weak' => '**Çox zəif parol** — Ən azı 8 simvol lazımdır',
                    'medium' => '**Orta güclü parol** — Böyük hərf, rəqəm və simvol əlavə edin',
                    'strong' => '**Güclü parol** — Təhlükəsizlik tələbləri qarşılanır',
                    default => 'Parol güc göstəricisi',
                })
                ->hint(fn(callable $get) => match ($get('password_strength')) {
                    'very_weak' => 'Çox zəif',
                    'medium' => 'Orta',
                    'strong' => 'Güclü',
                    default => '',
                })
                ->hintColor(fn(callable $get) => match ($get('password_strength')) {
                    'very_weak' => 'danger',
                    'medium' => 'warning',
                    'strong' => 'success',
                    default => 'gray',
                }),

            Hidden::make('password_strength')
                ->dehydrated(false)
                ->visible(fn($livewire) => $livewire instanceof CreateRecord),

            Select::make('roles')
                ->relationship('roles', 'name', modifyQueryUsing: function ($query) {
                    if (!auth()->user()->hasRole('super_admin')) {
                        $query->where('name', '!=', 'super_admin');
                    }
                })
                ->preload()
                ->searchable()
                ->disabled(fn($record) => $record && $record->id === 1 && $record->hasRole('super_admin')),


            Grid::make(2)
                ->schema([
                    Toggle::make('two_factor_enabled')
                        ->label('İki faktorlu doğrulama (2FA)')
                        ->default(false)
                        ->visible(fn($livewire) => $livewire instanceof EditRecord),

                    TextInput::make('google2fa_secret')
                        ->label('Google Authenticator Secret')
                        ->disabled()
                        ->visible(fn($livewire) => $livewire instanceof EditRecord)
                        ->visible(fn($record) => $record?->two_factor_enabled),
                ])




        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Ad Soyad')->searchable(),
                Tables\Columns\TextColumn::make('email')->label('Email')->searchable(),
                Tables\Columns\TextColumn::make('roles.name')->label('Role')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('created_at')->label('Yaradılma tarixi')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->visible(
                        fn($record) =>
                        auth()->user()->hasRole('super_admin') &&
                        (!$record->hasRole('super_admin') || auth()->user()->hasRole('super_admin'))
                    ),
                Tables\Actions\DeleteAction::make()
                    ->visible(
                        fn($record) =>
                        auth()->user()->hasRole('super_admin')
                        && (!$record->hasRole('super_admin') || auth()->user()->hasRole('super_admin'))
                        && $record->id !== 1
                    ),
            ])
            ->recordUrl(function ($record) {
                return auth()->user()->hasRole('super_admin')
                    ? route('filament.admin.resources.users.edit', ['record' => $record])
                    : null;
            })
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }


    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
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
