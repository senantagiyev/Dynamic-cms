<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuditLogResource\Pages;
use App\Models\AuditLog;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Forms\Components\DatePicker;
use Illuminate\Database\Eloquent\Builder;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';
    protected static ?string $navigationLabel = 'Audit Log';
    protected static ?string $navigationGroup = 'Admin';
    protected static ?string $pluralModelLabel = 'Audit Loglar';

    public static function form(Forms\Form $form): Forms\Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),

                TextColumn::make('email')
                    ->label('Email')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('ip')
                    ->label('IP')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('user_agent')
                    ->label('Cihaz / Brauzer')
                    ->limit(40)
                    ->tooltip(fn($record) => $record->user_agent)
                    ->searchable(),

                BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'success' => 'success',
                        'failed' => 'danger',
                    ])
                    ->formatStateUsing(fn($state) => $state === 'success' ? 'Uğurlu' : 'Uğursuz')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Tarix')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'success' => 'Uğurlu',
                        'failed' => 'Uğursuz',
                    ]),

                SelectFilter::make('email')
                    ->label('Email')
                    ->options(fn() => AuditLog::query()
                        ->distinct()
                        ->pluck('email', 'email')
                        ->filter()),

                SelectFilter::make('ip')
                    ->label('IP')
                    ->options(fn() => AuditLog::query()
                        ->distinct()
                        ->pluck('ip', 'ip')
                        ->filter()),

                Filter::make('created_at')
                    ->label('Tarix Aralığı')
                    ->form([
                        DatePicker::make('from')->label('Başlanğıc tarix'),
                        DatePicker::make('to')->label('Son tarix'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn($q) => $q->whereDate('created_at', '>=', $data['from']))
                            ->when($data['to'], fn($q) => $q->whereDate('created_at', '<=', $data['to']));
                    }),
            ])
            ->defaultSort('id', 'desc')
            ->actions([])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAuditLogs::route('/'),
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
