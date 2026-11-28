<?php

namespace App\Filament\Resources\Users\Tables;

// use Filament\Actions\BulkActionGroup;
// use Filament\Actions\DeleteBulkAction;

use App\Models\User;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Filament\Tables\Filters\Filter;
use Illuminate\Support\Facades\Mail;
use Stripe\StripeClient;
use Throwable;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Correo Electrónico')
                    ->searchable(),
                TextColumn::make('email_verified_at')
                    ->label('Confirmación del Correo')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('suscription')
                    ->label('Subscripción Activa')
                    ->default(fn(User $record) => $record->hasActivePlan() ? $record->getActiveSuscription()?->plan_name ?? 'Desconocido' : 'Sin Plan Activo'),
                TextColumn::make('plan_start_at')->label('Inicio')->formatStateUsing(fn($state) => Carbon::parse($state)->translatedFormat('d \d\e F \d\e Y')),
                TextColumn::make('plan_expires_at')->label('Vence')->formatStateUsing(fn($state) => Carbon::parse($state)->translatedFormat('d \d\e F \d\e Y')),
                TextColumn::make('currentDownloads')
                    ->label('Descargas')
                    ->alignCenter()
                    ->default(function(User $record){
                        if ($record->hasActivePlan()) {
                            if ($record->plan_start_at) {
                                return ($record->get_current_plan_consume_downloads() >= $record->getActiveSuscription()?->max_downloads ? ($record->get_current_plan_consume_downloads() -  ($record->getActiveSuscription()?->consume_extra_downloads ?? 0)) : '0'). ' / ' . ($record->getActiveSuscription()?->max_downloads ?? 0);
                            }
                            return 'Ilimitadas';
                        }
                        return 'Sin Plan Activo';
                    })
                    ->visible(fn() => auth()->user()->role === 'admin' || auth()->user()->role === 'developer'),
                TextColumn::make('extraDownloads')
                    ->label('Descargas extras')
                    ->alignCenter()
                    ->default(function(User $record){
                        if ($record->hasActivePlan()) {
                            if ($record->plan_start_at) {
                                return ($record->getActiveSuscription()?->consume_extra_downloads ?? 0) . ' / ' . ($record->getActiveSuscription()?->extra_downloads ?? 0);
                            }
                            return 'Ilimitadas';
                        }
                        return 'Sin Plan Activo';
                    })
                    ->visible(fn() => auth()->user()->role === 'admin' || auth()->user()->role === 'developer'),
                IconColumn::make('block_status')->label('Bloqueado')
                    ->alignCenter()
                    ->icons([
                        'heroicon-o-x-circle' => 'pending',
                        'heroicon-o-check-circle' => 'verified',
                    ])
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'verified',
                    ])
                    ->tooltip(fn($state) => $state === 'pending' ? 'No' : 'Si')
                    ->default(fn($record) => $record->is_block === 1 ? 'verified' : 'pending')
                    ->visible(fn() => auth()->user()->role === 'admin' || auth()->user()->role === 'developer'),
                TextColumn::make('created_at')
                    ->label('Fecha de Creación')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Fecha de Actuaización')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('current_plan_id')
                    ->label('Subscripción activa')
                    ->toggle()
                    ->query(fn(Builder $query): Builder => $query->where('plan_expires_at', '>', Carbon::now())),
            ])->filtersTriggerAction(
                fn(Action $action) => $action
                    ->button()
                    ->label('Filtros'),
            )
            ->recordActions([
                EditAction::make()->label('Editar')->visible(fn() => auth()->user()?->role === 'admin'),
                Action::make('view_downloads')
                    ->icon('heroicon-o-document-arrow-down')
                    ->label('Ver Descargas')
                    ->url(fn($record) => route('user.downloads.history', $record->id))
                    ->visible(fn() => auth()->user()->role === 'admin' || auth()->user()->role === 'developer'),
                Action::make('impersonate')
                    ->label('Impersonar')
                    ->icon('heroicon-o-user-circle')
                    ->color('warning')
                    ->visible(fn(User $record) => auth()->user()?->role === 'admin'
                        && $record->role !== 'admin'
                        && !session()->has(\App\Http\Controllers\ImpersonationController::SESSION_KEY))
                    ->requiresConfirmation()
                    ->modalHeading('¿Impersonar usuario?')
                    ->modalDescription(fn(User $record) => "Vas a iniciar sesión como {$record->name} en el sitio. Podrás volver a tu cuenta desde el banner superior.")
                    ->modalSubmitActionLabel('Impersonar')
                    ->modalCancelActionLabel('Cancelar')
                    ->action(function (User $record) {
                        app(\App\Http\Controllers\ImpersonationController::class)->start(request(), $record);

                        return redirect()->route('home');
                    }),
                Action::make('changePassword')->visible(fn() => auth()->user()?->role === 'admin')
                    ->modalSubmitActionLabel('Cambiar')
                    ->modalCancelActionLabel('Cancelar')
                    ->label('Cambiar contraseña')
                    ->icon('heroicon-o-key')
                    ->color('info')
                    ->modalHeading('Asignar nueva contraseña')
                    ->modalWidth('sm')
                    ->schema([
                        TextInput::make('password')
                            ->label('Nueva contraseña')
                            ->password()
                            ->revealable()
                            ->required()
                            // Regla de seguridad de Laravel (ajústala si quieres algo más estricto)
                            ->rule(Password::defaults())
                            ->minLength(8),

                        TextInput::make('password_confirmation')
                            ->label('Confirmar contraseña')
                            ->password()
                            ->revealable()
                            ->required()
                            // Valida que coincida con 'password'
                            ->same('password'),
                    ])
                    ->action(function ($record, array $data) {
                        // $data['password'] ya está validado y confirmado
                        $record->forceFill([
                            'password' => Hash::make($data['password']),
                        ])->save();

                        Notification::make()
                            ->title('Contraseña actualizada')
                            ->body('La contraseña del usuario se cambió correctamente.')
                            ->success()
                            ->send();
                    })
                    // Opcional: evita cerrar el modal si hay error de validación
                    ->closeModalByClickingAway(false),
                /*                 DeleteAction::make()->label('Eliminar')->visible(fn() => auth()->user()?->role === 'admin'), */
                Action::make('revokeSuscription')
                    ->label('Suspender Suscripción')
                    ->color('danger')
                    ->icon('heroicon-o-bookmark-slash')
                    ->visible(fn($record) => auth()->user()->role === 'admin' && $record->hasActivePlan())
                    ->requiresConfirmation()
                    ->modalHeading('¿Suspender Suscripción?')
                    ->modalDescription('Esta opción solo eliminará los permisos de descarga del usuario, no afectara sus suscripción en paypal o stripe. Eso debe hacerlo manualmente.')
                    ->action(function (User $record){
                        try {
                            $record->update([
                                'current_plan_id' => null,
                                'plan_start_at' => null,
                                'plan_expires_at' => null,
                            ]);

                            Notification::make()
                                ->title('Suscripción suspendida')
                                ->body("Suscripción de $record->name suspendida.")
                                ->danger()
                                ->send();
                        } catch (\Throwable $th) {
                            Notification::make()
                                ->title('Error al proceder')
                                ->body($th->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('editSuscription')
                    ->label('Editar Suscripción')
                    ->color('danger')
                    ->icon('heroicon-o-bookmark')
                    ->visible(fn($record) => auth()->user()->role === 'admin')
                    ->requiresConfirmation()
                    ->modalHeading('¿Editar Suscripción?')
                    ->modalDescription('Esta opción cambiará directamente las fechas de la suscripción del usuario.')
                    ->modalSubmitActionLabel('Aceptar')
                    ->modalCancelActionLabel('Cancelar')
                    ->modalWidth('xl')->schema(function($record) {
                        return [
                            DateTimePicker::make('expires_at')
                                ->label('Fecha de Vencimiento')
                                ->default($record->plan_expires_at)
                                ->required(),

                            TextInput::make('extra_downloads')
                                ->numeric()
                                ->default(0)
                                ->label('Descargas Extras')
                                ->required()
                                ->helperText('Descargas extras al usuario. Independientes del plan.'),
                        ];
                    })
                    ->action(function (User $record, array $data){
                        try {
                            $record->update([
                                'plan_expires_at' => $data['expires_at'],
                            ]);

                            $susc = $record->getActiveSuscription();

                            $susc->update([
                                'ends_at' => $data['expires_at'],
                                'extra_downloads' => $susc->extra_downloads + $data['extra_downloads']
                            ]);

                            Notification::make()
                                ->title('Suscripción editada')
                                ->body("Suscripción de $record->name editada.")
                                ->success()
                                ->send();
                        } catch (\Throwable $th) {
                            Notification::make()
                                ->title('Error al proceder')
                                ->body($th->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('block')
                    ->label('Bloquear')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->visible(fn($record) => auth()->user()?->role === 'admin' && !$record->is_block)->requiresConfirmation()
                    ->modalHeading('Bloquear cuenta')
                    ->modalDescription('Antes de bloquear, escribe el motivo que se enviará al usuario por correo.')
                    ->modalSubmitActionLabel('Bloquear y Enviar correo')
                    ->modalCancelActionLabel('Cancelar')
                    ->modalWidth('xl')->schema([
                        TextInput::make('subject')
                            ->label('Asunto del correo')
                            ->required()
                            ->maxLength(120)
                            ->default('Tu cuenta ha sido bloqueada'),

                        TextInput::make('message')
                            ->label('Mensaje para el usuario')
                            ->required()
                            ->helperText('Este texto se enviará al correo del usuario.'),
                    ])
                    ->action(function (User $record, array $data) {
                        // Evita auto-eliminarse (opcional)
                        if (auth()->id() === $record->id) {
                            Notification::make()
                                ->title('Acción no permitida')
                                ->body('No puedes bloquear tu propia cuenta.')
                                ->danger()
                                ->send();
                            return;
                        }

                        $email = $record->email;
                        $name = $record->name;

                        try {

                            Mail::to($email)->send(
                                new \App\Mail\AccountDeletedMail(
                                    userName: $name,
                                    title: $data['subject'],
                                    msg: $data['message'],
                                )
                            );

                            $record->update([
                                'is_block' => 1,
                                'block_reason' => $data['message'],
                            ]);

                            Notification::make()
                                ->title('Cuenta bloqueada')
                                ->body('El usuario fue bloqueado, se envió el correo.')
                                ->success()
                                ->send();

                        } catch (Throwable $e) {

                            Notification::make()
                                ->title('No se pudo bloquear')
                                ->body('Ocurrió un error. No se bloqueo la cuenta. Detalle: ' . $e->getMessage())
                                ->danger()
                                ->send();
                        }
                    })
                    ->closeModalByClickingAway(false),
                // ✅ DELETE PERSONALIZADO
                Action::make('deleteWithEmail')
                    ->label('Eliminar')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->visible(fn() => auth()->user()?->role === 'admin')
                    ->requiresConfirmation()
                    ->modalHeading('Eliminar cuenta')
                    ->modalDescription('Antes de eliminar, escribe el mensaje que se enviará al usuario por correo.')
                    ->modalSubmitActionLabel('Eliminar y enviar correo')
                    ->modalCancelActionLabel('Cancelar')
                    ->modalWidth('xl')
                    ->schema([
                        TextInput::make('subject')
                            ->label('Asunto del correo')
                            ->required()
                            ->maxLength(120)
                            ->default('Tu cuenta ha sido eliminada'),

                        RichEditor::make('message')
                            ->label('Mensaje para el usuario')
                            ->required()
                            ->helperText('Este texto se enviará al correo del usuario.'),
                    ])
                    ->action(function (User $record, array $data) {
                        // Evita auto-eliminarse (opcional)
                        if (auth()->id() === $record->id) {
                            Notification::make()
                                ->title('Acción no permitida')
                                ->body('No puedes eliminar tu propia cuenta.')
                                ->danger()
                                ->send();
                            return;
                        }

                        $email = $record->email;
                        $name = $record->name;

                        // Sanitiza el HTML del RichEditor
                        $safeHtml = self::sanitizeRichText($data['message']);

                        try {
                            // ✅ 1) Cancelar suscripciones activas/trialing en Stripe (AHÍ MISMO)
                            $cancelledIds = self::cancelStripeSubscriptionsNow($record);

                            // ✅ 2) Enviar correo
                            Mail::to($email)->send(
                                new \App\Mail\AccountDeletedMail(
                                    userName: $name,
                                    title: $data['subject'],
                                    msg: $safeHtml,
                                )
                            );

                            // ✅ 3) Borrar usuario
                            $record->delete();

                            $extra = $cancelledIds
                                ? ' Subs canceladas: ' . implode(', ', $cancelledIds)
                                : ' No había suscripciones activas.';

                            Notification::make()
                                ->title('Cuenta eliminada')
                                ->body('El usuario fue eliminado, se envió el correo y se cancelaron las suscripciones.' . $extra)
                                ->success()
                                ->send();

                        } catch (Throwable $e) {
                            // Si Stripe falla, no borramos al usuario
                            report($e);

                            Notification::make()
                                ->title('No se pudo eliminar')
                                ->body('Ocurrió un error cancelando suscripciones en Stripe o enviando el correo. No se eliminó la cuenta. Detalle: ' . $e->getMessage())
                                ->danger()
                                ->send();
                        }
                    })
                    ->closeModalByClickingAway(false),
                
            ])
            ->toolbarActions([
            ])
            ->modifyQueryUsing(
                fn($record): Builder => auth()->user()?->role === 'admin' || auth()->user()?->role === 'developer' ? User::query()->orderBy('id', 'desc') : User::query()->whereNotNull('current_plan_id')->orderBy('id', 'desc')
            );
    }



    private static function sanitizeRichText(string $html): string
    {
        // Permite tags típicos del editor, bloquea scripts/eventos.
        $allowed = '<p><br><b><strong><i><em><u><s><blockquote><ul><ol><li><a><h1><h2><h3><h4><h5><h6><span>';

        $html = strip_tags($html, $allowed);

        // Bloquea javascript: en links (básico)
        $html = preg_replace('/href\s*=\s*"javascript:[^"]*"/i', 'href="#"', $html);

        // Quita handlers onClick, onLoad, etc. (básico)
        $html = preg_replace('/\son\w+\s*=\s*"[^"]*"/i', '', $html);

        return $html ?: '<p></p>';
    }

    private static function cancelStripeSubscriptionsNow(User $user): array
    {
        // ✅ Si usas Laravel Cashier, normalmente es $user->stripe_id
        $customerId = $user->stripe_id ?? $user->stripe_customer_id ?? null; // ajusta si tu campo es otro

        if (!$customerId) {
            return [];
        }

        $stripe = new StripeClient(config('services.stripe.secret_key'));

        // Trae subs activas/trialing del customer
        $subs = $stripe->subscriptions->all([
            'customer' => $customerId,
            'status' => 'all',
            'limit' => 100,
        ]);

        $cancelled = [];

        foreach ($subs->data as $sub) {
            // Solo cancelamos las que realmente importan “activas”
            if (!in_array($sub->status, ['active', 'trialing', 'past_due', 'unpaid'], true)) {
                continue;
            }

            // Cancelación inmediata (termina ya)
            $stripe->subscriptions->cancel($sub->id, []);

            $cancelled[] = $sub->id;
        }

        return $cancelled;
    }

}
