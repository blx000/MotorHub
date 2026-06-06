# Backend MotorHub

PHP backend предоставляет REST API для пользователей, двигателей и запросов подбора.

## Запуск

```bash
npm run backend
```

или напрямую:

```bash
php -S 127.0.0.1:3000 -t Source/backend/public
```

## Основные файлы

```text
public/index.php          точка входа API
src/Router.php            маршрутизация
src/Controllers           контроллеры
src/Models                бизнес-логика и JSON-хранилище
src/Support               ответы и токены
data/*.json               данные приложения
```
