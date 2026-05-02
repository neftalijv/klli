<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-slate-50 antialiased dark:bg-slate-950">

        <div class="flex min-h-screen flex-col items-center justify-center p-6 md:p-12">

            {{-- Logo in white card --}}
            <div class="mb-10 rounded-2xl bg-white px-20 py-7 shadow-2xl dark:shadow-black/40">
                <img src="{{ asset('images/etna20-logo.png') }}" alt="ETNA20" class="h-50 w-auto" />
            </div>

            {{-- Headline --}}
            <div class="mb-10 max-w-xl text-center">
                <h1 class="text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl dark:text-white">
                    Sistema de Recibos
                </h1>
                <p class="mt-4 text-lg text-slate-600 dark:text-slate-400">
                    Plataforma de administración para el registro y generación de comprobantes de pago del condominio ETNA20.
                </p>
            </div>

            {{-- CTA buttons --}}
            <div class="mb-16 flex flex-wrap items-center justify-center gap-4">
                @auth
                    <a
                        href="{{ route('dashboard') }}"
                        class="rounded-2xl bg-emerald-600 px-8 py-3 font-semibold text-white shadow-lg transition hover:bg-emerald-500"
                    >
                        Ir al panel &rarr;
                    </a>
                @else
                    <a
                        href="{{ route('login') }}"
                        class="rounded-2xl bg-emerald-600 px-8 py-3 font-semibold text-white shadow-lg transition hover:bg-emerald-500"
                    >
                        Iniciar sesión
                    </a>
                    @if (Route::has('register'))
                        <a
                            href="{{ route('register') }}"
                            class="rounded-2xl border border-slate-200 bg-white px-8 py-3 font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:border-slate-500 dark:hover:bg-slate-700"
                        >
                            Registrarse
                        </a>
                    @endif
                @endauth
            </div>

            {{-- Feature cards --}}
            <div class="grid w-full max-w-2xl gap-4 sm:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 text-center dark:border-slate-800 dark:bg-slate-900">
                    <div class="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                        </svg>
                    </div>
                    <div class="font-semibold text-slate-900 dark:text-white">Gestión de edificios</div>
                    <div class="mt-1 text-xs text-slate-600 dark:text-slate-400">Selecciona edificio y departamento</div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6 text-center dark:border-slate-800 dark:bg-slate-900">
                    <div class="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-600/20 text-emerald-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                        </svg>
                    </div>
                    <div class="font-semibold text-slate-900 dark:text-white">Generación de recibos</div>
                    <div class="mt-1 text-xs text-slate-600 dark:text-slate-400">Comprobantes de pago en PDF</div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6 text-center dark:border-slate-800 dark:bg-slate-900">
                    <div class="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 3.75 9.375v-4.5ZM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 0 1-1.125-1.125v-4.5ZM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 13.5 9.375v-4.5Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 6.75h.75v.75h-.75v-.75ZM6.75 16.5h.75v.75h-.75v-.75ZM16.5 6.75h.75v.75h-.75v-.75ZM13.5 13.5h.75v.75h-.75v-.75ZM13.5 19.5h.75v.75h-.75v-.75ZM19.5 13.5h.75v.75h-.75v-.75ZM19.5 19.5h.75v.75h-.75v-.75ZM16.5 16.5h.75v.75h-.75v-.75Z" />
                        </svg>
                    </div>
                    <div class="font-semibold text-slate-900 dark:text-white">Validación QR</div>
                    <div class="mt-1 text-xs text-slate-600 dark:text-slate-400">Verifica la autenticidad del recibo</div>
                </div>
            </div>

        </div>

    </body>
</html>
