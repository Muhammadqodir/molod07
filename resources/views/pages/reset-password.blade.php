@extends('layouts.blank')

@section('title', 'Новый пароль')

@section('content')
    <div class="flex align-items-center justify-content-center min-h-[100vh]">
        <div class="bg-white m-auto rounded-2xl shadow-xl flex w-full max-w-4xl overflow-hidden">
            <div class="hidden md:block w-1/2 relative bg-[#e5efff]">
                <img src="/images/usr-reg.png" alt="" class="inset-0 w-full object-cover" />
            </div>

            <div class="w-full md:w-1/2 p-8 md:p-12">
                <div class="flex justify-between items-center mb-6">
                    <a href="{{ route('login') }}" class="text-sm text-gray-500 hover:text-gray-700">Назад ко входу</a>
                    <span class="text-sm text-primary">Восстановление пароля</span>
                </div>

                <h2 class="text-3xl font-semibold text-gray-800 mb-2">Новый пароль</h2>
                <p class="text-sm text-gray-500 mb-6">
                    Придумайте новый пароль — не менее 8 символов. После сохранения все ваши сеансы на других
                    устройствах будут завершены.
                </p>

                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <x-input name="email" type="email" label="E-mail" placeholder="Укажите e-mail"
                        value="{{ $email }}" autocomplete="email" required />
                    <x-input name="password" type="password" label="Новый пароль" placeholder="Не менее 8 символов"
                        autocomplete="new-password" required />
                    <x-input name="password_confirmation" type="password" label="Повторите новый пароль"
                        placeholder="Повторите новый пароль" autocomplete="new-password" required />
                    <x-button type="submit" class="w-full mt-5">Сохранить пароль</x-button>
                </form>

                <p class="text-sm text-gray-500 mt-6">
                    Ссылка устарела? <a href="{{ route('password.request') }}" class="text-primary hover:underline">Запросить новую</a>
                </p>
            </div>
        </div>
    </div>

    @include('inc.auth.flash')
@endsection
