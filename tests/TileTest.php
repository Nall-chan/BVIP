<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';

use PHPUnit\Framework\TestCase;

/**
 * Prüft die eigene Kachel von RCP Plus Camera Images gegen die Regeln aus .claude-rules/kachel-design.md und kachel-html-sdk.md.
 */
class TileTest extends TestCase
{
    private const ModuleID = '{9CD9975F-D6DF-4287-956D-53C65B8675F3}';
    private const Path = __DIR__ . '/../BVIPCamImages/';

    public function testColorsOnlyInRoot(): void
    {
        $Tile = file_get_contents(self::Path . 'tile.html');
        $this->assertSame(1, preg_match('/:root \{(.*?)\n\}/s', $Tile, $Root));
        $Color = '/#[0-9a-f]{3,8}\b|\brgba?\(/i';
        $this->assertDoesNotMatchRegularExpression($Color, str_replace($Root[0], '', $Tile), 'Feste Farben nur als Variable im :root');
    }

    public function testNoColorScheme(): void
    {
        $this->assertStringNotContainsString('color-scheme', file_get_contents(self::Path . 'tile.html'));
    }

    public function testTextsAreTranslated(): void
    {
        $Translations = json_decode(file_get_contents(self::Path . 'locale.json'), true)['translations']['de'];
        $Config = $this->GetTileConfig($this->CreateTile());
        foreach (array_keys($Config['texts']) as $Text) {
            $this->assertArrayHasKey($Text, $Translations);
        }
        // Jeder feste Text des Kachel-Skripts steht auch in den Texten des Moduls
        $Tile = file_get_contents(self::Path . 'tile.html');
        preg_match_all("/\bT\('([^']+)'\)/", $Tile, $Direct);
        preg_match_all("/\['(?:left|up|right|down|near|far)', '([^']+)'/", $Tile, $Labels);
        $this->assertCount(6, $Labels[1]);
        $this->assertSame([], array_values(array_diff(array_merge($Direct[1], $Labels[1]), array_keys($Config['texts']))));
    }

    public function testTileData(): void
    {
        $Data = $this->GetTileConfig($this->CreateTile(['TilePresets' => 3, 'PanTiltWidth' => 1000]))['data'];
        $this->assertSame('', $Data['stream']);
        $this->assertNotSame('', $Data['message']);
        $this->assertFalse($Data['ptzReady'], 'Ohne Verbindung ist die Steuerung abgeblendet');
        $this->assertSame(['width' => 400, 'height' => 100, 'opacity' => 60], $Data['panTilt']);
        $this->assertSame(['width' => 50, 'height' => 100, 'opacity' => 60], $Data['zoom']);
        $this->assertSame(3, $Data['presets']);
    }

    public function testTileActionsAreKnown(): void
    {
        $Tile = file_get_contents(self::Path . 'tile.html');
        $Code = file_get_contents(self::Path . 'module.php');
        preg_match_all("/\bact\('([A-Za-z]+)'/", $Tile, $Actions);
        $this->assertNotEmpty($Actions[1]);
        foreach (array_unique($Actions[1]) as $Ident) {
            $this->assertStringContainsString("case '" . $Ident . "':", $Code);
        }
    }

    private function CreateTile(array $Properties = []): string
    {
        IPS\Kernel::reset();
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/../library.json');
        $InstanceID = IPS_CreateInstance(self::ModuleID);
        foreach ($Properties as $Name => $Value) {
            IPS_SetProperty($InstanceID, $Name, $Value);
        }
        IPS_ApplyChanges($InstanceID);
        return IPS\InstanceManager::getInstanceInterface($InstanceID)->GetVisualizationTile();
    }

    private function GetTileConfig(string $Tile): array
    {
        $this->assertSame(1, preg_match('/window\.BVIP_TILE = (.*);<\/script>/', $Tile, $Match));
        return json_decode($Match[1], true, 512, JSON_THROW_ON_ERROR);
    }
}
