# Экосистема it.camp

## Первый запуск

Из корня репозитория. Сначала шлюз: он создаёт сеть `web`. Первый запуск CRM ставит `vendor` внутри контейнера.

### Локально

В `/etc/hosts`:

```text
127.0.0.1 local.it.camp local.crm.it.camp
```

```bash
docker compose --project-directory it.camp.proxy up -d
docker compose --project-directory it.camp up -d
docker compose --project-directory crm.it.camp up -d --build
```

Файлы `docker-compose.prod.yml` локально не подключать. Панель шлюза откроется на http://localhost:8080/dashboard/.

### Продакшен

Строка в `/etc/hosts` не нужна. Шлюз и CRM запускаются с продовым файлом, лендинг — без него.

```bash
docker compose --project-directory it.camp.proxy -f it.camp.proxy/docker-compose.yml -f it.camp.proxy/docker-compose.prod.yml up -d
docker compose --project-directory it.camp up -d
docker compose --project-directory crm.it.camp -f crm.it.camp/docker-compose.yml -f crm.it.camp/docker-compose.prod.yml up -d --build
```

Продовый файл включает HTTPS и выключает панель Traefik. Явный `-f` не подхватывает локальный `docker-compose.override.yml`, порт 8080 на сервере не открывается.

## Продукты

Сервисы, с которыми работает клиент.

### it.camp
#### Лендинг

Статическая страница it.camp на nginx.

* Локально: http://local.it.camp
* Продакшен: https://it.camp

### crm.it.camp
#### Клиенты

##### backend

API на Symfony и PHP.

* Локально: http://local.crm.it.camp/api
* Продакшен: https://crm.it.camp/api

###### Запуск

```bash
docker-compose up --build -d
bin/console doctrine:database:create
bin/console doctrine:migrations:migrate --no-interaction
bin/console doctrine:fixtures:load --no-interaction
```

###### Стек технологий

* Symfony 7.4.20
* PHP 8.2.34

##### frontend

Монолит пока показывает стандартную страницу Symfony.

* Локально: http://local.crm.it.camp/
* Продакшен: https://crm.it.camp/

SPA открывается параметром `ui=app`.

* Локально: http://local.crm.it.camp/?ui=app
* Продакшен: https://crm.it.camp/?ui=app

Обратно на монолит параметром `ui=web`.

* Локально: http://local.crm.it.camp/?ui=web
* Продакшен: https://crm.it.camp/?ui=web

## Инфраструктура

Сервисы, через которые проходят запросы.

### it.camp.proxy
#### Шлюз

Traefik принимает запросы и направляет их к сервисам. Слушает порты 80 и 443.

* Локально: http://localhost:8080/dashboard/
* Продакшен: панель выключена

#### Стек технологий

* Traefik

## Порядок разработки

* Собрал первоначальную сборку
