<?php

namespace App\Services\CodeRunner;

use App\Models\Assignment;
use App\Models\AssignmentTest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;
use Throwable;

class CodeRunnerService
{
    private const MAX_OUTPUT_BYTES = 12000;

    public static function supportedLanguages(): array
    {
        return ['python', 'javascript', 'php'];
    }

    public static function languageLabels(): array
    {
        return [
            'python' => 'Python 3',
            'javascript' => 'JavaScript / Node.js',
            'php' => 'PHP',
        ];
    }

    public function run(Assignment $assignment, string $code, ?string $language = null, bool $includeHidden = true): array
    {
        $language = $language ?: $assignment->code_language ?: 'python';

        if (! in_array($language, self::supportedLanguages(), true)) {
            return $this->emptyResult('unsupported_language', "Язык {$language} пока не поддерживается.");
        }

        $tests = $this->testsFor($assignment, $includeHidden);

        if ($tests->isEmpty()) {
            return $this->emptyResult('no_tests', 'У задания еще нет тестов для автопроверки.');
        }

        $runDir = storage_path('app/code-runner/'.(string) Str::uuid());
        File::ensureDirectoryExists($runDir);

        try {
            $filePath = $this->writeSourceFile($runDir, $language, $code);
            $results = $tests
                ->values()
                ->map(fn (AssignmentTest $test, int $index) => $this->runSingleTest($assignment, $test, $index, $language, $filePath, $runDir))
                ->all();
        } finally {
            File::deleteDirectory($runDir);
        }

        $passedTests = collect($results)->where('status', 'passed')->count();
        $totalTests = count($results);
        $totalPoints = max(collect($results)->sum('points'), 1);
        $passedPoints = collect($results)->where('status', 'passed')->sum('points');
        $score = (int) round(($passedPoints / $totalPoints) * $assignment->max_score);
        $overallStatus = $passedTests === $totalTests ? 'passed' : 'failed';

        return [
            'status' => $overallStatus,
            'score' => $score,
            'passed_tests' => $passedTests,
            'total_tests' => $totalTests,
            'stdout' => Str::limit(collect($results)->pluck('actual_output')->filter()->implode("\n---\n"), self::MAX_OUTPUT_BYTES, ''),
            'stderr' => Str::limit(collect($results)->pluck('stderr')->filter()->implode("\n---\n"), self::MAX_OUTPUT_BYTES, ''),
            'execution_time_ms' => collect($results)->max('execution_time_ms'),
            'memory_kb' => null,
            'tests' => $results,
        ];
    }

    private function testsFor(Assignment $assignment, bool $includeHidden): Collection
    {
        $query = $assignment->codeTests()->orderBy('order');

        if (! $includeHidden) {
            $query->where('is_hidden', false);
        }

        return $query->get();
    }

    private function runSingleTest(Assignment $assignment, AssignmentTest $test, int $index, string $language, string $filePath, string $runDir): array
    {
        $startedAt = microtime(true);
        $command = $this->commandFor($language, $filePath);

        try {
            $process = new Process($command, $runDir);
            $process->setInput((string) $test->input);
            $process->setTimeout(max(1, ($assignment->time_limit_ms ?: 2000) / 1000));
            $process->run();

            $runtimeMs = (int) round((microtime(true) - $startedAt) * 1000);
            $stdout = $this->limitOutput($process->getOutput());
            $stderr = $this->limitOutput($process->getErrorOutput());
            $passed = $process->isSuccessful()
                && $this->normalizeOutput($stdout, $assignment->compare_mode) === $this->normalizeOutput($test->expected_output, $assignment->compare_mode);

            return [
                'assignment_test_id' => $test->id,
                'name' => $test->name ?: 'Тест '.($index + 1),
                'input' => (string) $test->input,
                'expected_output' => (string) $test->expected_output,
                'actual_output' => $stdout,
                'stderr' => $stderr,
                'status' => $passed ? 'passed' : ($process->isSuccessful() ? 'wrong_answer' : 'runtime_error'),
                'is_hidden' => $test->is_hidden,
                'points' => $test->points,
                'execution_time_ms' => $runtimeMs,
                'memory_kb' => null,
            ];
        } catch (ProcessTimedOutException) {
            return $this->failedTestResult($test, $index, 'time_limit', 'Превышен лимит времени.', $startedAt);
        } catch (Throwable $exception) {
            return $this->failedTestResult($test, $index, 'runner_error', $exception->getMessage(), $startedAt);
        }
    }

    private function writeSourceFile(string $runDir, string $language, string $code): string
    {
        $fileName = match ($language) {
            'javascript' => 'main.js',
            'php' => 'main.php',
            default => 'main.py',
        };

        $source = $language === 'php' && ! Str::startsWith(ltrim($code), '<?php')
            ? "<?php\n".$code
            : $code;

        $filePath = $runDir.'/'.$fileName;
        File::put($filePath, $source);

        return $filePath;
    }

    private function commandFor(string $language, string $filePath): array
    {
        return match ($language) {
            'javascript' => ['node', $filePath],
            'php' => ['php', $filePath],
            default => ['python3', $filePath],
        };
    }

    private function normalizeOutput(?string $value, ?string $compareMode): string
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", (string) $value);

        return $compareMode === 'exact' ? $normalized : trim($normalized);
    }

    private function limitOutput(string $output): string
    {
        return Str::limit($output, self::MAX_OUTPUT_BYTES, '');
    }

    private function failedTestResult(AssignmentTest $test, int $index, string $status, string $message, float $startedAt): array
    {
        return [
            'assignment_test_id' => $test->id,
            'name' => $test->name ?: 'Тест '.($index + 1),
            'input' => (string) $test->input,
            'expected_output' => (string) $test->expected_output,
            'actual_output' => '',
            'stderr' => $message,
            'status' => $status,
            'is_hidden' => $test->is_hidden,
            'points' => $test->points,
            'execution_time_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            'memory_kb' => null,
        ];
    }

    private function emptyResult(string $status, string $message): array
    {
        return [
            'status' => $status,
            'score' => 0,
            'passed_tests' => 0,
            'total_tests' => 0,
            'stdout' => '',
            'stderr' => $message,
            'execution_time_ms' => null,
            'memory_kb' => null,
            'tests' => [],
        ];
    }
}
