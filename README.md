# Mentoria Hub

Laravel 11 MVP образовательной платформы для школьников 8-11 классов: каталог возможностей, асинхронные курсы, onboarding, личный кабинет, Filament admin и AI Coach.

## Установка

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve
```

По умолчанию используется MySQL база `mentoria_hub`.

## Демо-аккаунты

- Admin: `admin@mentoria.test` / `password`
- Teacher: `teacher@mentoria.test` / `password`
- Student: `student@mentoria.test` / `password`

## Основные routes

- `/` — главная
- `/opportunities` — каталог возможностей
- `/courses` — каталог курсов с поиском и фильтром сложности
- `/courses/{course}` — страница курса, модули, уроки, прогресс, запись
- `/courses/{course}/lessons/{lesson}` — lesson player: rich content, quiz, задания, завершение урока
- `/courses/{course}/lessons/{lesson}/assignments/{assignment}` — просмотр и отправка задания студентом
- `/dashboard` — кабинет студента
- `/admin` — Filament admin
- `/admin/modules`, `/admin/lessons`, `/admin/assignments` — управление LMS-структурой курсов
- `/admin/teachers`, `/admin/students` — создание и редактирование преподавателей и студентов
- `/admin/ai/generate-description` — AI описание курса
- `/admin/ai/generate-cover` — AI обложка курса
- `/api/ai-coach/history`, `/api/ai-coach/send`, `/api/ai-coach/history` DELETE — чат AI Coach

## AI env

Без ключей все AI-функции работают на mock/fallback данных.

Для реального режима:

```dotenv
AZURE_OPENAI_ENDPOINT=
AZURE_OPENAI_API_KEY=
AZURE_OPENAI_KEY=
AZURE_OPENAI_MODEL=gpt-5.5
AZURE_OPENAI_RESPONSES_PATH=/openai/v1/responses
AZURE_OPENAI_TIMEOUT=60
IMAGE_GEN_PROVIDER=azure_openai
IMAGE_GEN_ENDPOINT=
IMAGE_GEN_API_KEY=
IMAGE_GEN_MODEL=gpt-image-2
IMAGE_GEN_FALLBACK_MODELS=gpt-image-2-2026-04-21,gpt-image-1.5-2025-12-16,gpt-image-1-2025-04-15,MAI-Image-2.5-2026-06-02,MAI-Image-2.5-Flash-2026-06-02
IMAGE_GEN_SIZE=1536x864
IMAGE_GEN_TIMEOUT=90
```

`IMAGE_GEN_ENDPOINT` может указывать на Azure OpenAI image endpoint вида `/openai/v1/images/generations`.
# Mentoria-Hub
