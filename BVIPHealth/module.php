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
 * RCPPlusHealth: Temperaturen, Lüfter, CPU-Last und Netzwerkverbindung des Geräts (zyklisch abgefragt).
 */
class RCPPlusHealth extends BVIPBase
{
    use \BVIP\VariableProfileHelper;

    /** Variablenprofil bis Version 3.0, ersetzt durch eine Darstellung */
    private const LegacyProfile = 'BVIP.LinkState';
    /** Eigenschaften */
    private const PropertyInterval = 'Interval';
    /** Timer */
    private const TimerRequestState = 'RequestState';
    /** Attribute: Anzahl der Sensoren */
    private const AttributeFans = 'Number_Fan';
    private const AttributeCPUs = 'Number_CPU';
    private const AttributeTemps = 'Number_Temp';
    private const AttributeETH = 'Number_ETH';
    /** Zustand der Netzwerkverbindung (CONF_ETH_LINK_STATUS) => Beschriftung */
    private const LinkStates = [
        0 => 'No link',
        1 => '10 Mbit half duplex',
        2 => '10 Mbit full duplex',
        3 => '100 Mbit half duplex',
        4 => '100 Mbit full duplex',
        5 => '1 Gbit',
        6 => '1 Gbit',
        7 => 'WLAN'
    ];

    /**
     * Fehler der letzten Abfrage (für die Meldung bei manuellem Aufruf).
     *
     * @var string[]
     */
    private array $Errors = [];

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterAttributeInteger(self::AttributeFans, 0);
        $this->RegisterAttributeInteger(self::AttributeCPUs, 0);
        $this->RegisterAttributeInteger(self::AttributeTemps, 0);
        $this->RegisterAttributeInteger(self::AttributeETH, 0);
        $this->RegisterPropertyInteger(self::PropertyInterval, 5);
        $this->RegisterTimer(self::TimerRequestState, 0, 'IPS_RequestAction($_IPS["TARGET"], "' . self::TimerRequestState . '", 0);');
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        parent::ApplyChanges();
        if (IPS_GetKernelRunlevel() != KR_READY) {
            return;
        }
        // Eigene Variablen auf die Darstellung umstellen, danach das alte Profil löschen, wenn es niemand mehr nutzt
        foreach (IPS_GetChildrenIDs($this->InstanceID) as $ChildID) {
            $Ident = IPS_GetObject($ChildID)['ObjectIdent'];
            if (str_starts_with($Ident, 'ETH_') && IPS_VariableExists($ChildID)) {
                $this->RegisterVariableInteger($Ident, IPS_GetName($ChildID), $this->GetLinkStatePresentation());
            }
        }
        $this->UnregisterProfile(self::LegacyProfile);
        if ($this->HasActiveParent()) {
            $this->IOChangeState(IS_ACTIVE);
        }
    }

    /**
     * Ermittelt die Anzahl der Sensoren neu (Instanz-Funktion BVIP_Scan).
     */
    public function Scan(): bool
    {
        if (!$this->HasActiveParent()) {
            echo $this->Translate('Instance has no active parent.') . PHP_EOL;
            return false;
        }
        $this->WriteAttributeInteger(self::AttributeTemps, $this->ReadCount(RCPTag::TAG_NBR_OF_TEMP_SENS));
        $this->WriteAttributeInteger(self::AttributeFans, $this->ReadCount(RCPTag::TAG_NBR_OF_FANS));
        $this->WriteAttributeInteger(self::AttributeCPUs, $this->ReadCount(RCPTag::TAG_CPU_COUNT));
        $this->WriteAttributeInteger(self::AttributeETH, $this->ReadCount(RCPTag::TAG_NBR_OF_EXT_ETH_PORTS));
        return true;
    }

    /**
     * Liest alle Werte vom Gerät (Instanz-Funktion BVIP_RequestState). Fehler werden gesammelt gemeldet.
     */
    public function RequestState(): bool
    {
        if (!$this->HasActiveParent()) {
            echo $this->Translate('Instance has no active parent.') . PHP_EOL;
            return false;
        }
        if ($this->UpdateState()) {
            return true;
        }
        echo implode(PHP_EOL, $this->Errors) . PHP_EOL;
        return false;
    }

    /**
     * Zyklische Abfrage per Timer: Fehler nur im Debug (Diagnosedaten, siehe Fehlerbehandlung).
     */
    protected function ProcessAction(string $Ident, mixed $Value): bool
    {
        if ($Ident != self::TimerRequestState) {
            return false;
        }
        if ($this->HasActiveParent()) {
            $this->UpdateState();
        }
        return true;
    }

    protected function IOChangeState(int $State): void
    {
        parent::IOChangeState($State);
        if ($State == IS_ACTIVE) {
            $this->Scan();
            $this->UpdateState();
            // 0 = zyklische Abfrage aus (wie bis Version 3.0)
            $this->SetTimerInterval(self::TimerRequestState, max($this->ReadPropertyInteger(self::PropertyInterval), 0) * 1000);
        } else {
            $this->SetTimerInterval(self::TimerRequestState, 0);
        }
    }

    protected function DecodeRCPEvent(RCPData $RCPData): void
    {
    }

    /**
     * Liest alle Werte. Fehler einzelner Sensoren landen im Debug und in $this->Errors.
     */
    private function UpdateState(): bool
    {
        $this->Errors = [];

        // Temperaturen (Wert in 1/10 °C)
        $Count = $this->ReadAttributeInteger(self::AttributeTemps);
        for ($Index = 1; $Index <= $Count; $Index++) {
            $Reply = $this->Read(RCPTag::TAG_TEMP_SENS, RCPDataType::RCP_T_DWORD, $Index);
            if ($Reply->Error == RCPError::RCP_ERROR_READ_NOT_SUPPORTED) {
                $this->WriteAttributeInteger(self::AttributeTemps, $Index - 1);
                break;
            }
            if ($this->Failed($Reply, 'Temperature', $Index)) {
                continue;
            }
            $this->RegisterVariableFloat('TEMP_' . $Index, sprintf($this->Translate('Temperature %d'), $Index), BVIPPresentation::Number(' °C', 1, 'temperature-half'));
            $this->SetValueFloat('TEMP_' . $Index, (int) $Reply->Payload / 10);
        }

        // Lüfter (U/min)
        $Count = $this->ReadAttributeInteger(self::AttributeFans);
        for ($Index = 1; $Index <= $Count; $Index++) {
            $Reply = $this->Read(RCPTag::TAG_FAN_SPEED, RCPDataType::RCP_T_DWORD, $Index);
            if ($Reply->Error == RCPError::RCP_ERROR_READ_NOT_SUPPORTED) {
                $this->WriteAttributeInteger(self::AttributeFans, $Index - 1);
                break;
            }
            if ($this->Failed($Reply, 'Fan speed', $Index)) {
                continue;
            }
            $this->RegisterVariableInteger('FAN_SPEED_' . $Index, sprintf($this->Translate('Fan %d speed'), $Index), BVIPPresentation::Number(' ' . $this->Translate('rpm'), 0, 'fan'));
            $this->SetValueInteger('FAN_SPEED_' . $Index, (int) $Reply->Payload);
        }
        if ($Count > 0) {
            $Reply = $this->Read(RCPTag::TAG_MINIMUM_FAN_SPEED, RCPDataType::RCP_T_DWORD, 1);
            if (!$this->Failed($Reply, 'Minimum fan speed', 1)) {
                $this->RegisterVariableInteger('FAN_MINSPEED', $this->Translate('Minimum fan speed'), BVIPPresentation::Number(' ' . $this->Translate('rpm'), 0, 'fan'));
                $this->SetValueInteger('FAN_MINSPEED', (int) $Reply->Payload);
            }
        }

        // CPU-Last in %: Byte 0 Leerlauf, 1 Codierung, 2 Videoanalyse
        $Count = $this->ReadAttributeInteger(self::AttributeCPUs);
        for ($Index = 1; $Index <= $Count; $Index++) {
            $Reply = $this->Read(RCPTag::TAG_CPU_LOAD, RCPDataType::RCP_P_OCTET, $Index);
            if ($this->Failed($Reply, 'CPU load', $Index)) {
                continue;
            }
            $Payload = (string) $Reply->Payload;
            if (strlen($Payload) < 3) {
                continue;
            }
            $Idle = ord($Payload[0]);
            $Coder = ord($Payload[1]);
            $VCA = ord($Payload[2]);
            $Load = 100 - $Idle;
            $Values = [
                'SUMMARY_LOAD' => ['CPU %d load', $Load],
                'IDLE'         => ['CPU %d idle', $Idle],
                'VCA_LOAD'     => ['CPU %d video analysis load', $VCA],
                'CODER_LOAD'   => ['CPU %d coder load', $Coder],
                'OTHER_LOAD'   => ['CPU %d other load', $Load - $Coder - $VCA]
            ];
            foreach ($Values as $Suffix => [$Name, $Value]) {
                $Ident = 'CPU_' . $Index . '_' . $Suffix;
                $this->RegisterVariableInteger($Ident, sprintf($this->Translate($Name), $Index), BVIPPresentation::Percent('microchip'));
                $this->SetValueInteger($Ident, $Value);
            }
        }

        // Netzwerkverbindung (Port 0 ist die eingebaute Schnittstelle)
        $Count = $this->ReadAttributeInteger(self::AttributeETH);
        $Presentation = $this->GetLinkStatePresentation();
        for ($Index = 0; $Index <= $Count; $Index++) {
            $Reply = $this->Read(RCPTag::TAG_ETH_LINK_STATUS, RCPDataType::RCP_T_OCTET, $Index);
            if ($this->Failed($Reply, 'Network link', $Index)) {
                continue;
            }
            $this->RegisterVariableInteger('ETH_' . $Index, sprintf($this->Translate('Network link %d'), $Index), $Presentation);
            $this->SetValueInteger('ETH_' . $Index, (int) $Reply->Payload);
        }
        return count($this->Errors) == 0;
    }

    /**
     * Darstellung „Aufzählung“ für den Zustand der Netzwerkverbindung.
     */
    private function GetLinkStatePresentation(): array
    {
        $Options = [];
        foreach (self::LinkStates as $Value => $Caption) {
            $Options[$Value] = $this->Translate($Caption);
        }
        return BVIPPresentation::Enumeration($Options);
    }

    private function Read(int $Tag, int $DataType, int $Num): RCPData
    {
        $RCPData = new RCPData();
        $RCPData->Tag = $Tag;
        $RCPData->DataType = $DataType;
        $RCPData->RW = RCPReadWrite::RCP_DO_READ;
        $RCPData->Num = $Num;
        return $this->Send($RCPData);
    }

    /**
     * Prüft eine Antwort; Fehler gehen ins Debug und in die Sammelmeldung. Der Wert der Variable bleibt erhalten.
     */
    private function Failed(RCPData $Reply, string $Context, int $Index): bool
    {
        if ($Reply->Error == RCPError::RCP_ERROR_NO_ERROR) {
            return false;
        }
        $Message = $this->Translate($Context) . ' ' . $Index . ': ' . $this->Translate(RCPError::ToString($Reply->Error));
        $this->SendDebug('Error', $Message, 0);
        $this->Errors[] = $Message;
        return true;
    }

    /**
     * Liest die Anzahl eines Sensortyps (0 bei Fehler oder fehlender Unterstützung).
     */
    private function ReadCount(int $Tag): int
    {
        $Reply = $this->Read($Tag, RCPDataType::RCP_T_DWORD, 0);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->SendDebug('Count ' . RCPTag::ToString($Tag), RCPError::ToString($Reply->Error), 0);
            return 0;
        }
        return (int) $Reply->Payload;
    }
}

/* @} */
