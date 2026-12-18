<?php

namespace App\Filament\Pages;

use App\Enums\SectionEnum;
use App\Livewire\DownloadsSummaryTable;
use App\Models;
use App\Models\Category;
use App\Models\File;
use App\Models\Sale;
use BackedEnum;
use Carbon\Carbon;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Override;

class SaleSumary extends Page implements HasForms, HasTable
{
    use InteractsWithForms, InteractsWithTable;

    protected string $view = 'filament.pages.sale-sumary';
    
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Resumen';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Resumen de ventas y descargas';

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->role == 'admin' || auth()->user()?->role == 'worker';
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->role == 'admin' || auth()->user()?->role == 'worker';
    }

    public function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->query($this->getTableQuery())
            ->columns([
                Tables\Columns\TextColumn::make('file.id')->label('Id del archivo')->searchable()->default('-'),
                Tables\Columns\TextColumn::make('file.name')->label('Nombre del archivo')->searchable()
                ->default(function ($record) {
                    if ($record->file) {
                        return $record->file->name;
                    } elseif ($record->playlist) {
                        return 'Playlist: '.$record->playlist->name;
                    } elseif ($record->playlistItem) {
                        return 'Audio: '.$record->playlistItem->title;
                    }
                    return '-';
                }),
                Tables\Columns\TextColumn::make('file.categories')
                    ->label('Categorías')
                    ->badge()
                    ->getStateUsing(function ($record) {
                        if ($record->file) {
                            return $record->file->categories->pluck('name') ?? 'Desconocido';
                        } elseif ($record->playlist) {
                            return $record->playlist?->folder?->name ?? 'Desconocido';
                        } elseif ($record->playlistItem) {
                            return 'Audio: '.$record->playlistItem->playlist?->folder?->name ?? 'Desconocido';
                        }
                        return 'Desconocido';
                    })
                    ->default('Sin categoría'),
                Tables\Columns\TextColumn::make('customer_email')->label('Cliente')->default('Usuario Anónimo'),
                Tables\Columns\TextColumn::make('created_at')->label('Fecha de venta')->formatStateUsing(function($state) {
                    Carbon::setLocale('es');
                    return Carbon::parse($state)->translatedFormat('j \d\e F \d\e Y');
                }),
            ])
            ->filters([
                /*Tables\Filters\SelectFilter::make('categories')
                    ->relationship(name: 'categories', titleAttribute: 'name')
                    ->label('Categorías')
                    ->options(fn (): array => Category::orderBy('name')->pluck('name', 'id')->all())
                    ->multiple(),*/
            ])
            ->recordActions([
                //
            ])
            ->poll(null)
            ->heading('Ventas realiazadas')
            ->description('Aquí puedes ver un resumen de las ventas realizadas.')
            ->emptyStateHeading('No se han realizado ventas')
            ->emptyStateDescription('Aún no se han realizado ventas. ¡Empieza a vender tus archivos para que aparezcan aquí!')
            ->searchPlaceholder('Buscar por ID o Nombre')
            ->defaultPaginationPageOption('5');
    }

    protected function getTableQuery()
    {
        $userId = auth()->id();

        $query = Sale::query()
            ->where(function ($q) use ($userId) {
                $q->whereHas('file', fn ($f) => $f->where('user_id', $userId))
                    ->orWhereHas('playlist', fn ($p) => $p->where('user_id', $userId))
                    ->orWhereHas('playlistItem.playlist', fn ($p) => $p->where('user_id', $userId));
            })
            ->where('status', 'pending');;

        return $query->orderBy('created_at', 'desc');
    }

    #[Override]
    public function getTableRecordKey(Model|array $record): string
    {
        return (string) $record?->id;
    }

    public function getFooterWidgets(): array
    {
        return [
            DownloadsSummaryTable::class,
        ];
    }

    public function getFooterWidgetsColumns(): int|array
    {
        return 1;
    }
}
