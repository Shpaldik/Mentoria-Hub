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

const TMP_DIR =
  "/var/folders/s7/5cjj2r055x91n2qn9c79syg40000gn/T/codex-presentations/019eda40-0da2-7590-8ae2-e134e95f32e0/mentoria-minimal/tmp";
const INPUT = path.join(TMP_DIR, "template-starter.pptx");
const FINAL = "/Users/shpaldik/Desktop/hackathon/outputs/mentoria-hub-minimal.pptx";
const PREVIEW_DIR = path.join(TMP_DIR, "preview");
const LAYOUT_DIR = path.join(TMP_DIR, "layout");
const QA_DIR = path.join(TMP_DIR, "qa");

async function writeBlob(filePath, blob) {
  await fs.writeFile(filePath, new Uint8Array(await blob.arrayBuffer()));
}

function parseNdjson(ndjson) {
  return ndjson.trim().split("\n").filter(Boolean).map((line) => JSON.parse(line));
}

const presentation = await PresentationFile.importPptx(await FileBlob.load(INPUT));

const slideEdits = new Map([
  [1, ["Mentoria Hub", "коротко о продукте"]],
  [2, ["Что это", "Платформа для школьника: возможности + курсы + практика + заявка."]],
  [
    3,
    [
      "Путь студента",
      "1. Заполняет профиль\n2. Выбирает возможность\n3. Проходит курс\n4. Решает практику\n5. Отправляет заявку",
    ],
  ],
  [4, ["AI COACH", "Для чего: подсказать шаг\nГде: кабинет студента\nКак: вопрос -> ответ AI", "04"]],
  [
    5,
    [
      "Профиль",
      "Для чего:\nточный подбор",
      "Где:\nстарт ученика",
      "Как:\nинтересы и цели",
      "Итог:\nличный план",
      "Цель",
      "Место",
      "Данные",
      "Результат",
    ],
  ],
  [
    6,
    [
      "йетсонжомзов голатаК",
      "Для чего:\nнайти шанс",
      "Где:\nкаталог",
      "Как:\nфильтры и профиль",
      "КАТАЛОГ",
      "ПОДБОР",
      "СОХРАНИТЬ",
    ],
  ],
  [
    7,
    [
      "Курсы",
      "место под скриншот курса",
      "Где:\nкурс -> модули",
      "Как:\nуроки + тесты",
      "Итог:\nпрогресс",
    ],
  ],
  [
    8,
    [
      "Создание курсов",
      "Для чего: быстро собрать обучение\nГде: админ-панель\nКак: курс -> модуль -> урок -> задание",
    ],
  ],
  [
    9,
    [
      "AI-контент",
      "Для чего: быстрее оформить курс\nГде: админка курса\nКак: AI делает описание и обложку",
    ],
  ],
  [
    10,
    [
      "Код внутри",
      "Для чего: практика без сторонних сайтов\nГде: задание курса\nКак: Python / JS / PHP запускаются внутри",
    ],
  ],
  [
    11,
    [
      "Автопроверка",
      "Для чего: честная проверка\nГде: кодовое задание\nКак: тесты -> баллы -> статус",
    ],
  ],
  [
    12,
    [
      "Ссылки и стек",
      "Платформа: hackathon.hack-admission.com\nВидео: YouTube: вставить ссылку\nСтек: Laravel 11, PHP, Filament, Blade/Livewire, MySQL/SQLite, AI, Code Runner.",
    ],
  ],
]);

const snapshot = await presentation.inspect({ kind: "slide,textbox,image,layout", maxChars: 70000 });
const bySlide = new Map();
for (const record of parseNdjson(snapshot.ndjson)) {
  if (record.kind !== "textbox" || !Number.isInteger(record.slide)) continue;
  if (!bySlide.has(record.slide)) bySlide.set(record.slide, []);
  bySlide.get(record.slide).push(record);
}

for (const [slideNumber, values] of slideEdits.entries()) {
  const textboxes = bySlide.get(slideNumber) || [];
  if (textboxes.length !== values.length) {
    throw new Error(`Slide ${slideNumber}: expected ${values.length} textboxes, found ${textboxes.length}`);
  }
  for (let i = 0; i < values.length; i += 1) {
    const record = textboxes[i];
    const target = presentation.resolve(record.id);
    try {
      if (record.text) target.text.replace(record.text, values[i]);
    } catch {}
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
await fs.writeFile(path.join(QA_DIR, "visual-qa.txt"), "Minimal deck. Images inherited from prior presentation. One feature per slide.\n");

const pptx = await PresentationFile.exportPptx(presentation);
await pptx.save(FINAL);
console.log(JSON.stringify({ FINAL, PREVIEW_DIR, LAYOUT_DIR, slides: presentation.slides.items.length }, null, 2));
