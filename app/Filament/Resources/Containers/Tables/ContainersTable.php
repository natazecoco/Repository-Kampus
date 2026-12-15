<?php

namespace App\Filament\Resources\Containers\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ContainersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama sumber')
                    ->searchable(),
                TextColumn::make('type')
                    ->label('Jenis sumber')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'university' => 'Universitas',
                        'journal' => 'Jurnal',
                        'publisher' => 'Penerbit',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'university' => 'primary',
                        'journal' => 'success',
                        'publisher' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('identifier')
                    ->label('Nomor identitas')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label('Dibuat pada')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Diperbarui pada')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}