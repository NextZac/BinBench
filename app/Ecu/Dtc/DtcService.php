<?php

namespace App\Ecu\Dtc;

use App\Ecu\Bin;

/**
 * Picks the fault-table locator for an ECU family and turns its result into what the editor needs.
 */
class DtcService
{
    /** @var array<string, class-string<DtcLocator>> family id => locator */
    private const LOCATORS = [
        'me7' => Me7DtcLocator::class,
        'me9' => Me9DtcLocator::class,
        'edc15' => Edc15DtcLocator::class,
    ];

    private const MONITOR_LABELS = [
        'rear_o2' => 'Rear O₂ sensor',
        'egr' => 'EGR',
        'dpf' => 'DPF',
    ];

    public function locator(string $familyId): ?DtcLocator
    {
        $class = self::LOCATORS[$familyId] ?? null;

        return $class !== null && class_exists($class) ? new $class : null;
    }

    public function table(Bin $bin, string $familyId): ?DtcTable
    {
        try {
            return $this->locator($familyId)?->locate($bin);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function describe(?DtcTable $table, string $familyId = ''): array
    {
        if ($table === null) {
            return ['available' => false, 'paths' => [], 'notes' => [], 'fieldHelp' => []];
        }

        $paths = [];
        $detections = [];
        foreach ($table->paths as $path) {
            // 'value' is the stored number, 'code' its text form (P0301)
            $codes = array_map(fn (array $c): array => ['value' => $c['code'], ...$c, ...DtcCatalog::describe($c['code'])], $path->codes);
            $systems = [];
            foreach ($path->pcodes() as $code) {
                array_push($systems, ...DtcCatalog::monitorSystems($code));
            }
            if ($path->name !== null) {
                if (preg_match('/\b(rear|bank\s*[12]\s*sensor\s*2|oxygen sensor.*sensor\s*2|lambda.*sensor\s*2)\b/i', $path->name)) {
                    $systems[] = 'rear_o2';
                }
                if (preg_match('/\b(EGR|AGR|exhaust gas recirculat)/i', $path->name)) {
                    $systems[] = 'egr';
                }
                if (preg_match('/\b(DPF|particulate filter|soot filter|diesel particulate)/i', $path->name)) {
                    $systems[] = 'dpf';
                }
            }
            $systems = array_values(array_unique($systems));
            foreach ($systems as $system) {
                $detections[$system] ??= ['id' => $system, 'label' => self::MONITOR_LABELS[$system], 'pathCount' => 0, 'codes' => []];
                $detections[$system]['pathCount']++;
                $detections[$system]['codes'] = array_values(array_unique([...$detections[$system]['codes'], ...array_map(
                    fn (int $code): string => DtcCatalog::format($code),
                    array_filter($path->pcodes(), fn (int $code): bool => in_array($system, DtcCatalog::monitorSystems($code), true)),
                )]));
            }
            $paths[] = [
                ...$path->toArray(),
                'codes' => $codes,
                'monitorSystems' => $systems,
            ];
        }

        return [
            'available' => true,
            'codeSize' => $table->codeSize,
            'bigEndian' => $table->bigEndian,
            'notes' => $table->notes,
            'fieldHelp' => $table->fieldHelp,
            'monitorDetections' => array_values($detections),
            'paths' => $paths,
        ];
    }
}
