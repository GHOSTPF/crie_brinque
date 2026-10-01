<?php

namespace App\Http\Requests;

use App\Enums\ProjectStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros aceitos por GET /api/dashboard e GET /api/projects.
 */
class ProjectFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'material' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'string', Rule::in([
                'all', 'active', ...ProjectStatus::values(),
            ])],
        ];
    }

    /**
     * @return array{search: ?string, material: ?int, status: ?string}
     */
    public function filters(): array
    {
        $validated = $this->validated();

        return [
            'search' => $validated['search'] ?? null,
            'material' => isset($validated['material']) ? (int) $validated['material'] : null,
            'status' => $validated['status'] ?? null,
        ];
    }
}
