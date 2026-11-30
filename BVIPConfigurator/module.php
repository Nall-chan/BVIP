<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/BVIPBase.php';

/*
 * @addtogroup bvip
 * @{
 *
 * @package       BVIP
 * @file          module.php
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       3.10
 *
 */

/**
 * RCPPlusConfigurator: Legt die Instanzen eines Geräts an (verbunden mit dem Splitter dieses Konfigurators).
 */
class RCPPlusConfigurator extends BVIPBase
{
    /** Module mit Videokanal: GUID => Eigenschaft der Kanalnummer */
    /** Gemeinsamer Anfang der Modulnamen (module.json) */
    private const ModuleNamePrefix = 'RCP Plus ';

    private const LineModules = [
        BVIPGUID::CamEvents => BVIPProperty::Line,
        BVIPGUID::CamImages => BVIPProperty::Line,
        BVIPGUID::VidProc   => BVIPProperty::Line,
        BVIPGUID::CamReplay => BVIPProperty::Line
    ];

    /**
     * Interne Funktion des SDK.
     */
    public function GetConfigurationForm(): string
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        if (!$this->HasActiveParent()) {
            // Fehlende Voraussetzung im Formular anzeigen, statt eine leere Liste
            array_unshift($Form['actions'], ['type' => 'Label', 'caption' => 'The configurator needs an active splitter. Please check the connection to the device.']);
            return json_encode($Form);
        }
        $Capabilities = $this->GetCapability();
        $NbrOfVideoIn = count($Capabilities['Video']['Encoder']);
        // Kanalnamen einmal lesen (gelten für alle Module mit Videokanal)
        $LineNames = [];
        for ($Line = 1; $Line <= $NbrOfVideoIn; $Line++) {
            $LineNames[$Line] = $this->ReadLineName($Line);
        }
        $Values = [];
        foreach (self::LineModules as $GUID => $Property) {
            $Values = array_merge($Values, $this->GetConfiguratorArray($GUID, $Property, $NbrOfVideoIn, $LineNames));
        }
        $Values = array_merge($Values, $this->GetConfiguratorArray(BVIPGUID::SerialPort, 'Number', (int) $Capabilities['SerialPorts']));
        if ($Capabilities['IO']['Input'] > 0) {
            $Values = array_merge($Values, $this->GetConfiguratorArray(BVIPGUID::Inputs, '', 1));
        }
        if ($Capabilities['IO']['Output'] > 0) {
            $Values = array_merge($Values, $this->GetConfiguratorArray(BVIPGUID::Outputs, '', 1));
        }
        if ($Capabilities['IO']['Virtual'] > 0) {
            $Values = array_merge($Values, $this->GetConfiguratorArray(BVIPGUID::VirtualInputs, '', 1));
        }
        $Values = array_merge($Values, $this->GetConfiguratorArray(BVIPGUID::Health, '', 1));
        $Form['actions'][0]['values'] = $Values;
        $this->SendDebug('FORM', count($Values) . ' entries', 0);
        return json_encode($Form);
    }

    /**
     * Ohne Funktion (Instanz-Funktion BVIP_RequestState).
     */
    public function RequestState(): bool
    {
        return true;
    }

    protected function DecodeRCPEvent(RCPData $RCPData): void
    {
    }

    /**
     * Einträge der Liste für ein Modul: je Kanal (bzw. einmal) ein Eintrag, dazu vorhandene Instanzen ohne Gegenstück.
     *
     * @param string $GUID            Modul.
     * @param string $ConfigParamName Eigenschaft der Kanal- bzw. Portnummer, leer bei Modulen ohne Nummer.
     * @param int    $MaxValueConfig  Anzahl der Kanäle bzw. Ports.
     * @param array  $LineNames       Kanalnummer => im Gerät hinterlegter Name (nur Module mit Videokanal).
     */
    private function GetConfiguratorArray(string $GUID, string $ConfigParamName, int $MaxValueConfig, array $LineNames = []): array
    {
        // Ohne Kette und ohne location: Die Konsole verbindet die neue Instanz mit dem Splitter dieses
        // Konfigurators und legt sie in der Wurzel an (Kette und Splitter/IO legt die Discovery an).
        // Typ: Modulname ohne „RCP Plus “, übersetzt (locale.json des Konfigurators)
        $ModuleName = $this->Translate(str_replace(self::ModuleNamePrefix, '', IPS_GetModule($GUID)['ModuleName']));
        $Instances = $this->GetInstanceList($GUID, $ConfigParamName);
        $Devices = [];
        for ($Index = 1; $Index <= $MaxValueConfig; $Index++) {
            $InstanceID = array_search(($ConfigParamName != '') ? $Index : 0, $Instances, true);
            $LineName = $LineNames[$Index] ?? '';
            $Device = [
                'type'       => $ModuleName,
                'line'       => ($ConfigParamName != '') ? (($LineName != '') ? $Index . ' - ' . $LineName : (string) $Index) : '',
                'instanceID' => 0,
                'name'       => ($LineName != '') ? $LineName : $ModuleName,
                'location'   => ''
            ];
            if ($InstanceID !== false) {
                unset($Instances[$InstanceID]);
                $Device['instanceID'] = $InstanceID;
                $Device['name'] = IPS_GetName($InstanceID);
                $Device['location'] = $this->GetLocation($InstanceID);
            }
            $Device['create'] = [
                'moduleID'      => $GUID,
                'configuration' => ($ConfigParamName != '') ? [$ConfigParamName => $Index] : new stdClass()
            ];
            $Devices[] = $Device;
        }
        // Vorhandene Instanzen, die keinem Kanal (mehr) entsprechen
        foreach ($Instances as $InstanceID => $Line) {
            $Devices[] = [
                'instanceID' => $InstanceID,
                'type'       => $ModuleName,
                'line'       => ($ConfigParamName != '') ? (string) $Line : '',
                'name'       => IPS_GetName($InstanceID),
                'location'   => $this->GetLocation($InstanceID)
            ];
        }
        return $Devices;
    }

    /**
     * Instanzen eines Moduls an diesem Splitter: InstanzID => Kanalnummer (0 bei Modulen ohne Nummer).
     */
    private function GetInstanceList(string $GUID, string $ConfigParam): array
    {
        $Result = [];
        foreach (IPS_GetInstanceListByModuleID($GUID) as $InstanceID) {
            if (IPS_GetInstance($InstanceID)['ConnectionID'] != $this->ParentID) {
                continue;
            }
            $Result[$InstanceID] = ($ConfigParam != '') ? (int) IPS_GetProperty($InstanceID, $ConfigParam) : 0;
        }
        return $Result;
    }

    /**
     * Ort der Instanz im Objektbaum ohne ihren eigenen Namen.
     */
    private function GetLocation(int $InstanceID): string
    {
        return (string) stristr(IPS_GetLocation($InstanceID), IPS_GetName($InstanceID), true);
    }
}

/* @} */
