<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';

use PHPUnit\Framework\TestCase;

/**
 * Legt jede Instanz mit den Symcon-Stubs an (Create/ApplyChanges ohne Gerät) und prüft Regeln der Library:
 * keine Kollision der Instanz-Funktionen mit PHP-Funktionen, keine Kernel-Konstanten neuer als die Mindestversion.
 */
class ModuleTest extends TestCase
{
    public function setUp(): void
    {
        IPS\Kernel::reset();
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/../library.json');
        parent::setUp();
        foreach (['~Alert' => VARIABLETYPE_BOOLEAN, '~Switch' => VARIABLETYPE_BOOLEAN, '~Temperature' => VARIABLETYPE_FLOAT, '~Intensity.100' => VARIABLETYPE_INTEGER] as $Profile => $Type) {
            if (!IPS_VariableProfileExists($Profile)) {
                IPS_CreateVariableProfile($Profile, $Type);
            }
        }
    }

    public static function Modules(): array
    {
        $Modules = [];
        foreach (glob(__DIR__ . '/../BVIP*/module.json') as $File) {
            $Module = json_decode(file_get_contents($File), true);
            $Modules[$Module['name']] = [$Module['id']];
        }
        return $Modules;
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('Modules')]
    public function testCreateAndApply(string $ModuleID): void
    {
        $InstanceID = IPS_CreateInstance($ModuleID);
        $this->assertGreaterThan(0, $InstanceID);
        ob_start();
        IPS_ApplyChanges($InstanceID);
        $Output = ob_get_clean();
        $this->assertSame('', $Output, 'ApplyChanges ohne Gerät darf keine Ausgabe erzeugen');
        $Form = json_decode(IPS\InstanceManager::getInstanceInterface($InstanceID)->GetConfigurationForm(), true);
        $this->assertIsArray($Form, 'Konfigurationsformular ist kein gültiges JSON');
    }

    public function testInstanceFunctionsDoNotCollide(): void
    {
        foreach (glob(__DIR__ . '/../BVIP*/module.json') as $File) {
            $Module = json_decode(file_get_contents($File), true);
            $Class = str_replace(' ', '', $Module['name']);
            $Reflection = new ReflectionClass($Class);
            foreach ($Reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $Method) {
                $Function = $Module['prefix'] . '_' . $Method->getName();
                if (function_exists($Function)) {
                    $this->assertFalse((new ReflectionFunction($Function))->isInternal(), $Function . ' kollidiert mit einer PHP-Funktion');
                }
            }
        }
    }

    public function testNoNewerKernelConstants(): void
    {
        // Mindestversion 9.0: diese Konstanten fehlen dort teilweise und führen zu einem Fatal Error
        $Forbidden = '/\b(INSTANCE_VISUALIZATION_TYPE_\w+|VARIABLE_PRESENTATION_\w+|VARIABLE_TEMPLATE_\w+)\b/';
        foreach (array_merge(glob(__DIR__ . '/../BVIP*/module.php'), glob(__DIR__ . '/../libs/*.php')) as $File) {
            // Nur Code prüfen, Kommentare dürfen die Konstanten nennen
            foreach (token_get_all(file_get_contents($File)) as $Token) {
                if (is_array($Token) && ($Token[0] == T_STRING)) {
                    $this->assertSame(0, preg_match($Forbidden, $Token[1]), basename(dirname($File)) . '/' . basename($File) . ': ' . $Token[1]);
                }
            }
        }
    }
}
