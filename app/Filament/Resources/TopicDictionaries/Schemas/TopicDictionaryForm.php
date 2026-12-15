<?php

namespace App\Filament\Resources\TopicDictionaries\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class TopicDictionaryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('keyword')
                    ->label('Kata kunci')
                    ->placeholder('Contoh: pembelajaran mesin, Laravel, atau sistem rekomendasi')
                    ->helperText('Kata atau frasa yang dicari pada judul, kata kunci, dan abstrak publikasi.')
                    ->required()
                    ->maxLength(255),
                TextInput::make('target_topic')
                    ->label('Topik tujuan')
                    ->placeholder('Contoh: Machine Learning atau Web Development')
                    ->helperText('Topik yang dikaitkan dengan publikasi saat kata kunci ini ditemukan.')
                    ->required()
                    ->maxLength(255),
            ]);
    }
}
