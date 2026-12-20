<?php

namespace App\Filament\Resources\DeletedFiles\Tables;

use App\Models\Category;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class DeletedFilesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->onlyTrashed()->orderBy('deleted_at', 'desc'))
            ->columns([
                TextColumn::make('name')->label('Nombre'),
                TextColumn::make('user.name')->label('Artista'),
                TextColumn::make('bpm')
                    ->label('BPM')
                    ->searchable(),
                TextColumn::make('musical_note')
                    ->label('Nota')
                    ->default('-')
                    ->alignCenter()
                    ->searchable(),
                TextColumn::make('categories')
                    ->label('Categorías')
                    ->badge()
                    ->getStateUsing(function ($record) {
                        return $record->categories->pluck('name');
                    })
                    ->default('Sin categoría'),
                TextColumn::make('deleted_at')->label('Fecha de Eliminado')->formatStateUsing(fn($state) => Carbon::parse($state)->translatedFormat('d \d\e F \d\e Y')),
            ])
            ->filters([
                SelectFilter::make('user_id')
                    ->relationship('user', 'name', function($query){
                        $query->whereHas('files');
                    })
                    ->label('DJ')
                    ->hidden(fn() => auth()->user()->role!=='admin' && auth()->user()->role!=='developer'),
                SelectFilter::make('categories')
                    ->relationship(name: 'categories', titleAttribute: 'name')
                    ->label('Categorías')
                    ->options(fn (): array => Category::orderBy('name')->pluck('name', 'id')->all())
                    ->multiple(),
            ])
            ->recordActions([
                //EditAction::make(),
                RestoreAction::make()->visible(auth()->user()->role === 'admin'),
                Action::make('force_delete')->label('Eliminar permanentemente')->visible(auth()->user()->role === 'admin')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Eliminar permanentemente')
                    ->modalDescription('¿Estás seguro de que deseas eliminar este archivo permanentemente? Esta acción no se puede deshacer.')
                    ->action(function ($record) {
                        try {
                            $filePath = $record->file;
                            if ($filePath && Storage::disk('s3')->exists($filePath)) {
                                try {
                                    Storage::disk('s3')->delete($filePath);
                                } catch (\Throwable $th) {
                                    Notification::make()->title('Error al eliminar el preview del almacenamiento s3')->body('Error: '. $th->getMessage())->danger()->send();
                                }
                            }
                            $originalFilePath = $record->original_file;
                            if ($originalFilePath && Storage::disk('s3')->exists($originalFilePath)) {
                                try {
                                    Storage::disk('s3')->delete($originalFilePath);
                                } catch (\Throwable $th) {
                                    Notification::make()->title('Error al eliminar el archivo original del almacenamiento s3')->body('Error: '. $th->getMessage())->danger()->send();
                                }
                            }
                            $record->forceDelete();
                            Notification::make()->title('Archivo eliminado permanentemente')->success()->send();
                        } catch (\Throwable $th) {
                            Notification::make()->title('Error al eliminar')->body('Error: '. $th->getMessage())->danger()->send();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    //ForceDeleteBulkAction::make()->label('Eliminar permanentemente'),
                    RestoreBulkAction::make(),
                ])->visible(auth()->user()->role === 'admin'),
            ]);
    }
}
