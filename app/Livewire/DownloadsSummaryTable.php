<?php

namespace App\Livewire;

use App\Models;
use App\Models\Download;
use Carbon\Carbon;
use Filament\Tables;
use Filament\Tables\Enums\PaginationMode;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class DownloadsSummaryTable extends TableWidget
{
    
    public function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->query($this->getTableQuery())
            ->columns([
                Tables\Columns\TextColumn::make('file.id')->label('Id del archivo')->searchable()->default('-'),
                Tables\Columns\TextColumn::make('file.name')->label('Nombre del archivo')->searchable()->default(function ($record) {
                    if ($record->file) {
                        return $record->file->name;
                    } elseif ($record->playlist) {
                        return 'Playlist: '.$record->playlist->name;
                    } elseif ($record->playlistItem) {
                        return 'Audio: '.$record->playlistItem->title;
                    }
                    return '-';
                }),
                Tables\Columns\TextColumn::make('files.categories')
                    ->label('Categorías')
                    ->badge()
                    ->getStateUsing(function ($record) {
                        return $record->file->categories->pluck('name');
                    })
                    ->default('Sin categoría'),
                Tables\Columns\TextColumn::make('user.email')->label('Cliente')->default('Usuario Anónimo'),
                Tables\Columns\TextColumn::make('created_at')->label('Fecha de Descarga')->formatStateUsing(function($state) {
                    Carbon::setLocale('es');
                    return Carbon::parse($state)->translatedFormat('j \d\e F \d\e Y');
                }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('file.categories')
                    ->label('Categoría')
                    ->relationship('file.categories', 'name')
                    ->optionsLimit(100)
                    ->multiple(),
            ])
            ->recordActions([
                //
            ])
            ->defaultSort('created_at', 'desc')
            ->poll(null)
            ->heading('Descargas realiazadas')
            ->description('Aquí puedes ver un resumen de las descargas realizadas a tus archivos.')
            ->emptyStateHeading('No se han realizado descargas')
            ->emptyStateDescription('Aún no se han realizado descargas a tus archivos.')
            ->searchPlaceholder('Buscar por ID o Nombre')
            ->defaultPaginationPageOption('10')
            ->paginationMode(PaginationMode::Default)
            ->modifyQueryUsing(
                fn($query) => auth()->user()->role!=='admin' ? $query->whereHas('file', function($q) { $q->where('user_id', auth()->user()->id);}) : $query
            );
    }

    protected function getTableQuery(): Builder|Relation|null
    {
        $userId = auth()->id();

        $query = Download::query()
            ->where(function ($q) use ($userId) {
                $q->whereHas('file', fn ($f) => $f->where('user_id', $userId))
                    ->orWhereHas('playlist', fn ($p) => $p->where('user_id', $userId))
                    ->orWhereHas('playlistItem.playlist', fn ($p) => $p->where('user_id', $userId));
            })
            ->where('liquidated', false);

        return $query->orderBy('created_at', 'desc');
    }
}
