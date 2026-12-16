@extends('layouts.app')

@php
    $registering = $registering ?? false;
    $title = $registering ? 'Регистрация' : 'Вход';
@endphp

@section('title', $title)
@section('meta_description', $title.' в ТерраГайд, чтобы сохранять виды в избранное.')

@php
    $labelClass = 'block text-xs text-[#8EA89D]';
    $inputClass = 'mt-1.5 block w-full rounded-lg border border-emerald-900/50 bg-[#0B130E] px-3 py-2 text-sm text-[#F3EFEA] placeholder:text-[#8EA89D]/50 transition-colors focus:border-amber-500/50 focus:outline-none focus:ring-2 focus:ring-amber-500/20';
@endphp

@section('content')
    <div class="login-layout mx-auto grid w-full max-w-4xl gap-10 lg:grid-cols-5 lg:items-center">
        <div class="hidden lg:col-span-2 lg:block">
            <p class="font-serif text-sm italic text-[#8EA89D]">Полевые заметки</p>
            <p class="mt-3 font-serif text-3xl leading-snug text-[#F5F2EB]">
                «Первое, что покупают, — не питомца, а термометр.»
            </p>
            <p class="mt-3 text-sm leading-6 text-[#A2B3A8]">
                Избранное хранит виды и считает, во сколько обойдётся их запуск.
            </p>
        </div>

        <div class="lg:col-span-3">
            <h1 class="font-serif text-4xl leading-tight text-[#F5F2EB]">{{ $title }}</h1>
            <p class="mt-2 text-sm text-[#A2B3A8]">{{ $registering ? 'Создайте аккаунт' : 'Войдите' }}, чтобы сохранять питомцев в избранное и видеть смету запуска.</p>

            <form method="POST" action="{{ route($registering ? 'register.store' : 'login.store') }}" class="relative mt-6 overflow-hidden rounded-2xl border border-emerald-500/15 bg-[#111D16]/80 p-6 shadow-2xl shadow-emerald-950/50 backdrop-blur-md before:absolute before:inset-x-0 before:top-0 before:h-[1px] before:bg-gradient-to-r before:from-transparent before:via-amber-400/30 before:to-transparent">
                @csrf

                @if ($errors->any())
                    <div role="alert" class="mb-5 rounded-lg border border-rose-800/40 bg-rose-950/60 px-4 py-3 text-sm text-rose-300">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div class="space-y-5">
                    @if ($registering)
                        <div>
                            <label for="name" class="{{ $labelClass }}">Имя</label>
                            <input type="text" id="name" name="name" value="{{ old('name') }}"
                                   required maxlength="50" autofocus autocomplete="name" class="{{ $inputClass }}">
                        </div>
                    @endif
                    <div>
                        <label for="email" class="{{ $labelClass }}">E-mail</label>
                        <input type="email"
                               id="email"
                               name="email"
                               value="{{ old('email') }}"
                               required
                               @if (! $registering) autofocus @endif
                               autocomplete="username"
                               class="{{ $inputClass }}">
                    </div>

                    <div>
                        <label for="password" class="{{ $labelClass }}">Пароль{{ $registering ? ' · минимум 8 символов' : '' }}</label>
                        <input type="password"
                               id="password"
                               name="password"
                               required
                               @if ($registering) minlength="8" @endif
                               autocomplete="{{ $registering ? 'new-password' : 'current-password' }}"
                               class="{{ $inputClass }}">
                    </div>

                    @if ($registering)
                        <div>
                            <label for="password_confirmation" class="{{ $labelClass }}">Повторите пароль</label>
                            <input type="password" id="password_confirmation" name="password_confirmation"
                                   required minlength="8" autocomplete="new-password" class="{{ $inputClass }}">
                        </div>
                    @else
                        <label class="flex cursor-pointer items-center gap-2.5 text-sm text-[#A2B3A8]">
                            <input type="checkbox" name="remember" value="1" class="size-4 rounded-lg border border-emerald-700/50 bg-[#0B130E] accent-emerald-600">
                            Запомнить меня
                        </label>
                    @endif
                </div>

                <button type="submit" class="mt-6 inline-flex w-full items-center justify-center rounded-lg border border-amber-500/40 bg-amber-600 px-4 py-2.5 text-sm font-medium text-stone-950 transition-colors hover:bg-amber-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 focus-visible:ring-offset-2 focus-visible:ring-offset-[#111D16]">
                    {{ $registering ? 'Создать аккаунт' : 'Войти' }}
                </button>
            </form>

            <p class="mt-4 text-center text-sm text-[#A2B3A8]">
                {{ $registering ? 'Уже есть аккаунт?' : 'Нет аккаунта?' }}
                <a href="{{ route($registering ? 'login' : 'register') }}" class="font-medium text-amber-300 hover:text-amber-200">
                    {{ $registering ? 'Войти' : 'Зарегистрироваться' }}
                </a>
            </p>
        </div>
    </div>
@endsection
