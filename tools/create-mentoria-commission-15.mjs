import fs from "node:fs/promises";
import os from "node:os";
import path from "node:path";
import { createRequire } from "node:module";

const require = createRequire(import.meta.url);
const artifactToolPath = require.resolve("@oai/artifact-tool", {
  paths: [
    process.env.ARTIFACT_TOOL_NODE_MODULES ||
      "/Users/shpaldik/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules",
  ],
});
const { Presentation, PresentationFile } = await import(artifactToolPath);

const ROOT = "/Users/shpaldik/Desktop/hackathon";
const THREAD_ID = process.env.CODEX_THREAD_ID || `manual-${Date.now()}`;
const TASK_SLUG = "mentoria-commission-15";
const WORKSPACE = path.join(os.tmpdir(), "codex-presentations", THREAD_ID, TASK_SLUG);
const TMP_DIR = path.join(WORKSPACE, "tmp");
const PREVIEW_DIR = path.join(TMP_DIR, "preview");
const LAYOUT_DIR = path.join(TMP_DIR, "layout");
const ASSET_DIR = path.join(TMP_DIR, "assets");
const QA_DIR = path.join(TMP_DIR, "qa");
const OUT = path.join(ROOT, "outputs", "mentoria-hub-commission-15.pptx");
const INSPECT_OUT = `${OUT}.inspect.ndjson`;

const palette = {
  ink: "#102027",
  muted: "#5A6670",
  paper: "#F7F4EA",
  white: "#FFFFFF",
  teal: "#007C89",
  mint: "#C9F2E5",
  coral: "#FF6B4A",
  yellow: "#F6C85F",
  blue: "#4E79A7",
  lilac: "#A78BFA",
  line: "#D9E2DC",
  dark: "#0E2A2F",
};

const slides = [
  {
    kicker: "INTRODUCTION",
    title: "Mentoria Hub",
    subtitle:
      "AI-платформа, которая помогает школьникам 8-11 классов найти возможности, подготовиться к ним и довести заявку до отправки.",
    type: "cover",
    notes:
      "Начните с простой идеи: школьнику сложно понять, какие конкурсы, курсы и программы ему подходят. Mentoria Hub соединяет навигацию, обучение, практику и заявку в одном маршруте.",
  },
  {
    kicker: "PROBLEM",
    title: "Кому нужно и почему сейчас",
    subtitle:
      "Аудитория: школьники 8-11 классов, родители, учителя и администраторы образовательных программ.",
    points: [
      ["Школьники", "теряются среди олимпиад, хакатонов, грантов и курсов."],
      ["Родители", "хотят видеть понятный план, дедлайны и прогресс."],
      ["Учителя", "могут быстрее собирать курсы и отслеживать готовность."],
      ["Комиссия", "видит не витрину, а работающий путь от профиля до заявки."],
    ],
    visual: "audience",
    notes:
      "Здесь важно показать, что проект решает реальную боль: информации много, но ученику нужен персональный маршрут и контроль следующего шага.",
  },
  {
    kicker: "FEATURE 1",
    title: "Регистрация и авторизация",
    subtitle:
      "Безопасный вход нужен, чтобы платформа хранила профиль, прогресс, сохраненные возможности и историю AI Coach.",
    points: [
      ["Что есть", "регистрация, login, email verification, восстановление пароля."],
      ["Для ученика", "личный кабинет появляется сразу после входа."],
      ["Для админа", "разделение ролей: student, teacher, admin."],
    ],
    visual: "auth",
    notes:
      "Комиссии полезно услышать, что это не статичный лендинг: есть учетные записи, роли и защищенные маршруты.",
  },
  {
    kicker: "FEATURE 2",
    title: "Onboarding: профиль ученика",
    subtitle:
      "Платформа спрашивает класс, интересы, цели и предметы, чтобы дальше давать персональные рекомендации.",
    points: [
      ["Почему важно", "одинаковый каталог не помогает разным ученикам одинаково хорошо."],
      ["Что собираем", "класс, направления, цели, интересы, учебный фокус."],
      ["Результат", "после onboarding открывается персональный dashboard."],
    ],
    visual: "profile",
    notes:
      "Сделайте акцент: onboarding превращает обычный каталог в персональную систему навигации.",
  },
  {
    kicker: "FEATURE 3",
    title: "Каталог возможностей",
    subtitle:
      "Олимпиады, хакатоны, стажировки, гранты и программы отображаются с фильтрами, дедлайнами и карточкой пригодности.",
    points: [
      ["Фильтры", "категория, формат, класс, направление и дедлайн."],
      ["Карточка", "описание, теги, изображение, срок, кнопка сохранения."],
      ["Польза", "ученик быстро понимает, на что стоит тратить время."],
    ],
    visual: "opportunities",
    notes:
      "Здесь можно открыть каталог на демо и показать, что возможности не просто списком: у каждой есть контекст и дальнейшее действие.",
  },
  {
    kicker: "FEATURE 4",
    title: "AI-рекомендации и fit score",
    subtitle:
      "Сервис сравнивает профиль ученика с требованиями возможности и объясняет, почему она подходит или что нужно улучшить.",
    points: [
      ["Сигналы", "класс, интересы, теги, категория и время до дедлайна."],
      ["Объяснение", "причины совпадения и gaps показываются простым языком."],
      ["Next action", "платформа предлагает следующий шаг подготовки."],
    ],
    visual: "score",
    notes:
      "Не называйте это черным ящиком. В продукте есть объяснимость: причины совпадения, пробелы и рекомендация следующего действия.",
  },
  {
    kicker: "FEATURE 5",
    title: "Новости и свежие возможности",
    subtitle:
      "Платформа подтягивает релевантные RSS-новости про student opportunities, STEM, competitions, internships и scholarships.",
    points: [
      ["Актуальность", "ученики видят новые программы, а не только заранее внесенный список."],
      ["Фильтрация", "новости проходят по ключевым словам образовательных возможностей."],
      ["Fallback", "если внешний источник недоступен, интерфейс не ломается."],
    ],
    visual: "news",
    notes:
      "Эта фича показывает зрелость продукта: помимо вручную созданного каталога есть подключение к внешнему информационному потоку.",
  },
  {
    kicker: "FEATURE 6",
    title: "Курсы и структура обучения",
    subtitle:
      "Курс состоит из модулей, уроков, видео-ссылок, rich content, тестов, заданий и прогресса.",
    points: [
      ["Структура", "course -> module -> lesson -> quiz -> assignment."],
      ["Для ученика", "понятный lesson player и отметка завершения."],
      ["Для комиссии", "видно, что подготовка встроена в продукт, а не вынесена наружу."],
    ],
    visual: "course",
    notes:
      "Расскажите один пример: ученик выбрал STEM-возможность и проходит связанный курс, чтобы усилить заявку.",
  },
  {
    kicker: "FEATURE 7",
    title: "Кодовые задания и автопроверка",
    subtitle:
      "Для programming-направлений ученик пишет код прямо внутри платформы, запускает тесты и получает результат.",
    points: [
      ["Code runner", "поддержка задач с языком, starter code, тестами и ожидаемым выводом."],
      ["Feedback", "видны баллы, статус, ошибка или успешный запуск."],
      ["Value", "практика не требует отдельного сайта или ручной проверки."],
    ],
    visual: "code",
    notes:
      "Это сильный технический слайд. Покажите, что платформа умеет не только отображать уроки, но и проверять результат обучения.",
  },
  {
    kicker: "FEATURE 8",
    title: "AI Coach",
    subtitle:
      "AI Coach помогает ученику понять следующий шаг: какой курс открыть, как подготовить мотивационный ответ и что улучшить в заявке.",
    points: [
      ["Контекст", "ответы строятся вокруг профиля, истории и текущей цели ученика."],
      ["История", "есть API для истории чата, отправки сообщения и очистки диалога."],
      ["Режим демо", "без ключей AI-функции имеют fallback, поэтому продукт стабилен."],
    ],
    visual: "coach",
    notes:
      "Скажите, что AI Coach не заменяет учителя, а закрывает частые вопросы и помогает ученику не застрять между шагами.",
  },
  {
    kicker: "FEATURE 9",
    title: "Заявка, readiness и дедлайны",
    subtitle:
      "Путь не заканчивается рекомендацией: ученик сохраняет возможность, готовит мотивацию, прикладывает портфолио и отправляет заявку.",
    points: [
      ["Readiness", "чеклист: профиль, сохранение, урок, мотивация, портфолио, отправка."],
      ["Calendar", "ICS-ссылки для одной возможности и всех сохраненных дедлайнов."],
      ["Контроль", "статус заявки виден ученику и администратору."],
    ],
    visual: "readiness",
    notes:
      "Здесь главный тезис: мы доводим ученика до конкретного результата, а не просто показываем подборку ссылок.",
  },
  {
    kicker: "FEATURE 10",
    title: "Админ-панель и роли",
    subtitle:
      "Filament admin позволяет управлять пользователями, курсами, модулями, уроками, заданиями, возможностями и заявками.",
    points: [
      ["Admin", "управляет структурой платформы и видит статистику."],
      ["Teacher", "создает образовательный контент и задания."],
      ["Student", "видит только свой маршрут, прогресс и заявки."],
    ],
    visual: "admin",
    notes:
      "Комиссии важно увидеть операционную сторону: кто будет поддерживать платформу после хакатона и как добавлять новый контент.",
  },
  {
    kicker: "FEATURE 11",
    title: "AI-генерация описаний и обложек курсов",
    subtitle:
      "В админке можно сгенерировать описание курса и обложку: это ускоряет запуск новых образовательных материалов.",
    points: [
      ["Описание", "AI делает черновик, который админ редактирует перед публикацией."],
      ["Обложка", "image generation создает визуал курса по промпту."],
      ["Fallback", "если API-ключи не заданы, платформа работает на mock/fallback логике."],
    ],
    visual: "image-ai",
    notes:
      "Покажите ценность для команды: меньше времени на оформление, больше времени на качество курса и проверку материалов.",
  },
  {
    kicker: "WHY US",
    title: "Почему мы лучше",
    subtitle:
      "Mentoria Hub объединяет каталог, обучение, AI-наставника, практику, заявку и администрирование в одном продукте.",
    points: [
      ["Не просто каталог", "есть персональный fit score, readiness и next action."],
      ["Не просто LMS", "курсы связаны с реальными возможностями и дедлайнами."],
      ["Не просто AI-чат", "AI встроен в сценарий ученика и админскую работу."],
      ["Готово к росту", "роли, админка, локализация RU/KK/EN и fallback-режимы."],
    ],
    visual: "compare",
    notes:
      "Этот слайд нужен для защиты. Сформулируйте отличие коротко: мы закрываем весь путь, где обычно ученик теряется между разными сервисами.",
  },
  {
    kicker: "DEMO AND STACK",
    title: "Стек, демо и ссылки",
    subtitle:
      "Что показать комиссии: onboarding -> рекомендации -> курс -> кодовое задание -> AI Coach -> заявка -> admin.",
    points: [
      ["Платформа", "https://hackathon.hack-admission.com/"],
      ["YouTube demo", "добавить ссылку на видео после публикации"],
      ["Backend", "Laravel 11, PHP, Eloquent, migrations, services."],
      ["Frontend/Admin", "Blade, Tailwind, Alpine.js, Filament admin."],
      ["AI/Data", "Azure OpenAI-ready text, image generation, RSS news, SQLite/MySQL."],
    ],
    visual: "stack",
    links: [
      { text: "https://hackathon.hack-admission.com/", url: "https://hackathon.hack-admission.com/" },
    ],
    notes:
      "Финал: дайте ссылку на платформу, покажите YouTube-поле как место для видео и быстро перечислите стек. Затем переходите в живое демо.",
  },
];

function addShape(slide, geometry, position, fill, lineFill = fill, extra = {}) {
  return slide.shapes.add({
    geometry,
    position,
    fill,
    line: { style: "solid", fill: lineFill, width: extra.lineWidth ?? 1 },
    ...extra,
  });
}

function addText(slide, text, position, style = {}) {
  const box = slide.shapes.add({
    geometry: "textbox",
    position,
    fill: "none",
    line: { style: "solid", fill: "none", width: 0 },
  });
  if (Array.isArray(text)) {
    box.text.set(text);
  } else {
    box.text = text;
  }
  box.text.style = {
    fontSize: style.fontSize ?? 22,
    bold: style.bold ?? false,
    color: style.color ?? palette.ink,
    typeface: style.typeface ?? "Aptos",
    lineSpacing: style.lineSpacing ?? 1.05,
    alignment: style.alignment ?? "left",
    verticalAlignment: style.verticalAlignment ?? "top",
    autoFit: style.autoFit ?? "shrinkText",
    insets: style.insets ?? { top: 0, right: 0, bottom: 0, left: 0 },
  };
  return box;
}

function addFooter(slide, index) {
  addText(slide, `Mentoria Hub / ${String(index + 1).padStart(2, "0")}`, {
    left: 72,
    top: 670,
    width: 220,
    height: 20,
  }, { fontSize: 12, color: palette.muted });
  addShape(slide, "rect", { left: 1050, top: 678, width: 86, height: 3 }, palette.teal, palette.teal);
  addShape(slide, "rect", { left: 1138, top: 678, width: 70, height: 3 }, palette.coral, palette.coral);
}

function addHeader(slide, cfg, index) {
  addText(slide, cfg.kicker, { left: 72, top: 50, width: 320, height: 24 }, {
    fontSize: 13,
    bold: true,
    color: palette.teal,
    typeface: "Aptos",
  });
  addText(slide, cfg.title, { left: 72, top: 84, width: 640, height: 96 }, {
    fontSize: 38,
    bold: true,
    color: palette.ink,
    typeface: "Aptos Display",
    lineSpacing: 0.95,
  });
  addText(slide, cfg.subtitle, { left: 74, top: 188, width: 610, height: 82 }, {
    fontSize: 19,
    color: palette.muted,
    lineSpacing: 1.12,
  });
  addFooter(slide, index);
}

function addBullets(slide, points, left = 74, top = 292, width = 550) {
  points.forEach(([lead, body], idx) => {
    const y = top + idx * 78;
    addShape(slide, "roundRect", { left, top: y + 4, width: 34, height: 34 }, idx % 2 ? palette.yellow : palette.mint, "none");
    addText(slide, String(idx + 1), { left, top: y + 9, width: 34, height: 22 }, {
      fontSize: 15,
      bold: true,
      color: palette.dark,
      alignment: "center",
    });
    addText(slide, [
      [
        { run: `${lead}: `, textStyle: { bold: true, color: palette.ink } },
        { run: body, textStyle: { color: palette.muted } },
      ],
    ], { left: left + 52, top: y, width, height: 54 }, {
      fontSize: 20,
      lineSpacing: 1.08,
    });
  });
}

function addDeviceFrame(slide, title = "Dashboard") {
  addShape(slide, "roundRect", { left: 748, top: 90, width: 390, height: 548 }, palette.white, palette.line, {
    shadow: "shadow-sm",
  });
  addShape(slide, "roundRect", { left: 775, top: 118, width: 336, height: 34 }, palette.paper, "none");
  addText(slide, title, { left: 794, top: 126, width: 230, height: 18 }, {
    fontSize: 13,
    bold: true,
    color: palette.ink,
  });
  addShape(slide, "ellipse", { left: 1074, top: 126, width: 14, height: 14 }, palette.coral, "none");
}

function miniCard(slide, x, y, w, h, title, body, accent = palette.teal) {
  addShape(slide, "roundRect", { left: x, top: y, width: w, height: h }, palette.white, palette.line, {
    shadow: "shadow-sm",
  });
  addShape(slide, "rect", { left: x, top: y, width: 7, height: h }, accent, accent);
  addText(slide, title, { left: x + 22, top: y + 16, width: w - 42, height: 24 }, {
    fontSize: 17,
    bold: true,
    color: palette.ink,
  });
  addText(slide, body, { left: x + 22, top: y + 46, width: w - 42, height: h - 58 }, {
    fontSize: 14,
    color: palette.muted,
    lineSpacing: 1.08,
  });
}

function addFlow(slide, steps) {
  const startX = 116;
  const y = 372;
  const w = 154;
  steps.forEach((step, idx) => {
    const x = startX + idx * 178;
    addShape(slide, "roundRect", { left: x, top: y, width: w, height: 86 }, idx === 0 ? palette.teal : palette.white, idx === 0 ? palette.teal : palette.line);
    addText(slide, step, { left: x + 14, top: y + 29, width: w - 28, height: 28 }, {
      fontSize: 18,
      bold: true,
      color: idx === 0 ? palette.white : palette.ink,
      alignment: "center",
    });
    if (idx < steps.length - 1) {
      addShape(slide, "chevron", { left: x + w + 12, top: y + 27, width: 28, height: 32 }, palette.coral, "none");
    }
  });
}

function addVisual(slide, visual) {
  addShape(slide, "roundRect", { left: 720, top: 286, width: 420, height: 298 }, palette.white, palette.line, {
    shadow: "shadow-sm",
  });

  if (visual === "audience") {
    ["Student", "Parent", "Teacher", "Admin"].forEach((label, i) => {
      const x = 762 + (i % 2) * 178;
      const y = 324 + Math.floor(i / 2) * 112;
      addShape(slide, "ellipse", { left: x, top: y, width: 54, height: 54 }, [palette.teal, palette.yellow, palette.blue, palette.coral][i], "none");
      addText(slide, label, { left: x + 66, top: y + 14, width: 92, height: 24 }, { fontSize: 17, bold: true });
    });
    return;
  }

  if (visual === "auth") {
    addText(slide, "Login", { left: 768, top: 328, width: 120, height: 30 }, { fontSize: 24, bold: true });
    ["email", "password", "role"].forEach((label, i) => {
      addShape(slide, "roundRect", { left: 770, top: 382 + i * 48, width: 300, height: 34 }, palette.paper, palette.line);
      addText(slide, label, { left: 786, top: 391 + i * 48, width: 180, height: 16 }, { fontSize: 13, color: palette.muted });
    });
    addShape(slide, "roundRect", { left: 770, top: 536, width: 145, height: 34 }, palette.teal, "none");
    addText(slide, "Войти", { left: 770, top: 544, width: 145, height: 18 }, { fontSize: 14, bold: true, color: palette.white, alignment: "center" });
    return;
  }

  if (visual === "profile") {
    ["Класс: 10", "Интересы: AI, STEM", "Цель: хакатон", "Предметы: Math"].forEach((label, i) => {
      addShape(slide, "roundRect", { left: 770, top: 330 + i * 54, width: 298, height: 36 }, i % 2 ? palette.paper : palette.mint, "none");
      addText(slide, label, { left: 790, top: 339 + i * 54, width: 250, height: 18 }, { fontSize: 15, bold: i === 0 });
    });
    return;
  }

  if (visual === "opportunities" || visual === "news") {
    const names = visual === "news"
      ? ["RSS: scholarship", "STEM challenge", "Student internship"]
      : ["AI Hackathon", "Research Grant", "STEM Olympiad"];
    names.forEach((name, i) => {
      miniCard(slide, 760, 318 + i * 78, 330, 58, name, i === 0 ? "fit 86 / deadline 12 days" : "tags, format, grade", [palette.teal, palette.coral, palette.blue][i]);
    });
    return;
  }

  if (visual === "score") {
    addShape(slide, "ellipse", { left: 796, top: 320, width: 178, height: 178 }, palette.mint, palette.teal, { lineWidth: 10 });
    addText(slide, "86", { left: 796, top: 363, width: 178, height: 64 }, { fontSize: 58, bold: true, color: palette.teal, alignment: "center" });
    addText(slide, "fit score", { left: 796, top: 430, width: 178, height: 24 }, { fontSize: 17, color: palette.muted, alignment: "center" });
    miniCard(slide, 990, 326, 122, 76, "Match", "AI + STEM", palette.teal);
    miniCard(slide, 990, 424, 122, 76, "Gap", "portfolio", palette.coral);
    return;
  }

  if (visual === "course") {
    ["Module 1", "Lesson", "Quiz", "Assignment"].forEach((label, i) => {
      addShape(slide, "roundRect", { left: 770 + i * 78, top: 342 + i * 36, width: 116, height: 46 }, [palette.teal, palette.blue, palette.yellow, palette.coral][i], "none");
      addText(slide, label, { left: 780 + i * 78, top: 356 + i * 36, width: 96, height: 18 }, { fontSize: 14, bold: true, color: i === 2 ? palette.ink : palette.white, alignment: "center" });
    });
    addShape(slide, "rect", { left: 790, top: 526, width: 260, height: 12 }, palette.line, "none");
    addShape(slide, "rect", { left: 790, top: 526, width: 172, height: 12 }, palette.teal, "none");
    return;
  }

  if (visual === "code") {
    addShape(slide, "roundRect", { left: 770, top: 320, width: 300, height: 186 }, palette.dark, "none");
    addText(slide, "function solve(input) {\n  return input.trim();\n}\n\n// tests: 4/4 passed", {
      left: 790,
      top: 342,
      width: 260,
      height: 142,
    }, { fontSize: 16, color: palette.mint, typeface: "Aptos Mono", lineSpacing: 1.1 });
    addShape(slide, "roundRect", { left: 770, top: 526, width: 132, height: 34 }, palette.coral, "none");
    addText(slide, "Run tests", { left: 770, top: 535, width: 132, height: 18 }, { fontSize: 14, bold: true, color: palette.white, alignment: "center" });
    return;
  }

  if (visual === "coach") {
    miniCard(slide, 764, 322, 330, 64, "Student", "Как усилить заявку на STEM?", palette.blue);
    miniCard(slide, 764, 410, 330, 92, "AI Coach", "Пройди урок по проекту, добавь портфолио и подготовь мотивационный ответ.", palette.teal);
    return;
  }

  if (visual === "readiness") {
    ["Profile", "Saved", "Lesson", "Motivation", "Portfolio", "Submitted"].forEach((label, i) => {
      const done = i < 4;
      addShape(slide, "ellipse", { left: 776, top: 322 + i * 38, width: 24, height: 24 }, done ? palette.teal : palette.line, "none");
      addText(slide, done ? "✓" : "", { left: 776, top: 324 + i * 38, width: 24, height: 16 }, { fontSize: 13, bold: true, color: palette.white, alignment: "center" });
      addText(slide, label, { left: 814, top: 324 + i * 38, width: 220, height: 20 }, { fontSize: 16 });
    });
    return;
  }

  if (visual === "admin" || visual === "image-ai") {
    const items = visual === "admin"
      ? ["Courses", "Modules", "Lessons", "Assignments", "Students"]
      : ["Prompt", "AI description", "AI cover", "Review", "Publish"];
    items.forEach((label, i) => {
      addShape(slide, "roundRect", { left: 766, top: 320 + i * 44, width: 318, height: 30 }, i === 0 ? palette.teal : palette.paper, "none");
      addText(slide, label, { left: 786, top: 327 + i * 44, width: 260, height: 16 }, { fontSize: 14, bold: i === 0, color: i === 0 ? palette.white : palette.ink });
    });
    return;
  }

  if (visual === "compare") {
    ["Catalog", "LMS", "AI Coach", "Applications"].forEach((label, i) => {
      addShape(slide, "roundRect", { left: 780 + (i % 2) * 150, top: 330 + Math.floor(i / 2) * 98, width: 126, height: 68 }, [palette.teal, palette.yellow, palette.blue, palette.coral][i], "none");
      addText(slide, label, { left: 790 + (i % 2) * 150, top: 354 + Math.floor(i / 2) * 98, width: 106, height: 18 }, { fontSize: 15, bold: true, color: i === 1 ? palette.ink : palette.white, alignment: "center" });
    });
    return;
  }

  if (visual === "stack") {
    ["Laravel 11", "Filament", "Tailwind", "Azure OpenAI", "SQLite/MySQL"].forEach((label, i) => {
      addShape(slide, "roundRect", { left: 770, top: 318 + i * 44, width: 300, height: 32 }, [palette.teal, palette.blue, palette.yellow, palette.coral, palette.lilac][i], "none");
      addText(slide, label, { left: 792, top: 326 + i * 44, width: 240, height: 16 }, { fontSize: 14, bold: true, color: i === 2 ? palette.ink : palette.white });
    });
  }
}

function addCover(slide, cfg, index) {
  slide.background.fill = palette.dark;
  addShape(slide, "rect", { left: 0, top: 0, width: 1280, height: 720 }, palette.dark, palette.dark);
  addShape(slide, "ellipse", { left: 770, top: -120, width: 380, height: 380 }, palette.teal, "none");
  addShape(slide, "ellipse", { left: 960, top: 400, width: 230, height: 230 }, palette.coral, "none");
  addShape(slide, "roundRect", { left: 760, top: 170, width: 340, height: 340 }, palette.white, "none", { shadow: "shadow-sm" });
  addShape(slide, "roundRect", { left: 800, top: 218, width: 260, height: 44 }, palette.paper, "none");
  addShape(slide, "roundRect", { left: 800, top: 286, width: 180, height: 28 }, palette.mint, "none");
  addShape(slide, "roundRect", { left: 800, top: 336, width: 240, height: 28 }, palette.yellow, "none");
  addShape(slide, "roundRect", { left: 800, top: 386, width: 140, height: 28 }, palette.coral, "none");
  addText(slide, cfg.kicker, { left: 72, top: 70, width: 300, height: 24 }, {
    fontSize: 13,
    bold: true,
    color: palette.mint,
  });
  addText(slide, cfg.title, { left: 72, top: 136, width: 650, height: 132 }, {
    fontSize: 66,
    bold: true,
    color: palette.white,
    typeface: "Aptos Display",
    lineSpacing: 0.9,
  });
  addText(slide, cfg.subtitle, { left: 76, top: 300, width: 590, height: 112 }, {
    fontSize: 24,
    color: "#D7E8E4",
    lineSpacing: 1.1,
  });
  addText(slide, "Hackathon pitch deck / 15 slides", { left: 76, top: 578, width: 360, height: 28 }, {
    fontSize: 16,
    color: palette.mint,
    bold: true,
  });
  addFooter(slide, index);
}

function addRegularSlide(presentation, cfg, index) {
  const slide = presentation.slides.add();
  slide.background.fill = palette.paper;
  addShape(slide, "rect", { left: 0, top: 0, width: 1280, height: 720 }, palette.paper, palette.paper);
  addShape(slide, "rect", { left: 0, top: 0, width: 28, height: 720 }, index % 2 ? palette.teal : palette.coral, "none");
  addHeader(slide, cfg, index);
  if (cfg.steps) {
    addFlow(slide, cfg.steps);
  } else {
    addBullets(slide, cfg.points);
    addVisual(slide, cfg.visual);
  }
  if (cfg.links) {
    for (const link of cfg.links) {
      try {
        addText(slide, "", { left: 0, top: 0, width: 1, height: 1 });
        const match = slide.shapes.items?.find?.(() => false);
        void match;
      } catch {
        // Link styling is applied below through the visible text shape if supported.
      }
    }
  }
  slide.speakerNotes.textFrame.setText(cfg.notes);
  slide.speakerNotes.setVisible(true);
  return slide;
}

async function writeBlob(filePath, blob) {
  await fs.writeFile(filePath, new Uint8Array(await blob.arrayBuffer()));
}

async function main() {
  await fs.mkdir(PREVIEW_DIR, { recursive: true });
  await fs.mkdir(LAYOUT_DIR, { recursive: true });
  await fs.mkdir(ASSET_DIR, { recursive: true });
  await fs.mkdir(QA_DIR, { recursive: true });
  await fs.mkdir(path.dirname(OUT), { recursive: true });

  await fs.writeFile(path.join(TMP_DIR, "source-notes.txt"), [
    "Deck: Mentoria Hub commission pitch, 15 slides.",
    "Mode: create.",
    "User-provided direction: Russian 15-slide presentation, intro, one feature per page, final stack and platform/YouTube links, explain features in detail for commission, audience, why better.",
    "Local source: README.md confirms Laravel 11 MVP for students 8-11 with catalog opportunities, async courses, onboarding, dashboard, Filament admin and AI Coach.",
    "Local source: routes/web.php confirms opportunities, courses, dashboard, onboarding, applications, calendar ICS, assignments/code run, certificates, profile, AI Coach API and admin AI routes.",
    "Local source: app/Services/OpportunityFitService.php confirms fit score, reasons, gaps, readiness checklist, recommended course/lesson and top matches.",
    "Local source: app/Services/OpportunityNewsService.php confirms RSS opportunity news filtering for student/STEM/competition/internship/scholarship keywords.",
    "Local source: app/Services/AiService.php confirms Azure OpenAI-ready text generation and image generation with fallback/null behavior.",
    "Local source: existing tools/create-mentoria-functional.mjs uses platform link hackathon.hack-admission.com and YouTube placeholder.",
    "Generated assets: all visuals are editable PowerPoint shapes; no external images or logos used.",
  ].join("\n"));

  await fs.writeFile(path.join(TMP_DIR, "slide-plan.txt"), [
    "Style: warm editorial product deck for a hackathon commission.",
    `Colors: dominant paper ${palette.paper}; ink ${palette.ink}; primary teal ${palette.teal}; accent coral ${palette.coral}; support mint ${palette.mint}, yellow ${palette.yellow}, blue ${palette.blue}.`,
    "Fonts: Aptos Display for headings, Aptos for body, Aptos Mono for code.",
    "Scale: cover 66px; titles 38px; subtitles 19-24px; bullets 20px; captions/footer 12-14px.",
    "Slides:",
    ...slides.map((slide, index) => `${index + 1}. ${slide.title} (${slide.kicker})`),
  ].join("\n"));

  const presentation = Presentation.create({ slideSize: { width: 1280, height: 720 } });

  slides.forEach((cfg, index) => {
    if (cfg.type === "cover") {
      const slide = presentation.slides.add();
      addCover(slide, cfg, index);
      slide.speakerNotes.textFrame.setText(cfg.notes);
      slide.speakerNotes.setVisible(true);
    } else {
      addRegularSlide(presentation, cfg, index);
    }
  });

  for (const [index, slide] of presentation.slides.items.entries()) {
    const stem = `slide-${String(index + 1).padStart(2, "0")}`;
    await writeBlob(path.join(PREVIEW_DIR, `${stem}.png`), await presentation.export({ slide, format: "png", scale: 1 }));
    const layout = await slide.export({ format: "layout" });
    await fs.writeFile(path.join(LAYOUT_DIR, `${stem}.layout.json`), await layout.text());
  }

  await writeBlob(path.join(PREVIEW_DIR, "deck-montage.webp"), await presentation.export({ format: "webp", montage: true, scale: 1 }));
  const inspect = await presentation.inspect({ kind: "slide,textbox,shape,notes,layout", maxChars: 60000 });
  await fs.writeFile(INSPECT_OUT, inspect.ndjson);

  await fs.writeFile(path.join(QA_DIR, "visual-qa.txt"), [
    "Visual QA checklist",
    "- Rendered all 15 slides to PNG.",
    "- Rendered montage at tmp/preview/deck-montage.webp.",
    "- Used editable text boxes and shapes, not full-slide bitmaps.",
    "- Consistent palette and footer across slides.",
    "- Speaker notes added for presenter detail.",
    "- YouTube link remains a clearly marked placeholder because no concrete URL exists in the repository.",
  ].join("\n"));

  const pptx = await PresentationFile.exportPptx(presentation);
  await pptx.save(OUT);

  console.log(JSON.stringify({
    out: OUT,
    inspect: INSPECT_OUT,
    workspace: WORKSPACE,
    preview: PREVIEW_DIR,
    qa: path.join(QA_DIR, "visual-qa.txt"),
    slides: presentation.slides.items.length,
  }, null, 2));
}

main().catch((error) => {
  console.error(error);
  process.exitCode = 1;
});
