<?php

namespace App\Filament\Resources\Containers\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ContainerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama sumber')
                    ->required()
                    ->maxLength(255),
                Select::make('type')
                    ->label('Jenis sumber')
                    ->options([
                        'university' => 'Universitas',
                        'journal' => 'Jurnal',
                        'publisher' => 'Penerbit',
                    ])
                    ->required(),
                TextInput::make('identifier')
                    ->label('Nomor identitas')
                    ->helperText('Isi dengan kode yang membantu mengenali sumber ini, jika ada.')
                    ->maxLength(255),
            ]);
    }
}