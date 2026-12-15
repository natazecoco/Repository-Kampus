<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(255),

                TextInput::make('email')
                    ->label('Alamat email')
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),

                TextInput::make('npm')
                    ->label('NPM')
                    ->length(8)
                    ->rule('digits:8')
                    ->unique(ignoreRecord: true),

                Select::make('role')
                    ->options([
                        'admin' => 'Administrator',
                        'student' => 'Mahasiswa',
                    ])
                    ->label('Peran')
                    ->required()
                    ->default('student')
                    ->disabled(fn (?object $record): bool => $record?->id === auth()->id()),

                TextInput::make('password')
                    ->label('Kata sandi')
                    ->password()
                    ->helperText('Isi hanya jika ingin mengatur atau mengganti kata sandi.')
                    ->dehydrateStateUsing(fn (?string $state) => filled($state) ? Hash::make($state) : null)
                    ->dehydrated(fn (?string $state) => filled($state)),
            ]);
    }
}
