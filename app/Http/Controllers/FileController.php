<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Download;
use App\Models\File;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PlayList;
use App\Models\PlayListItem;
use App\Models\User;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Stripe\Stripe;
use Stripe\Checkout\Session as StripeSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Stripe\Subscription;

class FileController extends Controller
{
    public function info(Request $request, string $name)
    {

        $formatName = str_replace('_', ' ', $name);

        $file = File::where('name', $formatName)->first();

        if (!$file) {
            return abort(404);
        }

        $item = [
            'name' => $file->name,
            'poster' => $file->getPosterUrl(),
            'artist' => $file->user?->name,
            'description' => null,
            'bpm' => $file->bpm,
            'note' => $file->musical_note,
            'date' => $file->created_at->format('d/m/Y'),
            'price' => $file->price,
            'categories' => $file->categories->pluck('name')->toArray(),
            'intro' => $file->intro(),
            'size' => $file->getSize(),
            'ext' => $file->getExtension(),
            'downloads' => $file->download_count,
            'canBeDownload' => $file->canBeDownload(),
            'download_link' => $file->canBeDownload() ? route('file.download', $file->id) : null,
            'addToCart' => route('file.add.cart', $file->id),
        ];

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

        return view('info', compact('item', 'banners', 'index'));
    }

    public function image(string $filename)
    {
        $path = public_path('assets/img/' . $filename);
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Access-Control-Allow-Origin'  => '*',
            'Access-Control-Allow-Methods' => 'GET',
            'Access-Control-Allow-Headers' => 'Content-Type',
        ]);
    }

    public function publicDownload(string $path)
    {
        return Storage::disk('s3')->download($path);
    }

    public function download(Request $request, string $id)
    {
        $token = $request->get('token');
        Log::debug("Token de descarga: $token");
        if ($token) {
            Log::debug("Descarga con token");
            $user = User::whereJsonContains('downloadToken', $token)->first();
            if ($user) {
                Log::debug("Usuario encontrado para token de descarga: " . $user->id);
                $downloadToken = $user->downloadToken;
                $indice = array_search($token, $downloadToken);

                // unset($downloadToken[$indice]);
                $user->downloadToken = $downloadToken;
                $user->save();

                $file = File::find($id);
                $path = $file->original_file;
                if (!Storage::disk('s3')->exists($path)) {
                    abort(404);
                }

                /*$ext = pathinfo($path, PATHINFO_EXTENSION);
                $name = str_replace(' ', '_', $file->name);
                $downloadName = "$name.$ext";
                return Storage::disk('s3')->download($path, $downloadName);*/
                return downloadFileFromDisk('s3', $path);
            }

            Log::debug("No entorn a ningun descargar");
            Log::debug("Usuario no encontrado para token de descarga: $token");
            return redirect('/')->with('error', 'Usted no tiene permisos para descargar el archivo seleccionado.');
        }

        $user = auth()->user();

        if ($user->hasActivePlan() || $user->role === 'admin') {

            $plan = null;

            if ($user->currentPlan) {
                $plan = $user->currentPlan;
            } else {
                $plan = Order::where('user_id', $user->id)->where('status', 'paid')->whereNotNull('plan_id')->orderBy('created_at', 'desc')->first()?->plan;
            }

            if ($plan || $user->role === 'admin') {
                if ($user->plan_start_at || $user->role === 'admin') {
                    if ($user->role === 'admin' || $user->hasAviableDownloads()) {
                        $file = File::find($id);

                        $path = $file->original_file;

                        if (!Storage::disk('s3')->exists($path)) {
                            abort(404);
                        }

                        $file->download_count = $file->download_count + 1;
                        $file->save();

                        if ($user->role !== 'admin') {
                            if ($user->isConsumeExtraDownload()) {
                                $susc = $user->getActiveSuscription();
                                $susc->consume_extra_downloads = $susc->consume_extra_downloads + 1;
                                $susc->save();
                            }
                            $download = new Download();
                            $download->user_id = $user->id;
                            $download->file_id = $file->id;
                            $download->amount = $user->downloads_cost();
                            $download->user_amount = $user->downloads_cost() * 0.7;
                            $download->admin_amount = $user->downloads_cost() * 0.1;
                            $download->save();
                        }

                        $ext = pathinfo($path, PATHINFO_EXTENSION);
                        $downloadName = "$file->name.$ext";
                        /*return Storage::disk('s3')->download($path, $downloadName);*/
                        return downloadFileFromDisk('s3', $path, $downloadName);
                    }
                } else {
                    if ($user->getFileDownloadsAtSubscriptionPeriod($id) < $user->getActiveSuscription()?->max_downloads) {
                        $file = File::find($id);

                        $path = $file->original_file;

                        if (!Storage::disk('s3')->exists($path)) {
                            abort(404);
                        }

                        $file->download_count = $file->download_count + 1;
                        $file->save();

                        if ($user->role !== 'admin') {
                            $download = new Download();
                            $download->user_id = $user->id;
                            $download->file_id = $file->id;
                            $download->amount = $user->downloads_cost();
                            $download->user_amount = $user->downloads_cost() * 0.7;
                            $download->admin_amount = $user->downloads_cost() * 0.1;
                            $download->save();
                        }

                        $ext = pathinfo($path, PATHINFO_EXTENSION);
                        $downloadName = "$file->name.$ext";
                        /*return Storage::disk('s3')->download($path, $downloadName);*/
                        return downloadFileFromDisk('s3', $path, $downloadName);
                    }
                }
                return redirect()->back()->with('error', 'Ha superados las descargas por mes permitida por su plan, considere mejorar su plan.');
            }
        }
        return redirect()->back()->with('error', 'Usted no tiene permisos para descargar el archivo seleccionado.');
    }

    public function getFree(string $id)
    {
        $file = File::find($id);
        if (!$file || $file->price > 0) {
            abort(403);
        }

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

        return view('freedownload', ['file' => $file, 'banners' => $banners]);
    }

    public function downloadFree(Request $request)
    {
        $id = $request->input('file_id');
        $file = File::find($id);
        if (!$file || $file->price > 0) {
            abort(403);
        }

        $path = $file->original_file;
        if (!Storage::disk('s3')->exists($path)) {
            abort(404);
        }

        $download = new Download();
        $download->user_id = auth()->check() ? auth()->user()->id : null;
        $download->file_id = $file->id;
        $download->customer_email = $request->input('email');
        $download->customer_phone = $request->input('phone');
        $download->save();

        $ext = pathinfo($path, PATHINFO_EXTENSION);
        $downloadName = "$file->name.$ext";
        /*return Storage::disk('s3')->download($path, $downloadName);*/
        return downloadFileFromDisk('s3', $path, $downloadName);
    }

    public function pay()
    {
        try {

            $cart = Cart::get_current_cart();

            $order = new Order();
            $order->user_id = auth()->user()?->id;
            $order->amount = $cart->get_cart_count();
            $order->status = 'pending';
            $order->save();

            $line_items = [];

            $files_url = [];

            foreach ($cart->cart_items as $item) {
                if ($item->file) {
                    $file = File::find($item->file->id);
                    if (!$file) {
                        return response()->json([
                            'error' => 'El archivo seleccionado no es válido.'
                        ], 422);
                    }

                    // Valida precio
                    $price = (float) $file->price;
                    if ($price <= 0) {
                        return response()->json([
                            'error' => 'El precio del archivo no es válido.'
                        ], 422);
                    }

                    // Monto en centavos
                    $amountInCents = (int) round($price * 100);

                    $line_item = [
                        'price_data' => [
                            'currency' => 'usd',
                            'product_data' => [
                                'name' => (string) $file->name,
                            ],
                            'unit_amount' => $amountInCents,
                        ],
                        'quantity' => 1,
                    ];

                    array_push($line_items, $line_item);

                    $order_item = new OrderItem();
                    $order_item->order_id = $order->id;
                    $order_item->file_id = $file->id;
                    $order_item->save();

                    // URL temporal al archivo
                    $urlTemporal = Storage::disk('s3')->temporaryUrl($file->original_file, now()->addHour());

                    array_push($files_url, (string) $urlTemporal);
                }
                if ($item->playlist) {
                    $file = PlayList::find($item->playlist->id);
                    if (!$file) {
                        return response()->json([
                            'error' => 'El archivo seleccionado no es válido.'
                        ], 422);
                    }

                    // Valida precio
                    $price = (float) $file->price;
                    if ($price <= 0) {
                        return response()->json([
                            'error' => 'El precio del archivo no es válido.'
                        ], 422);
                    }

                    // Monto en centavos
                    $amountInCents = (int) round($price * 100);

                    $line_item = [
                        'price_data' => [
                            'currency' => 'usd',
                            'product_data' => [
                                'name' => (string) 'Playlist: ' . $file->name,
                            ],
                            'unit_amount' => $amountInCents,
                        ],
                        'quantity' => 1,
                    ];

                    array_push($line_items, $line_item);

                    $order_item = new OrderItem();
                    $order_item->order_id = $order->id;
                    $order_item->play_list_id = $file->id;
                    $order_item->save();
                }
                if ($item->playlistItem) {
                    $file = PlayListItem::find($item->playlistItem->id);
                    if (!$file) {
                        return response()->json([
                            'error' => 'El archivo seleccionado no es válido.'
                        ], 422);
                    }

                    // Valida precio
                    $price = (float) $file->price;
                    if ($price <= 0) {
                        return response()->json([
                            'error' => 'El precio del archivo no es válido.'
                        ], 422);
                    }

                    // Monto en centavos
                    $amountInCents = (int) round($price * 100);

                    $line_item = [
                        'price_data' => [
                            'currency' => 'usd',
                            'product_data' => [
                                'name' => (string) 'Audio: ' . $file->title,
                            ],
                            'unit_amount' => $amountInCents,
                        ],
                        'quantity' => 1,
                    ];

                    array_push($line_items, $line_item);

                    $order_item = new OrderItem();
                    $order_item->order_id = $order->id;
                    $order_item->play_list_item_id = $file->id;
                    $order_item->save();
                }
            }

            // Configura tu clave secreta (recomendado: en AppServiceProvider::boot)
            Stripe::setApiKey(config('services.stripe.secret_key'));

            // Metadatos para rastrear compra
            $metadata = [
                'user_id' => auth()->check() ? (string) auth()->id() : null,
                'order_id' => (string) $order->id,
            ];

            // Crea la sesión de Checkout
            $session = StripeSession::create([
                'mode' => 'payment',
                'payment_method_types' => ['card'],
                'line_items' => $line_items,
                'success_url' => route('payment.ok2') . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('payment.ko'),

                // Si no manejas customers en Stripe, usa el email
                'customer_email' => optional(auth()->user())->email,

                // Metadatos en la Session (útil para búsqueda rápida)
                'metadata' => $metadata,

                // Metadatos en el PaymentIntent (bajan al cargo)
                'payment_intent_data' => [
                    'metadata' => $metadata,
                ],
            ]);

            return response()->json(['url' => $session->url]);
        } catch (\Stripe\Exception\ApiErrorException $e) {
            report($e);
            return response()->json([
                'error' => $e->getMessage(),
            ], 500);
        } catch (\Throwable $e) {
            report($e);
            return response()->json([
                'error' => 'No se pudo iniciar el pago.',
            ], 500);
        }
    }

    public function payFile(string $id)
    {

        try {

            $file = File::find($id);
            if (!$file) {
                return response()->json([
                    'error' => 'El archivo seleccionado no es válido.'
                ], 422);
            }

            // Valida precio
            $price = (float) $file->price;
            if ($price <= 0) {
                return response()->json([
                    'error' => 'El precio del archivo no es válido.'
                ], 422);
            }

            // Monto en centavos
            $amountInCents = (int) round($price * 100);

            $order = new Order();
            $order->user_id = auth()->user()?->id;
            $order->amount = $price;
            $order->status = 'pending';
            $order->save();

            $order_item = new OrderItem();
            $order_item->order_id = $order->id;
            $order_item->file_id = $file->id;
            $order_item->save();

            // Configura tu clave secreta (recomendado: en AppServiceProvider::boot)
            Stripe::setApiKey(config('services.stripe.secret_key'));

            // Metadatos para rastrear compra
            $metadata = [
                'user_id' => auth()->check() ? (string) auth()->id() : null,
                'order_id' => (string) $order->id,
            ];

            // Crea la sesión de Checkout
            $session = StripeSession::create([
                'mode' => 'payment',
                'payment_method_types' => ['card'],
                'line_items' => [
                    [
                        'price_data' => [
                            'currency' => 'usd',
                            'product_data' => [
                                'name' => (string) $file->name,
                            ],
                            'unit_amount' => $amountInCents,
                        ],
                        'quantity' => 1,
                    ]
                ],
                'success_url' => route('payment.ok2') . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('payment.ko'),

                // Si no manejas customers en Stripe, usa el email
                'customer_email' => optional(auth()->user())->email,

                // Metadatos en la Session (útil para búsqueda rápida)
                'metadata' => $metadata,

                // Metadatos en el PaymentIntent (bajan al cargo)
                'payment_intent_data' => [
                    'metadata' => $metadata,
                ],
            ]);

            return response()->json(['url' => $session->url]);
        } catch (\Stripe\Exception\ApiErrorException $e) {
            report($e);
            return response()->json([
                'error' => $e->getMessage(),
            ], 500);
        } catch (\Throwable $e) {
            report($e);
            return response()->json([
                'error' => 'No se pudo iniciar el pago.',
            ], 500);
        }
    }

    public function addToCart(string $id)
    {
        $user = Auth::user() ?? null;
        $cart = $user ? $user->cart : Cart::get_current_cart();

        $cart->cart_items()->create([
            'file_id' => $id,
            'amount' => floatval(File::find($id)?->price) ?? 4.99,
        ]);

        return redirect()->back()->with('success', 'Archivo añadido al carrito.');
    }

    public function removeToCart(string $id)
    {
        $user = Auth::user() ?? null;
        $cart = $user ? $user->cart : Cart::get_current_cart();

        $cartItem = $cart->cart_items()->where('file_id', $id)->first();

        if ($cartItem) {
            $cartItem->delete();
            return redirect()->back()->with('success', 'Archivo eliminado del carrito.');
        }

        return redirect()->back()->with('error', 'El archivo no está en su carrito.');
    }

    public function emptyCart()
    {
        $user = Auth::user() ?? null;
        $cart = $user ? $user->cart : Cart::get_current_cart();
        $cart->cart_items()->delete();
        return redirect()->back()->with('success', 'Carrito vaciado.');
    }
}
