<?php

declare(strict_types=1);

/**
 * @addtogroup bvip
 * @{
 *
 * @file          BVIPLibrary.php
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       https://creativecommons.org/licenses/by-nc-sa/4.0/ CC BY-NC-SA 4.0
 *
 * @version       3.10
 */

/*
 * Gemeinsame Basis aller Module der Library:
 * Lädt die Helper (Submodul libs/helper, Branch strict) in den Namensraum BVIP, die RCP-Klassen
 * und definiert die modulübergreifenden Konstanten.
 */

require_once __DIR__ . '/BVIPRCPClass.php';
require_once __DIR__ . '/BVIPPTZ.php';

foreach ([
    'DebugHelper'           => 'DebugHelper',
    'BufferHelper'          => 'BufferHelper',
    'ParentIOHelper'        => 'InstanceStatus',
    'SemaphoreHelper'       => 'Semaphore',
    'VariableHelper'        => 'VariableHelper',
    'VariableProfileHelper' => 'VariableProfileHelper',
    'AttributeArrayHelper'  => 'AttributeArrayHelper'
] as $BVIPHelperFile => $BVIPHelperTrait) {
    if (!trait_exists('BVIP\\' . $BVIPHelperTrait, false)) {
        eval('declare(strict_types=1);namespace BVIP {?>' . file_get_contents(__DIR__ . '/helper/' . $BVIPHelperFile . '.php') . '}');
    }
}
unset($BVIPHelperFile, $BVIPHelperTrait);

/**
 * GUIDs der Module und Datenpakete.
 */
class BVIPGUID
{
    public const Splitter = '{58E3A4FB-61F2-4C30-8563-859722F6522D}';
    public const Configurator = '{F9C6AC71-533B-4F93-8C9C-B348FAA336D2}';
    public const ClientSocket = '{3CFF0FD9-E306-41DB-9B5A-9D06D38576C3}';
    public const CamEvents = '{5E82180C-E0AD-489B-BFFB-BA2F9653CD4A}';
    public const CamImages = '{9CD9975F-D6DF-4287-956D-53C65B8675F3}';
    public const VidProc = '{6A046B86-C098-4A96-9038-800AE0BBFA10}';
    public const SerialPort = '{CBEA6475-2EE1-4EC7-85F0-0B042FED87BB}';
    public const Inputs = '{1DC90109-FBDD-4F5B-8E29-5E95B8029F20}';
    public const Outputs = '{C900EEDF-60C3-4BDC-BC7D-39109CA05042}';
    public const VirtualInputs = '{3B02A316-33AE-4DCF-8AAF-A40453904DFF}';
    public const Health = '{C42D8967-BF82-4D37-8309-2581F484B3BD}';
    /** Datenpaket Kind → Splitter */
    public const ToSplitter = '{0E1D027B-E420-4F8E-91E7-59FFA485F8FD}';
    /** Datenpaket Splitter → Kinder */
    public const ToDevice = '{B974BF3E-45B8-4648-BC7F-952AC79929B7}';
    /** Datenpaket zum Client Socket (Simple, TX) */
    public const ToIO = '{79827379-F36E-4ADA-8A95-5F8D1DC92FA9}';
}

/**
 * Eigenschaften, die mehrere Module nutzen.
 */
class BVIPProperty
{
    public const Line = 'Line';
    public const Rename = 'Rename';
    public const User = 'User';
    public const Password = 'Password';
}

/**
 * Methoden des Splitters, die Kinder per SendDataToParent abfragen dürfen (Whitelist für ForwardData).
 */
class BVIPSplitterMethod
{
    public const ReadFirmware = 'ReadFirmware';
    public const ReadCapability = 'ReadCapability';
    public const Allowed = [self::ReadFirmware, self::ReadCapability];
}

/**
 * Leere Fähigkeiten eines Geräts (vor dem ersten Lesen bzw. ohne Verbindung).
 */
class BVIPCapability
{
    public const Empty = ['Video' => ['Encoder' => [], 'Decoder' => [], 'Transcoder' => []], 'SerialPorts' => 0, 'IO' => ['Input' => 0, 'Output' => 0, 'Virtual' => 0]];
}

/**
 * Darstellungen (Presentations) statt Variablenprofilen.
 * GUIDs als eigene Konstanten, die Kernel-Konstanten fehlen in älteren Versionen (Werte aus IPS_GetPresentations, Symcon 9.1).
 */
class BVIPPresentation
{
    public const Enumeration = '{52D9E126-D7D2-2CBB-5E62-4CF7BA7C5D82}';

    /**
     * Darstellung „Aufzählung“.
     *
     * @param array $Options Wert => Beschriftung (bereits übersetzt).
     */
    public static function Enumeration(array $Options): array
    {
        $List = [];
        foreach ($Options as $Value => $Caption) {
            $List[] = ['Value' => $Value, 'Caption' => $Caption, 'IconValue' => '', 'IconActive' => false, 'Color' => -1];
        }
        return ['PRESENTATION' => self::Enumeration, 'OPTIONS' => json_encode($List)];
    }
}

/* @} */
