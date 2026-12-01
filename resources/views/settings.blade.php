@extends('layouts.sidebar-layout')

@section('title', 'Настройки')

@section('content')
    <h1 class="text-3xl">Настройки</h1>

    {{-- Смена логина --}}
    <form action="{{ route('settings.email') }}" method="post" class="mt-6">
        @csrf
        @method('PUT')

        <div class="flex items-center gap-2 text-md text-gray-800 font-medium">
            <x-lucide-at-sign class="w-5 h-5" />
            <span>Логин (e-mail)</span>
        </div>
        <p class="text-sm text-gray-500 mt-1 mb-4">
            Текущий логин: <span class="text-gray-800">{{ Auth::user()->email }}</span>
        </p>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-4 gap-y-0">
            <x-input type="email" label="Новый e-mail" name="email" placeholder="Укажите новый e-mail" />
            <x-input type="password" label="Текущий пароль" name="current_password" id="email_current_password"
                placeholder="Для подтверждения" autocomplete="current-password" />
        </div>

        <x-button class="mt-3" type="submit">Сменить логин</x-button>
    </form>

    <hr class="my-8">

    {{-- Смена пароля --}}
    <form action="{{ route('settings.password') }}" method="post">
        @csrf
        @method('PUT')

        <div class="flex items-center gap-2 text-md text-gray-800 font-medium mb-4">
            <x-lucide-key-round class="w-5 h-5" />
            <span>Пароль</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-x-4 gap-y-0">
            <x-input type="password" label="Текущий пароль" name="current_password" id="password_current_password"
                placeholder="Введите текущий пароль" autocomplete="current-password" />
            <x-input type="password" label="Новый пароль" name="password" placeholder="Не менее 8 символов"
                autocomplete="new-password" />
            <x-input type="password" label="Повторите новый пароль" name="password_confirmation"
                placeholder="Повторите новый пароль" autocomplete="new-password" />
        </div>

        <x-button class="mt-3" type="submit">Сменить пароль</x-button>
    </form>
@endsection
