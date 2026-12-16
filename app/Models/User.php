<?php

namespace App\Models;

use Carbon\Carbon;
use DateTime;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Cashier\Billable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;
use Stripe\Stripe;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable, Billable, SoftDeletes, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'photo',
        'cover',
        'role',
        'is_admin',
        'paypal_email',
        'email_verified_at',
        'downloadToken',
        'current_plan_id',
        'plan_start_at',
        'plan_expires_at',
        'bio',
        'is_block',
        'block_reason'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'downloadToken' => 'array',
        ];
    }

    function isBlocked(): bool
    {
        return $this->is_block === 1;
    }

    // // === Filament ===
    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }

    public function getFilamentName(): string
    {
        return $this->name;
    }

    protected function photo(): Attribute
    {

        $isFrontend = request()->input('is_frontend');

        return Attribute::make(
            get: fn($item) => $item && $isFrontend ? Storage::disk('s3')->url($item) : $item
        );
    }

    public function getPhotoUrl()
    {
        return $this->photo ? Storage::disk('s3')->url($this->photo) : config('app.logo_alter');
    }

    protected function cover(): Attribute
    {

        $isFrontend = request()->input('is_frontend');

        return Attribute::make(
            get: fn($item) => $item && $isFrontend ? Storage::disk('s3')->url($item) : $item
        );
    }

    public function getCoverUrl()
    {
        return $this->cover ? Storage::disk('s3')->url($this->cover) : asset('img/hero-base.jpeg');
    }

    // === Socialite ===
    public function getSocialiteAvatarUrl(): ?string
    {
        return $this->avatar_url ?? null;
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function currentPlan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'current_plan_id');
    }

    public function hasActivePlan(): bool
    {
        $isFuture = false;
        if ($this->plan_expires_at) {
            $expirationDate = new DateTime($this->plan_expires_at);
            if ($expirationDate > new DateTime()) {
                $isFuture = true;
            }
        }
        return $isFuture;
    }

    public function getActivePlan(): ?Plan
    {
        if ($this->current_plan_id) {
            return Plan::find($this->current_plan_id);
        }
        $lastOrder = Order::where('user_id', $this->id)->whereNotNull('plan_id')->where('status', 'paid')->orderBy('created_at', 'desc')->first();
        return Plan::find($lastOrder?->plan_id);
    }

    public function getActiveSuscription(): ?Subscription
    {
        return Subscription::where('user_id', $this->id)->orderBy('updated_at', 'desc')->first();
    }

    public function updateSuscriptionData(): void
    {
        if($this->hasActivePlan()){
            $susc = $this->getActivePlan();
            if($susc){
                Subscription::updateOrCreate(
                    ['user_id' => $this->id],
                    ['plan_name' => $susc->name, 'plan_price' => $susc->price, 'max_downloads' => $susc->downloads, 'ends_at' => $this->plan_expires_at]
                );
            }
        }
    }

    public function hasAviableDownloads(): bool
    {
        $susc = $this->getActiveSuscription();
        if ($this->hasActivePlan()) {
            if ($this->get_current_plan_consume_downloads() < $susc->max_downloads) {
                return true;
            }
        }
        return $susc->extra_downloads > $susc->consume_extra_downloads;
    }

    public function isConsumeExtraDownload(): bool
    {
        $susc = $this->getActiveSuscription();
        return $this->get_current_plan_consume_downloads() >= $susc->max_downloads;
    }

    public function planExpirationDays()
    {
        return (object) [
            'days' => $this->hasActivePlan() ? Carbon::parse($this->plan_expires_at)->diff(Carbon::now())->days : 0
        ];
    }

    public function billing()
    {
        return $this->hasOne(Billing::class);
    }

    public function socialLinks()
    {
        return $this->hasOne(SocialLink::class);
    }

    public function cart()
    {
        return $this->hasOne(Cart::class);
    }

    public function categories()
    {
        return $this->hasMany(Category::class);
    }

    public function collections()
    {
        return $this->hasMany(Collection::class);
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function files()
    {
        return $this->hasMany(File::class);
    }

    public function downloads()
    {
        return $this->hasMany(Download::class);
    }

    public function playlists()
    {
        return $this->hasMany(PlayList::class);
    }

    public function follows(): HasMany
    {
        return $this->hasMany(Follow::class, 'follower_id');
    }

    public function followers(): HasMany
    {
        return $this->hasMany(Follow::class, 'follow_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'dj_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id');
    }

    public function ntfs_prefs(): HasOne
    {
        return $this->hasOne(NotificationSettings::class, 'user_id');
    }

    public function totalUnliquidatedDownloads(): int
    {
        return (int) $this->pendingDownloadsCount();
    }

    public function pendingSubscriptionLiquidation(): float
    {
        return Download::query()
            ->where('downloads.liquidated', false)
            ->leftJoin('files', 'downloads.file_id', '=', 'files.id')
            ->leftJoin('play_lists', 'downloads.play_list_id', '=', 'play_lists.id')
            ->leftJoin('play_list_items', 'downloads.play_list_item_id', '=', 'play_list_items.id')
            ->leftJoin('play_lists as pli_parent', 'play_list_items.play_list_id', '=', 'pli_parent.id')
            ->where(function ($q) {
                $q->where('files.user_id', $this->id)
                    ->orWhere('play_lists.user_id', $this->id)
                    ->orWhere('pli_parent.user_id', $this->id);
            })
            ->sum('downloads.user_amount');
    }

    public function paidSubscriptionLiquidation(): float
    {
        return Download::query()
            ->where('downloads.liquidated', true)
            ->leftJoin('files', 'downloads.file_id', '=', 'files.id')
            ->leftJoin('play_lists', 'downloads.play_list_id', '=', 'play_lists.id')
            ->leftJoin('play_list_items', 'downloads.play_list_item_id', '=', 'play_list_items.id')
            ->leftJoin('play_lists as pli_parent', 'play_list_items.play_list_id', '=', 'pli_parent.id')
            ->where(function ($q) {
                $q->where('files.user_id', $this->id)
                    ->orWhere('play_lists.user_id', $this->id)
                    ->orWhere('pli_parent.user_id', $this->id);
            })
            ->sum('downloads.user_amount');
    }

    public function generatedToSubscriptionLiquidation()
    {
        return Download::query()
            ->where('downloads.liquidated', false)
            ->leftJoin('files', 'downloads.file_id', '=', 'files.id')
            ->leftJoin('play_lists', 'downloads.play_list_id', '=', 'play_lists.id')
            ->leftJoin('play_list_items', 'downloads.play_list_item_id', '=', 'play_list_items.id')
            ->leftJoin('play_lists as pli_parent', 'play_list_items.play_list_id', '=', 'pli_parent.id')
            ->where(function ($q) {
                $q->where('files.user_id', $this->id)
                    ->orWhere('play_lists.user_id', $this->id)
                    ->orWhere('pli_parent.user_id', $this->id);
            })
            ->sum('downloads.admin_amount');
    }

    public function pendingSaleLiquidation()
    {
        return Sale::query()
            ->where('sales.status', 'pending')
            ->leftJoin('files', 'sales.file_id', '=', 'files.id')
            ->leftJoin('play_lists', 'sales.play_list_id', '=', 'play_lists.id')
            ->leftJoin('play_list_items', 'sales.play_list_item_id', '=', 'play_list_items.id')
            ->leftJoin('play_lists as pli_parent', 'play_list_items.play_list_id', '=', 'pli_parent.id')
            ->where(function ($q) {
                $q->where('files.user_id', $this->id)
                    ->orWhere('play_lists.user_id', $this->id)
                    ->orWhere('pli_parent.user_id', $this->id);
            })
            ->sum('sales.user_amount');
    }

    public function paidSaleLiquidation()
    {
        return Sale::query()
            ->where('sales.status', 'paid')
            ->leftJoin('files', 'sales.file_id', '=', 'files.id')
            ->leftJoin('play_lists', 'sales.play_list_id', '=', 'play_lists.id')
            ->leftJoin('play_list_items', 'sales.play_list_item_id', '=', 'play_list_items.id')
            ->leftJoin('play_lists as pli_parent', 'play_list_items.play_list_id', '=', 'pli_parent.id')
            ->where(function ($q) {
                $q->where('files.user_id', $this->id)
                    ->orWhere('play_lists.user_id', $this->id)
                    ->orWhere('pli_parent.user_id', $this->id);
            })
            ->sum('sales.user_amount');
    }

    public function generatedToSaleLiquidation()
    {
        return Sale::query()
            ->where('sales.status', 'pending')
            ->leftJoin('files', 'sales.file_id', '=', 'files.id')
            ->leftJoin('play_lists', 'sales.play_list_id', '=', 'play_lists.id')
            ->leftJoin('play_list_items', 'sales.play_list_item_id', '=', 'play_list_items.id')
            ->leftJoin('play_lists as pli_parent', 'play_list_items.play_list_id', '=', 'pli_parent.id')
            ->where(function ($q) {
                $q->where('files.user_id', $this->id)
                    ->orWhere('play_lists.user_id', $this->id)
                    ->orWhere('pli_parent.user_id', $this->id);
            })
            ->sum('sales.admin_amount');
    }

    public function getCurrentMonthDownloads()
    {
        return $this->downloads()->whereMonth('created_at', Carbon::now()->month)->count();
    }

    public function getFileCurrentMonthDownloads($fileId)
    {
        return $this->downloads()->where('file_id', $fileId)->whereMonth('created_at', Carbon::now()->month)->count();
    }

    public function getFileDownloads($fileId)
    {
        return $this->downloads()->where('file_id', $fileId)->count();
    }

    public function totalEarning()
    {
        $totalPaid = 0;
        $users = User::all();
        foreach ($users as $user) {
            $plan = null;

            if ($user->hasActivePlan() && $user->currentPlan()) {
                $plan = Plan::find($user->current_plan_id);
            } else {
                $order = Order::where('user_id', $user->id)->orderBy('created_at', 'desc')->first();
                if ($order) {
                    if (Carbon::parse($order->expires_at)->isFuture() || Carbon::parse($order->expires_at)->month === Carbon::now()->month) {
                        $plan = $order?->plan;
                    }
                }
            }

            if ($plan) {
                $planAmount = $plan->price / $plan->duration_months * 0.7;
                $downloads = count($user->downloads);
                $downloadsToDJ = Download::whereHas('file', function ($query) {
                    $query->where('user_id', $this->id)->where('liquidated', true);
                })
                    ->where('user_id', $user->id)
                    ->distinct('file_id')
                    ->count('file_id');
                if ($downloads == 0) {
                    $amountToPay = 0;
                } else {
                    $amountToPay = $planAmount * ($downloadsToDJ / $downloads);
                }

                $totalPaid += $amountToPay;
            }
        }
        return $totalPaid + $this->paidSaleLiquidation();
    }

    public function get_current_plan_consume_downloads()
    {
        return $this->downloads()->whereBetween('created_at', [$this->plan_start_at, $this->plan_expires_at])->count();
    }

    public function get_current_plan_left_downloads()
    {
        return $this->getActiveSuscription()?->max_downloads - $this->get_current_plan_consume_downloads();
    }

    public function getFileDownloadsAtSubscriptionPeriod($fileId)
    {
        Stripe::setApiKey(config('services.stripe.secret_key'));

        $customerId = $this->stripe_id;

        $subscriptions = \Stripe\Subscription::all(['customer' => $customerId]);

        $subscriptions = array_filter($subscriptions->data, function ($subscription) {
            return $subscription->status === 'active';
        });

        if (!empty($subscriptions->data)) {

            $stripeSubscription = $subscriptions[0];

            $start_date = \Carbon\Carbon::createFromTimestamp($stripeSubscription->start_date);
            $end_date = \Carbon\Carbon::createFromTimestamp($stripeSubscription->current_period_end);

            return $this->downloads()->where('file_id', $fileId)->whereBetween('created_at', [$start_date, $end_date])->count();
        }

        return $this->downloads()->where('file_id', $fileId)->count();
    }

    public function getFileDownloadsEarnings($fileId)
    {
        $totalEarning = 0;
        $downloads = $this->downloads()->whereHas('file', function ($query) use ($fileId) {
            $query->where('file_id', $fileId);
        });
        foreach ($downloads as $download) {
            $dateX = Carbon::parse($download->create_at);
            $order = Order::whereHas('plan')
                ->where('created_at', '<', $dateX)
                ->where('expires_at', '>', $dateX)
                ->orderBy('create_at')
                ->first();
            if ($order) {
                $plan = $order->plan;

                $start_date = \Carbon\Carbon::createFromTimestamp($order->create_at);
                $end_date = \Carbon\Carbon::createFromTimestamp($order->expires_at);

                if ($plan) {
                    $planAmount = $plan->price / $plan->duration_months * 0.7;

                    $fileDownloads = $this->downloads()->whereHas('file', function ($query) use ($fileId) {
                        $query->where('file_id', $fileId);
                    })->whereBetween('created_at', [$start_date, $end_date])->count();

                    $totalDownloads = $this->downloads()->whereBetween('created_at', [$start_date, $end_date])->count();

                    if ($downloads == 0) {
                        $amountEarning = 0;
                    } else {
                        $amountEarning = $planAmount * ($fileDownloads / $totalDownloads);
                    }

                    $totalEarning += $amountEarning;
                }
            }
        }
        return $totalEarning;
    }

    public function pendingSalesTotal(): float
    {
        return (float) Sale::query()
            ->where('sales.status', 'pending')
            ->leftJoin('files', 'sales.file_id', '=', 'files.id')
            ->leftJoin('play_lists', 'sales.play_list_id', '=', 'play_lists.id')
            ->leftJoin('play_list_items', 'sales.play_list_item_id', '=', 'play_list_items.id')
            ->leftJoin('play_lists as pli_parent', 'play_list_items.play_list_id', '=', 'pli_parent.id')
            ->where(function ($q) {
                $q->where('files.user_id', $this->id)
                    ->orWhere('play_lists.user_id', $this->id)
                    ->orWhere('pli_parent.user_id', $this->id);
            })
            ->sum('sales.user_amount');
    }

    public function paidSalesTotal(): float
    {
        return (float) Sale::query()
            ->where('sales.status', 'paid')
            ->leftJoin('files', 'sales.file_id', '=', 'files.id')
            ->leftJoin('play_lists', 'sales.play_list_id', '=', 'play_lists.id')
            ->leftJoin('play_list_items', 'sales.play_list_item_id', '=', 'play_list_items.id')
            ->leftJoin('play_lists as pli_parent', 'play_list_items.play_list_id', '=', 'pli_parent.id')
            ->where(function ($q) {
                $q->where('files.user_id', $this->id)
                    ->orWhere('play_lists.user_id', $this->id)
                    ->orWhere('pli_parent.user_id', $this->id);
            })
            ->sum('sales.user_amount');
    }

    public function isAdmin()
    {
        return $this->role == 'admin';
    }

    public function recordAdmin($query)
    {
        return $query->where('role', 'admin');
    }

    /**
     * Get the Downloads to Dj Files without repeat files
     * 
     * @param int $djId -> id of the DJ
     * 
     * @return int downloads count
     */
    public function getDistinctDownloadsTo(int $djId): int
    {
        return Download::where('user_id', $this->id)->whereHas('file', function ($query) use ($djId) {
            $query->where('user_id', $djId);
        })->distinct('file_id')->count('file_id');
    }

    /**
     * Get the Downloads without repeat files
     * 
     * @return int downloads count
     */
    public function getDistinctDownloads(): int
    {
        return $this->downloads()->distinct('file_id')->count('file_id');
    }

    /**
     * Get the Downloads recived without repeat files by a same user
     * 
     * @return int downloads count
     */
    function getDistinctDownloadsRecived(): int
    {
        $cont = 0;
        foreach (User::where('role', 'user')->get() as $user) {
            $cont += $user->getDistinctDownloadsTo($this->id);
        }
        return $cont;
    }

    /**
     * Get the number of Sales
     */
    function totalSalesCount(): int
    {
        /*
        |--------------------------------------------------------------------------
        | VENTAS PENDIENTES DEL DJ
        |--------------------------------------------------------------------------
        |
        | Sale tiene file_id, play_list_id y play_list_item_id igual que Download.
        | Debemos unir correctamente para saber si el elemento pertenece al DJ.
        */
        $sales = Sale::query()
            ->leftJoin('files', 'sales.file_id', '=', 'files.id')
            ->leftJoin('play_lists', 'sales.play_list_id', '=', 'play_lists.id')
            ->leftJoin('play_list_items', 'sales.play_list_item_id', '=', 'play_list_items.id')
            ->leftJoin('play_lists as pli_parent', 'play_list_items.play_list_id', '=', 'pli_parent.id')
            ->where(function ($q) {
                $q->where('files.user_id', $this->id)
                    ->orWhere('play_lists.user_id', $this->id)
                    ->orWhere('pli_parent.user_id', $this->id);
            })
            ->selectRaw("
                COUNT(DISTINCT 
                    COALESCE(sales.file_id, sales.play_list_id, sales.play_list_item_id),
                    CASE
                        WHEN sales.file_id IS NOT NULL THEN 'file'
                        WHEN sales.play_list_id IS NOT NULL THEN 'playlist'
                        WHEN sales.play_list_item_id IS NOT NULL THEN 'playlist_item'
                    END
                ) AS cnt
            ")
            ->value('cnt');

        return $sales;
    }

    /**
     * Get the number of Download
     */
    function totalDownloadsCount(): int
    {
        $downloads = Download::query()
            ->leftJoin('files', 'downloads.file_id', '=', 'files.id')
            ->leftJoin('play_lists', 'downloads.play_list_id', '=', 'play_lists.id')
            ->leftJoin('play_list_items', 'downloads.play_list_item_id', '=', 'play_list_items.id')
            ->leftJoin('play_lists as pli_parent', 'play_list_items.play_list_id', '=', 'pli_parent.id')
            ->where(function ($q) {
                $q->where('files.user_id', $this->id)
                    ->orWhere('play_lists.user_id', $this->id)
                    ->orWhere('pli_parent.user_id', $this->id);
            })
            ->selectRaw("
                COUNT(DISTINCT 
                    COALESCE(downloads.file_id, downloads.play_list_id, downloads.play_list_item_id),
                    CASE
                        WHEN downloads.file_id IS NOT NULL THEN 'file'
                        WHEN downloads.play_list_id IS NOT NULL THEN 'playlist'
                        WHEN downloads.play_list_item_id IS NOT NULL THEN 'playlist_item'
                    END
                ) AS cnt
            ")
            ->value('cnt');

        return $downloads;
    }

    /**
     * Get the amount of Sales
     */
    function totalSalesAmount(): float
    {
        /*
        |--------------------------------------------------------------------------
        | VENTAS PENDIENTES DEL DJ
        |--------------------------------------------------------------------------
        |
        | Sale tiene file_id, play_list_id y play_list_item_id igual que Download.
        | Debemos unir correctamente para saber si el elemento pertenece al DJ.
        */
        $sales = Sale::query()
            ->leftJoin('files', 'sales.file_id', '=', 'files.id')
            ->leftJoin('play_lists', 'sales.play_list_id', '=', 'play_lists.id')
            ->leftJoin('play_list_items', 'sales.play_list_item_id', '=', 'play_list_items.id')
            ->leftJoin('play_lists as pli_parent', 'play_list_items.play_list_id', '=', 'pli_parent.id')
            ->where(function ($q) {
                $q->where('files.user_id', $this->id)
                    ->orWhere('play_lists.user_id', $this->id)
                    ->orWhere('pli_parent.user_id', $this->id);
            })
            ->sum('sales.user_amount');

        return round($sales, 2);
    }

    /**
     * Get the amount of Download
     */
    function totalDownloadsAmount(): float
    {
        $downloads = Download::query()
            ->leftJoin('files', 'downloads.file_id', '=', 'files.id')
            ->leftJoin('play_lists', 'downloads.play_list_id', '=', 'play_lists.id')
            ->leftJoin('play_list_items', 'downloads.play_list_item_id', '=', 'play_list_items.id')
            ->leftJoin('play_lists as pli_parent', 'play_list_items.play_list_id', '=', 'pli_parent.id')
            ->where(function ($q) {
                $q->where('files.user_id', $this->id)
                    ->orWhere('play_lists.user_id', $this->id)
                    ->orWhere('pli_parent.user_id', $this->id);
            })
            ->sum('downloads.user_amount');

        return round($downloads, 2);
    }

    /**
     * Get the number of Pending Sales
     */
    function pendingSalesCount(): int
    {
        /*
        |--------------------------------------------------------------------------
        | VENTAS PENDIENTES DEL DJ
        |--------------------------------------------------------------------------
        |
        | Sale tiene file_id, play_list_id y play_list_item_id igual que Download.
        | Debemos unir correctamente para saber si el elemento pertenece al DJ.
        */
        $sales = Sale::query()
            ->where('sales.status', 'pending')
            ->leftJoin('files', 'sales.file_id', '=', 'files.id')
            ->leftJoin('play_lists', 'sales.play_list_id', '=', 'play_lists.id')
            ->leftJoin('play_list_items', 'sales.play_list_item_id', '=', 'play_list_items.id')
            ->leftJoin('play_lists as pli_parent', 'play_list_items.play_list_id', '=', 'pli_parent.id')
            ->where(function ($q) {
                $q->where('files.user_id', $this->id)
                    ->orWhere('play_lists.user_id', $this->id)
                    ->orWhere('pli_parent.user_id', $this->id);
            })
            ->where('user_amount', '>', 0)
            ->selectRaw("
                COUNT(DISTINCT 
                    COALESCE(sales.file_id, sales.play_list_id, sales.play_list_item_id),
                    CASE
                        WHEN sales.file_id IS NOT NULL THEN 'file'
                        WHEN sales.play_list_id IS NOT NULL THEN 'playlist'
                        WHEN sales.play_list_item_id IS NOT NULL THEN 'playlist_item'
                    END
                ) AS cnt
            ")
            ->value('cnt');

        return $sales;
    }

    /**
     * Get the amount of Pending Sales
     */
    function pendingSalesAmount(): int
    {
        /*
        |--------------------------------------------------------------------------
        | VENTAS PENDIENTES DEL DJ
        |--------------------------------------------------------------------------
        |
        | Sale tiene file_id, play_list_id y play_list_item_id igual que Download.
        | Debemos unir correctamente para saber si el elemento pertenece al DJ.
        */
        $sales = Sale::query()
            ->where('sales.status', 'pending')
            ->leftJoin('files', 'sales.file_id', '=', 'files.id')
            ->leftJoin('play_lists', 'sales.play_list_id', '=', 'play_lists.id')
            ->leftJoin('play_list_items', 'sales.play_list_item_id', '=', 'play_list_items.id')
            ->leftJoin('play_lists as pli_parent', 'play_list_items.play_list_id', '=', 'pli_parent.id')
            ->where(function ($q) {
                $q->where('files.user_id', $this->id)
                    ->orWhere('play_lists.user_id', $this->id)
                    ->orWhere('pli_parent.user_id', $this->id);
            })
            ->sum('sales.user_amount');

        return round($sales, 2);
    }

    /**
     * Get the amount of Downloads without liquidated
     */
    function pendingDownloadsAmount(): int
    {
        /*
        |--------------------------------------------------------------------------
        | DESCARGAS PENDIENTES DEL DJ
        |--------------------------------------------------------------------------
        |
        | Igual que antes, pero usando Download.
        */
        $downloads = Download::query()
            ->where('downloads.liquidated', false)
            ->leftJoin('files', 'downloads.file_id', '=', 'files.id')
            ->leftJoin('play_lists', 'downloads.play_list_id', '=', 'play_lists.id')
            ->leftJoin('play_list_items', 'downloads.play_list_item_id', '=', 'play_list_items.id')
            ->leftJoin('play_lists as pli_parent', 'play_list_items.play_list_id', '=', 'pli_parent.id')
            ->where(function ($q) {
                $q->where('files.user_id', $this->id)
                    ->orWhere('play_lists.user_id', $this->id)
                    ->orWhere('pli_parent.user_id', $this->id);
            })
            ->sum('downloads.user_amount');

        return round($downloads, 2);
    }

    /**
     * Get the number of Downloads without liquidated
     */
    function pendingDownloadsCount(): int
    {
        /*
        |--------------------------------------------------------------------------
        | DESCARGAS PENDIENTES DEL DJ
        |--------------------------------------------------------------------------
        |
        | Igual que antes, pero usando Download.
        */
        $downloads = Download::query()
            ->where('downloads.liquidated', false)
            ->leftJoin('files', 'downloads.file_id', '=', 'files.id')
            ->leftJoin('play_lists', 'downloads.play_list_id', '=', 'play_lists.id')
            ->leftJoin('play_list_items', 'downloads.play_list_item_id', '=', 'play_list_items.id')
            ->leftJoin('play_lists as pli_parent', 'play_list_items.play_list_id', '=', 'pli_parent.id')
            ->where(function ($q) {
                $q->where('files.user_id', $this->id)
                    ->orWhere('play_lists.user_id', $this->id)
                    ->orWhere('pli_parent.user_id', $this->id);
            })
            ->where('user_amount', '>', 0)
            ->selectRaw("
                COUNT(DISTINCT 
                    downloads.user_id,
                    COALESCE(downloads.file_id, downloads.play_list_id, downloads.play_list_item_id),
                    CASE
                        WHEN downloads.file_id IS NOT NULL THEN 'file'
                        WHEN downloads.play_list_id IS NOT NULL THEN 'playlist'
                        WHEN downloads.play_list_item_id IS NOT NULL THEN 'playlist_item'
                    END
                ) AS cnt
            ")
            ->value('cnt');

        return $downloads;
    }

    /**
     * Get the number of Downloads + Sales without liquidated
     * 
     * @return int Downloads + Sales Count
     */
    function getPendingSalesCount(): int
    {
        $sales = $this->pendingSalesCount();
        $downloads = $this->pendingDownloadsCount();
        return $sales + $downloads;
    }

    /**
     * Get the Pending Sales Query
     * 
     * @return \Illuminate\Database\Eloquent\Builder Pending sale query
     */

    function pendingSales(): \Illuminate\Database\Eloquent\Builder
    {
        $query = Sale::query()
            ->where('sales.status', 'pending')
            ->leftJoin('files', 'sales.file_id', '=', 'files.id')
            ->leftJoin('play_lists', 'sales.play_list_id', '=', 'play_lists.id')
            ->leftJoin('play_list_items', 'sales.play_list_item_id', '=', 'play_list_items.id')
            ->leftJoin('play_lists as pli_parent', 'play_list_items.play_list_id', '=', 'pli_parent.id')
            ->where(function ($q) {
                $q->where('files.user_id', $this->id)
                    ->orWhere('play_lists.user_id', $this->id)
                    ->orWhere('pli_parent.user_id', $this->id);
            });

        return $query;
    }

    /**
     * Get the Pending Downloads Query
     * 
     * @return \Illuminate\Database\Eloquent\Builder Pending sale query
     */
    function pendingDownloads(): \Illuminate\Database\Eloquent\Builder
    {
        $query = Download::query()
            ->where('liquidated', false)
            ->distinct('user_id', 'file_id')
            ->whereHas('file', fn($q) => $q->where('user_id', $this->id));

        return $query;
    }

    /**
     * Get the total amount of pending commission for the developer (CubanPool)
     * 
     * @return float
     */
    static function getDevUnpaidCommition(): float
    {
        return round(static::getGeneratedAmount() * 0.2, 2);
    }

    /**
     * Get the total amount generated by the platform that is pending to be paid to DJs (70%), Developer (20%) and CubanPool (10%)
     */
    static function getGeneratedAmount(): float
    {
        $subscriptions = (float) Download::query()
            ->where('liquidated', false)
            ->sum('amount');

        $sales = (float)  Sale::query()
            ->where('status', 'pending')
            ->sum('amount');

        return round($subscriptions, 2) + round($sales, 2);
    }

    /**
     * Get the user current cost by downloads
     */
    public function downloads_cost(): float
    {
        if ($this->hasActivePlan()) {
            if ($this->plan_start_at) {
                return $this->getActiveSuscription()?->plan_price / $this->getActiveSuscription()?->max_downloads;
            } else {
                return (float) $this->getActiveSuscription()?->plan_price / 1000;
            }
        }
        return 0;
    }
}
