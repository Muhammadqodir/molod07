@extends('layouts.blank')

@section('title', 'Восстановление пароля')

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

                <h2 class="text-3xl font-semibold text-gray-800 mb-2">Забыли пароль?</h2>

                @if (session('status'))
                    <div class="flex gap-3 rounded-xl bg-green-50 border border-green-200 p-4 mt-4 text-sm text-green-800">
                        <x-lucide-mail-check class="w-5 h-5 flex-none mt-0.5" />
                        <p>{{ session('status') }}</p>
                    </div>
                    <a href="{{ route('login') }}" class="inline-block mt-6 text-primary text-sm hover:underline">
                        Вернуться ко входу
                    </a>
                @else
                    <p class="text-sm text-gray-500 mb-6">
                        Укажите e-mail, который вы использовали при регистрации. Мы отправим на него ссылку для
                        создания нового пароля.
                    </p>

                    <form method="POST" action="{{ route('password.email') }}">
                        @csrf
                        <x-input name="email" type="email" label="E-mail" placeholder="Укажите e-mail"
                            autocomplete="email" required />
                        <x-button type="submit" class="w-full mt-5">Отправить ссылку</x-button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    @include('inc.auth.flash')
@endsection
