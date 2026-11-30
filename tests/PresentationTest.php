<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';
require_once __DIR__ . '/../libs/BVIPLibrary.php';

use PHPUnit\Framework\TestCase;

/**
 * Prüft alle Darstellungen der Library gegen die Parameterlisten aus IPS_GetPresentations (tests/presentations.json)
 * und dass kein Modul mehr ein Variablenprofil an RegisterVariable* übergibt.
 */
class PresentationTest extends TestCase
{
    public static function Presentations(): array
    {
        return [
            'Alert (Boolean)'       => [BVIPPresentation::Alert('OK', 'Alarm'), VARIABLETYPE_BOOLEAN],
            'Number (Integer)'      => [BVIPPresentation::Number(' rpm', 0, 'fan'), VARIABLETYPE_INTEGER],
            'Number (Float)'        => [BVIPPresentation::Number(' °C', 1, 'temperature-half'), VARIABLETYPE_FLOAT],
            'Percent (Integer)'     => [BVIPPresentation::Percent('microchip'), VARIABLETYPE_INTEGER],
            'Text (String)'         => [BVIPPresentation::Text('microchip'), VARIABLETYPE_STRING],
            'Alert inverted'        => [BVIPPresentation::Alert('OK', 'CPU', true), VARIABLETYPE_BOOLEAN],
            'State (Boolean)'       => [BVIPPresentation::State('Off', 'On'), VARIABLETYPE_BOOLEAN],
            'Switch (Boolean)'      => [BVIPPresentation::SwitchOnOff(), VARIABLETYPE_BOOLEAN],
            'Enumeration (Integer)' => [BVIPPresentation::Enumeration([0 => 'A', 1 => 'B']), VARIABLETYPE_INTEGER]
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('Presentations')]
    public function testParametersExist(array $Presentation, int $VariableType): void
    {
        $Definitions = json_decode(file_get_contents(__DIR__ . '/presentations.json'), true);
        $this->assertArrayHasKey($Presentation['PRESENTATION'], $Definitions, 'unbekannte Darstellung');
        $Definition = $Definitions[$Presentation['PRESENTATION']];
        if (isset($Definition['variableType'])) {
            $this->assertContains($VariableType, $Definition['variableType'], 'Darstellung für diesen Variablentyp nicht verfügbar');
        }
        $Allowed = $Definition['parameters'];
        $OptionFields = [];
        foreach ($Definition['groups'] as $Group) {
            if (in_array($VariableType, $Group['variableType'], true)) {
                $Allowed = array_merge($Allowed, $Group['parameters']);
                $OptionFields = $Group['OPTIONS'] ?? [];
            }
        }
        foreach ($Presentation as $Parameter => $Value) {
            if ($Parameter == 'PRESENTATION') {
                continue;
            }
            $this->assertContains($Parameter, $Allowed, $Parameter . ' gibt es in dieser Darstellung nicht');
            if ($Parameter == 'OPTIONS') {
                foreach (json_decode($Value, true) as $Option) {
                    $this->assertSame([], array_diff(array_keys($Option), $OptionFields), 'unbekannte Felder in OPTIONS');
                }
            }
        }
    }

    public function testAlertCaptions(): void
    {
        // Alarm (rot) bei true, mit $AlarmOnFalse bei false
        foreach ([false => [true, false], true => [false, true]] as $AlarmOnFalse => [$AlarmValue, $OkValue]) {
            $Options = json_decode(BVIPPresentation::Alert('OK', 'Alarm', (bool) $AlarmOnFalse)['OPTIONS'], true);
            $Captions = array_column($Options, 'Caption', 'Value');
            $Colors = array_column($Options, 'ColorActive', 'Value');
            $this->assertSame('Alarm', $Captions[(int) $AlarmValue]);
            $this->assertSame('OK', $Captions[(int) $OkValue]);
            $this->assertTrue($Colors[(int) $AlarmValue]);
        }
    }

    public function testNoProfilesInModules(): void
    {
        foreach (array_merge(glob(__DIR__ . '/../BVIP*/module.php'), glob(__DIR__ . '/../libs/BVIP*.php')) as $File) {
            $this->assertDoesNotMatchRegularExpression('/RegisterVariable\w+\([^;]*\'~/', file_get_contents($File), basename(dirname($File)) . ': Profil statt Darstellung');
        }
    }

    public function testCaptionsTranslated(): void
    {
        foreach (['BVIPCamEvents', 'BVIPInputs', 'BVIPVidProc', 'BVIPVirtualInputs'] as $Module) {
            $Locale = json_decode(file_get_contents(__DIR__ . '/../' . $Module . '/locale.json'), true)['translations']['de'];
            $this->assertArrayHasKey('OK', $Locale, $Module);
            $this->assertArrayHasKey('Alarm', $Locale, $Module);
        }
        $Locale = json_decode(file_get_contents(__DIR__ . '/../BVIPHealth/locale.json'), true)['translations']['de'];
        $this->assertArrayHasKey('rpm', $Locale);
    }
}
