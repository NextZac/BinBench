<?php

namespace Tests\Unit;

use App\Ecu\Bin;
use App\Ecu\Dtc\DtcCatalog;
use App\Ecu\Dtc\DtcService;
use App\Ecu\Dtc\DtcTable;
use App\Ecu\Dtc\FaultPath;
use PHPUnit\Framework\TestCase;

class DtcServiceTest extends TestCase
{
    private function table(): DtcTable
    {
        return new DtcTable([
            new FaultPath(0, [['slot' => 'min', 'address' => 0x10, 'code' => 0x0325], ['slot' => 'max', 'address' => 0x12, 'code' => 0x0325]],
                [['key' => 'class', 'label' => 'Error class', 'address' => 0x40, 'size' => 1, 'value' => 3, 'offValue' => 0]]),
            new FaultPath(1, [['slot' => 'min', 'address' => 0x14, 'code' => 0x0420]],
                [['key' => 'class', 'label' => 'Error class', 'address' => 0x41, 'size' => 1, 'value' => 3, 'offValue' => 0]]),
        ]);
    }

    public function test_formats_and_describes_p_codes(): void
    {
        $this->assertSame('P0301', DtcCatalog::format(0x0301));
        $this->assertSame('P2A00', DtcCatalog::format(0x2A00));

        $knock = DtcCatalog::describe(0x0325);
        $this->assertSame('Knock sensor 1 circuit', $knock['name']);
        $this->assertSame('Ignition, misfire and engine position', $knock['system']);
    }

    public function test_describes_fault_paths_with_their_codes(): void
    {
        $paths = (new DtcService)->describe($this->table())['paths'];

        $this->assertSame('P0325', $paths[0]['codes'][0]['code']);
        $this->assertSame(0x0325, $paths[0]['codes'][0]['value']);
        $this->assertSame('P0420', $paths[1]['codes'][0]['code']);
    }

    public function test_decodes_the_sae_letter_and_ignores_unused_slots(): void
    {
        $this->assertSame('U0120', DtcCatalog::format(0xC120));
        $this->assertSame('C0001', DtcCatalog::format(0x4001));
        $this->assertTrue(DtcCatalog::isUnused(0xFFFF));
        $this->assertSame([0x0325], (new FaultPath(0, [['slot' => 'a', 'address' => 0, 'code' => 0xFFFF], ['slot' => 'b', 'address' => 2, 'code' => 0x0325]]))->pcodes());
    }

    public function test_reports_unavailable_without_a_table(): void
    {
        $this->assertFalse((new DtcService)->describe(null)['available']);
        $this->assertNull((new DtcService)->table(new Bin(str_repeat("\xFF", 1024)), 'generic'));
    }
}
