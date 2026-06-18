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
const { Presentation, PresentationFile } = await import(artifactToolPath);

const ASSET_DIR =
  "/var/folders/s7/5cjj2r055x91n2qn9c79syg40000gn/T/codex-presentations/019eda40-0da2-7590-8ae2-e134e95f32e0/mentoria-minimal/tmp/template-inspect/assets/ppt/media";
const OUT = "/Users/shpaldik/Desktop/hackathon/outputs/mentoria-hub-functional.pptx";
const TMP_DIR =
  "/var/folders/s7/5cjj2r055x91n2qn9c79syg40000gn/T/codex-presentations/019eda40-0da2-7590-8ae2-e134e95f32e0/mentoria-functional/tmp";
const PREVIEW_DIR = path.join(TMP_DIR, "preview");

async function bytes(file) {
  const b = await fs.readFile(file);
  return b.buffer.slice(b.byteOffset, b.byteOffset + b.byteLength);
}

async function writeBlob(filePath, blob) {
  await fs.writeFile(filePath, new Uint8Array(await blob.arrayBuffer()));
}

function addText(slide, text, position, style = {}) {
  const box = slide.shapes.add({
    geometry: "textbox",
    position,
    fill: "none",
    line: { style: "solid", fill: "none", width: 0 },
  });
  box.text = text;
  box.text.style = {
    fontSize: style.fontSize ?? 24,
    bold: style.bold ?? false,
    color: style.color ?? "white",
    typeface: "Arial",
  };
  return box;
}

function addPanel(slide, position, fill = "#16051f") {
  slide.shapes.add({
    geometry: "roundRect",
    position,
    fill,
    line: { style: "solid", fill, width: 0 },
  });
}

async function addImage(slide, file, position, fit = "cover") {
  const ext = file.endsWith(".png") ? "png" : "jpeg";
  slide.images.add({
    blob: await bytes(file),
    contentType: `image/${ext}`,
    position,
    fit,
  });
}

async function addSlide(presentation, cfg, i) {
  const slide = presentation.slides.add();
  await addImage(slide, path.join(ASSET_DIR, cfg.bg ?? "image.jpeg"), {
    left: 0,
    top: 0,
    width: 1280,
    height: 720,
  });
  addPanel(slide, { left: 68, top: 66, width: 1144, height: 76 });
  addText(slide, cfg.title, { left: 95, top: 84, width: 1090, height: 44 }, { fontSize: i === 0 ? 44 : 32, bold: true });

  if (cfg.image) {
    await addImage(slide, path.join(ASSET_DIR, cfg.image), { left: 650, top: 188, width: 500, height: 300 }, "contain");
    addPanel(slide, { left: 90, top: 200, width: 500, height: 325 });
    addText(slide, cfg.lines.join("\n\n"), { left: 120, top: 228, width: 430, height: 275 }, { fontSize: 23 });
  } else {
    addPanel(slide, { left: 220, top: 210, width: 840, height: 290 });
    addText(slide, cfg.lines.join("\n\n"), { left: 255, top: 242, width: 770, height: 230 }, { fontSize: 26 });
  }
  return slide;
}

const slides = [
  {
    title: "Mentoria Hub",
    lines: ["Навигатор возможностей для школьников", "Возможности + курсы + практика + заявки"],
    bg: "image.jpeg",
  },
  {
    title: "О проекте",
    lines: [
      "Mentoria Hub помогает ученикам 8-11 классов найти подходящие конкурсы, курсы и стажировки, подготовиться к ним и вовремя отправить заявку.",
    ],
    bg: "image2.jpeg",
  },
  {
    title: "Как студент работает с платформой",
    lines: [
      "1. Заполняет профиль: класс, интересы, цели\n2. Получает подходящие возможности и курсы\n3. Видит дедлайны и следующий шаг\n4. Проходит уроки, тесты и задания\n5. Решает кодовые задачи и отправляет заявку",
    ],
    image: "image9.jpeg",
    bg: "image3.jpeg",
  },
  {
    title: "1. AI Coach",
    lines: [
      "Для чего: не потеряться в процессе",
      "Где: кабинет студента",
      "Как: спрашивает AI и получает следующий шаг",
    ],
    image: "image11.jpeg",
    bg: "image4.jpeg",
  },
  {
    title: "2. Профиль студента",
    lines: [
      "Для чего: персональный подбор",
      "Где: onboarding",
      "Как: класс, интересы, цели и предметы",
    ],
    image: "image9.jpeg",
    bg: "image5.jpeg",
  },
  {
    title: "3. Подбор возможностей",
    lines: [
      "Для чего: быстро найти подходящий вариант",
      "Где: каталог и рекомендации",
      "Как: фильтры + профиль показывают релевантные возможности",
    ],
    image: "image10.jpeg",
    bg: "image6.jpeg",
  },
  {
    title: "4. Курсы и уроки",
    lines: [
      "Для чего: подготовить к выбранной возможности",
      "Где: страница курса",
      "Как: модули -> уроки -> тесты -> задания -> прогресс",
    ],
    image: "image10.jpeg",
    bg: "image7.jpeg",
  },
  {
    title: "5. Создание курса",
    lines: [
      "Для чего: учителю быстро собрать обучение",
      "Где: админ-панель",
      "Как: курс -> модуль -> урок -> задание",
    ],
    image: "image11.jpeg",
    bg: "image8.jpeg",
  },
  {
    title: "6. AI-генерация",
    lines: [
      "Для чего: ускорить запуск курса",
      "Где: карточка курса в админке",
      "Как: AI создает описание и обложку",
    ],
    image: "image11.jpeg",
    bg: "image2.jpeg",
  },
  {
    title: "7. Код внутри",
    lines: [
      "Для чего: практика без внешних сервисов",
      "Где: в задании курса",
      "Как: код запускается внутри платформы",
    ],
    image: "image12.jpeg",
    bg: "image3.jpeg",
  },
  {
    title: "8. Автопроверка",
    lines: [
      "Для чего: проверить решение автоматически",
      "Где: кодовое задание",
      "Как: тесты, баллы, статус и попытки",
    ],
    image: "image12.jpeg",
    bg: "image4.jpeg",
  },
  {
    title: "9. Заявки и дедлайны",
    lines: [
      "Для чего: довести ученика до заявки",
      "Где: страница возможности",
      "Как: чеклист, мотивация, опыт, портфолио и срок",
    ],
    bg: "image5.jpeg",
  },
  {
    title: "10. Учитель и админ",
    lines: [
      "Для чего: управлять курсами и заявками",
      "Где: Filament-админка",
      "Как: курсы, студенты, задания, контент и AI",
    ],
    bg: "image6.jpeg",
  },
  {
    title: "Ссылки и стек",
    lines: [
      "Платформа: hackathon.hack-admission.com",
      "Видео: YouTube: вставить ссылку",
      "Стек: Laravel 11, PHP, Filament, Blade/Livewire, MySQL/SQLite, AI, Code Runner",
    ],
    bg: "image.jpeg",
  },
];

const presentation = Presentation.create({ slideSize: { width: 1280, height: 720 } });
for (let i = 0; i < slides.length; i += 1) {
  await addSlide(presentation, slides[i], i);
}

await fs.mkdir(path.dirname(OUT), { recursive: true });
await fs.mkdir(PREVIEW_DIR, { recursive: true });
for (const [index, slide] of presentation.slides.items.entries()) {
  const stem = `slide-${String(index + 1).padStart(2, "0")}`;
  await writeBlob(path.join(PREVIEW_DIR, `${stem}.png`), await presentation.export({ slide, format: "png", scale: 1 }));
}
await writeBlob(path.join(PREVIEW_DIR, "deck-montage.webp"), await presentation.export({ format: "webp", montage: true, scale: 1 }));
const pptx = await PresentationFile.exportPptx(presentation);
await pptx.save(OUT);
console.log(JSON.stringify({ OUT, PREVIEW_DIR, slides: presentation.slides.items.length }, null, 2));
