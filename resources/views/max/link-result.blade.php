<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $success ? 'Аккаунт привязан' : 'Ошибка привязки' }}</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f5f6f8; color: #17191c; }
        main { max-width: 560px; margin: 12vh auto 0; padding: 32px 24px; text-align: center; }
        h1 { font-size: 28px; margin: 0 0 16px; }
        p { font-size: 17px; line-height: 1.5; margin: 0 0 28px; }
        a { display: inline-block; padding: 12px 20px; color: #fff; background: #1769e0; text-decoration: none; }
    </style>
</head>
<body>
<main>
    <h1>{{ $success ? 'Готово' : 'Не получилось' }}</h1>
    <p>{{ $message }}</p>
    @if($botUrl)
        <a href="{{ $botUrl }}">{{ $retry ? 'Получить новую ссылку' : 'Вернуться в бот' }}</a>
    @endif
</main>
</body>
</html>
