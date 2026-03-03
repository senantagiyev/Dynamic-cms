<?php

namespace App\Filament\Pages;

use Filament\Forms;
use Filament\Notifications\Notification;
use Illuminate\Validation\Rules\Password;
use Filament\Pages\Auth\EditProfile as BaseEditProfile;

class Profile extends BaseEditProfile
{
      public function form(\Filament\Forms\Form $form): \Filament\Forms\Form
      {
            return $form
                  ->schema([
                        Forms\Components\TextInput::make('name')
                              ->label('Ad Soyad')
                              ->required(),

                        Forms\Components\TextInput::make('email')
                              ->label('Email')
                              ->email()
                              ->required(),

                        Forms\Components\TextInput::make('password')
                              ->label('Parol')
                              ->password()
                              ->revealable()
                              ->live(onBlur: true)
                              ->dehydrated(fn($state) => filled($state))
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

                                    $validator = validator(['password' => $state], ['password' => [$rule]]);

                                    $strength = $validator->fails()
                                          ? (strlen($state) < 8 ? 'very_weak' : 'medium')
                                          : 'strong';

                                    $set('password_strength', $strength);
                              })
                              ->helperText(fn(callable $get) => match ($get('password_strength')) {
                                    'very_weak' => '🔴 Çox zəif parol',
                                    'medium' => '🟡 Orta — simvol/böyük hərf əlavə edin',
                                    'strong' => '🟢 Güclü parol',
                                    default => 'Parol güc göstəricisi'
                              }),

                        Forms\Components\Hidden::make('password_strength')->dehydrated(false),
                  ]);
      }

      public function save(): void
      {
            $data = $this->form->getState();

            $user = auth()->user();

            // Parolu yalnız yeni dəyər varsa yenilə
            if (!empty($data['password'])) {
                  $user->password = bcrypt($data['password']);
            }

            // Ad və email yenilə
            $user->name = $data['name'];
            $user->email = $data['email'];
            $user->save();

            // Bildiriş
            Notification::make()
                  ->title('Profil uğurla yeniləndi. Zəhmət olmasa yenidən daxil olun.')
                  ->success()
                  ->send();

            // Logout + redirect
            auth()->logout();

            session()->invalidate();
            session()->regenerateToken();

            $this->redirect(route('filament.admin.auth.login'));
      }

}
