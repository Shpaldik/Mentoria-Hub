import fs from "node:fs/promises";
import path from "node:path";
import { createRequire } from "node:module";

const require = createRequire(import.meta.url);
const artifactToolPath = require.resolve("@oai/artifact-tool", {
  paths: [
    process.env.ARTIFACT_TOOL_NODE_MODULES ||
      "/Users/shpaldik/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules",
  ],
});
const { FileBlob, PresentationFile } = await import(artifactToolPath);

const INPUT = "/Users/shpaldik/Desktop/hackathon/outputs/mentoria-hub-slidesgo.pptx";
const FINAL = "/Users/shpaldik/Desktop/hackathon/outputs/mentoria-hub-features.pptx";
const TMP_DIR =
  "/var/folders/s7/5cjj2r055x91n2qn9c79syg40000gn/T/codex-presentations/019eda40-0da2-7590-8ae2-e134e95f32e0/mentoria-features-edit/tmp";
const PREVIEW_DIR = path.join(TMP_DIR, "preview");
const LAYOUT_DIR = path.join(TMP_DIR, "layout");
const QA_DIR = path.join(TMP_DIR, "qa");

async function writeBlob(filePath, blob) {
  await fs.writeFile(filePath, new Uint8Array(await blob.arrayBuffer()));
}

function parseNdjson(ndjson) {
  return ndjson
    .trim()
    .split("\n")
    .filter(Boolean)
    .map((line) => JSON.parse(line));
}

const presentation = await PresentationFile.importPptx(await FileBlob.load(INPUT));

const slideEdits = new Map([
  [
    4,
    [
      "AI COACH",
      "Студент задает вопросы по подготовке, дедлайнам и заявке. AI подсказывает следующий шаг.",
      "04",
    ],
  ],
  [
    5,
    [
      "Профиль студента",
      "Класс, интересы,\nцели и предметы",
      "Подбор под профиль,\nа не общий список",
      "Рекомендации курсов\nи возможностей",
      "Основа для\nследующего шага",
      "Данные",
      "Подбор",
      "Курсы",
      "План",
    ],
  ],
  [
    6,
    [
      "йетсонжомзов голатаК",
      "Олимпиады, конкурсы,\nстажировки, стипендии",
      "Студент видит\nрелевантные варианты",
      "Можно сохранить\nи вернуться позже",
      "КАТАЛОГ",
      "ПОДБОР",
      "СОХРАНЕНИЕ",
    ],
  ],
  [
    7,
    [
      "Дашборд студента",
      "Показывает заявки,\nкурсы, прогресс и дедлайны",
      "Помогает понять,\nчто делать дальше",
      "ПРОГРЕСС",
      "СЛЕДУЮЩИЙ ШАГ",
    ],
  ],
  [
    8,
    [
      "Курсы и уроки",
      "Слева место под скриншот курса или урока.",
      "Модули,\nуроки,\nматериалы",
      "Тесты,\nзадания,\nпрогресс",
      "Сертификат,\nесли курс\nзавершен",
    ],
  ],
  [
    9,
    [
      "Создание курсов",
      "Учитель или админ создает курс, добавляет модули, уроки, материалы, тесты и задания.\n\nКартинку слева можно заменить на скриншот админки.\n\nУчитель видит структуру курса и прогресс студентов.",
    ],
  ],
  [
    10,
    [
      "AI-генерация контента",
      "AI помогает создать описание курса и обложку. Учитель быстрее оформляет курс, а студент видит понятную карточку.",
    ],
  ],
  [
    11,
    [
      "Студент решает кодовые задания прямо на платформе. Поддерживаются Python, JavaScript и PHP.",
      "Программирование внутри",
    ],
  ],
  [
    12,
    [
      "Автопроверка кода",
      "Публичные и скрытые тесты проверяют решение. Платформа показывает баллы, попытки, статус, stdout и stderr.",
    ],
  ],
  [
    13,
    [
      "Заявки и дедлайны",
      "Мотивация и опыт",
      "Портфолио и контакты",
      "Чеклист готовности",
      "Заявка",
      "Данные",
      "Дедлайн",
      "1",
      "2",
      "3",
      "MVP",
    ],
  ],
  [
    14,
    [
      "Панель учителя и админа",
      "РОЛИ",
      "Курсы, уроки,\nматериалы",
      "Курсы",
      "Задания, тесты,\nпроверка",
      "Задания",
      "Студенты,\nпрогресс",
      "Студенты",
      "Заявки,\nстатусы",
      "Заявки",
      "AI-описания,\nобложки",
      "AI",
      "Контент,\nпользователи",
      "Админ",
    ],
  ],
  [
    15,
    [
      "Ссылки и стек",
      "Платформа: hackathon.hack-admission.com\nВидео: YouTube: вставить ссылку\nСтек: Laravel 11, PHP, Filament, Blade/Livewire, MySQL/SQLite, AI Coach, AI-генерация, code runner Python/JS/PHP.",
    ],
  ],
]);

const snapshot = await presentation.inspect({
  kind: "slide,textbox,image,layout",
  maxChars: 70000,
});

const textboxesBySlide = new Map();
for (const record of parseNdjson(snapshot.ndjson)) {
  if (record.kind !== "textbox" || !Number.isInteger(record.slide)) continue;
  if (!textboxesBySlide.has(record.slide)) textboxesBySlide.set(record.slide, []);
  textboxesBySlide.get(record.slide).push(record);
}

for (const [slideNumber, values] of slideEdits.entries()) {
  const textboxes = textboxesBySlide.get(slideNumber) || [];
  if (textboxes.length !== values.length) {
    throw new Error(`Slide ${slideNumber}: expected ${values.length} textboxes, found ${textboxes.length}`);
  }
  for (let i = 0; i < values.length; i += 1) {
    const record = textboxes[i];
    const target = presentation.resolve(record.id);
    try {
      if (record.text) target.text.replace(record.text, values[i]);
    } catch {
      // Imported decorative text occasionally only supports assignment.
    }
    target.text = values[i];
  }
}

await fs.mkdir(path.dirname(FINAL), { recursive: true });
await fs.mkdir(PREVIEW_DIR, { recursive: true });
await fs.mkdir(LAYOUT_DIR, { recursive: true });
await fs.mkdir(QA_DIR, { recursive: true });

for (const [index, slide] of presentation.slides.items.entries()) {
  const stem = `slide-${String(index + 1).padStart(2, "0")}`;
  await writeBlob(path.join(PREVIEW_DIR, `${stem}.png`), await presentation.export({ slide, format: "png", scale: 1 }));
  await fs.writeFile(path.join(LAYOUT_DIR, `${stem}.layout.json`), await (await slide.export({ format: "layout" })).text());
}

await writeBlob(path.join(PREVIEW_DIR, "deck-montage.webp"), await presentation.export({ format: "webp", montage: true, scale: 1 }));
await fs.writeFile(
  path.join(QA_DIR, "visual-qa.txt"),
  [
    "Targeted edit from mentoria-hub-slidesgo.pptx.",
    "Slides 1-3 are intentionally unchanged.",
    "Slides 4-15 explain one feature per slide.",
    "No images or layout geometry were intentionally moved.",
  ].join("\n"),
);

const pptx = await PresentationFile.exportPptx(presentation);
await pptx.save(FINAL);
console.log(JSON.stringify({ FINAL, PREVIEW_DIR, LAYOUT_DIR, slides: presentation.slides.items.length }, null, 2));
