<?php

namespace App\Filament\Resources\Topics\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class TopicForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Nama topik')
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(255)
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),

            TextInput::make('slug')
                ->label('Kode pada tautan')
                ->helperText('Kode singkat pada alamat halaman topik. Terisi otomatis dari nama topik.')
                ->required()
                ->unique(ignoreRecord: true),

            Select::make('parent_id')
                ->label('Topik induk')
                ->relationship('parent', 'name')
                ->searchable()
                ->preload()
                ->nullable(),

            TextInput::make('sort_order')
                ->label('Urutan')
                ->numeric()
                ->default(0),

            Textarea::make('description')
                ->label('Penjelasan singkat')
                ->rows(3)
                ->maxLength(1000),

            Toggle::make('is_active')
                ->label('Aktif')
                ->default(true),
        ]);
    }
}
