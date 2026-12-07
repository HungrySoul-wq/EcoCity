# Архитектурные решения (decisions.md)

## 1. Атомарность регистрации и предотвращение превышения лимита

Для исключения состояния гонки (race conditions) при одновременной регистрации нескольких команд на одно мероприятие или при одновременном изменении состава команды используется пессимистическая блокировка строк в MySQL (`SELECT ... FOR UPDATE` через Eloquent `lockForUpdate()`) внутри `DB::transaction(..., 3)`.

### Единый канонический порядок блокировок

Чтобы полностью исключить взаимные блокировки (deadlocks) между конкурентными операциями регистрации, выхода из команды, одобрения заявок и продвижения листа ожидания, все сервисы (`EventRegistrationService`, `WaitlistService`, `TeamMembershipService`, `TeamEventCompositionService`, `TeamJoinRequestService`, `TeamInvitationService`, `EventStatusService`) захватывают блокировки в одном строгом порядке:

1. `events` (по возрастанию `id`)
2. `event_registrations` (по `event_id`, `id`)
3. `teams` (по возрастанию `id`)
4. `users` (по возрастанию `id`)
5. `team_memberships` (по возрастанию `id`)
6. Прочие таблицы (`team_join_requests`, `team_invitations`)

Подсчёт занятых мест выполняется суммированием `people_count` по подтверждённым регистрациям (`status = 'confirmed'`) **после** взятия `lockForUpdate()` на запись мероприятия. Проверка лимита, пересечений по времени и создание снимка состава (`event_registration_members`) выполняются атомарно в той же транзакции.

## 2. Реализация частичной уникальности в MySQL 8.0 / 8.4

MySQL не поддерживает частичные уникальные индексы вида `CREATE UNIQUE INDEX ... WHERE ...`. Для гарантии целостности на уровне СУБД использованы **генерируемые столбцы (`GENERATED ALWAYS AS (...) VIRTUAL`)** в сочетании с обычными `UNIQUE`-индексами (поскольку в MySQL `NULL` значения в `UNIQUE`-индексе не конфликтуют друг с другом, а `VIRTUAL`-столбцы совместимы с внешними ключами `ON UPDATE CASCADE`):

1. **Уникальность названия среди нерасформированных команд без учёта регистра и лишних пробелов (`teams`):**
   - Столбец `active_name_key`: `CASE WHEN disbanded_at IS NULL THEN LOWER(REGEXP_REPLACE(TRIM(name), '[[:space:]]+', ' ')) ELSE NULL END`.
   - Уникальный индекс `teams_active_name_unique (active_name_key)`.
2. **Не более одного активного членства пользователя в командах (`team_memberships`):**
   - Столбец `active_user_id`: `CASE WHEN ended_at IS NULL THEN user_id ELSE NULL END`.
   - Уникальный индекс `team_memberships_one_active_team_per_user (active_user_id)`.
3. **Не более одного капитана в активной команде (`team_memberships`):**
   - Столбец `active_captain_team_id`: `CASE WHEN ended_at IS NULL AND is_captain = 1 THEN team_id ELSE NULL END`.
   - Уникальный индекс `team_memberships_one_active_captain_per_team (active_captain_team_id)`.
4. **Не более одной действующей регистрации команды на мероприятие (`event_registrations`):**
   - Столбец `active_team_id`: `CASE WHEN status IN ('confirmed', 'waitlist') THEN team_id ELSE NULL END`.
   - Уникальный индекс `event_registrations_one_active_team (event_id, active_team_id)`.
5. **Не более одной заявки волонтёра «На рассмотрении» на один email (`volunteer_applications`):**
   - Столбец `pending_email`: `CASE WHEN status = 'pending' THEN LOWER(TRIM(email)) ELSE NULL END`.
   - Уникальный индекс `volunteer_applications_pending_email_unique (pending_email)`.

Дополнительно на уровне БД заданы `CHECK`-ограничения: `events_end_after_start_check`, `events_duration_check` (<= 720 мин), `events_registration_period_check`, `events_max_participants_check`, `team_invitations_max_uses_check`, `team_invitations_uses_count_check`, `event_registrations_people_count_check`.

## 3. Правила внешних ключей ON DELETE / ON UPDATE

- **`RESTRICT` на удаление (`ON DELETE RESTRICT`)** применяется для ключевых бизнес-сущностей (`teams.created_by`, `team_memberships.team_id/user_id`, `event_registrations.event_id/team_id/registered_by`, `events.direction_id`), чтобы исключить случайную потерю истории участия, регистраций и статистических следов.
- **`SET NULL` (`ON DELETE SET NULL`)** применяется для необязательных ссылок аудита и метаданных (`audit_logs.actor_id`, `event_status_histories.actor_id`, `events.created_by/updated_by`, `event_attendances.marked_by`, `event_registration_members.user_id`).
- **`CASCADE` (`ON DELETE CASCADE`)** применяется для зависимых дочерних записей композиции (`event_status_histories.event_id`, `event_registration_members.event_registration_id`, `event_attendances.event_registration_member_id`, `volunteer_application_availabilities.volunteer_application_id`).

## 4. Денормализация и снимки состава

- В таблице `event_registrations` хранится столбец `people_count`. Для подтверждённых и ожидающих регистраций при открытой регистрации мероприятия `TeamEventCompositionService` синхронизирует его в той же транзакции, что и изменение состава команды.
- Таблица `event_registration_members` хранит **снимок состава** (`user_id`, `name`, `email`, `phone`) на момент подтверждения/обновления при открытой регистрации. После перехода мероприятия в статус «Регистрация закрыта» снимок фиксируется и далее не зависит от последующих изменений состава команды.

## 5. Обработка листа ожидания (FIFO)

- При постановке в лист ожидания регистрации присваивается `waitlisted_at` и порядковый `queue_position`.
- При освобождении мест в той же транзакции вызывается `WaitlistService::promote()`.
- Если команда подходит по количеству свободных мест, лимитам размера и отсутствию пересечений по времени, она переводится в статус `confirmed`, для неё создаётся снимок участников, а члены команды получают уведомление. Команды, не поместившиеся в лимит, сохраняют свою позицию, а проверка продолжается со следующей команды.

## 6. Часовой пояс и хранение дат

- В БД (`config/app.php` `timezone = 'UTC'`, `config/database.php` `timezone = '+00:00'`) все даты и время хранятся исключительно в **UTC**.
- Класс `App\Support\DateTimeHelper` преобразует ввод из форм из `Asia/Almaty` в `UTC` при сохранении и форматирует даты из `UTC` в `Asia/Almaty` (`ДД.ММ.ГГГГ ЧЧ:ММ`) при выводе.
