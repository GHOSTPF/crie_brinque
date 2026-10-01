<?php

namespace App\Http\Requests;

use App\Models\Project;

/**
 * PUT substitui o recurso inteiro, portanto as regras são as mesmas da criação.
 * A diferença está na autorização: apenas o dono pode editar o projeto.
 */
class UpdateProjectRequest extends StoreProjectRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && ($this->user()?->can('update', $project) ?? false);
    }
}
