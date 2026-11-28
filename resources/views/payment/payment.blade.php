@extends('layouts.app')

@section('title', 'Checkout')

@section('robots', 'noindex, nofollow')

@push('styles')
    <link rel="stylesheet" href="{{ asset('/assets/css/payment.css') }}" />
    <style>
        .pay-end>div{
            display:flex;
            margin-top: auto;
            gap: 10px;
        }

        @media (max-width: 768px) {
            .pay-end>div{
                flex-direction: column;
            }
        }
    </style>
@endpush

@section('content')
    <section class="section-py bg-body mt-10 mt-md-1">
        <div class="container mt-5">
            <div class="card px-3">
                <div class="row">
                    <!-- Detalles de Facturación -->
                    <div class="col-lg-7 card-body border-end p-md-8">
                        <h4 class="mb-2">Finalizar compra</h4>
                        <p class="mb-2">
                            {{ isset($planId)
                                ? 'Todos los planes incluyen funciones avanzadas para impulsar tu música. Escoge el plan que mejor se adapte a tus necesidades.'
                                : 'Antes de proceder con el pago revise bien los datos de facturación. Una vez realizado el pago se le enviará un correo con el enlace de descarga del archivo.' }}
                        </p>
                        <h4 class="mb-2">Detalles de facturación</h4>

                        <form id="checkoutForm" method="POST"
                            action="{{ isset($planId) ? route('payment.process') : route('file.payment.process') }}">
                            @csrf

                            <!-- Campos de facturación -->
                            <div class="row g-6">
                                <div class="col-md-6">
                                    <label class="form-label">Nombre completo</label>
                                    <input type="text" name="name" class="form-control" placeholder="Juan Pérez"
                                        value="{{ Auth::user()->name }}" required />
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Correo electrónico</label>
                                    <input type="email" name="email" class="form-control"
                                        placeholder="ejemplo@gmail.com" value="{{ Auth::user()->email }}" required />
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Teléfono</label>
                                    <input type="tel" name="phone" class="form-control" placeholder="+34 600 123 456"
                                        value="{{ Auth::user()->billing ? Auth::user()->billing->phone : '' }}" required />
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Dirección</label>
                                    <input type="text" name="address" class="form-control"
                                        placeholder="Dirección de Facturación"
                                        value="{{ Auth::user()->billing ? Auth::user()->billing->address : '' }}"
                                        required />
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Código postal</label>
                                    <input type="text" name="postal" class="form-control" placeholder="28001"
                                        value="{{ Auth::user()->billing ? Auth::user()->billing->postal : '' }}" required />
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">País</label>
                                    <select name="country" class="form-select" required>
                                        <option value="">Seleccionar</option>
                                        @php
                                            $countries = [
                                                'Alemania',
                                                'Andorra',
                                                'Argentina',
                                                'Armenia',
                                                'Australia',
                                                'Austria',
                                                'Bélgica',
                                                'Bolivia',
                                                'Bosnia y Herzegovina',
                                                'Brasil',
                                                'Canadá',
                                                'Chile',
                                                'China',
                                                'Colombia',
                                                'Costa Rica',
                                                'Cuba',
                                                'Dinamarca',
                                                'Ecuador',
                                                'Egipto',
                                                'El Salvador',
                                                'Emiratos Árabes Unidos',
                                                'España',
                                                'Estados Unidos',
                                                'Estonia',
                                                'Etiopía',
                                                'Filipinas',
                                                'Francia',
                                                'Ghana',
                                                'Grecia',
                                                'Guatemala',
                                                'Honduras',
                                                'India',
                                                'Indonesia',
                                                'Irak',
                                                'Irán',
                                                'Italia',
                                                'Japón',
                                                'Kenia',
                                                'Malasia',
                                                'Marruecos',
                                                'México',
                                                'Nicaragua',
                                                'Noruega',
                                                'Nigeria',
                                                'Panamá',
                                                'Paraguay',
                                                'Perú',
                                                'Polonia',
                                                'Portugal',
                                                'República Checa',
                                                'República Dominicana',
                                                'Rumanía',
                                                'Rusia',
                                                'Reino Unido',
                                                'Sudáfrica',
                                                'Suecia',
                                                'Suiza',
                                                'Tailandia',
                                                'Tanzania',
                                                'Uganda',
                                                'Uruguay',
                                                'Venezuela',
                                                'Vietnam',
                                            ];
                                        @endphp
                                        @foreach ($countries as $country)
                                            <option value="{{ $country }}"
                                                {{ Auth::user()->billing ? (Auth::user()->billing->country == $country ? 'selected' : '') : '' }}>
                                                {{ $country }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            @isset($planId)
                                <input type="hidden" name="plan_id" value="{{ $planId }}" />
                            @endisset

                            @isset($file)
                                <input type="hidden" name="file_id" value="{{ $file->id }}" />
                            @endisset

                        </form>
                    </div>

                    <!-- Resumen del Pedido -->
                    <div class="card-body plan-details">
                        <div class="pay-start">
                            <h4 class="mb-2">Resumen del pedido</h4>
                            <p class="mb-8">
                                Gestiona y controla tus pedidos antes, durante y después de la compra.
                            </p>
                        </div>

                        <div class="bg-lighter p-6 rounded">
                            @isset($planId)
                                @foreach ($plans as $plan)
                                    @if ($plan->id == $planId)
                                        <h3>{{ $plan->name }}</h3>
                                        @if ($plan->description)
                                            <p>{!! $plan->description !!}</p>
                                        @endif
                                        <ul class="plan-features">
                                            <li><i class="fas fa-check"></i><span><strong>Límite de descargas:
                                                        {{ $plan->downloads }}</strong></span></li>
                                            @if ($plan->features)
                                                @foreach ($plan->features as $item)
                                                    <li><i
                                                            class="fas fa-check"></i><span><strong>{{ $item['value'] }}</strong></span>
                                                    </li>
                                                @endforeach
                                            @endif
                                        </ul>
                                        <div class="plan-price">
                                            <h1 class="text-heading mb-0">$ {{ $plan->price }}</h1>
                                            <sub class="h6 text-body mb-n3">/mes</sub>
                                        </div>
                                    @endif
                                @endforeach
                            @endisset
                        </div>

                        <div class="pay-end">
                            <div>
                                @if($isStripeEnabled)
                                <button id="StripeCheckoutBtn" class="btn-pay btn-primary" form="checkoutForm">
                                    <i class="fas fa-credit-card"></i> 
                                    <span style="margin: 0 10px">Proceder con Tarjeta</span>
                                    <i class="icon-base ti tabler-arrow-right scaleX-n1-rtl"></i>
                                </button>
                                @endif
                                @if($isPaypalEnabled)
                                <button id="PaypalCheckoutBtn" class="btn-pay btn-primary" form="checkoutForm">
                                    <i class="fab fa-paypal"></i> 
                                    <span style="margin: 0 10px">Proceder con Paypal</span>
                                    <i class="icon-base ti tabler-arrow-right scaleX-n1-rtl"></i>
                                </button>
                                @endif
                            </div>

                            <p>
                                <i class="fas fa-info-circle"></i> Al continuar, aceptas nuestros <a href="{{ route('terms') }}"><strong>Términos de Servicio</strong></a> y la <a href="{{ route('privacy') }}"><strong>Política de Privacidad</strong></a>.
                                Ten en cuenta que los pagos no son reembolsables.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!--/ Sección de Checkout -->

@endsection
@push('scripts')
    <script src="{{ asset('assets/vendor/js/dropdown-hover.js') }}"></script>
    <script src="{{ asset('assets/vendor/js/mega-dropdown.js') }}"></script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {

            @if($isStripeEnabled || $isPaypalEnabled)
                const form = document.getElementById("checkoutForm");
                const submitCheckout = (route) => {
                    Swal.fire({
                        title: '¿Proceder con el pago?',
                        text: "Serás redirigido para completar tu pago.",
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Sí, continuar',
                        cancelButtonText: 'Cancelar'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            const requiredFields = form.querySelectorAll('[required]');
                            let allFilled = true;

                            requiredFields.forEach(field => {
                                if (!field.value.trim()) {
                                    allFilled = false;
                                }
                            });

                            if (allFilled) {
                                let formData = new FormData(form);
                                document.querySelector('#wloader').style.display = 'flex';
                                fetch(route, {
                                        method: "POST",
                                        headers: {
                                            "X-CSRF-TOKEN": document.querySelector(
                                                'input[name="_token"]').value
                                        },
                                        body: formData
                                    })
                                    .then(async res => {
                                        let data;
                                        try {
                                            data = await res.json();
                                        } catch {
                                            document.querySelector('#wloader').style.display =
                                                'none';
                                            throw new Error(
                                                "Respuesta inesperada del servidor");
                                        }

                                        if (res.ok && data.url) {
                                            window.location.href = data.url;
                                        } else {
                                            document.querySelector('#wloader').style.display =
                                                'none';
                                            Swal.fire("Error", data.error ??
                                                "No se pudo generar la sesión de pago",
                                                "error");
                                        }
                                    })
                                    .catch(err => {
                                        document.querySelector('#wloader').style.display = 'none';
                                        Swal.fire("Error", err.message, "error");
                                    });
                            } else {
                                Swal.fire("Error",
                                    "Por favor, rellene todos los campos del formulario de facturación.",
                                    "error");
                            }
                        }
                    });
                };
            @endif
            
            @if($isStripeEnabled)
                const stripeRoute = "{{ route('payment.process') }}";
                const StripeButton = document.getElementById("StripeCheckoutBtn");
                StripeButton.addEventListener("click", function(e) {
                    e.preventDefault();
                    submitCheckout(stripeRoute);
                });
            @endif

            @if($isPaypalEnabled)
                const PaypalButton = document.getElementById("PaypalCheckoutBtn");
                const paypalRoute = "{{ route('paypal.subscribe') }}";
                PaypalButton.addEventListener("click", function(e) {
                    e.preventDefault();
                    submitCheckout(paypalRoute);
                });
            @endif

        });
    </script>
@endpush
