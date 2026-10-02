<?php

namespace App\Support;

/**
 * Modelos de impressora pré-cadastrados, usados para preencher o formulário.
 *
 * Volume de impressão conforme o fabricante. Consumo médio (W) e purga por
 * troca de cor são estimativas para PLA — confira no medidor de tomada e no
 * fatiador e ajuste no cadastro da impressora:
 *  - Bambu Lab com AMS / AMS lite: ~0,8 g por troca (flush + "poop");
 *  - Flashforge AD5X com IFS: ~1 g por troca;
 *  - Snapmaker U1 (troca de cabeça) e J1s (IDEX): quase nada é purgado.
 */
final class PrinterModels
{
    public const CUSTOM = 'custom';

    /**
     * @var array<string, array{brand: string, name: string, bed_width_mm: float, bed_depth_mm: float, max_height_mm: float, edge_margin_mm: float, power_watts: float, color_slots: int, purge_grams_per_change: float, color_system: string|null}>
     */
    public const MODELS = [
        'bambu_a1_mini' => ['brand' => 'Bambu Lab', 'name' => 'A1 mini', 'bed_width_mm' => 180, 'bed_depth_mm' => 180, 'max_height_mm' => 180, 'edge_margin_mm' => 5, 'power_watts' => 80, 'color_slots' => 4, 'purge_grams_per_change' => 0.8, 'color_system' => 'AMS lite'],
        'bambu_a1' => ['brand' => 'Bambu Lab', 'name' => 'A1', 'bed_width_mm' => 256, 'bed_depth_mm' => 256, 'max_height_mm' => 256, 'edge_margin_mm' => 5, 'power_watts' => 95, 'color_slots' => 4, 'purge_grams_per_change' => 0.8, 'color_system' => 'AMS lite'],
        'bambu_p1s' => ['brand' => 'Bambu Lab', 'name' => 'P1S', 'bed_width_mm' => 256, 'bed_depth_mm' => 256, 'max_height_mm' => 256, 'edge_margin_mm' => 5, 'power_watts' => 130, 'color_slots' => 4, 'purge_grams_per_change' => 0.8, 'color_system' => 'AMS'],
        'bambu_x1c' => ['brand' => 'Bambu Lab', 'name' => 'X1 Carbon', 'bed_width_mm' => 256, 'bed_depth_mm' => 256, 'max_height_mm' => 256, 'edge_margin_mm' => 5, 'power_watts' => 150, 'color_slots' => 4, 'purge_grams_per_change' => 0.8, 'color_system' => 'AMS'],
        'flashforge_ad5x' => ['brand' => 'Flashforge', 'name' => 'AD5X', 'bed_width_mm' => 220, 'bed_depth_mm' => 220, 'max_height_mm' => 220, 'edge_margin_mm' => 5, 'power_watts' => 120, 'color_slots' => 4, 'purge_grams_per_change' => 1.0, 'color_system' => 'IFS'],
        'snapmaker_u1' => ['brand' => 'Snapmaker', 'name' => 'U1', 'bed_width_mm' => 270, 'bed_depth_mm' => 270, 'max_height_mm' => 270, 'edge_margin_mm' => 5, 'power_watts' => 150, 'color_slots' => 4, 'purge_grams_per_change' => 0.15, 'color_system' => 'Troca de cabeça'],
        'snapmaker_j1s' => ['brand' => 'Snapmaker', 'name' => 'J1s', 'bed_width_mm' => 300, 'bed_depth_mm' => 200, 'max_height_mm' => 200, 'edge_margin_mm' => 5, 'power_watts' => 150, 'color_slots' => 2, 'purge_grams_per_change' => 0.1, 'color_system' => 'IDEX'],
        'snapmaker_a350' => ['brand' => 'Snapmaker', 'name' => '2.0 A350', 'bed_width_mm' => 320, 'bed_depth_mm' => 350, 'max_height_mm' => 330, 'edge_margin_mm' => 5, 'power_watts' => 150, 'color_slots' => 1, 'purge_grams_per_change' => 0, 'color_system' => null],
        'snapmaker_artisan' => ['brand' => 'Snapmaker', 'name' => 'Artisan', 'bed_width_mm' => 400, 'bed_depth_mm' => 400, 'max_height_mm' => 400, 'edge_margin_mm' => 5, 'power_watts' => 200, 'color_slots' => 2, 'purge_grams_per_change' => 0.3, 'color_system' => 'Bico duplo'],
    ];

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return [...array_keys(self::MODELS), self::CUSTOM];
    }

    /**
     * Lista exposta pela API (GET /api/printers/models).
     *
     * @return list<array<string, mixed>>
     */
    public static function all(): array
    {
        $models = [];

        foreach (self::MODELS as $key => $model) {
            $models[] = ['key' => $key, ...$model];
        }

        return $models;
    }

    public static function label(string $key): ?string
    {
        $model = self::MODELS[$key] ?? null;

        return $model ? $model['brand'].' '.$model['name'] : null;
    }
}
