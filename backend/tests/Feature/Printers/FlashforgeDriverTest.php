<?php

namespace Tests\Feature\Printers;

use App\Enums\PrinterConnectionType;
use App\Printers\Drivers\FlashforgeDriver;
use App\Printers\PrinterConnection;
use App\Printers\PrinterConnectionException;
use App\Printers\PrinterSnapshot;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Respostas simuladas no formato do firmware do AD5X (documentação da comunidade).
 */
class FlashforgeDriverTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    private function connection(): PrinterConnection
    {
        return new PrinterConnection(PrinterConnectionType::FlashforgeHttp, '192.168.0.51', null, 'SNMOMC9900728', '12345678');
    }

    /**
     * @return array<string, mixed>
     */
    public static function printingDetail(): array
    {
        return [
            'code' => 0,
            'message' => 'Success',
            'detail' => [
                'name' => 'AD5X',
                'status' => 'printing',
                'printProgress' => 0.423,
                'printFileName' => 'polvo_x4.gcode',
                'printLayer' => 76,
                'targetPrintLayer' => 180,
                'printDuration' => 3600,
                'estimatedTime' => 4920,
                'estimatedRightWeight' => 128.5,
                'rightTemp' => 219.6,
                'rightTargetTemp' => 220,
                'leftTemp' => 0,
                'platTemp' => 59.8,
                'platTargetTemp' => 60,
                'firmwareVersion' => '1.2.1',
                'measure' => '220X220X220',
                'hasMatlStation' => true,
                'matlStationInfo' => [
                    'slotInfos' => [
                        ['slotId' => 1, 'materialName' => 'PLA', 'materialColor' => '#10B981', 'hasFilament' => true],
                        ['slotId' => 2, 'materialName' => '', 'materialColor' => '', 'hasFilament' => false],
                    ],
                ],
                'errorCode' => '',
            ],
        ];
    }

    public function test_reads_printing_status(): void
    {
        Http::fake(['192.168.0.51:8898/detail' => Http::response(self::printingDetail())]);

        $snapshot = (new FlashforgeDriver)->fetch($this->connection());

        $this->assertTrue($snapshot->online);
        $this->assertSame(PrinterSnapshot::PRINTING, $snapshot->state);
        $this->assertSame(42.3, $snapshot->progressPercent);
        $this->assertSame('polvo_x4.gcode', $snapshot->fileName);
        $this->assertSame(76, $snapshot->currentLayer);
        $this->assertSame(60, $snapshot->elapsedMinutes);
        $this->assertSame(82, $snapshot->remainingMinutes);
        $this->assertSame(128.5, $snapshot->jobFilamentGrams);
        $this->assertSame(219.6, $snapshot->nozzleTemp);
        $this->assertSame('flashforge_ad5x', $snapshot->modelKey);
        $this->assertSame([220.0, 220.0, 220.0], [$snapshot->bedWidthMm, $snapshot->bedDepthMm, $snapshot->maxHeightMm]);
        $this->assertCount(2, $snapshot->slots);
        $this->assertSame('#10B981', $snapshot->slots[0]['color']);
        $this->assertFalse($snapshot->slots[1]['loaded']);

        Http::assertSent(fn (Request $request) => $request->url() === 'http://192.168.0.51:8898/detail'
            && $request['serialNumber'] === 'SNMOMC9900728'
            && $request['checkCode'] === '12345678');
    }

    public function test_idle_printer_has_no_job(): void
    {
        $body = self::printingDetail();
        $body['detail']['status'] = 'ready';

        Http::fake(['*' => Http::response($body)]);

        $snapshot = (new FlashforgeDriver)->fetch($this->connection());

        $this->assertSame(PrinterSnapshot::IDLE, $snapshot->state);
        $this->assertNull($snapshot->progressPercent);
        $this->assertNull($snapshot->fileName);
    }

    public function test_wrong_check_code(): void
    {
        Http::fake(['*' => Http::response(['code' => 1, 'message' => 'checkCode error'])]);

        $this->expectException(PrinterConnectionException::class);
        $this->expectExceptionMessage('check code');

        (new FlashforgeDriver)->fetch($this->connection());
    }

    public function test_unreachable_printer(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->expectException(PrinterConnectionException::class);
        $this->expectExceptionMessage('192.168.0.51:8898');

        (new FlashforgeDriver)->fetch($this->connection());
    }
}
