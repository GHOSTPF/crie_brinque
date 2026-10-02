<?php

namespace Tests\Feature;

use App\Models\Filament;
use App\Models\FilamentMovement;
use App\Models\Printer;
use App\Models\PrintJob;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Baixa automática do estoque de filamento pelas impressões.
 */
class FilamentStockTest extends TestCase
{
    use RefreshDatabase;

    private Printer $printer;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
        $this->user = User::factory()->create(['name' => 'Operador']);
        Sanctum::actingAs($this->user);

        $this->printer = Printer::factory()->create(['purge_grams_per_change' => 1]);
    }

    /**
     * Bandeja de 4 peças × 25 g = 100 g gastos.
     *
     * @return array<string, mixed>
     */
    private function job(array $overrides = []): array
    {
        return [
            'printer_id' => $this->printer->id,
            'name' => 'Polvos',
            'printed_at' => '2026-10-01',
            'pieces_planned' => 4,
            'pieces_ok' => 3,
            'grams_per_piece' => 25,
            'print_time_minutes' => 240,
            ...$overrides,
        ];
    }

    private function filament(int $spools, float $open, float $spool = 1000): Filament
    {
        return Filament::factory()->create([
            'quantity' => $spools,
            'open_spool_grams' => $open,
            'spool_weight_grams' => $spool,
        ]);
    }

    public function test_deducts_everything_spent_on_the_plate_from_the_open_spool(): void
    {
        $filament = $this->filament(2, 400);

        // 100 g das peças (inclusive a que falhou) + 10 g de suporte + 3 trocas × 1 g = 113 g
        $this->postJson('/api/print-jobs', $this->job([
            'waste_grams' => 10,
            'color_changes' => 3,
            'filaments' => [['filament_id' => $filament->id]],
        ]))
            ->assertCreated()
            ->assertJsonPath('data.filaments.0.filament_id', $filament->id)
            ->assertJsonPath('data.filaments.0.grams', 113)
            ->assertJsonPath('data.filaments.0.auto', true);

        $filament->refresh();
        $this->assertSame(2, $filament->quantity);
        $this->assertSame('287.00', $filament->open_spool_grams);

        $movement = FilamentMovement::query()->sole();
        $this->assertSame('-113.00', $movement->grams);
        $this->assertSame('2287.00', $movement->balance_after_grams);
        $this->assertSame($this->user->id, $movement->user_id);
        $this->assertStringContainsString('Polvos', $movement->reason);
    }

    public function test_opens_a_closed_spool_when_the_open_one_runs_out(): void
    {
        $filament = $this->filament(2, 40);

        $this->postJson('/api/print-jobs', $this->job(['filaments' => [['filament_id' => $filament->id]]]))->assertCreated();

        $filament->refresh();
        // 40 + 1000 − 100
        $this->assertSame(1, $filament->quantity);
        $this->assertSame('940.00', $filament->open_spool_grams);
    }

    public function test_blocks_the_print_when_there_is_not_enough_filament(): void
    {
        $filament = $this->filament(0, 60);

        $this->postJson('/api/print-jobs', $this->job(['filaments' => [['filament_id' => $filament->id]]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['filaments.0.grams']);

        $this->assertDatabaseCount('print_jobs', 0);
        $this->assertDatabaseCount('filament_movements', 0);
        $this->assertSame('60.00', $filament->refresh()->open_spool_grams);
    }

    public function test_multicolor_plate_splits_grams_and_the_open_entry_gets_the_rest(): void
    {
        $green = $this->filament(1, 500);
        $pink = $this->filament(1, 500);

        $this->postJson('/api/print-jobs', $this->job([
            'filaments' => [
                ['filament_id' => $green->id],
                ['filament_id' => $pink->id, 'grams' => 30],
            ],
        ]))
            ->assertCreated()
            ->assertJsonPath('data.filaments.0.grams', 70)
            ->assertJsonPath('data.filaments.1.grams', 30);

        $this->assertSame('430.00', $green->refresh()->open_spool_grams);
        $this->assertSame('470.00', $pink->refresh()->open_spool_grams);
    }

    public function test_validates_filament_split(): void
    {
        $a = $this->filament(1, 500);
        $b = $this->filament(1, 500);

        $this->postJson('/api/print-jobs', $this->job([
            'filaments' => [['filament_id' => $a->id], ['filament_id' => $b->id]],
        ]))->assertUnprocessable()->assertJsonValidationErrors(['filaments']);

        $this->postJson('/api/print-jobs', $this->job([
            'filaments' => [['filament_id' => $a->id], ['filament_id' => $a->id, 'grams' => 5]],
        ]))->assertUnprocessable()->assertJsonValidationErrors(['filaments.0.filament_id']);

        // Os outros já somam os 100 g: não sobra nada para o automático.
        $this->postJson('/api/print-jobs', $this->job([
            'filaments' => [['filament_id' => $a->id, 'grams' => 100], ['filament_id' => $b->id]],
        ]))->assertUnprocessable()->assertJsonValidationErrors(['filaments.1.grams']);

        $this->assertDatabaseCount('print_jobs', 0);
    }

    public function test_job_without_filament_does_not_touch_stock(): void
    {
        $filament = $this->filament(1, 500);

        $this->postJson('/api/print-jobs', $this->job())->assertCreated()->assertJsonPath('data.filaments', []);

        $this->assertSame('500.00', $filament->refresh()->open_spool_grams);
        $this->assertDatabaseCount('filament_movements', 0);
    }

    public function test_editing_the_job_refunds_and_deducts_the_new_total(): void
    {
        $filament = $this->filament(1, 500);
        $id = $this->postJson('/api/print-jobs', $this->job(['filaments' => [['filament_id' => $filament->id]]]))->json('data.id');

        // Sem "filaments": mantém o filamento e recalcula o automático (6 × 25 = 150 g).
        $this->putJson("/api/print-jobs/{$id}", $this->job(['pieces_planned' => 6]))
            ->assertOk()
            ->assertJsonPath('data.filaments.0.grams', 150);

        $this->assertSame('350.00', $filament->refresh()->open_spool_grams);
        $this->assertSame(['-100.00', '100.00', '-150.00'], FilamentMovement::query()->orderBy('id')->pluck('grams')->all());
    }

    public function test_saving_without_changes_does_not_create_movements(): void
    {
        $filament = $this->filament(1, 500);
        $payload = $this->job(['filaments' => [['filament_id' => $filament->id]]]);
        $id = $this->postJson('/api/print-jobs', $payload)->json('data.id');

        $this->putJson("/api/print-jobs/{$id}", [...$payload, 'notes' => 'Só uma observação'])->assertOk();

        $this->assertDatabaseCount('filament_movements', 1);
        $this->assertSame('400.00', $filament->refresh()->open_spool_grams);
    }

    public function test_switching_filament_returns_grams_to_the_old_one(): void
    {
        $old = $this->filament(1, 500);
        $new = $this->filament(1, 500);
        $id = $this->postJson('/api/print-jobs', $this->job(['filaments' => [['filament_id' => $old->id]]]))->json('data.id');

        $this->putJson("/api/print-jobs/{$id}", $this->job(['filaments' => [['filament_id' => $new->id]]]))->assertOk();

        $this->assertSame('500.00', $old->refresh()->open_spool_grams);
        $this->assertSame('400.00', $new->refresh()->open_spool_grams);
    }

    public function test_failed_edit_keeps_the_previous_deduction(): void
    {
        $filament = $this->filament(0, 150);
        $id = $this->postJson('/api/print-jobs', $this->job(['filaments' => [['filament_id' => $filament->id]]]))->json('data.id');

        // 10 × 25 = 250 g > 150 g disponíveis antes da baixa.
        $this->putJson("/api/print-jobs/{$id}", $this->job(['pieces_planned' => 10]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['filaments.0.grams']);

        $this->assertSame('50.00', $filament->refresh()->open_spool_grams);
        $this->assertSame(4, PrintJob::query()->find($id)->pieces_planned);
    }

    public function test_deleting_the_job_returns_filament_and_recloses_the_spool(): void
    {
        $filament = $this->filament(2, 40);
        $id = $this->postJson('/api/print-jobs', $this->job(['filaments' => [['filament_id' => $filament->id]]]))->json('data.id');
        $this->assertSame(1, $filament->refresh()->quantity);

        $this->deleteJson("/api/print-jobs/{$id}")->assertOk();

        $filament->refresh();
        $this->assertSame(2, $filament->quantity);
        $this->assertSame('40.00', $filament->open_spool_grams);

        // O histórico continua lá, sem a impressão.
        $this->assertSame(2, FilamentMovement::query()->whereNull('print_job_id')->count());
    }

    public function test_refund_that_completes_a_spool_closes_it_again(): void
    {
        // Rolo aberto vazio: a baixa abre um rolo fechado (2 → 1, aberto 900 g).
        $filament = $this->filament(2, 0);
        $id = $this->postJson('/api/print-jobs', $this->job(['filaments' => [['filament_id' => $filament->id]]]))->json('data.id');
        $this->assertSame(1, $filament->refresh()->quantity);

        $this->deleteJson("/api/print-jobs/{$id}")->assertOk();

        $filament->refresh();
        $this->assertSame(2, $filament->quantity);
        $this->assertSame('0.00', $filament->open_spool_grams);
    }

    public function test_manual_changes_and_history_endpoint(): void
    {
        $id = $this->postJson('/api/filaments', [
            'name' => 'PLA Basic',
            'color_name' => 'Verde',
            'diameter_mm' => 1.75,
            'spool_weight_grams' => 1000,
            'quantity' => 2,
            'open_spool_grams' => 300,
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/filaments/{$id}/adjust", ['quantity' => 1])->assertOk()->assertJsonPath('data.quantity', 3);
        $this->postJson("/api/filaments/{$id}/adjust", ['quantity' => -5])->assertUnprocessable();

        $this->putJson("/api/filaments/{$id}", [
            'name' => 'PLA Basic',
            'color_name' => 'Verde',
            'diameter_mm' => 1.75,
            'spool_weight_grams' => 1000,
            'quantity' => 3,
            'open_spool_grams' => 250,
        ])->assertOk();

        $this->getJson("/api/filaments/{$id}/movements")
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.reason', 'Correção no cadastro')
            ->assertJsonPath('data.0.grams', -50)
            ->assertJsonPath('data.0.balance_after_grams', 3250)
            ->assertJsonPath('data.0.user', 'Operador')
            ->assertJsonPath('data.1.grams', 1000)
            ->assertJsonPath('data.2.reason', 'Estoque inicial')
            ->assertJsonPath('data.2.grams', 2300);
    }
}
