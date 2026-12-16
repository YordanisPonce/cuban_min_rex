<?php

namespace App\Console\Commands;

use App\Models\PlayListItem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CheckAWSFiles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'storage:check-ghost-files';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        try {
            $this->info('Obteniendo archivos de playlists');
            $archivos = PlayListItem::all();
            $this->info(count($archivos). ' archivos encontrados. Verificando Archivos Huerfanos sin playlists.');
            $archivosHuerfanos = PlayListItem::whereNull('play_list_id')->get();
            $this->info(count($archivosHuerfanos). ' archivos huerfanos encontrados. Comprobando cuantos existen todavía en AWS.');
            $existentes = 0;
            foreach ($archivosHuerfanos as $ah) {
                $ruta = Storage::disk('s3')->url($ah->file_path);
                if(Storage::disk('s3')->exists($ah->file_path)){
                    $existentes++;
                }
            }
            $this->info($existentes . ' archivos huerfanos encontrados en AWS.');
        } catch (\Throwable $th) {
            $this->error('No se pudo correr el comando: '. $th->getMessage());
        }
    }
}
