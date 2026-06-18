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
const OUT = "/Users/shpaldik/Desktop/hackathon/outputs/mentoria-hub-clean-minimal.pptx";
const TMP_DIR =
  "/var/folders/s7/5cjj2r055x91n2qn9c79syg40000gn/T/codex-presentations/019eda40-0da2-7590-8ae2-e134e95f32e0/mentoria-clean-minimal/tmp";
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
    fontSize: style.fontSize ?? 25,
    bold: style.bold ?? false,
    color: style.color ?? "white",
    typeface: "Arial",
  };
  return box;
}

function addPanel(slide, position) {
  slide.shapes.add({
    geometry: "roundRect",
    position,
    fill: "#16051f",
    line: { style: "solid", fill: "#16051f", width: 0 },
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
  addPanel(slide, { left: 70, top: 70, width: 1140, height: 80 });
  addText(slide, cfg.title, { left: 95, top: 88, width: 1090, height: 48 }, { fontSize: i === 0 ? 44 : 34, bold: true });

  if (cfg.image) {
    await addImage(slide, path.join(ASSET_DIR, cfg.image), { left: 650, top: 190, width: 500, height: 300 }, "contain");
    addPanel(slide, { left: 90, top: 205, width: 480, height: 310 });
    addText(slide, cfg.lines.join("\n\n"), { left: 125, top: 235, width: 410, height: 250 }, { fontSize: 26 });
  } else {
    addPanel(slide, { left: 210, top: 215, width: 860, height: 275 });
    addText(slide, cfg.lines.join("\n\n"), { left: 255, top: 250, width: 770, height: 210 }, { fontSize: 30 });
  }
  return slide;
}

const slides = [
  {
    title: "Mentoria Hub",
    lines: ["Платформа для школьников", "Возможности + курсы + практика + заявка"],
    bg: "image.jpeg",
  },
  {
    title: "1. AI Coach",
    lines: ["Для чего: подсказать следующий шаг", "Где: кабинет студента", "Как: вопрос -> ответ AI"],
    image: "image11.jpeg",
    bg: "image2.jpeg",
  },
  {
    title: "2. Профиль студента",
    lines: ["Для чего: понять интересы", "Где: onboarding", "Как: класс, цели, предметы"],
    image: "image9.jpeg",
    bg: "image3.jpeg",
  },
  {
    title: "3. Подбор возможностей",
    lines: ["Для чего: найти шанс", "Где: каталог", "Как: профиль + фильтры"],
    image: "image10.jpeg",
    bg: "image4.jpeg",
  },
  {
    title: "4. Курсы и уроки",
    lines: ["Для чего: подготовиться", "Где: страница курса", "Как: модули -> уроки -> тесты"],
    image: "image10.jpeg",
    bg: "image5.jpeg",
  },
  {
    title: "5. Создание курса",
    lines: ["Для чего: учителю быстро собрать обучение", "Где: админ-панель", "Как: курс -> модуль -> урок"],
    image: "image11.jpeg",
    bg: "image6.jpeg",
  },
  {
    title: "6. AI-генерация",
    lines: ["Для чего: оформить курс", "Где: карточка курса", "Как: AI делает описание и обложку"],
    image: "image11.jpeg",
    bg: "image7.jpeg",
  },
  {
    title: "7. Код внутри",
    lines: ["Для чего: практика без внешних сайтов", "Где: задание курса", "Как: Python / JS / PHP"],
    image: "image12.jpeg",
    bg: "image8.jpeg",
  },
  {
    title: "8. Автопроверка",
    lines: ["Для чего: проверить решение", "Где: кодовое задание", "Как: тесты -> баллы -> статус"],
    image: "image12.jpeg",
    bg: "image2.jpeg",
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
