<?php

namespace App\Filament\Resources\PlayLists\Tables;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class PlayListsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable(),
                TextColumn::make('items_count')
                    ->label('Archivos')
                    ->default(fn ($record) => $record->items()->count())
                    ->alignCenter(),
                TextColumn::make('folder.name')
                    ->label('Carpeta')
                    ->default(fn ($record) => $record->folder?->name ?? 'Sin carpeta')
                    ->searchable(),
                TextColumn::make('price')
                    ->label('Precio')
                    ->prefix('$ '),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make()->label('Ver'),
                EditAction::make()->label('Editar'),
                //DeleteAction::make()->label('Eliminar'),
                Action::make('full_deleted')->label('Eliminar')
                    ->requiresConfirmation()
                    ->modalHeading('¿Eliminar Playlist?')
                    ->modalDescription('Esta acción eliminará la playlist y todos sus archivos de audio asociados. Esta acción no se puede deshacer. Puede tomar un tiempo eliminar todos los archivos de audio, dependiendo de la cantidad de archivos que tenga la playlist.')
                    ->action(function ($record) {
                        try{
                            $items = $record->items;
                            $s = 0; $f = 0;
                            foreach ($items as $item) {
                                $filePath = $item->file_path;
                                if (Storage::disk('s3')->exists($filePath)) {
                                    try{
                                        Storage::disk('s3')->delete($filePath);
                                        $s++;
                                    } catch (\Exception $e) {
                                        $f++;
                                    }
                                } else {
                                    $f++;
                                }
                                $item->delete();
                            }
                            $record->delete();
                            Notification::make()
                                ->title('Playlist eliminada')
                                ->body('La playlist ha sido eliminada correctamente. Se eliminaron '.$s.' archivos de audio y fallaron '.$f.' archivos.')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Error al eliminar la playlist')
                                ->body('Ocurrió un error al eliminar la playlist: ' . $e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->toolbarActions([
                //
            ])
            ->modifyQueryUsing(fn ($query) => auth()->user()->role !== 'admin' ? $query->where('user_id', auth()->id()) : $query)
            ->emptyStateHeading('No se han encontrado PlayLists')
            ->emptyStateDescription('Crea tu primera PlayList para empezar a organizar tus archivos de audio.');
    }
}
