<x-sidebar>

    <x-sidebar-link route="youth.profile" icon="user-circle" label="Личные данные" />
    <x-sidebar-link route="youth.points" icon="database" label="Баллы" />
    <x-sidebar-link route="youth.qrcode" icon="square" label="Мой QR-код" />
    {{-- <x-sidebar-link icon="ticket" label="Купоны" /> --}}
    <x-sidebar-link icon="calendar" label="Мероприятия" route="youth.events" />
    <x-sidebar-link icon="briefcase" label="Вакансии" route="youth.vacancies" />
    <hr class="my-2">
    <x-sidebar-link route="settings" icon="settings" label="Настройки" />
    {{-- <x-sidebar-link icon="bell" label="Уведомления" /> --}}
    <x-sidebar-link icon="help-circle" label="Поддержка" />
</x-sidebar>
