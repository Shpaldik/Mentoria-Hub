<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AiService
{
    /**
     * @param  array<int, array{role:string, content:string}>  $history
     */
    public function generateText(string $systemPrompt, string $userPrompt, array $history = []): ?string
    {
        $config = config('services.azure_openai');
        $apiKey = $config['api_key'] ?? null;

        if (blank($apiKey) || blank($config['endpoint'])) {
            return null;
        }

        $messages = array_values(array_filter($history, fn (array $message) => in_array($message['role'] ?? null, ['user', 'assistant'], true)));
        array_unshift($messages, ['role' => 'system', 'content' => $systemPrompt]);

        if (filled($userPrompt)) {
            $messages[] = ['role' => 'user', 'content' => $userPrompt];
        }

        $url = rtrim($config['endpoint'], '/').($config['responses_path'] ?: '/openai/v1/responses');

        try {
            $response = Http::timeout($config['timeout'] ?: 60)
                ->withHeaders([
                    'api-key' => $apiKey,
                    'Authorization' => 'Bearer '.$apiKey,
                ])
                ->post($url, [
                    'model' => $config['model'] ?: 'gpt-5.5',
                    'input' => $messages,
                    'max_output_tokens' => 700,
                ]);

            if ($response->failed()) {
                Log::warning('Azure OpenAI text generation failed', [
                    'status' => $response->status(),
                    'body' => Str::limit($response->body(), 500),
                ]);

                return null;
            }

            $body = $response->json();
            $text = $this->extractTextResponse(is_array($body) ? $body : []);

            return filled($text) ? Str::of($text)->trim()->toString() : null;
        } catch (\Throwable $exception) {
            Log::warning('Azure OpenAI text generation exception', [
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * @return array{contents:string, extension:string, mime:string}|null
     */
    public function generateImage(string $prompt): ?array
    {
        $config = config('services.image_generation');
        $apiKey = $config['api_key'] ?: config('services.azure_openai.api_key');

        if (blank($apiKey) || blank($config['endpoint'])) {
            return null;
        }

        $models = collect([$config['model'] ?: 'gpt-image-2'])
            ->merge($config['fallback_models'] ?? [])
            ->filter()
            ->unique()
            ->values();

        foreach ($models as $model) {
            try {
                $response = Http::timeout($config['timeout'] ?: 90)
                    ->withHeaders([
                        'api-key' => $apiKey,
                        'Authorization' => 'Bearer '.$apiKey,
                    ])
                    ->post($config['endpoint'], [
                        'model' => $model,
                        'prompt' => $prompt,
                        'size' => $config['size'] ?: '1536x864',
                        'n' => 1,
                    ]);

                if ($response->failed()) {
                    Log::warning('Image generation failed', [
                        'provider' => $config['provider'],
                        'model' => $model,
                        'status' => $response->status(),
                        'body' => Str::limit($response->body(), 500),
                    ]);

                    continue;
                }

                $body = $response->json();
                $b64 = data_get($body, 'data.0.b64_json');

                if (filled($b64)) {
                    return [
                        'contents' => base64_decode($b64),
                        'extension' => 'png',
                        'mime' => 'image/png',
                    ];
                }

                $url = data_get($body, 'data.0.url');

                if (filled($url)) {
                    $image = Http::timeout($config['timeout'] ?: 90)->get($url);

                    if ($image->successful()) {
                        $contentType = $image->header('Content-Type', 'image/png');

                        return [
                            'contents' => $image->body(),
                            'extension' => Str::contains($contentType, 'jpeg') ? 'jpg' : 'png',
                            'mime' => $contentType,
                        ];
                    }
                }
            } catch (\Throwable $exception) {
                Log::warning('Image generation exception', [
                    'model' => $model,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        return null;
    }

    /**
     * Azure Responses can put reasoning blocks before the final message, so
     * scan every output item instead of assuming output.0 is the answer.
     *
     * @param  array<string, mixed>  $body
     */
    private function extractTextResponse(array $body): ?string
    {
        $direct = collect([
            data_get($body, 'output_text'),
            data_get($body, 'choices.0.message.content'),
        ])->first(fn ($value) => filled($value));

        if (filled($direct)) {
            return (string) $direct;
        }

        foreach ((array) data_get($body, 'output', []) as $output) {
            foreach ((array) data_get($output, 'content', []) as $content) {
                $text = is_array($content) ? ($content['text'] ?? null) : $content;

                if (filled($text)) {
                    return (string) $text;
                }
            }
        }

        return null;
    }
}
