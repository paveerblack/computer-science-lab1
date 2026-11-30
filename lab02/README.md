# Лабораторная работа №2. Анализ веб-приложения и клиент-серверного взаимодействия

## Общая информация

- **Дисциплина:** Информатика
- **Модуль:** Основы информационных технологий и цифровой среды
- **Студент (номер в списке):** 23
- **Выбранный цифровой сервис (Вариант 2):** Wildberries — [https://www.wildberries.ru/](https://www.wildberries.ru/)
- **Пользовательский сценарий:** поиск товара (`отпариватель`) и просмотр карточки товара

## Цель работы

Изучить принцип взаимодействия компонентов современного веб-приложения на примере маркетплейса Wildberries: исследовать HTTP-запросы и HTTP-ответы, передаваемые параметры, cookies, роль API во взаимодействии Frontend и Backend, сопоставить результаты с архитектурой из лабораторной работы №1 и построить схему взаимодействия компонентов.

## Структура каталога `lab02/`

- [`README.md`](./README.md) — паспорт лабораторной работы и краткий обзор;
- [`report/analysis.md`](./report/analysis.md) — полный отчёт по всем 9 разделам;
- [`diagrams/interaction_scenario.drawio`](./diagrams/interaction_scenario.drawio) — схема взаимодействия для пользовательского сценария (`.drawio`);
- [`images/interaction_scenario.png`](./images/interaction_scenario.png) — схема взаимодействия (PNG);
- [`diagrams/architecture_updated.drawio`](./diagrams/architecture_updated.drawio) — обновлённая архитектурная схема по итогам сопоставления с ЛР №1 (`.drawio`);
- [`images/architecture_updated.png`](./images/architecture_updated.png) — обновлённая архитектурная схема (PNG);
- [`images/screenshots/`](./images/screenshots/) — скриншоты DevTools (`Network`, `Headers/Response`, `Cookies`).

## Схема взаимодействия компонентов (сценарий)

![Схема взаимодействия компонентов Wildberries](./images/interaction_scenario.png)
