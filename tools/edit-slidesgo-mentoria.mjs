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
  "/var/folders/s7/5cjj2r055x91n2qn9c79syg40000gn/T/codex-presentations/019eda40-0da2-7590-8ae2-e134e95f32e0/mentoria-slidesgo-edit/tmp";
const STARTER = path.join(TMP_DIR, "template-starter.pptx");
const FINAL = "/Users/shpaldik/Desktop/hackathon/outputs/mentoria-hub-slidesgo.pptx";
const PREVIEW_DIR = path.join(TMP_DIR, "preview-final");
const LAYOUT_DIR = path.join(TMP_DIR, "layout-final");
const QA_DIR = path.join(TMP_DIR, "qa");

async function writeBlob(filePath, blob) {
  await fs.writeFile(filePath, new Uint8Array(await blob.arrayBuffer()));
}

const presentation = await PresentationFile.importPptx(await FileBlob.load(STARTER));

const slideEdits = new Map([
  [
    1,
    [
      "Mentoria Hub",
      "Навигатор возможностей для школьников",
    ],
  ],
  [
    2,
    [
      "О проекте",
      "Mentoria Hub помогает ученикам 8-11 классов найти подходящие конкурсы, курсы и стажировки, подготовиться к ним и вовремя отправить заявку.",
    ],
  ],
  [
    3,
    [
      "Как студент работает с платформой",
      "1. Заполняет профиль: класс, интересы, цели\n2. Получает подборку возможностей и курсов\n3. Видит дедлайны и следующий шаг\n4. Проходит уроки, тесты и задания\n5. Решает кодовые задачи и отправляет заявку",
    ],
  ],
  [
    4,
    [
      "СТАРТ",
      "Ученик вводит класс, интересы и цели. На основе профиля платформа подбирает возможности и курсы.",
      "01",
    ],
  ],
  [
    5,
    [
      "Ключевой функционал",
      "Олимпиады, конкурсы,\nстажировки и стипендии",
      "Уроки, тесты, задания,\nпрогресс и сертификат",
      "Чеклист, дедлайны\nи статус заявки",
      "AI Coach, обложки курсов\nи проверка кода",
      "Каталог",
      "Курсы",
      "Заявки",
      "AI и код",
    ],
  ],
  [
    6,
    [
      "IA",
      "Генерирует описания\nи обложки курсов",
      "Запускает код внутри\nплатформы: Python, JS, PHP",
      "Проверяет решения:\nтесты, баллы, попытки",
      "AI",
      "КОД",
      "ПРАКТИКА",
    ],
  ],
  [
    7,
    [
      "Для учителя и админа",
      "Создает курсы, уроки,\nматериалы, тесты и задания",
      "Управляет пользователями,\nзаявками и контентом",
      "УЧИТЕЛЬ",
      "АДМИН",
    ],
  ],
  [
    8,
    [
      "Что уже готово",
      "Слева место под главный скриншот продукта. Картинку можно заменить вручную.",
      "Профиль,\nрекомендации,\nкурсы, заявки",
      "Студент",
      "Учитель",
      "Курсы, уроки,\nзадания, тесты",
      "Админ",
      "Пользователи,\nзаявки, AI-контент",
    ],
  ],
  [
    9,
    [
      "Что показать",
      "Слева можно вставить главный скриншот.\n\nДемо: onboarding -> подбор возможности -> курс -> кодовое задание -> заявка -> dashboard.\n\nПродукт: https://hackathon.hack-admission.com/",
    ],
  ],
  [
    10,
    [
      "Результат для студента",
      "Ученик понимает, куда податься, что нужно подготовить, какие курсы пройти и какой следующий шаг сделать до дедлайна.",
    ],
  ],
  [
    11,
    [
      "Внутри есть генерация описаний и обложек курсов. Учителю проще оформить курс, а студент видит понятную карточку.",
      "AI-контент",
    ],
  ],
  [
    12,
    [
      "Что решает продукт",
      "Mentoria Hub соединяет возможности, обучение и практические задания в одном месте, чтобы школьник не терялся между разными сервисами.",
    ],
  ],
  [
    13,
    [
      "Главные показатели",
      "Каталог возможностей",
      "Курсы и практика",
      "Заявки и дедлайны",
      "Студент",
      "Учитель",
      "Админ",
      "3",
      "2",
      "1",
      "MVP",
    ],
  ],
  [
    14,
    [
      "Как работает платформа",
      "ПУТЬ",
      "Профиль, интересы,\nцели ученика",
      "Профиль",
      "Подбор возможностей\nи курсов",
      "Подбор",
      "Уроки, тесты,\nпрактика",
      "Курс",
      "Код запускается\nвнутри платформы",
      "Код",
      "Чеклист, дедлайн,\nстатус заявки",
      "Заявка",
      "Прогресс, сертификат,\nследующий шаг",
      "Итог",
    ],
  ],
  [
    15,
    [
      "Mentoria Hub",
      "«Школьник видит подходящую возможность, проходит подготовку, решает практику и отправляет заявку из одного места.»",
    ],
  ],
]);

function parseNdjson(ndjson) {
  return ndjson
    .trim()
    .split("\n")
    .filter(Boolean)
    .map((line) => JSON.parse(line));
}

const snapshot = await presentation.inspect({
  kind: "slide,textbox,image,layout",
  maxChars: 50000,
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
      // Some imported template text facades only support direct assignment.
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
    "Edited inherited text boxes only.",
    "No images, positions, decorative shapes, or layout geometry were intentionally moved.",
    "Final deck uses 15 selected Slidesgo template slides.",
  ].join("\n"),
);

const pptx = await PresentationFile.exportPptx(presentation);
await pptx.save(FINAL);
console.log(JSON.stringify({ FINAL, PREVIEW_DIR, LAYOUT_DIR, slides: presentation.slides.items.length }, null, 2));
