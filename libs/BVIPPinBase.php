<?php

declare(strict_types=1);

/**
 * @addtogroup bvip
 * @{
 *
 * @file          BVIPPinBase.php
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       https://creativecommons.org/licenses/by-nc-sa/4.0/ CC BY-NC-SA 4.0
 *
 * @version       3.10
 */

require_once __DIR__ . '/BVIPBase.php';

/**
 * Basisklasse für Alarmeingänge (Inputs) und Relaisausgänge (Outputs):
 * Anzahl der Pins, Zustand, Namen der Pins aus dem Gerät.
 */
abstract class BVIPPinBase extends BVIPBase
{
    /** Attribut: Anzahl der Pins */
    protected const AttributeNumber = 'Number';

    /** Präfix der Idents (z. B. 'INPUT_'), Statusvariablen heißen Präfix + Nummer */
    protected const IdentPrefix = '';
    /** Name der Statusvariable mit %d für die Nummer (wird übersetzt) */
    protected const VariableName = '';
    /** RCP-Tags: Anzahl, Zustand, Name */
    protected const TagNumber = 0;
    protected const TagState = 0;
    protected const TagName = 0;

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyBoolean(BVIPProperty::Rename, false);
        $this->RegisterAttributeInteger(self::AttributeNumber, 0);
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
        if ($this->HasActiveParent()) {
            $this->IOChangeState(IS_ACTIVE);
        }
    }

    /**
     * Ermittelt die Anzahl der Pins (Instanz-Funktion BVIP_Scan).
     */
    public function Scan(): bool
    {
        $Reply = $this->Read(static::TagNumber, RCPDataType::RCP_T_DWORD, 0);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->EchoRCPError('Read number', $Reply);
            return false;
        }
        $this->WriteAttributeInteger(self::AttributeNumber, (int) $Reply->Payload);
        return true;
    }

    /**
     * Liest den Zustand aller Pins (Instanz-Funktion BVIP_RequestState).
     */
    public function RequestState(): bool
    {
        $Count = $this->ReadAttributeInteger(self::AttributeNumber);
        for ($Index = 1; $Index <= $Count; $Index++) {
            $Reply = $this->Read(static::TagState, RCPDataType::RCP_F_FLAG, $Index);
            if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
                $this->EchoRCPError('Read state', $Reply);
                return false; // keine Folgeanfragen, damit keine Doppelmeldungen entstehen
            }
            $this->DecodeRCPEvent($Reply);
        }
        return true;
    }

    /**
     * Übernimmt die Namen der Pins aus dem Gerät als Namen der Statusvariablen (Instanz-Funktion BVIP_RequestName).
     */
    public function RequestName(): bool
    {
        $Count = $this->ReadAttributeInteger(self::AttributeNumber);
        for ($Index = 1; $Index <= $Count; $Index++) {
            $Reply = $this->Read(static::TagName, RCPDataType::RCP_P_UNICODE, $Index);
            if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
                $this->EchoRCPError('Read name', $Reply);
                return false;
            }
            $Ident = static::IdentPrefix . $Index;
            $this->RegisterPinVariable($Ident, $Index);
            $VariableID = $this->FindIDForIdent($Ident);
            if (is_string($Reply->Payload) && ($Reply->Payload != '') && (IPS_GetName($VariableID) != $Reply->Payload)) {
                IPS_SetName($VariableID, $Reply->Payload);
            }
        }
        return true;
    }

    /**
     * Schreibt den Namen eines Pins in das Gerät (Instanz-Funktion BVIP_SetName).
     * Ist „Variablen automatisch umbenennen“ aktiv, erhält auch die Statusvariable diesen Namen.
     *
     * @param string $Name  Neuer Name.
     * @param string $Ident Ident der Statusvariable, z. B. INPUT_1 bzw. RELAY_1.
     */
    public function SetName(string $Name, string $Ident): bool
    {
        $Index = $this->IndexFromIdent($Ident);
        if ($Index == 0) {
            return false;
        }
        $RCPData = new RCPData();
        $RCPData->Tag = static::TagName;
        $RCPData->DataType = RCPDataType::RCP_P_UNICODE;
        $RCPData->RW = RCPReadWrite::RCP_DO_WRITE;
        $RCPData->Num = $Index;
        $RCPData->Payload = $Name;
        $Reply = $this->Send($RCPData);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->EchoRCPError('Write name', $Reply);
            return false;
        }
        $this->RegisterPinVariable($Ident, $Index);
        $VariableID = $this->FindIDForIdent($Ident);
        if ($this->ReadPropertyBoolean(BVIPProperty::Rename) && (IPS_GetName($VariableID) != $Name)) {
            IPS_SetName($VariableID, $Name);
        }
        return true;
    }

    protected function IOChangeState(int $State): void
    {
        parent::IOChangeState($State);
        if ($State != IS_ACTIVE) {
            return;
        }
        if (!$this->Scan()) {
            return;
        }
        if ($this->ReadPropertyBoolean(BVIPProperty::Rename)) {
            $this->RequestName();
        }
        $this->RequestState();
    }

    protected function DecodeRCPEvent(RCPData $RCPData): void
    {
        $Ident = static::IdentPrefix . $RCPData->Num;
        $this->RegisterPinVariable($Ident, $RCPData->Num);
        $this->SetValueBoolean($Ident, (bool) $RCPData->Payload);
        if ($this->ReadAttributeInteger(self::AttributeNumber) < $RCPData->Num) {
            $this->WriteAttributeInteger(self::AttributeNumber, $RCPData->Num);
        }
    }

    /**
     * Legt die Statusvariable eines Pins an (vorhandene behalten ihren Namen).
     */
    abstract protected function RegisterPinVariable(string $Ident, int $Index): void;

    /**
     * Nummer des Pins aus dem Ident; meldet ungültige Idents an den Aufrufer.
     */
    protected function IndexFromIdent(string $Ident): int
    {
        if (preg_match('/^' . preg_quote(static::IdentPrefix, '/') . '(\d+)$/', $Ident, $Match) && ((int) $Match[1] > 0)) {
            return (int) $Match[1];
        }
        echo $this->Translate('Invalid Ident') . PHP_EOL;
        return 0;
    }

    protected function Read(int $Tag, int $DataType, int $Num): RCPData
    {
        $RCPData = new RCPData();
        $RCPData->Tag = $Tag;
        $RCPData->DataType = $DataType;
        $RCPData->RW = RCPReadWrite::RCP_DO_READ;
        $RCPData->Num = $Num;
        return $this->Send($RCPData);
    }
}

/* @} */
