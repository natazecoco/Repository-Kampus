<?php

namespace App\Filament\Resources\Topics\Tables;

use App\Models\Topic;
use App\Models\User;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TopicsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Topik')->searchable()->sortable(),
                TextColumn::make('parent.name')->label('Topik induk')->placeholder('Topik utama')->searchable(),
                TextColumn::make('publications_count')->counts('publications')->label('Publikasi')->badge(),
                TextColumn::make('is_active')
                    ->label('Status')
                    ->formatStateUsing(fn ($state) => $state ? 'Aktif' : 'Nonaktif')
                    ->sortable(),
                TextColumn::make('merged_into')->label('Digabung ke topik')->formatStateUsing(fn ($state) => $state ? Topic::find($state)?->name : null)->sortable(),
                TextColumn::make('merged_at')->label('Tanggal penggabungan')->dateTime()->formatStateUsing(fn ($state) => $state ? (string) Carbon::parse($state)->setTimezone(config('app.timezone')) : null)->sortable(),
                TextColumn::make('merged_by')->label('Digabung oleh')->formatStateUsing(fn ($state) => $state ? User::find($state)?->name : null)->sortable(),
                TextColumn::make('updated_at')->label('Diperbarui pada')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->reorderable('sort_order')
            ->recordActions([
                EditAction::make()
                    ->visible(fn ($record) => auth()->user()?->can('update', $record)),

                Action::make('toggleActive')
                    ->label(fn ($record) => $record->is_active ? 'Nonaktifkan' : 'Aktifkan')
                    ->icon(fn ($record) => $record->is_active ? 'heroicon-s-eye-slash' : 'heroicon-s-eye')
                    ->requiresConfirmation()
                    ->visible(fn ($record) => auth()->user()?->can('toggleActive', $record))
                    ->action(function ($record) {
                        $record->is_active = ! $record->is_active;
                        $record->save();
                        Notification::make()
                            ->success()
                            ->title($record->is_active ? 'Topik diaktifkan' : 'Topik dinonaktifkan')
                            ->send();
                    }),

                Action::make('merge')
                    ->label('Gabungkan')
                    ->icon('heroicon-s-square-2-stack')
                    ->visible(fn ($record) => auth()->user()?->can('merge', $record))
                    ->form([
                        Select::make('target')
                            ->label('Gabungkan ke')
                            ->options(fn () => Topic::pluck('name', 'id')->toArray())
                            ->required(),
                    ])
                    ->requiresConfirmation()
                    ->action(function ($record, array $data) {
                        $target = Topic::find($data['target']);
                        if ($target && $target->id !== $record->id) {
                            $record->mergeInto($target);
                            Notification::make()
                                ->success()
                                ->title('Topik berhasil digabung')
                                ->send();

                            // Create a convenient undo action via notification (link to admin topics list where undo is available)
                            Notification::make()
                                ->info()
                                ->title('Penggabungan dapat dibatalkan')
                                ->body('Buka menu Topik, lalu pilih topik sumber yang dinonaktifkan untuk memulihkan penggabungan.')
                                ->send();
                        }
                    }),
                Action::make('undoMerge')
                    ->label('Batalkan gabungan')
                    ->icon('heroicon-s-arrow-uturn-left')
                    ->visible(fn ($record) => ! $record->is_active && $record->merged_into !== null && auth()->user()?->role === 'admin')
                    ->requiresConfirmation()
                    ->action(function ($record) {
                        $ok = $record->undoMerge();
                        if ($ok) {
                            Notification::make()->success()->title('Pembatalan gabungan berhasil')->send();
                        } else {
                            Notification::make()->danger()->title('Tidak ada data penggabungan yang dapat dipulihkan')->send();
                        }
                    }),
            ])
            ->bulkActions([
                BulkAction::make('merge')
                    ->label('Gabungkan ke topik lain')
                    ->form([
                        Select::make('target')
                            ->label('Topik target')
                            ->options(fn () => Topic::pluck('name', 'id')->toArray())
                            ->required(),
                    ])
                    ->action(function ($records, array $data) {
                        $target = Topic::find($data['target']);
                        if (! $target) {
                            return;
                        }

                        foreach ($records as $record) {
                            if ($record->id === $target->id) {
                                continue;
                            }
                            if (auth()->user()?->can('merge', $record)) {
                                $record->mergeInto($target);
                            }
                        }

                        Notification::make()
                            ->success()
                            ->title('Penggabungan topik selesai')
                            ->send();
                    })
                    ->requiresConfirmation(),
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }
}
