# Миграционный пункт № 770 (PHP + MySQL)

Портал приёма заявлений (паспорт, регистрация ребёнка, регистрация по месту пребывания и жительства), проверка статуса по номеру и панель инспектора. Есть REST API (`/api/*`, описание в `API.md`).

Стек: **PHP 7.4+ и MySQL / MariaDB**, без фреймворков и без `npm`. Структура как в основе «Корочки.есть»: `pages/`, `helpers/`, `media/`, `scripts/`, `styles/`, плюс `api/`.

После запуска:

- сайт — http://localhost:8000/
- админка — http://localhost:8000/pages/login.php
- API — http://localhost:8000/api/health
- входы: `admin` / `admin123` и `inspector` / `migration2026`

## Как это запускается

Скрипт запуска (`scripts/start.php`) сам: проверяет PHP, подключается к MySQL, создаёт базу `migration_point`, импортирует `database.sql` (только если таблиц ещё нет) и запускает встроенный сервер PHP. Остановка — `Ctrl+C`. Если порт 8000 занят, берётся следующий свободный, а свой порт можно задать так: `--port=9000`.

Если MySQL не отвечает с настройками по умолчанию (пользователь `root` без пароля), скрипт спросит адрес, порт, пользователя, пароль и имя базы и сохранит их в `helpers/config.local.php`. Спросить заново: `--reconfigure`.

## Windows 11

1. Установите **XAMPP** (apachefriends.org): в нём уже есть PHP и MariaDB.
2. Откройте XAMPP Control Panel и нажмите **Start** у MySQL.
3. Распакуйте проект в любую папку, например `C:\migration-point`.
4. Дважды кликните **`START_WINDOWS.bat`**. В XAMPP пользователь `root` без пароля, поэтому вопросов не будет.

Вариант через Apache: положите папку в `C:\xampp\htdocs\migration-point`, в phpMyAdmin создайте базу `migration_point` и импортируйте `database.sql`, затем откройте http://localhost/migration-point/. Для API нужен `mod_rewrite` и `AllowOverride All` (в XAMPP включены по умолчанию).

## Ubuntu

```bash
sudo apt update
sudo apt install -y php-cli php-mysql mariadb-server
sudo systemctl enable --now mariadb

sudo mariadb -e "CREATE DATABASE migration_point CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                 CREATE USER 'migration'@'localhost' IDENTIFIED BY 'migration';
                 GRANT ALL ON migration_point.* TO 'migration'@'localhost';"

cd migration-point
bash start-linux.sh
```

Скрипт сначала попробует `root` без пароля. На Ubuntu он получит отказ (это нормально) и спросит параметры, ответьте: Enter, Enter, `migration`, `migration`, Enter.

## РЕД ОС

Команды как для RHEL-подобных систем. Точные названия пакетов и версии зависят от вашей версии РЕД ОС, нужен PHP **7.4 или новее** (проверка: `php -v`).

```bash
sudo dnf install -y php-cli php-mysqlnd mariadb-server
sudo systemctl enable --now mariadb

sudo mysql -e "CREATE DATABASE migration_point CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
               CREATE USER 'migration'@'localhost' IDENTIFIED BY 'migration';
               GRANT ALL ON migration_point.* TO 'migration'@'localhost';"

cd migration-point
bash start-linux.sh      # если спросит параметры: Enter, Enter, migration, migration, Enter
```

Если пакет не находится, поищите: `dnf search php | grep -i mysql`. Чтобы открыть сайт с других компьютеров сети: `sudo firewall-cmd --add-port=8000/tcp --permanent && sudo firewall-cmd --reload`.

## Пароли сотрудников

Демо-пароли годятся только для проверки. Сменить: `php scripts/set_password.php admin НовыйПароль` (минимум 8 символов, то же для `inspector`). После смены подсказка с демо-доступом на странице входа исчезает.

## Как менять тексты и фото

- **Фотоальбом-«корочка»:** панель инспектора → «Фотоальбом «корочка»». Картинки кладите в папку `media/` и указывайте путь `media/имя.jpg` (имя латиницей).
- **Услуги, сроки, документы:** таблица `service_types` (в `database.sql` или через phpMyAdmin).
- **Тексты страниц:** `pages/index.php`, `pages/layout.php` (шапка и подвал).
- **Статусы и поля формы:** `helpers/constants.php`.
- **Оформление:** `styles/style.css`.

Страницы PHP подхватывают правки сразу, перезапуск не нужен.

## Если что-то не работает

| Симптом | Что делать |
| --- | --- |
| `php` не найден | Установите PHP (Ubuntu `php-cli`, РЕД ОС `php-cli`, Windows — XAMPP). |
| Не включено расширение `pdo_mysql` | Ubuntu: `sudo apt install php-mysql`. РЕД ОС: `php-mysqlnd`. Windows: PHP из XAMPP. |
| `Connection refused` | MySQL/MariaDB не запущена: XAMPP → Start у MySQL; Linux → `sudo systemctl start mariadb`. |
| `Access denied` | Неверный пользователь или пароль: `php scripts/start.php --reconfigure`. |
| «Сервис временно недоступен» на сайте | Нет связи с БД или не импортирован `database.sql`: запустите мастер ещё раз. |
| Хочу вернуть демо-данные | `php scripts/start.php --reset-db` (удалит все заявления). |

Проверка, что всё живо: http://localhost:8000/api/health → `{"ok":true}`.

## Состав проекта

```
api/index.php        REST API (единая точка входа)
helpers/             подключение к БД, общие функции, слой данных (repo.php)
pages/               страницы сайта и админки
media/               картинки
scripts/             start.php (мастер запуска), set_password.php, script.js
styles/style.css     стили
database.sql         схема и демо-данные (MySQL / MariaDB)
router.php           маршрутизатор встроенного сервера PHP
.htaccess            правила для Apache (API и защита служебных файлов)
start-linux.sh       запуск на Linux
START_WINDOWS.bat    запуск на Windows
```

Внимание: `database.sql` при ручном импорте пересоздаёт таблицы и стирает данные.
