# Быстрый старт с PHP SDK

1. Подключите SDK через Composer и настройте PSR-18 HTTP-клиент и PSR-17 фабрику запросов. Пример использует Guzzle. [Установка и пример](../README.md)
2. Передайте origin тестового обменника в `Config`. Для подписанных операций передайте Bearer-токен и ключ HMAC, выданные одной интеграции.
3. Вызовите `$client->platform()->ping()` для публичного чтения. `$client->platform()->privatePing()` проверяет Bearer-токен и подпись HMAC v2.
4. Читайте `result->status`, `result->siteName` и `result->time`. Для трассировки используйте `metadata->requestId` и `metadata->correlationId`. Язык ответа задаётся через `Config` или `RequestOptions` для вызова.

Для запуска интеграционного теста укажите `IEX_SDK_TEST_ORIGIN`, `IEX_SDK_TEST_BEARER_TOKEN` и `IEX_SDK_TEST_HMAC_SECRET` в окружении процесса и выполните `composer test:live`.

## Первый обмен

Получите `quote()`, перенесите его snapshot в `CreateOrderRequest` и выполните `preflight()`. Если сервер разрешил создание, сохраните ключ операции и байты из `toJson()` перед вызовом `orders()->create()`. Для проверки факта оплаты используйте `orders()->paymentStatus()`.

Верификация и загрузка файлов доступны через `verification()`, партнёрские выплаты — через `partner()`, подписки и журнал доставки — через `webhooks()`. Для входящих событий создайте `Verifier` с секретом подписки и передайте ему сырое тело HTTP-запроса. [Полный пример и список областей](../README.md)
