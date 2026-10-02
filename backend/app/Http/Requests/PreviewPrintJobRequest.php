<?php

namespace App\Http\Requests;

/**
 * Prévia do cálculo de uma bandeja (sem salvar): nome e data não importam.
 */
class PreviewPrintJobRequest extends StorePrintJobRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['name'], $rules['printed_at'], $rules['notes'], $rules['filaments'], $rules['filaments.*.filament_id'], $rules['filaments.*.grams']);

        return $rules;
    }

    /**
     * A prévia não dá baixa: ignora a regra dos filamentos.
     *
     * @return list<\Closure>
     */
    public function after(): array
    {
        return [];
    }
}
