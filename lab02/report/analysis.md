# Лабораторная работа №2

## Анализ веб-приложения и клиент-серверного взаимодействия

---

## 1. Исследуемая информационная система

- **Название:** Wildberries
- **Адрес:** [https://www.wildberries.ru/](https://www.wildberries.ru/)
- **Вариант:** 2 (номер в списке группы: 23; `23 % 11 + 1 = 2`)
- **Пользовательский сценарий:** поиск товара (`отпариватель ручной для одежды` / `отпариватель ручной для одежды мощный`) и просмотр результатов выдачи и карточки товара (`CosmoLite`, артикул `773952097`).

Работа является продолжением лабораторной работы №1: в ней исследуется фактический сетевой обмен по протоколу HTTPS между браузером (Frontend), API, серверной частью (Backend) и внешними CDN-ресурсами с помощью инструментов разработчика DevTools, а наблюдаемые факты чётко отделяются от архитектурных предположений.

---

## 2. Анализ HTTP-запросов

Во вкладке **DevTools → Network (фильтр Fetch/XHR)** при вводе поискового запроса и загрузке выдачи зафиксировано `19 / 156` запросов (`132 kB / 207 kB transferred`, `122,191 kB / 128,127 kB resources`).

### 2.1. Таблица наблюдаемых HTTP-запросов

| Метод | URL / имя запроса | Тип | Статус | Размер | Инициатор | Назначение |
| --- | --- | --- | --- | --- | --- | --- |
| `GET` | `/__internal/u-suggests/suggests/api/v5/hint?ab_testing=false&gender=common&locale=ru&lang=ru&appType=1&...&query=...` | `fetch` (API) | `200 OK` | `0.5–0.9 kB` | `entry.da5ae4752b888593.js:1` | Получение поисковых подсказок и тегов уточнения по мере ввода текста |
| `GET` | `search?ab_testing=false&appType=1&curr=rub&dest=...&resultset=catalog&sort=popular&spp=30&suppressSpellcheck=false` | `fetch` (API) | `200` | `51.3 kB` | `entry.da5ae4752b888593.js:1` | Получение списка товаров (каталожной выдачи) по поисковому запросу |
| `GET` | `search?ab_testing=false&appType=1&autoselectFilters=true&resultset=filters&scale=3&spp=30&suppressSpellcheck=false` | `fetch` (API) | `200` | `5.5 kB` | `entry.da5ae4752b888593.js:1` | Получение доступных фильтров для найденной категории товаров |
| `GET` | `query?query=...&locale=ru&uclusters=1&uScale=5&min=1&ab_testing=false` | `fetch` (API) | `200` | `1.6 kB` | `entry.da5ae4752b888593.js:1` | Уточняющие параметры / кластеры поискового запроса |
| `GET` | `search?appType=2&curr=rub&dest=-1259570999&spp=30&...&minquantity=3&limit=10` | `fetch` (API) | `200` | `11.1 kB` | `entry.da5ae4752b888593.js:1` | Дополнительная выборка карточек (рекомендации / блок выдачи) |
| `GET` *(предполож.)* | `e-ai-poo-v12.json.hash`, `e-ai-poo-fn-v12.json`, `e-ai-poo-rn-v12.json` | `fetch` (данные/кэш) | `200` | `(disk cache)` | `syncPickups.2b0fa9b032de2771.js:1` | Загрузка / синхронизация справочника пунктов выдачи заказов (ПВЗ) |
| `POST` *(предполож.)* | `frontend-analytics` | `fetch` (API) | `200` | `1.0 kB` | `58526.64cc93c49dc6bf9.js:1` | Отправка событий клиентской аналитики и телеметрии |
| `GET` | `https://static-basket-01.wbbasket.ru/vol2/site/app/c/react-app.185dd1368f4dd043.js` | `Script` (файл CDN) | `200` | — | HTML-документ | Загрузка основного клиентского React SPA-бандла |
| `GET` | `1210.5ffa472569344614.js`, `react-app.1…476ab.css` | `Script` / `Stylesheet` | `200` | `5.6 kB` (чанк) | — | Подгрузка JS-чанков и таблицы стилей интерфейса |

### 2.2. Разделение на API-запросы и файловые ресурсы

- **API-запросы (`Fetch/XHR`):** динамическое взаимодействие клиента с сервером — запросы подсказок (`/suggests/api/v5/hint`), каталожной выдачи (`search?resultset=catalog`), фильтров (`search?resultset=filters`), кластеров (`query?...`) и телеметрии (`frontend-analytics`).
- **Непосредственно загружаемые файлы (CDN и кэш):** клиентские JS-бандлы, CSS-стили и справочные JSON-файлы ПВЗ (`e-ai-poo-*.json`, загруженные из `disk cache` браузера).

![Список HTTP-запросов в DevTools Network](../images/screenshots/step2-network.png)

---

## 3. Анализ HTTP-ответов

### 3.1. Заголовки корневого ответа `https://www.wildberries.ru/` (наблюдаемый факт)

- `server: wbaas` — ответ проходит через защитный балансировщик периметра;
- `strict-transport-security: max-age=31536000; preload; always` — обязательное использование шифрования HTTPS (HSTS);
- `x-frame-options: DENY always`, `x-content-type-options: nosniff` — защита от встраивания во фреймы и подмены MIME-типа;
- `content-security-policy-report-only` — политика допустимых источников ресурсов (`wildberries.ru`, `wb.ru`, `wbbasket.ru`, `wbcontent.net`, `api-maps.yandex.ru`, `yastatic.net`, `wibes.ru`, `nel.wb.ru`).

### 3.2. Детальный разбор запроса и ответа API подсказок (`hint`)

Для углублённого анализа выбран запрос подсказок `/__internal/u-suggests/suggests/api/v5/hint?...` (вкладки **Headers** и **Preview**):

| Параметр ответа | Наблюдаемое значение |
| --- | --- |
| **Request URL** | `https://www.wildberries.ru/__internal/u-suggests/suggests/api/v5/hint?ab_testing=false&gender=common&locale=ru&lang=ru&appType=1&...&query=...` |
| **Request Method** | `GET` |
| **Status Code** | `200 OK` |
| **Remote Address** | `185.62.203.2:443` |
| **Referrer Policy** | `no-referrer-when-downgrade` |
| **Количество заголовков ответа** | `Response headers (21)` |
| **Тип данных ответа** | `JSON` (структурированный объект подсказок во вкладке **Preview**) |
| **Заголовки запроса (`Request headers`)** | `:authority: www.wildberries.ru`, `:scheme: https`, `Accept: */*`, `Accept-Encoding: gzip, deflate, br, zstd`, `Accept-Language: ru,en;q=0.9`, `Referer: https://www.wildberries.ru/catalog/0/search.aspx?...`, `Sec-Fetch-Dest: empty`, `Sec-Fetch-Mode: cors`, `Sec-Fetch-Site: same-origin`, `X-Requested-With: XMLHttpRequest`, `X-Spa-Version: 14.14.7`, `X-UserId: 0` *(значения `Cookie` и `DeviceId` скрыты)* |

**Содержимое ответа (`Preview`):**  
Сервер вернул JSON-объект, содержащий два ключевых блока:

- `bl` — массив блоков подсказок:
  - элемент `0` (`t: "tag"`) — быстрые теги уточнения запроса в интерфейсе: `el` со значениями `профессиональный`, `беспроводной`, `3000 вт`, `вертикальный`, `xiaomi`, `вакуумный`;
  - элемент `1` (`t: "sugg"`) — выпадающие текстовые подсказки: `"отпариватель ручной для одежды мощный профессиональный"`, `"отпариватель ручной для одежды мощный беспроводной"`, `"отпариватель ручной для одежды мощный 4 в 1"`, `"отпариватель ручной для одежды мощный 6000 вт"` и др.;
- `mt` — метаданные ответа (`dmtr: 1`, `matr: -1`, `madr: 2`, `alts: true`, `altt: false`, `logs`).

![Вкладка Headers (общие сведения и URL запроса hint)](../images/screenshots/step3-headers.png)

![Вкладка Headers (заголовки запроса, Cookie и DeviceId скрыты)](../images/screenshots/step3-headers-request.png)

![Вкладка Preview (структура JSON-ответа API подсказок)](../images/screenshots/step3-response.png)

---

## 4. Анализ параметров и передаваемых данных

При выполнении пользовательского сценария браузер передаёт серверу параметры поиска, локализации и региона, а секретные токены и значения cookies в отчёт не переносятся:

| Запрос / компонент | Где передаются | Наблюдаемые параметры |
| --- | --- | --- |
| API подсказок (`hint`) | Query-параметры URL | `ab_testing=false`, `gender=common`, `locale=ru`, `lang=ru`, `appType=1`, `query=<URL-кодированный текст>` |
| API поисковой выдачи (`search`) | Query-параметры URL | `ab_testing=false`, `appType=1`, `curr=rub`, `dest=-1259570999` (регион/ПВЗ), `resultset=catalog`, `sort=popular`, `spp=30`, `suppressSpellcheck=false` |
| API фильтров (`search`) | Query-параметры URL | `ab_testing=false`, `appType=1`, `autoselectFilters=true`, `resultset=filters`, `scale=3`, `spp=30` |
| Кластеры запроса (`query`) | Query-параметры URL | `query=<текст>`, `locale=ru`, `uclusters=1`, `uScale=5`, `min=1`, `ab_testing=false` |
| Заголовки SPA (`Request headers`) | HTTP-заголовки | `X-Spa-Version: 14.14.7`, `X-Requested-With: XMLHttpRequest`, `X-UserId: 0`, `Referer` *(секретные поля `Cookie`, `DeviceId` в тексте не приводятся)* |

- **Что возвращает сервер:** на запрос `hint` возвращается JSON с тегами и подсказками (`bl`, `mt`); на запрос `search` (`51.3 kB`) — JSON-массив карточек товаров с ценами, рейтингом и артикулами для отрисовки каталога, а на `search?resultset=filters` (`5.5 kB`) — доступные фильтры категории.

---

## 5. Анализ cookies

Во вкладке **DevTools → Application → Storage → Cookies → `https://www.wildberries.ru`** зафиксировано 6 cookies. В соответствии с правилами безопасности значения (`Value`) в отчёт не переносятся и скрыты на скриншоте.

| Имя cookie | Домен | Срок действия (`Expires`) | Размер | Флаги (`HttpOnly`, `Secure`, `SameSite`) | Назначение (факт / предположение) |
| --- | --- | --- | --- | --- | --- |
| `_cp` | `www.wildberries.ru` | `2027-01-...` | `4` | не установлены | *Предположение:* служебный флаг клиента / маршрутизации |
| `_wbauid` | `www.wildberries.ru` | `2027-06-21T13:33:29.000Z` | `25` | не установлены | *Предположение:* анонимный идентификатор пользователя (`WB Anonymous UID`) для сессии и аналитики |
| `Ac_wq4R3bDiS` | `www.wildberries.ru` | `2026-12-07T14:40:44.000Z` | `13` | не установлены | *Предположение:* техническая cookie сессии / защиты или A/B-экспериментов |
| `Lda_aKUr6BGfh` | `www.wildberries.ru` | `2026-12-01T13:58:08.000Z` | `30` | не установлены | *Предположение:* техническая cookie состояния / региональных параметров |
| `Lda_aKUr6BGfr` | `www.wildberries.ru` | `2026-12-01T13:58:08.000Z` | `14` | не установлены | *Предположение:* вспомогательная техническая cookie состояния |
| `x_wbaas_token` | `www.wildberries.ru` | `2026-12-14T13:57:37.023Z` | `438` | `Secure: ✓`, `SameSite: None` | **Факт (по связи с `server: wbaas`):** токен защитного периметра `wbaas`, подтверждающий прохождение проверки браузера и допускающий запросы к API |

![Вкладка Application → Cookies для www.wildberries.ru (значения скрыты)](../images/screenshots/step5-cookies.png)

---

## 6. Взаимодействие Frontend, API и Backend

Проследим выполнение ключевого действия сценария — **ввода поискового запроса и получения подсказок и каталога товаров**:

1. **Пользователь** вводит в строку поиска `отпариватель ручной для одежды мощный` и нажимает `Enter` (или выбирает подсказку).
2. **Интерфейс (DOM)** фиксирует ввод текста и передаёт событие клиентскому обработчику.
3. **Frontend (JavaScript, `entry.da5ae4752b888593.js`)** формирует серию асинхронных запросов `fetch`: к сервису подсказок (`/__internal/u-suggests/suggests/api/v5/hint`), к поиску каталога (`search?resultset=catalog`) и к фильтрам (`search?resultset=filters`), добавляя заголовки `X-Spa-Version: 14.14.7`, `X-Requested-With: XMLHttpRequest` и cookies (`x_wbaas_token`, `_wbauid`).
4. **HTTP-запрос через API** отправляется по HTTPS на узел `185.62.203.2:443` (`www.wildberries.ru`) через периметр `wbaas`.
5. **Backend** *(предположение по архитектуре)* валидирует токен периметра и параметры (`query`, `dest`, `curr`, `sort`), обращается к поисковому индексу и БД каталога/цен и формирует JSON-ответ.
6. **HTTP-ответ** возвращается со статусом `200 OK` (например, JSON-объект `{bl, mt}` для подсказок или `51.3 kB` данных каталога для выдачи).
7. **Frontend (JavaScript)** разбирает JSON, отрисовывает теги уточнения (`профессиональный`, `беспроводной` и др.), сетку карточек товаров, подгружает изображения с CDN (`wbbasket.ru`) и отправляет событие в `frontend-analytics`.
8. **Обновление интерфейса** выводит пользователю актуальную выдачу и карточку товара `CosmoLite` (`773952097`).

---

## 7. Сопоставление с архитектурой из лабораторной работы №1

Сопоставление предположений из ЛР №1 с результатами сетевого анализа в ЛР №2:

- **Подтверждено непосредственно в DevTools:**
  - наличие браузера, `disk cache` (справочники ПВЗ `e-ai-poo-*.json`), cookies (`x_wbaas_token` с `Secure`, `SameSite=None`, `_wbauid`) и HSTS;
  - клиентский Frontend на React (`entry.da5ae4752b888593.js`, `react-app.*.js`, `58526.*.js`, `syncPickups.*.js`);
  - наличие промежуточного защитного периметра / балансировщика (`server: wbaas`, cookie `x_wbaas_token`, IP-адрес `185.62.203.2:443`);
  - реальные API-эндпоинты: `/__internal/u-suggests/suggests/api/v5/hint` (подсказки, `200 OK`), `search` с `resultset=catalog` (`51.3 kB`) и `resultset=filters` (`5.5 kB`), `query`, `frontend-analytics` (`1.0 kB`);
  - отдельный CDN для JS/CSS и изображений (`static-basket-01.wbbasket.ru` и `wbbasket.ru`).
- **Остаётся предположительным (скрыто на стороне сервера):**
  - внутреннее устройство сервисов Backend (микросервисы поиска, подсказок, фильтров, расчёта скидок и аналитики);
  - конкретные СУБД, поисковые движки и серверное кэширование в слое хранилищ данных.
- **Новые уточнённые связи:**
  - при одном пользовательском действии поиска Frontend выполняет **несколько параллельных `fetch`-запросов** к разным API-маршрутам: отдельно для подсказок (`hint`), отдельно для товаров (`resultset=catalog`), отдельно для фильтров (`resultset=filters`) и отдельно для аналитики (`frontend-analytics`);
  - часть справочных данных (ПВЗ `e-ai-poo-*.json`) кэшируется локально в `disk cache` браузера, снижая нагрузку на сервер.

Обновлённая архитектурная схема ([`diagrams/architecture_updated.drawio`](../diagrams/architecture_updated.drawio)):

![Обновлённая архитектурная схема Wildberries](../images/architecture_updated.png)

---

## 8. Схема взаимодействия компонентов

Отдельная схема взаимодействия компонентов для сценария «Поиск товара и просмотр карточки» построена в `diagrams.net` ([`diagrams/interaction_scenario.drawio`](../diagrams/interaction_scenario.drawio)) и включает все обязательные блоки (Пользователь, Браузер, Frontend, API, Backend, Хранилище, Внешние сервисы и CDN) с подписанными стрелками:

![Схема взаимодействия компонентов для сценария ЛР №2](../images/interaction_scenario.png)

---

## 9. Вывод

В ходе лабораторной работы №2 детально изучено клиент-серверное взаимодействие маркетплейса Wildberries (`wildberries.ru`) для сценария поиска товара и просмотра карточки:

1. В DevTools (`Network → Fetch/XHR`) зафиксированы реальные HTTP-запросы сценария: `GET /__internal/u-suggests/suggests/api/v5/hint` (`200 OK`), `GET search` для каталога (`51.3 kB`) и фильтров (`5.5 kB`), `query`, синхронизация ПВЗ (`e-ai-poo-*.json` из `disk cache`) и `frontend-analytics` (`1.0 kB`).
2. Проанализированы HTTP-заголовки (`X-Spa-Version: 14.14.7`, `X-Requested-With: XMLHttpRequest`, `server: wbaas`, HSTS, CSP) и структура JSON-ответа API подсказок (`bl` с тегами и подсказками, `mt` с метаданными).
3. Исследованы 6 cookies (`_cp`, `_wbauid`, `Ac_wq4R3bDiS`, `Lda_aKUr6BGfh`, `Lda_aKUr6BGfr`, `x_wbaas_token`) без переноса конфиденциальных значений и подтверждена роль `x_wbaas_token` (`Secure`, `SameSite=None`) в работе защитного периметра `wbaas`.
4. Прослежена сквозная цепочка взаимодействия Frontend, API и Backend, выполнено сопоставление с архитектурой из ЛР №1 (с разделением наблюдаемых фактов и предположений) и построены обе схемы в форматах `.drawio` и `.png`.
