<?php

namespace App\Http\Controllers;

use App\Services\AiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminAiController extends Controller
{
    public function generateDescription(Request $request, AiService $ai): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'level' => ['nullable', 'string', 'max:80'],
            'tags' => ['nullable'],
        ]);

        $tags = $this->normalizeTags($data['tags'] ?? []);
        $locale = app()->getLocale();
        $system = 'Ты помогаешь администраторам Mentoria Hub писать короткие, честные и мотивирующие описания курсов для школьников 8-11 класса.';
        $prompt = "Напиши привлекательное описание образовательного курса для платформы Mentoria Hub. Название: {$data['title']}. Уровень: ".($data['level'] ?? 'Beginner').'. Темы: '.implode(', ', $tags).". Описание должно быть 2-4 предложения, мотивирующее, для школьников 8-11 класса, на языке {$locale}.";

        $description = $ai->generateText($system, $prompt)
            ?? $this->mockDescription($data['title'], $data['level'] ?? null, $tags);

        return response()->json(['description' => $description]);
    }

    public function generateCover(Request $request, AiService $ai): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'level' => ['nullable', 'string', 'max:80'],
            'tags' => ['nullable'],
            'locale' => ['nullable', 'string', 'max:5'],
        ]);

        $tags = $this->normalizeTags($data['tags'] ?? []);
        $prompt = "Modern flat illustration, abstract educational/tech theme representing course '{$data['title']}' (subject area: ".implode(', ', $tags).'), purple and dark color palette, minimalistic, vector style, no text, no people faces, 16:9';

        $generated = $ai->generateImage($prompt);
        $slug = Str::slug($data['title']) ?: 'course-cover';

        if ($generated) {
            $path = 'courses/ai-generated/'.$slug.'-'.Str::random(8).'.'.$generated['extension'];
            Storage::disk('public')->put($path, $generated['contents']);
        } else {
            $path = 'courses/ai-generated/'.$slug.'-'.Str::random(8).'.svg';
            Storage::disk('public')->put($path, $this->svgPlaceholder($data['title'], $tags));
        }

        return response()->json([
            'image_path' => $path,
            'image_url' => '/storage/'.ltrim($path, '/'),
        ]);
    }

    private function mockDescription(string $title, ?string $level, array $tags): string
    {
        $tagText = implode(', ', array_filter($tags)) ?: __('messages.nav_courses');

        return match (app()->getLocale()) {
            'en' => "{$title} is a practical {$level} course for students who want to turn {$tagText} into real progress. You will move through short lessons, small tasks, and reflection prompts that help build confidence and a stronger portfolio.",
            'kk' => "{$title} - {$tagText} бағыты бойынша нақты прогресс жасауға көмектесетін {$level} деңгейіндегі практикалық курс. Қысқа сабақтар, шағын тапсырмалар және түсінікті қадамдар арқылы сенімділік пен портфолио қалыптасады.",
            default => "{$title} - практический курс уровня {$level} для школьников, которые хотят превратить темы {$tagText} в реальный прогресс. Короткие уроки, небольшие задания и понятные шаги помогут увереннее двигаться к сильному портфолио.",
        };
    }

    private function svgPlaceholder(string $title, array $tags): string
    {
        $initial = Str::of($title)->trim()->substr(0, 1)->upper();
        $safeTitle = e(Str::limit($title, 42));
        $safeTags = e(Str::limit(implode(' / ', $tags), 44));

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="1280" height="720" viewBox="0 0 1280 720">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="#0a0a0f"/>
      <stop offset="0.5" stop-color="#31126b"/>
      <stop offset="1" stop-color="#8b5cf6"/>
    </linearGradient>
    <radialGradient id="glow" cx="70%" cy="20%" r="70%">
      <stop offset="0" stop-color="#c4b5fd" stop-opacity="0.85"/>
      <stop offset="1" stop-color="#8b5cf6" stop-opacity="0"/>
    </radialGradient>
  </defs>
  <rect width="1280" height="720" fill="url(#bg)"/>
  <rect width="1280" height="720" fill="url(#glow)"/>
  <circle cx="1060" cy="130" r="220" fill="#ffffff" opacity="0.08"/>
  <circle cx="190" cy="560" r="260" fill="#000000" opacity="0.20"/>
  <rect x="92" y="86" width="1096" height="548" rx="44" fill="#ffffff" opacity="0.08" stroke="#ffffff" stroke-opacity="0.18"/>
  <circle cx="230" cy="236" r="96" fill="#8b5cf6" opacity="0.95"/>
  <text x="230" y="276" text-anchor="middle" font-family="Inter, Arial, sans-serif" font-size="96" font-weight="800" fill="#ffffff">{$initial}</text>
  <text x="356" y="258" font-family="Inter, Arial, sans-serif" font-size="54" font-weight="800" fill="#ffffff">{$safeTitle}</text>
  <text x="360" y="324" font-family="Inter, Arial, sans-serif" font-size="26" font-weight="600" fill="#ddd6fe">{$safeTags}</text>
  <path d="M360 438h500" stroke="#c4b5fd" stroke-width="10" stroke-linecap="round" opacity="0.65"/>
  <path d="M360 486h360" stroke="#ffffff" stroke-width="10" stroke-linecap="round" opacity="0.26"/>
  <path d="M930 430l72 42 72-42v92l-72 42-72-42z" fill="#ffffff" opacity="0.16"/>
</svg>
SVG;
    }

    private function normalizeTags(mixed $tags): array
    {
        if (is_string($tags)) {
            $decoded = json_decode($tags, true);
            $tags = is_array($decoded) ? $decoded : explode(',', $tags);
        }

        return collect((array) $tags)
            ->flatten()
            ->map(fn ($tag) => trim((string) $tag))
            ->filter()
            ->values()
            ->all();
    }
}
