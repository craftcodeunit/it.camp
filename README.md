# Экосистема it.camp

## Первый запуск

Из корня репозитория:

```bash
make up
```

`make up` смотрит, есть ли у машины адрес `84.243.180.127`. Есть — прод, нет — локально. Принудительно: `ITCAMP_ENV=prod make up` или `ITCAMP_ENV=local make up`.

Сначала поднимается шлюз, он создаёт сеть `web`. Первый запуск CRM ставит `vendor` внутри контейнера.

### Локально

В `/etc/hosts`:

```text
127.0.0.1 local.it.camp local.crm.it.camp local.driftwood.it.camp
```

Файлы `docker-compose.prod.yml` не подключаются. Панель шлюза откроется на http://localhost:8080/dashboard/.

### Продакшен

Строка в `/etc/hosts` не нужна. Шлюз и CRM запускаются с продовым файлом, лендинг — без него. Продовый файл включает HTTPS и выключает панель Traefik. Порт 8080 на сервере не открывается.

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

### driftwood.it.camp
#### Палки

Магазин дрифтвуда. Каталог, категории и корзина.

* Локально: http://local.driftwood.it.camp/
* Продакшен: https://driftwood.it.camp/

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
