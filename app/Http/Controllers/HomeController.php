<?php

namespace App\Http\Controllers;

use App\Enums\NotificationTypeEnum;
use App\Enums\SectionEnum;
use App\Models\AviablePaymentMethod;
use App\Models\Banner;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Collection;
use App\Models\DownloadPack;
use App\Models\File;
use App\Models\Follow;
use App\Models\NotificationSettings;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PlayList;
use App\Models\PlayListItem;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserNotification;
use App\Notifications\ContactNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{
    public function index()
    {
        $pageTitle = "Inicio";

        $newItems = File::where('isExclusive', false)
            ->whereHas('categories',  function ($q) {
                $q->whereNot('name', 'Mix');
            })
            ->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()])
            ->where('status', 'active')
            ->whereJsonContains('sections', SectionEnum::MAIN->value)
            ->orderBy('created_at', 'desc')->take(6)->get();

        if ($newItems->count() == 0) {
            $newItems = File::audios()
                ->whereHas('categories',  function ($q) {
                    $q->whereNot('name', 'Mix');
                })
                ->where('status', 'active')
                ->where('isExclusive', false)
                ->whereJsonContains('sections', SectionEnum::MAIN->value)
                ->orderBy('created_at', 'desc')->take(6)->get();
        }

        $newItems->transform(function ($file) {
            $zips = ['zip', 'rar', '7z'];
            $vids = ['mp4', 'avi', 'mov', 'wmv', 'mkv'];
            $auds =  ['mp3', 'wav', 'ogg', 'm4a', 'flac'];
            $ext = pathinfo($file->original_file, PATHINFO_EXTENSION);
            $flag = array_search($ext, $zips) !== false ? 'pack' : (array_search($ext, $vids) !== false ? 'video' : (array_search($ext, $auds) !== false ? 'audio' : 'other'));
            return [
                'id' => (string) $file->id,
                'date' => $file->created_at,
                'artist' => $file->user->name,
                'title' => $file->name,
                'img' => $file->getPosterUrl() ?? $file->user->photo ?? config('app.logo_alter'),
                'bpm' => $file->bpm,
                'duration' => 120,
                'flag' => $flag,
                'genre' => $file->categories->pluck('name')->implode(' · ') ?? '',
                'key' => $file->musical_note ?? '7A',
                'price' => $file->price,
                'url' => Storage::disk('s3')->url($file->file),
                'isNew' => Carbon::parse($file->created_at)->isCurrentDay(),
                'canDownload' => $file->canBeDownload(),
                'downloadLink' => $file->canBeDownload() ? route('file.download', $file->id) : null,
                'addToCart' => route('file.add.cart', $file->id),
            ];
        });

        $topItems = File::audios()
            ->whereHas('categories',  function ($q) {
                $q->whereNot('name', 'Mix');
            })
            ->where('status', 'active')
            ->where('isExclusive', false)
            ->whereJsonContains('sections', SectionEnum::MAIN->value)
            ->orderBy('download_count', 'desc')->take(5)->get();

        $topItems->transform(function ($file) {
            $zips = ['zip', 'rar', '7z'];
            $vids = ['mp4', 'avi', 'mov', 'wmv', 'mkv'];
            $auds =  ['mp3', 'wav', 'ogg', 'm4a', 'flac'];
            $ext = pathinfo($file->original_file, PATHINFO_EXTENSION);
            $flag = array_search($ext, $zips) !== false ? 'pack' : (array_search($ext, $vids) !== false ? 'video' : (array_search($ext, $auds) !== false ? 'audio' : 'other'));
            return [
                'id' => (string) $file->id,
                'date' => $file->created_at,
                'artist' => $file->user->name,
                'title' => $file->name,
                'img' => $file->getPosterUrl() ?? $file->user->photo ?? config('app.logo_alter'),
                'bpm' => $file->bpm,
                'duration' => 120,
                'flag' => $flag,
                'genre' => $file->categories->pluck('name')->implode(' · ') ?? '',
                'key' => $file->musical_note ?? '7A',
                'price' => $file->price,
                'downloads' => $file->download_count,
                'url' => Storage::disk('s3')->url($file->file),
                'isNew' => Carbon::parse($file->created_at)->isCurrentDay(),
                'canDownload' => $file->canBeDownload(),
                'downloadLink' => $file->canBeDownload() ? route('file.download', $file->id) : null,
                'addToCart' => route('file.add.cart', $file->id),
            ];
        });

        $tops = User::join('files', 'users.id', '=', 'files.user_id')
            ->join('category_files', 'category_files.file_id', 'files.id')
            ->selectRaw('users.name, SUM(files.download_count) as downloads, users.photo')
            ->groupBy(['users.name', 'users.photo'])
            ->orderBy('downloads', 'desc')->take(4)
            ->get();
        $tops->transform(function ($dj) {
            return [
                'name' => $dj->name,
                'genres' => '',
                'img' => $dj->photo ?? config('app.logo_alter'),
                'downloads' => $dj->downloads,
                'route' => route('dj', str_replace(' ', '_', $dj->name)),
            ];
        });

        $playlists = PlayList::orderBy('created_at', 'desc')->take(6)->get();

        $playlists->transform(function ($playlist) {
            $img = $playlist->cover ? $playlist->getCoverUrl() : $playlist->user->photo ?? config('app.logo_alter');
            return [
                'title' => $playlist->name,
                'sub' => $playlist->user?->name,
                'items' => $playlist->items()->count(),
                'genre' => $playlist->folder?->name ?? 'HOT',
                'img' => $img,
                'downloads' => $playlist->downloads->count(),
                'isNew' => Carbon::parse($playlist->created_at)->isCurrentDay(),
                'route' => route('playlist.show', str_replace(' ', '_', $playlist->name)),
            ];
        });

        $exclusives = File::where('status', 'active')
            ->where('isExclusive', true)
            ->whereJsonContains('sections', SectionEnum::MAIN->value)
            ->orderBy('created_at', 'desc')->take(6)->get();

        $exclusives->transform(function ($file) {
            $zips = ['zip', 'rar', '7z'];
            $vids = ['mp4', 'avi', 'mov', 'wmv', 'mkv'];
            $auds =  ['mp3', 'wav', 'ogg', 'm4a', 'flac'];
            $ext = pathinfo($file->original_file, PATHINFO_EXTENSION);
            $flag = array_search($ext, $zips) !== false ? 'pack' : (array_search($ext, $vids) !== false ? 'video' : (array_search($ext, $auds) !== false ? 'audio' : 'other'));
            return [
                'id' => (string) $file->id,
                'date' => $file->created_at,
                'artist' => $file->user->name,
                'title' => $file->name,
                'img' => $file->getPosterUrl() ?? $file->user->photo ?? config('app.logo_alter'),
                'bpm' => $file->bpm,
                'duration' => 120,
                'flag' => $flag,
                'genre' => $file->categories->pluck('name')->implode(' · ') ?? '',
                'price' => $file->price,
                'key' => $file->musical_note ?? '7A',
                'url' => Storage::disk('s3')->url($file->file),
                'isNew' => Carbon::parse($file->created_at)->isCurrentDay(),
                'canDownload' => $file->canBeDownload(),
                'downloadLink' => $file->canBeDownload() ? route('file.download', $file->id) : null,
                'addToCart' => route('file.add.cart', $file->id),
            ];
        });

        $mixes = File::where('isExclusive', false)
            ->whereHas('categories',  function ($q) {
                $q->where('name', 'Mix');
            })
            ->where('status', 'active')
            ->whereJsonContains('sections', SectionEnum::MAIN->value)
            ->orderBy('created_at', 'desc')->take(6)->get();

        $mixes->transform(function ($file) {
            $zips = ['zip', 'rar', '7z'];
            $vids = ['mp4', 'avi', 'mov', 'wmv', 'mkv'];
            $auds =  ['mp3', 'wav', 'ogg', 'm4a', 'flac'];
            $ext = pathinfo($file->original_file, PATHINFO_EXTENSION);
            $flag = array_search($ext, $zips) !== false ? 'pack' : (array_search($ext, $vids) !== false ? 'video' : (array_search($ext, $auds) !== false ? 'audio' : 'other'));
            return [
                'id' => (string) $file->id,
                'date' => $file->created_at,
                'artist' => $file->user->name,
                'title' => $file->name,
                'img' => $file->getPosterUrl() ?? $file->user->photo ?? config('app.logo_alter'),
                'bpm' => $file->bpm,
                'duration' => 120,
                'flag' => $flag,
                'genre' => $file->categories->pluck('name')->implode(' · ') ?? '',
                'key' => $file->musical_note ?? '7A',
                'price' => $file->price,
                'url' => Storage::disk('s3')->url($file->file),
                'isNew' => Carbon::parse($file->created_at)->isCurrentDay(),
                'canDownload' => $file->canBeDownload(),
                'downloadLink' => $file->canBeDownload() ? route('file.download', $file->id) : null,
                'addToCart' => route('file.add.cart', $file->id),
            ];
        });

        $geners = Category::join('category_files', 'categories.id', 'category_files.category_id')
            ->join('files', 'files.id', 'category_files.file_id')
            ->where('categories.show_in_landing', true)
            ->selectRaw('categories.id as id, categories.name as name, categories.cover as cover, count(category_files.file_id) as tracks')
            ->groupBy(['id', 'name', 'cover'])
            ->orderBy('tracks', 'desc')->take(10)->get();

        $geners->transform(function ($gener) {
            return [
                'name' => $gener->name,
                'cover' => $gener->cover ? Storage::disk('s3')->url($gener->cover) : asset('img/logo_alter.png'),
                'tracks' => $gener->tracks,
                'route' => route('genres.show', $gener->name),
            ];
        });

        $bns = Banner::where('active', true)->get();
        $banners = [];

        if ($bns->count() > 0) {
            foreach ($bns as $bn) {
                $banner = ['image' => Storage::disk('s3')->url($bn->path ?? ''), 'isVideo' => $bn->isVideo];
                array_push($banners, $banner);
            }
        } else {
            $banners = [['image' => asset('assets/img/hero-base.jpeg')]];
        }

        $plans = Plan::orderBy('price')->get();

        $index = 0;

        return view('home-new', compact('pageTitle', 'geners', 'index', 'newItems', 'topItems', 'playlists', 'tops', 'plans', 'banners', 'mixes', 'exclusives'));
    }

    public function faq()
    {

        $categories = Category::where('show_in_landing', true)->orderBy('name')->get();
        $djs = User::whereHas('files')->orderBy('name')->get();

        $recentDjs = User::whereNot('role', 'user')->orderBy('created_at', 'desc')->take(5)->get()->filter(function ($item) {
            return $item->files()->count() > 0;
        });
        $recentCategories = Category::orderBy('created_at', 'desc')->take(5)->get()->filter(function ($item) {
            return $item->files()->count() > 0;
        });

        return view('faq', compact('djs', 'categories', 'recentCategories', 'recentCollections'));
    }

    public function contact()
    {
        $categories = Category::where('show_in_landing', true)->orderBy('name')->get();

        $djs = User::whereHas('files')->orderBy('name')->get();

        $recentDjs = User::whereNot('role', 'user')->orderBy('created_at', 'desc')->take(5)->get()->filter(function ($item) {
            return $item->files()->count() > 0;
        });
        $recentCategories = Category::orderBy('created_at', 'desc')->take(5)->get()->filter(function ($item) {
            return $item->files()->count() > 0;
        });

        return view('contact', compact('djs', 'categories', 'recentCategories', 'recentCollections'));
    }

    public function radio()
    {
        $mixes = File::audios()->section(SectionEnum::CUBANDJS->value)
            ->where('status', 'active')
            ->whereNot('original_file', 'LIKE', '%.zip')
            ->orderBy('created_at', 'desc')
            ->take(10)->get();

        $mixes->transform(function ($file) {
            return [
                'id' => (string) $file->id,
                'date' => $file->created_at,
                'artist' => $file->user?->name ?? 'Desconocido',
                'type' => 'Intro',
                'title' => $file->name,
                'badge' => null,
                'img' => $file->getPosterUrl() ?? $file->user->photo ?? config('app.logo_alter'),
                'bpm' => $file->bpm,
                'key' => $file->musical_note ?? '7A',
                'duration' => 120,
                'genre' => $file->categories->pluck('name')->toArray() ?? ['DESCONOCIDO'],
                'price' => $file->price,
                'url' => Storage::disk('s3')->url($file->file),
                'isNew' => Carbon::parse($file->created_at)->isCurrentDay(),
                'downloads' => $file->sales->count(),
                'canDownload' => null,
                'downloadLink' => null,
                'usd_pay' => route('radio.file.pay', $file->id),
                'cup_pay' => route('payment.cup.form', $file->id),
            ];
        });

        $lives = File::audios()->section(SectionEnum::CUBANDJS_LIVE_SESSIONS->value)
            ->where('status', 'active')
            ->whereNot('original_file', 'LIKE', '%.zip')
            ->orderBy('created_at', 'desc')
            ->take(10)->get();

        $lives->transform(function ($file) {
            return [
                'id' => (string) $file->id,
                'date' => $file->created_at,
                'artist' => $file->user?->name ?? 'Desconocido',
                'type' => 'Intro',
                'title' => $file->name,
                'badge' => null,
                'img' => $file->getPosterUrl() ?? $file->user->photo ?? config('app.logo_alter'),
                'bpm' => $file->bpm,
                'key' => $file->musical_note ?? '7A',
                'duration' => 120,
                'genre' => $file->categories->pluck('name')->toArray() ?? ['DESCONOCIDO'],
                'price' => $file->price,
                'url' => Storage::disk('s3')->url($file->file),
                'isNew' => Carbon::parse($file->created_at)->isCurrentDay(),
                'downloads' => $file->sales->count(),
                'canDownload' => null,
                'downloadLink' => null,
                'usd_pay' => route('radio.file.pay', $file->id),
                'cup_pay' => route('payment.cup.form', $file->id),
            ];
        });

        $banners = [['image' => asset('assets/img/emisora-portada.png')]];

        $index = 6;

        return view('radio', compact('index', 'lives', 'mixes', 'banners'));
    }

    public function radio_remixes(Request $request)
    {
        $title = request()->get('title');
        $genre = request()->get('genre');
        $dj = request()->get('dj');

        $tracks = File::audios()
            ->where('status', 'active')
            ->where('isExclusive', false);

        if ($title) {
            $tracks = $tracks->where('name',  'like', '%' . $title . '%');
        }

        if ($dj) {
            $tracks = $tracks->whereHas('user',  function ($q) use ($dj) {
                $q->where('name',  'like', '%' . str_replace('_', ' ', $dj) . '%');
            });
        }

        if ($genre) {
            $tracks = $tracks->whereJsonContains('sections', $genre);
        } else {
            $tracks = $tracks->whereJsonContains('sections', SectionEnum::CUBANDJS->value)
                ->orWhereJsonContains('sections', SectionEnum::CUBANDJS_LIVE_SESSIONS->value);
        }

        $tracks = $tracks->orderBy('created_at', 'desc')->paginate(10)->withQueryString();

        $tracks->getCollection()->transform(function ($file) {
            return [
                'id' => (string) $file->id,
                'date' => $file->created_at,
                'artist' => $file->user?->name ?? 'Desconocido',
                'type' => 'Intro',
                'title' => $file->name,
                'badge' => null,
                'img' => $file->getPosterUrl() ?? $file->user->photo ?? config('app.logo_alter'),
                'bpm' => $file->bpm,
                'key' => $file->musical_note ?? '7A',
                'duration' => 120,
                'genre' => $file->categories->pluck('name')->toArray() ?? ['DESCONOCIDO'],
                'price' => $file->price,
                'url' => Storage::disk('s3')->url($file->file),
                'isNew' => Carbon::parse($file->created_at)->isCurrentDay(),
                'downloads' => $file->sales->count(),
                'canDownload' => null,
                'downloadLink' => null,
                'usd_pay' => route('radio.file.pay', $file->id),
                'cup_pay' => route('payment.cup.form', $file->id),
            ];
        });

        $djs = User::whereHas('files', function ($q) {
            $q->audios()->where('status', 'active')
                ->whereJsonContains('sections', SectionEnum::CUBANDJS->value)
                ->orWhereJsonContains('sections', SectionEnum::CUBANDJS_LIVE_SESSIONS->value);
        })->get();

        $genres = [
            [
                'value' => SectionEnum::CUBANDJS->value,
                'name' => SectionEnum::getTransformName(SectionEnum::CUBANDJS->value),
            ],
            [
                'value' => SectionEnum::CUBANDJS_LIVE_SESSIONS->value,
                'name' => SectionEnum::getTransformName(SectionEnum::CUBANDJS_LIVE_SESSIONS->value),
            ]
        ];

        $banners = [['image' => asset('assets/img/emisora-portada.png')]];

        $index = 6;

        return view('radio-remixes', compact('index', 'tracks', 'djs', 'genres', 'banners'));
    }

    protected function hasRecentPurchaseRequest(): bool
    {
        if (!Auth::check()) {
            return false;
        }

        return Order::where('user_id', Auth::id())
            ->where('created_at', '>=', Carbon::now()->subMinutes(2))
            ->where(function ($query) {
                $query->whereNotNull('plan_id')
                    ->orWhereHas('order_items');
            })
            ->exists();
    }

    protected function getRecentPurchaseRequest(): ?array
    {
        $recentRequest = Order::where('user_id', Auth::id())
            ->where('created_at', '>=', Carbon::now()->subMinutes(2))
            ->where(function ($query) {
                $query->whereNotNull('plan_id')
                    ->orWhereHas('order_items');
            })
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$recentRequest || !$recentRequest->exists()) {
            return null;
        }

        return [
            'requestId' => $recentRequest->paypal_subscription_id ?? $recentRequest->paypal_order_id ?? $recentRequest->id,
            'requestStatus' => $recentRequest->status ?? null,
            'requestDate' => $recentRequest->created_at,
        ];
    }

    public function plan()
    {
        if ($this->hasRecentPurchaseRequest()) {
            $data = $this->getRecentPurchaseRequest();
            $data['requestDescription'] = 'Hace poco has solicitado la compra de un plan y aún no se ha procesado. Por favor, espera a que se complete la transacción antes de realizar otra compra.';
            return view('pending-request', $data);
        }

        $plans = Plan::orderBy('price')->get();

        $packs = DownloadPack::where('active', true)->orderBy('price')->get();

        $bns = Banner::where('active', true)->get();
        $banners = [];

        if ($bns->count() > 0) {
            foreach ($bns as $bn) {
                $banner = ['image' => Storage::disk('s3')->url($bn->path ?? ''), 'isVideo' => $bn->isVideo];
                array_push($banners, $banner);
            }
        } else {
            $banners = [['image' => asset('assets/img/hero-base.jpeg')]];
        }

        $activePlan = auth()->check() && auth()->user()->hasActivePlan() ? auth()->user()->getActivePlan() : null;

        $index = 7;

        return view('plans', compact('index', 'plans', 'packs', 'banners', 'activePlan'));
    }

    public function djs()
    {
        $djs = User::whereHas('files', function ($q) {
            $q->section(SectionEnum::MAIN->value);
        })->get();

        $djs->transform(function ($dj) {
            return [
                'id' => (int) $dj->id,
                'name' => $dj->name,
                'img' => $dj->photo ?? config('app.logo_alter'),
                'downloads' => $dj->files()->sum('download_count'),
                'uploads' => $dj->files()->count(),
                'followers' => $dj->followers->count(),
                'rating' => $dj->reviews->count() > 0 ? $dj->reviews->sum('rating') / $dj->reviews->count() : 0,
                'route' => route('dj', str_replace(' ', '_', $dj->name)),
            ];
        });

        $bns = Banner::where('active', true)->get();
        $banners = [];

        if ($bns->count() > 0) {
            foreach ($bns as $bn) {
                $banner = ['image' => Storage::disk('s3')->url($bn->path ?? ''), 'isVideo' => $bn->isVideo];
                array_push($banners, $banner);
            }
        } else {
            $banners = [['image' => asset('assets/img/hero-base.jpeg')]];
        }

        $index = 1;

        return view('djs-alt', compact('index', 'djs', 'banners'));
    }

    public function dj($name)
    {
        $dj = User::where('name', 'like', str_replace('_', ' ', $name))->with('files')->first();

        $index = 1;

        $isFollow = false;
        $isNtf = false;

        if (auth()->check() && auth()->user()->hasActivePlan()) {
            $follow = Follow::where('follower_id', auth()->user()->id)->where('follow_id', $dj->id)->first();
            $ntf = UserNotification::where('user_id', auth()->user()->id)->where('dj_id', $dj->id)->first();
            if ($follow) {
                $isFollow = true;
            }
            if ($ntf) {
                $isNtf = true;
            }
        }

        $review = auth()->check() ? \App\Models\Review::where('user_id', auth()->user()->id)->where('dj_id', $dj->id)->first() : null;

        return view('dj-profile', compact('index', 'dj', 'isFollow', 'isNtf', 'review'));
    }

    public function sendContactForm(Request $request)
    {

        $name = $request->fullname ?? 'Anónimo';
        $email = $request->email ?? 'Desconocido';
        $message = $request->message ?? 'Mensaje vacío';

        try {
            $admins = User::where('role', 'admin')->get();

            foreach ($admins as $admin) {
                $admin->notify(new ContactNotification($name, $email, $message));
            }
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Se ha enviado el formulario exitosamente, el personal de soporte se pondra en contacto con usted.');
    }

    public function remixes(Request $request)
    {
        /*
        * PARAMETROS DE FILTRADO
        */
        $filtredTitle = request()->get('title') ?? '';
        $filtredArtist = request()->get('artist') != 'all' ? request()->get('artist') : null;
        $filtredBPM = request()->get('bpm') != 'all' ? request()->get('bpm') : null;
        $filtredGenre = request()->get('genre') != 'all' ? request()->get('genre') : null;
        $filtredKey = request()->get('key') != 'all' ? request()->get('key') : null;
        $filtredOrder = request()->get('order') ?? null;

        /*
        * VARIABLE PARA UNIFICAR LOS RESULTADOS DE REMIXES Y SOUNDS
        */
        $data = [];

        /*
        * BUSCAR LOS REMIXES
        */
        $tracks = File::audios()
            ->where('status', 'active')
            ->where('isExclusive', false)
            ->whereJsonContains('sections', SectionEnum::MAIN->value)->get();

        /*
        * BUSCAR LOS SOUNDS
        */

        $sounds = PlayListItem::all();

        /**
         * UNIFACR LOS REMIXES Y SOUNDS EN UN MISMO ARRAY
         */

        foreach ($tracks as $file) {
            $zips = ['zip', 'rar', '7z'];
            $vids = ['mp4', 'avi', 'mov', 'wmv', 'mkv'];
            $auds =  ['mp3', 'wav', 'ogg', 'm4a', 'flac'];
            $ext = pathinfo($file->original_file, PATHINFO_EXTENSION);
            $flag = array_search($ext, $zips) !== false ? 'pack' : (array_search($ext, $vids) !== false ? 'video' : (array_search($ext, $auds) !== false ? 'audio' : 'other'));
            $data[] = [
                'id' => (string) 'rmx' . $file->id . '' . $file->user?->id,
                'artist' => $file->user?->name ?? 'Desconocido',
                'title' => $file->name,
                'flag' => $flag,
                'cover' => $file->getPosterUrl() ?? $file->user->photo ?? config('app.logo_alter'),
                'bpm' => $file->bpm,
                'key' => $file->musical_note ?? '7A',
                'genre' => $file->categories->pluck('name')->toArray() ?? ['CubanPool'],
                'price' => $file->price,
                'url' => Storage::disk('s3')->url($file->file),
                'isNew' => Carbon::parse($file->created_at)->isCurrentDay(),
                'downloads' => $file->download_count,
                'canBeDownload' => $file->canBeDownload(),
                'downloadLink' => $file->canBeDownload() ? route('file.download', $file->id) : null,
                'addToCart' => route('file.add.cart', $file->id),
                'created_at' => $file->created_at,
            ];
        }

        foreach ($sounds as $sound) {
            $ext = pathinfo($sound->file_path, PATHINFO_EXTENSION);
            $data[] = [
                'id' => (string) 'snd' . $sound->id . '' . $sound->playlist?->id,
                'artist' => $sound->playlist?->user?->name ?? 'Desconocido',
                'title' => $sound->title,
                'flag' => 'audio',
                'cover' => $sound->getCoverUrl() ?? config('app.logo_alter'),
                'bpm' => '',
                'key' => '',
                'genre' => ['Playlist', $sound->playlist?->name],
                'price' => $sound->price,
                'url' => $sound->getFileUrl(),
                'isNew' => Carbon::parse($sound->created_at)->isCurrentDay(),
                'downloads' => $sound->downloads->count(),
                'canBeDownload' => $sound->playlist->canBeDownload(),
                'downloadLink' => $sound->playlist->canBeDownload() ? route('playlist.download_item', [str_replace(' ', '_', $sound->playlist->name), $sound->id]) : null,
                'addToCart' => route('playlist.add.item.cart', [str_replace(' ', '_', $sound->playlist->name), $sound->id]),
                'created_at' => $sound->created_at,
            ];
        }


        /*
        * FILTRAR LOS TRACKS
        */

        $filtreds = collect($data);

        if ($filtredTitle) {
            $filtreds = $filtreds->where('title', 'like', '%' . $filtredTitle . '%');
        }

        if ($filtredArtist) {
            $artistName = str_replace('_', ' ', $filtredArtist);
            $filtreds = $filtreds->where('artist', $artistName);
        }

        if ($filtredBPM) {
            switch ($filtredBPM) {
                case 'variable':
                    $filtreds = $filtreds->filter(function ($item) {
                        $bpms = $item['bpm'];
                        $nums = preg_match_all('/\d+/', $bpms);
                        return $nums > 1;
                    });
                    break;

                case '-100':
                    $filtreds = $filtreds->filter(function ($item) {
                        preg_match('/(\d+)$/', $item['bpm'], $matches);
                        return isset($matches[1]) && intval($matches[1]) < 100;
                    });
                    break;

                case '100-130':
                    $filtreds = $filtreds->filter(function ($item) {
                        preg_match('/(\d+)$/', $item['bpm'], $matches);
                        return isset($matches[1]) && intval($matches[1]) > 99 && intval($matches[1]) < 130;
                    });
                    break;

                case '130-150':
                    $filtreds = $filtreds->filter(function ($item) {
                        preg_match('/(\d+)$/', $item['bpm'], $matches);
                        return isset($matches[1]) && intval($matches[1]) > 129 && intval($matches[1]) < 151;
                    });
                    break;

                case '+150':
                    $filtreds = $filtreds->filter(function ($item) {
                        preg_match('/(\d+)$/', $item['bpm'], $matches);
                        return isset($matches[1]) && intval($matches[1]) > 150;
                    });
                    break;

                default:
                    # code...
                    break;
            }
        }

        if ($filtredKey) {
            $filtreds = $filtreds->where('musical_note', $filtredKey);
        }

        if ($filtredGenre) {
            $genreName = str_replace('_', ' ', $filtredGenre);
            $filtreds = $filtreds->filter(function ($item) use ($genreName) {
                return in_array($genreName, $item['genre']);
            })->values();
        }

        if ($filtredOrder && $filtredOrder === 'most_donwload') {
            $filtreds = $filtreds->sortByDesc('downloads');
        } else {
            $filtreds = $filtreds->sortByDesc('created_at');
        }

        /**
         * PREPARAR PARA LA PAGINACION
         */

        $perPage = 10;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();

        $items = $filtreds->slice(($currentPage - 1) * $perPage, $perPage)->values();

        $tracks = new LengthAwarePaginator(
            $items,
            $filtreds->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );


        /**
         * DATOS EXTRAS
         */

        $artists = User::whereHas('files', function ($q) {
            $q->audios()->where('status', 'active')
                ->whereJsonContains('sections', SectionEnum::MAIN->value);
        })->get();

        $genres = Category::whereHas('files', function ($q) {
            $q->audios()->where('status', 'active')
                ->whereJsonContains('sections', SectionEnum::MAIN->value);
        })->orderBy('name')->get();

        $extras = File::audios()
            ->where('status', 'active')
            ->where('isExclusive', true)
            ->whereJsonContains('sections', SectionEnum::MAIN->value)
            ->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()])
            ->take(6)->get();

        if ($extras->count() === 0) {
            $extras = File::audios()
                ->where('status', 'active')
                ->where('isExclusive', true)
                ->whereJsonContains('sections', SectionEnum::MAIN->value)
                ->orderBy('created_at', 'desc')
                ->take(6)->get();
        }

        $extras->transform(function ($file) {
            $zips = ['zip', 'rar', '7z'];
            $vids = ['mp4', 'avi', 'mov', 'wmv', 'mkv'];
            $auds =  ['mp3', 'wav', 'ogg', 'm4a', 'flac'];
            $ext = pathinfo($file->original_file, PATHINFO_EXTENSION);
            $flag = array_search($ext, $zips) !== false ? 'pack' : (array_search($ext, $vids) !== false ? 'video' : (array_search($ext, $auds) !== false ? 'audio' : 'other'));
            return [
                'id' => (string) $file->id,
                'artist' => $file->user?->name ?? 'Desconocido',
                'title' => $file->name,
                'flag' => $flag,
                'cover' => $file->getPosterUrl() ?? $file->user->photo ?? config('app.logo_alter'),
                'bpm' => $file->bpm,
                'key' => $file->musical_note ?? '7A',
                'genre' => $file->categories->pluck('name')->toArray() ?? ['DESCONOCIDO'],
                'price' => $file->price,
                'url' => Storage::disk('s3')->url($file->file),
                'isNew' => Carbon::parse($file->created_at)->isCurrentDay(),
                'downloads' => $file->download_count,
                'canBeDownload' => $file->canBeDownload(),
                'downloadLink' => $file->canBeDownload() ? route('file.download', $file->id) : null,
                'addToCart' => route('file.add.cart', $file->id),
            ];
        });

        $bns = Banner::where('active', true)->get();
        $banners = [];

        if ($bns->count() > 0) {
            foreach ($bns as $bn) {
                $banner = ['image' => Storage::disk('s3')->url($bn->path ?? ''), 'isVideo' => $bn->isVideo];
                array_push($banners, $banner);
            }
        } else {
            $banners = [['image' => asset('assets/img/hero-base.jpeg')]];
        }

        $index = 2;

        $metadata = [
            'title' => 'Remixes para DJs en alta calidad',
            'description' => 'Descarga los últimos remixes para DJs en alta calidad. Escucha un adelanto y llévalos directo a tu set.',
            'subtitle' => 'Remixes',
            'heroDescription' => '',
            'heroLinkText' => null,
            'heroLinkAddress' => null,
        ];

        return view('music-catalog-alt', compact('index', 'tracks', 'artists', 'genres', 'extras', 'banners', 'metadata'));
    }

    public function mixes(Request $request)
    {
        $tracks = File::audios()
            ->where('status', 'active')
            ->where('isExclusive', false)
            ->whereJsonContains('sections', SectionEnum::MAIN->value)
            ->whereHas('categories',  function ($q) {
                $q->where('name',  'mix');
            });

        $extras = File::audios()
            ->where('status', 'active')
            ->where('isExclusive', true)
            ->whereJsonContains('sections', SectionEnum::MAIN->value)
            ->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()])
            ->take(6)->get();

        if ($extras->count() === 0) {
            $extras = File::audios()
                ->where('status', 'active')
                ->where('isExclusive', true)
                ->whereJsonContains('sections', SectionEnum::MAIN->value)
                ->orderBy('created_at', 'desc')
                ->take(6)->get();
        }

        $extras->transform(function ($file) {
            $zips = ['zip', 'rar', '7z'];
            $vids = ['mp4', 'avi', 'mov', 'wmv', 'mkv'];
            $auds =  ['mp3', 'wav', 'ogg', 'm4a', 'flac'];
            $ext = pathinfo($file->original_file, PATHINFO_EXTENSION);
            $flag = array_search($ext, $zips) !== false ? 'pack' : (array_search($ext, $vids) !== false ? 'video' : (array_search($ext, $auds) !== false ? 'audio' : 'other'));
            return [
                'id' => (string) $file->id,
                'artist' => $file->user?->name ?? 'Desconocido',
                'title' => $file->name,
                'flag' => $flag,
                'cover' => $file->getPosterUrl() ?? $file->user->photo ?? config('app.logo_alter'),
                'bpm' => $file->bpm,
                'key' => $file->musical_note ?? '7A',
                'genre' => $file->categories->pluck('name')->toArray() ?? ['DESCONOCIDO'],
                'price' => $file->price,
                'url' => Storage::disk('s3')->url($file->file),
                'isNew' => Carbon::parse($file->created_at)->isCurrentDay(),
                'downloads' => $file->download_count,
                'canBeDownload' => $file->canBeDownload(),
                'downloadLink' => $file->canBeDownload() ? route('file.download', $file->id) : null,
                'addToCart' => route('file.add.cart', $file->id),
            ];
        });

        $tracks = $tracks->orderBy('created_at', 'desc')->get();

        $tracks->transform(function ($file) {
            $zips = ['zip', 'rar', '7z'];
            $vids = ['mp4', 'avi', 'mov', 'wmv', 'mkv'];
            $auds =  ['mp3', 'wav', 'ogg', 'm4a', 'flac'];
            $ext = pathinfo($file->original_file, PATHINFO_EXTENSION);
            $flag = array_search($ext, $zips) !== false ? 'pack' : (array_search($ext, $vids) !== false ? 'video' : (array_search($ext, $auds) !== false ? 'audio' : 'other'));
            return [
                'id' => (string) $file->id,
                'artist' => $file->user?->name ?? 'Desconocido',
                'title' => $file->name,
                'flag' => $flag,
                'cover' => $file->getPosterUrl() ?? $file->user->photo ?? config('app.logo_alter'),
                'bpm' => $file->bpm,
                'key' => $file->musical_note ?? '7A',
                'genre' => $file->categories->pluck('name')->toArray() ?? ['CubanPool'],
                'price' => $file->price,
                'url' => Storage::disk('s3')->url($file->file),
                'isNew' => Carbon::parse($file->created_at)->isCurrentDay(),
                'downloads' => $file->download_count,
                'canBeDownload' => $file->canBeDownload(),
                'downloadLink' => $file->canBeDownload() ? route('file.download', $file->id) : null,
                'addToCart' => route('file.add.cart', $file->id),
            ];
        });

        $artists = User::whereHas('files', function ($q) {
            $q->audios()->where('status', 'active')
                ->whereJsonContains('sections', SectionEnum::MAIN->value)
                ->whereHas('categories',  function ($q) {
                    $q->where('name',  'mix');
                });
        })->get();

        $genres = Category::whereHas('files', function ($q) {
            $q->audios()->where('status', 'active')
                ->whereJsonContains('sections', SectionEnum::MAIN->value)
                ->whereHas('categories',  function ($q) {
                    $q->where('name',  'mix');
                });
        })->orderBy('name')->get();

        $bns = Banner::where('active', true)->get();
        $banners = [];

        if ($bns->count() > 0) {
            foreach ($bns as $bn) {
                $banner = ['image' => Storage::disk('s3')->url($bn->path ?? ''), 'isVideo' => $bn->isVideo];
                array_push($banners, $banner);
            }
        } else {
            $banners = [['image' => asset('assets/img/hero-base.jpeg')]];
        }

        $index = 10;

        $metadata = [
            'title' => 'Mixes y sesiones para DJs',
            'subtitle' => 'Mixes',
            'description' => 'Escucha y descarga mixes y sesiones completas de DJs. Novedades constantes, listas para tus eventos y entrenamientos.',
            'heroDescription' => '',
            'heroLinkText' => null,
            'heroLinkAddress' => null,
        ];

        return view('music-catalog', compact('index', 'tracks', 'artists', 'genres', 'extras', 'banners', 'metadata'));
    }

    public function exclusives(Request $request)
    {
        $tracks = File::audios()
            ->where('status', 'active')
            ->where('isExclusive', true)
            ->whereJsonContains('sections', SectionEnum::MAIN->value);

        $extras = [];

        $tracks = $tracks->orderBy('created_at', 'desc')->get();

        $tracks->transform(function ($file) {
            $zips = ['zip', 'rar', '7z'];
            $vids = ['mp4', 'avi', 'mov', 'wmv', 'mkv'];
            $auds =  ['mp3', 'wav', 'ogg', 'm4a', 'flac'];
            $ext = pathinfo($file->original_file, PATHINFO_EXTENSION);
            $flag = array_search($ext, $zips) !== false ? 'pack' : (array_search($ext, $vids) !== false ? 'video' : (array_search($ext, $auds) !== false ? 'audio' : 'other'));
            return [
                'id' => (string) $file->id,
                'artist' => $file->user?->name ?? 'Desconocido',
                'title' => $file->name,
                'flag' => $flag,
                'cover' => $file->getPosterUrl() ?? $file->user->photo ?? config('app.logo_alter'),
                'bpm' => $file->bpm,
                'key' => $file->musical_note ?? '7A',
                'genre' => $file->categories->pluck('name')->toArray() ?? ['CubanPool'],
                'price' => $file->price,
                'url' => Storage::disk('s3')->url($file->file),
                'isNew' => Carbon::parse($file->created_at)->isCurrentDay(),
                'downloads' => $file->download_count,
                'canBeDownload' => $file->canBeDownload(),
                'downloadLink' => $file->canBeDownload() ? route('file.download', $file->id) : null,
                'addToCart' => route('file.add.cart', $file->id),
            ];
        });

        $artists = User::whereHas('files', function ($q) {
            $q->audios()->where('status', 'active')
                ->where('isExclusive', true)
                ->whereJsonContains('sections', SectionEnum::MAIN->value);
        })->get();

        $genres = Category::whereHas('files', function ($q) {
            $q->audios()->where('status', 'active')
                ->where('isExclusive', true)
                ->whereJsonContains('sections', SectionEnum::MAIN->value);
        })->orderBy('name')->get();

        $bns = Banner::where('active', true)->get();
        $banners = [];

        if ($bns->count() > 0) {
            foreach ($bns as $bn) {
                $banner = ['image' => Storage::disk('s3')->url($bn->path ?? ''), 'isVideo' => $bn->isVideo];
                array_push($banners, $banner);
            }
        } else {
            $banners = [['image' => asset('assets/img/hero-base.jpeg')]];
        }

        $index = 8;

        $metadata = [
            'title' => 'Contenido exclusivo para DJs',
            'subtitle' => 'Exclusivos',
            'description' => 'Accede a remixes y música exclusiva que no encontrarás en otro lugar. Descargas en alta calidad para tus sets.',
            'heroDescription' => '',
            'heroLinkText' => null,
            'heroLinkAddress' => null,
        ];

        return view('music-catalog', compact('index', 'tracks', 'artists', 'genres', 'extras', 'banners', 'metadata'));
    }

    public function videos(Request $request)
    {
        $tracks = File::videos()
            ->where('status', 'active')
            ->where('isExclusive', false)
            ->whereJsonContains('sections', SectionEnum::MAIN->value);

        $extras = File::videos()
            ->where('status', 'active')
            ->where('isExclusive', true)
            ->whereJsonContains('sections', SectionEnum::MAIN->value)
            ->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()])
            ->take(6)->get();

        if ($extras->count() === 0) {
            $extras = File::videos()
                ->where('status', 'active')
                ->where('isExclusive', true)
                ->whereJsonContains('sections', SectionEnum::MAIN->value)
                ->orderBy('created_at', 'desc')
                ->take(6)->get();
        }

        $extras->transform(function ($file) {
            $zips = ['zip', 'rar', '7z'];
            $vids = ['mp4', 'avi', 'mov', 'wmv', 'mkv'];
            $auds =  ['mp3', 'wav', 'ogg', 'm4a', 'flac'];
            $ext = pathinfo($file->original_file, PATHINFO_EXTENSION);
            $flag = array_search($ext, $zips) !== false ? 'pack' : (array_search($ext, $vids) !== false ? 'video' : (array_search($ext, $auds) !== false ? 'audio' : 'other'));
            return [
                'id' => (string) $file->id,
                'artist' => $file->user?->name ?? 'Desconocido',
                'title' => $file->name,
                'flag' => $flag,
                'cover' => $file->getPosterUrl() ?? $file->user->photo ?? config('app.logo_alter'),
                'bpm' => $file->bpm,
                'key' => $file->musical_note ?? '7A',
                'genre' => $file->categories->pluck('name')->toArray() ?? ['DESCONOCIDO'],
                'price' => $file->price,
                'url' => Storage::disk('s3')->url($file->file),
                'isNew' => Carbon::parse($file->created_at)->isCurrentDay(),
                'downloads' => $file->download_count,
                'canBeDownload' => $file->canBeDownload(),
                'downloadLink' => $file->canBeDownload() ? route('file.download', $file->id) : null,
                'addToCart' => route('file.add.cart', $file->id),
            ];
        });

        $tracks = $tracks->orderBy('created_at', 'desc')->get();

        $tracks->transform(function ($file) {
            $zips = ['zip', 'rar', '7z'];
            $vids = ['mp4', 'avi', 'mov', 'wmv', 'mkv'];
            $auds =  ['mp3', 'wav', 'ogg', 'm4a', 'flac'];
            $ext = pathinfo($file->original_file, PATHINFO_EXTENSION);
            $flag = array_search($ext, $zips) !== false ? 'pack' : (array_search($ext, $vids) !== false ? 'video' : (array_search($ext, $auds) !== false ? 'audio' : 'other'));
            return [
                'id' => (string) $file->id,
                'artist' => $file->user?->name ?? 'Desconocido',
                'title' => $file->name,
                'flag' => $flag,
                'cover' => $file->getPosterUrl() ?? $file->user->photo ?? config('app.logo_alter'),
                'bpm' => $file->bpm,
                'key' => $file->musical_note ?? '7A',
                'genre' => $file->categories->pluck('name')->toArray() ?? ['CubanPool'],
                'price' => $file->price,
                'url' => Storage::disk('s3')->url($file->file),
                'isNew' => Carbon::parse($file->created_at)->isCurrentDay(),
                'downloads' => $file->download_count,
                'canBeDownload' => $file->canBeDownload(),
                'downloadLink' => $file->canBeDownload() ? route('file.download', $file->id) : null,
                'addToCart' => route('file.add.cart', $file->id),
            ];
        });

        $artists = User::whereHas('files', function ($q) {
            $q->videos()->where('status', 'active')
                ->whereJsonContains('sections', SectionEnum::MAIN->value);
        })->get();

        $genres = Category::whereHas('files', function ($q) {
            $q->videos()->where('status', 'active')
                ->whereJsonContains('sections', SectionEnum::MAIN->value);
        })->orderBy('name')->get();

        $bns = Banner::where('active', true)->get();
        $banners = [];

        if ($bns->count() > 0) {
            foreach ($bns as $bn) {
                $banner = ['image' => Storage::disk('s3')->url($bn->path ?? ''), 'isVideo' => $bn->isVideo];
                array_push($banners, $banner);
            }
        } else {
            $banners = [['image' => asset('assets/img/hero-base.jpeg')]];
        }

        $index = 3;

        $metadata = [
            'title' => 'Videos musicales y video remixes',
            'subtitle' => 'Videos',
            'description' => 'Mira y descarga videos musicales y video remixes para DJs. Contenido listo para tus pantallas, eventos y sets en vivo.',
            'heroDescription' => '',
            'heroLinkText' => null,
            'heroLinkAddress' => null,
        ];

        return view('music-catalog', compact('index', 'tracks', 'artists', 'genres', 'extras', 'banners', 'metadata'));
    }

    public function cart(Request $request)
    {
        if ($this->hasRecentPurchaseRequest()) {
            $data = $this->getRecentPurchaseRequest();
            $data['requestDescription'] = 'Hace poco has solicitado la compra de un carrito y aún no se ha procesado. Por favor, espera a que se complete la transacción antes de realizar otra compra.';
            return view('pending-request', $data);
        }

        $index = 999;

        $cart = Cart::get_current_cart();

        $aviablePaymentMethods = AviablePaymentMethod::firstOrCreate([]);

        $isStripeEnabled = $aviablePaymentMethods->stripe;

        $isPaypalEnabled = $aviablePaymentMethods->paypal;

        return view('cart', compact('index', 'cart', 'isStripeEnabled', 'isPaypalEnabled'));
    }

    public function legal()
    {
        $index = 999;

        $legalTexts = \App\Models\LegalText::first();

        $title = 'Aviso Legal';

        $text = $legalTexts?->legal ?? 'No se ha proporcionado un aviso legal.';

        return view('legal', compact('index', 'title', 'text'));
    }

    public function privacy()
    {
        $index = 999;

        $legalTexts = \App\Models\LegalText::first();

        $title = 'Política de Privacidad';

        $text = $legalTexts?->privacy ?? 'No se ha proporcionado una política de privacidad.';

        return view('legal', compact('index', 'title', 'text'));
    }

    public function cookies()
    {
        $index = 999;

        $legalTexts = \App\Models\LegalText::first();

        $title = 'Política de Cookies';

        $text = $legalTexts?->cookies ?? 'No se ha proporcionado una política de cookies.';

        return view('legal', compact('index', 'title', 'text'));
    }

    public function terms()
    {
        $index = 999;

        $legalTexts = \App\Models\LegalText::first();

        $title = 'Términos y Condiciones';

        $text = $legalTexts?->terms ?? 'No se han proporcionado términos y condiciones.';

        return view('legal', compact('index', 'title', 'text'));
    }

    public function ntfs()
    {

        $index = 999;

        $notifications = auth()->user()->notifications()->orderBy('created_at', 'desc')->get();

        $prefers = auth()->user()->ntfs_prefs;
        if (!$prefers) {
            $prefers = new NotificationSettings();
            $prefers->user_id = auth()->user()->id;
            $prefers->save();
        }

        return view('notification-center', compact('index', 'notifications', 'prefers'));
    }


    public function ntfs_setting_update(Request $request)
    {

        $index = 999;

        $prefers = auth()->user()->ntfs_prefs;

        if (!$prefers) {
            $prefers = new NotificationSettings();
            $prefers->user_id = auth()->user()->id;
            $prefers->save();
        }

        $prefers->update([
            'new_remixes' => $request->new_remixes ? true : false,
            'new_playlists' => $request->new_playlists ? true : false,
            'new_followers' => $request->new_followers ? true : false,
            'promos' => $request->promos ? true : false,
        ]);

        return redirect()->back()->with('success', 'Preferencias actualizadas correctamente');
    }

    public function remixes_optimized(Request $request)
    {
        /*
        * PARAMETROS DE FILTRADO
        */
        $filtredTitle  = trim((string) $request->query('title', ''));
        $filtredArtist = $this->filterValue($request, 'artist');
        $filtredBPM    = $this->filterValue($request, 'bpm');
        $filtredGenre  = $this->filterValue($request, 'genre');
        $filtredKey    = $this->filterValue($request, 'key');
        $filtredOrder  = $request->query('order');

        $artistName = $filtredArtist ? str_replace('_', ' ', $filtredArtist) : null;
        $genreName  = $filtredGenre ? str_replace('_', ' ', $filtredGenre) : null;

        /*
        * PASO 1: CONSULTAS LIVIANAS (solo columnas necesarias, filtros en la BD)
        */
        $visibleRemixes = fn () => File::audios()
            ->where('status', 'active')
            ->where('isExclusive', false)
            ->whereJsonContains('sections', SectionEnum::MAIN->value);

        $filesQuery = $visibleRemixes()->select('id', 'bpm', 'created_at', 'download_count');

        if ($filtredTitle !== '') {
            $filesQuery->where('name', 'like', '%' . $filtredTitle . '%');
        }
        if ($artistName) {
            $filesQuery->whereHas('user', fn($q) => $q->where('name', $artistName));
        }
        if ($filtredKey) {
            $filesQuery->where('musical_note', $filtredKey);
        }
        if ($genreName) {
            $filesQuery->whereHas('categories', fn($q) => $q->where('name', $genreName));
        }

        $rows = $filesQuery->get()
            ->filter(fn($f) => $this->matchesBpm($f->bpm, $filtredBPM))
            ->map(fn($f) => [
                'type'       => 'rmx',
                'id'         => $f->id,
                'downloads'  => (int) $f->download_count,
                'created_at' => $f->created_at?->timestamp ?? 0,
            ]);

        // Los sounds no tienen bpm ni key: si se filtra por eso, quedan fuera (igual que antes)
        if (!$filtredBPM && !$filtredKey) {
            $soundsQuery = PlayListItem::query()
                ->select('id', 'play_list_id', 'file_path', 'created_at')
                ->withCount('downloads')
                ->where(function ($q) use ($visibleRemixes) {
                    $q->whereNull('file_path')
                    ->orWhereNotIn('file_path',
                        $visibleRemixes()->select('original_file')->whereNotNull('original_file')
                    );
                });

            if ($filtredTitle !== '') {
                $soundsQuery->where('title', 'like', '%' . $filtredTitle . '%');
            }
            if ($artistName) {
                $soundsQuery->whereHas('playlist.user', fn($q) => $q->where('name', $artistName));
            }
            if ($genreName && $genreName !== 'Playlist') {
                $soundsQuery->whereHas('playlist', fn($q) => $q->where('name', $genreName));
            }

            $rows = $rows->concat(
                $soundsQuery->get()->map(fn($s) => [
                    'type'       => 'snd',
                    'id'         => $s->id,
                    'downloads'  => (int) $s->downloads_count,
                    'created_at' => $s->created_at?->timestamp ?? 0,
                ])
            );
        }

        /*
        * PASO 2: ORDENAR Y PAGINAR SOBRE LAS FILAS LIVIANAS
        */
        $rows = ($filtredOrder === 'most_donwload')
            ? $rows->sortByDesc('downloads')
            : $rows->sortByDesc('created_at');

        $perPage     = 10;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $pageRows    = $rows->slice(($currentPage - 1) * $perPage, $perPage)->values();

        /*
        * PASO 3: CARGAR SOLO LOS 10 REGISTROS DE LA PAGINA (con eager loading)
        */
        $files = File::with(['user', 'categories'])
            ->whereIn('id', $pageRows->where('type', 'rmx')->pluck('id'))
            ->get()->keyBy('id');

        $sounds = PlayListItem::with(['playlist.user'])
            ->withCount('downloads')
            ->whereIn('id', $pageRows->where('type', 'snd')->pluck('id'))
            ->get()->keyBy('id');

        $items = $pageRows->map(function ($row) use ($files, $sounds) {
            return $row['type'] === 'rmx'
                ? ($files->has($row['id']) ? $this->mapFile($files[$row['id']], true) : null)
                : ($sounds->has($row['id']) ? $this->mapSound($sounds[$row['id']]) : null);
        })->filter()->values();

        $tracks = new LengthAwarePaginator($items, $rows->count(), $perPage, $currentPage, [
            'path'  => $request->url(),
            'query' => $request->query(),
        ]);

        /*
        * DATOS EXTRAS (artistas, generos y banners cacheados)
        */
        $artists = Cache::remember('remixes:artists', now()->addMinutes(10), function () {
            return User::whereHas('files', function ($q) {
                $q->audios()->where('status', 'active')
                    ->whereJsonContains('sections', SectionEnum::MAIN->value);
            })->get();
        });

        $genres = Cache::remember('remixes:genres', now()->addMinutes(10), function () {
            return Category::whereHas('files', function ($q) {
                $q->audios()->where('status', 'active')
                    ->whereJsonContains('sections', SectionEnum::MAIN->value);
            })->orderBy('name')->get();
        });

        $extrasBase = fn() => File::audios()
            ->with(['user', 'categories'])
            ->where('status', 'active')
            ->where('isExclusive', true)
            ->whereJsonContains('sections', SectionEnum::MAIN->value);

        // No se cachea: canBeDownload() puede depender del usuario autenticado
        $extras = $extrasBase()
            ->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])
            ->take(6)->get();

        if ($extras->isEmpty()) {
            $extras = $extrasBase()->orderBy('created_at', 'desc')->take(6)->get();
        }

        $extras = $extras->map(fn($f) => $this->mapFile($f, false));

        $banners = Cache::remember('remixes:banners', now()->addMinutes(10), function () {
            $bns = Banner::where('active', true)->get();

            if ($bns->isEmpty()) {
                return [['image' => asset('assets/img/hero-base.jpeg')]];
            }

            return $bns->map(fn($bn) => [
                'image'   => Storage::disk('s3')->url($bn->path ?? ''),
                'isVideo' => $bn->isVideo,
            ])->all();
        });

        $index = 2;

        $metadata = [
            'title'           => 'Remixes para DJs en alta calidad',
            'description'     => 'Descarga los últimos remixes para DJs en alta calidad. Escucha un adelanto y llévalos directo a tu set.',
            'subtitle'        => 'Remixes',
            'heroDescription' => '',
            'heroLinkText'    => null,
            'heroLinkAddress' => null,
        ];

        return view('music-catalog-alt', compact('index', 'tracks', 'artists', 'genres', 'extras', 'banners', 'metadata'));
    }

    /* ------------------------------------------------------------------
    * HELPERS (private methods del mismo Controller)
    * ------------------------------------------------------------------ */

    private function filterValue(Request $request, string $name): ?string
    {
        $value = $request->query($name);
        return ($value === null || $value === '' || $value === 'all') ? null : (string) $value;
    }

    private function matchesBpm($bpm, ?string $filter): bool
    {
        if (!$filter) {
            return true;
        }

        $bpm = (string) $bpm;

        if ($filter === 'variable') {
            return preg_match_all('/\d+/', $bpm) > 1;
        }

        if (!preg_match('/(\d+)$/', $bpm, $m)) {
            return false;
        }

        $n = (int) $m[1];

        return match ($filter) {
            '-100'    => $n < 100,
            '100-130' => $n > 99 && $n < 130,
            '130-150' => $n > 129 && $n < 151,
            '+150'    => $n > 150,
            default   => true,
        };
    }

    private function mapFile(File $file, bool $prefixedId): array
    {
        $ext  = pathinfo($file->original_file, PATHINFO_EXTENSION);
        $flag = match (true) {
            in_array($ext, ['zip', 'rar', '7z'], true)                  => 'pack',
            in_array($ext, ['mp4', 'avi', 'mov', 'wmv', 'mkv'], true)   => 'video',
            in_array($ext, ['mp3', 'wav', 'ogg', 'm4a', 'flac'], true)  => 'audio',
            default                                                     => 'other',
        };

        $canDownload = $file->canBeDownload(); // se evalua una sola vez

        $data = [
            'id'            => $prefixedId ? 'rmx' . $file->id . ($file->user?->id ?? '') : (string) $file->id,
            'artist'        => $file->user?->name ?? 'Desconocido',
            'title'         => $file->name,
            'flag'          => $flag,
            'cover'         => $file->getPosterUrl() ?? $file->user?->photo ?? config('app.logo_alter'),
            'bpm'           => $file->bpm,
            'key'           => $file->musical_note ?? '7A',
            'genre'         => $file->categories->pluck('name')->toArray(),
            'price'         => $file->price,
            'url'           => Storage::disk('s3')->url($file->file),
            'isNew'         => $file->created_at?->isToday() ?? false,
            'downloads'     => $file->download_count,
            'canBeDownload' => $canDownload,
            'downloadLink'  => $canDownload ? route('file.download', $file->id) : null,
            'addToCart'     => route('file.add.cart', $file->id),
        ];

        if ($prefixedId) {
            $data['created_at'] = $file->created_at;
        }

        return $data;
    }

    private function mapSound(PlayListItem $sound): array
    {
        $playlist    = $sound->playlist;
        $playlistUrl = str_replace(' ', '_', $playlist->name);
        $canDownload = $playlist->canBeDownload();

        return [
            'id'            => 'snd' . $sound->id . ($playlist->id ?? ''),
            'artist'        => $playlist->user?->name ?? 'Desconocido',
            'title'         => $sound->title,
            'flag'          => 'audio',
            'cover'         => $sound->getCoverUrl() ?? config('app.logo_alter'),
            'bpm'           => '',
            'key'           => '',
            'genre'         => ['Playlist', $playlist->name],
            'price'         => $sound->price,
            'url'           => $sound->getFileUrl(),
            'isNew'         => $sound->created_at?->isToday() ?? false,
            'downloads'     => $sound->downloads_count,
            'canBeDownload' => $canDownload,
            'downloadLink'  => $canDownload ? route('playlist.download_item', [$playlistUrl, $sound->id]) : null,
            'addToCart'     => route('playlist.add.item.cart', [$playlistUrl, $sound->id]),
            'created_at'    => $sound->created_at,
        ];
    }
}
