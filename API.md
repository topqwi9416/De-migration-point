# REST API миграционного пункта № 770

Базовый адрес: `http://localhost:8000/api` (порт зависит от запуска). Формат — JSON (UTF-8), даты — ISO 8601 в UTC.
Точка входа — `api/index.php`; под встроенным сервером маршруты обрабатывает `router.php`, под Apache — `.htaccess`.

## Авторизация

Сотрудники входят через `POST /api/auth/login`; сервер ставит cookie `mp_admin_session` (PHP-сессия). Токенов и ключей нет, клиент должен хранить cookie.
Изменяющие запросы сотрудников (`POST`, `PATCH`, `DELETE`) принимаются только с того же origin либо не из браузера (curl, скрипты). Запросы из чужого сайта получают `403`.

Демо-учётки: `admin` / `admin123`, `inspector` / `migration2026` (смена пароля: `php scripts/set_password.php admin НовыйПароль`).

## Формат ошибок

Любая ошибка — это HTTP-код 4xx/5xx и тело `{"error": "текст"}`.

| Код | Когда |
|---|---|
| 400 | неверные данные или ID |
| 401 | нужна авторизация сотрудника / неверный пароль |
| 403 | запрос с чужого origin |
| 404 | запись или маршрут не найдены |
| 405 | метод не поддерживается (заголовок `Allow`) |
| 503 | база данных недоступна |

## Эндпоинты

| Метод и путь | Доступ | Описание |
|---|---|---|
| `GET /api/health` | открыто | проверка сервера и БД: `{"ok": true}` |
| `GET /api/services` | открыто | справочник услуг |
| `GET /api/stats` | открыто | счётчики для главной |
| `GET /api/gallery` | открыто* | фотоальбом (*сотрудникам — включая скрытые) |
| `POST /api/gallery` | сотрудник | добавить фото |
| `PATCH /api/gallery/:id` | сотрудник | изменить фото |
| `DELETE /api/gallery/:id` | сотрудник | удалить фото |
| `POST /api/applications` | открыто | подать заявление |
| `GET /api/applications?tracking=MP-2026-0001` | открыто | статус и история по номеру |
| `GET /api/applications` | сотрудник | список с фильтрами `status`, `serviceType`, `q` и счётчиками |
| `GET /api/applications/:id` | сотрудник | заявление целиком + история |
| `PATCH /api/applications/:id` | сотрудник | сменить статус и/или комментарий |
| `DELETE /api/applications/:id` | сотрудник | удалить заявление |
| `POST /api/auth/login` | открыто | вход |
| `GET /api/auth/me` | — | текущий сотрудник (`401`, если не вошли) |
| `POST /api/auth/logout` | — | выход |

### Значения

- `serviceType`: `passport_change_loss`, `child_registration`, `temporary_registration`, `permanent_registration`
- `status`: `new` (Принята), `in_review` (На рассмотрении), `approved` (Одобрена), `ready_for_pickup` (Готово к выдаче), `rejected` (Отклонена)

### `POST /api/applications` — подать заявление

Тело:

```json
{
  "serviceType": "temporary_registration",
  "applicantFullName": "Иванов Иван Иванович",
  "applicantBirthDate": "1995-05-05",
  "applicantPhone": "+7 (900) 123-45-67",
  "applicantEmail": "ivan@example.ru",
  "currentPassport": "4512 883920",
  "address": "г. Москва, ул. Тверская, д. 1",
  "details": { "stayAddress": "г. Москва, ул. Садовая, д. 5", "stayDuration": "12 месяцев" }
}
```

Обязательны `serviceType`, `applicantFullName`, `applicantBirthDate` (`ГГГГ-ММ-ДД` или `ДД.ММ.ГГГГ`, не из будущего), `applicantPhone` (не менее 10 цифр). Остальное необязательно.
В `details` принимаются только поля выбранной услуги (остальные отбрасываются):

| Услуга | Поля `details` |
|---|---|
| `passport_change_loss` | `reason`, `previousPassportSeries`, `previousPassportNumber`, `lossCircumstances` |
| `child_registration` | `childFullName`, `childBirthDate`, `birthCertificateNumber`, `parentPassport`, `registrationAddress` |
| `temporary_registration` | `stayAddress`, `stayDuration`, `ownerFullName`, `purpose` |
| `permanent_registration` | `newAddress`, `previousAddress`, `ownershipBasis`, `cadastralOrDocNumber` |

Ответ `201`: `{"application": {...}, "trackingNumber": "MP-2026-0007"}`.

### `GET /api/applications?tracking=…` — публичный статус

Номер регистронезависимый. Ответ `200`:

```json
{
  "application": { "id": 2, "trackingNumber": "MP-2026-0002", "serviceType": "child_registration", "status": "in_review",
                   "applicantFullName": "…", "adminComment": "…", "createdAt": "…", "updatedAt": "…" },
  "history": [ { "id": 4, "applicationId": 2, "oldStatus": "new", "newStatus": "in_review", "comment": "…", "changedBy": "…", "createdAt": "…" } ]
}
```

Телефон, паспорт и адрес заявителя в публичный ответ не попадают. Неизвестный номер — `404`.

### `GET /api/applications` — список (сотрудник)

Параметры: `status` (одно из значений выше или `all`), `serviceType`, `q` (поиск по номеру, ФИО, телефону, паспорту).
Ответ: `{"applications": [ … ], "stats": {"total": 6, "new": 1, "in_review": 2, "approved": 1, "ready_for_pickup": 1, "rejected": 1}}` — `stats` считается по всем заявлениям, а не по фильтру.

### `PATCH /api/applications/:id` — решение инспектора

```json
{ "status": "approved", "adminComment": "Документы проверены" }
```

Оба поля необязательны: не переданное не меняется, `"adminComment": null` очищает комментарий. Каждое изменение записывается в историю от имени вошедшего сотрудника. Ответ: `{"application": {...}, "history": [...]}`.

### Фотоальбом

`POST /api/gallery`:
```json
{ "title": "Окно выдачи", "caption": "Подпись под фото", "imageUrl": "media/gallery-window.jpg", "stampCode": "МП-770-05", "sortOrder": 5 }
```
`title`, `caption`, `imageUrl` обязательны. `imageUrl` — путь от корня проекта (`media/файл.jpg`) или полный `https://…`. Ответ `201`: `{"photo": {...}}`.

`PATCH /api/gallery/:id` принимает любое из полей `title`, `caption`, `imageUrl`, `stampCode`, `sortOrder` (целое ≥ 0), `isActive` (`true`/`false`).

### Авторизация

`POST /api/auth/login` с телом `{"username": "admin", "password": "admin123"}` → `{"user": {"id": 1, "username": "admin", "fullName": "…", "role": "…"}}`.

## Пример на curl

```bash
# публичный статус
curl "http://localhost:8000/api/applications?tracking=MP-2026-0001"

# вход, сохранение cookie и работа с заявлениями
curl -c cj.txt -X POST http://localhost:8000/api/auth/login \
     -H "Content-Type: application/json" -d '{"username":"admin","password":"admin123"}'
curl -b cj.txt "http://localhost:8000/api/applications?status=in_review"
curl -b cj.txt -X PATCH http://localhost:8000/api/applications/5 \
     -H "Content-Type: application/json" -d '{"status":"approved","adminComment":"Одобрено"}'
```

## Таблицы БД

`service_types`, `applications`, `application_history`, `gallery_photos`, `admin_users` — описаны в `database.sql`.
