<?php

namespace App\Http\Requests;

use App\Models\Result;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;

// Перевірка форми результатів заїзду. Поля приходять масивом: results[id гонщика][position] і results[id][best_lap].
class SaveResultsRequest extends FormRequest
{
    private ?Collection $participantIds = null;

    public function authorize(): bool
    {
        return true; // доступ уже перевірили middleware auth і admin
    }

    // Id допущених учасників цього заїзду. Лише вони можуть мати результат.
    public function participantIds(): Collection
    {
        return $this->participantIds ??= $this->route('item')->admittedApplications()->orderBy('user_id')->pluck('user_id');
    }

    // Ще до перевірки лишаємо тільки рядки допущених учасників.
    // Будь-які інші id (недопущені чи вигадані вручну) сервер просто відкидає.
    protected function prepareForValidation(): void
    {
        $results = $this->input('results');

        $this->merge([
            'results' => is_array($results) ? array_intersect_key($results, array_flip($this->participantIds()->all())) : [],
        ]);
    }

    public function rules(): array
    {
        return [
            'results' => ['array'],
            // Місце від 1 до кількості учасників, без повторів. Порожнє означає «не фінішував».
            'results.*.position' => ['nullable', 'integer', 'between:1,' . max(1, $this->participantIds()->count()), 'distinct'],
            // Час кола хв:сс.ммм, наприклад 1:23.456
            'results.*.best_lap' => ['nullable', 'string', 'regex:/^\d{1,2}:[0-5]\d\.\d{3}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'results.array' => 'Неправильний формат результатів.',
            'results.*.position.integer' => 'Місце має бути цілим числом.',
            'results.*.position.between' => 'Місце має бути від 1 до :max.',
            'results.*.position.distinct' => 'Це місце вже вказане в іншого учасника.',
            'results.*.best_lap.string' => 'Час кола має бути текстом.',
            'results.*.best_lap.regex' => 'Час кола вводьте у форматі хв:сс.ммм, наприклад 1:23.456.',
        ];
    }

    // Готові дані для запису: рядок на кожного допущеного учасника, час кола вже в мілісекундах
    public function results(): array
    {
        $input = $this->validated('results', []);

        return $this->participantIds()->mapWithKeys(fn ($userId) => [$userId => [
            'position' => $input[$userId]['position'] ?? null,
            'best_lap_ms' => isset($input[$userId]['best_lap']) ? Result::lapToMs($input[$userId]['best_lap']) : null,
        ]])->all();
    }
}
