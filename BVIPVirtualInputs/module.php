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
 * RCPPlusVirtualInputs: Virtuelle Alarmeingänge des Geräts.
 */
class RCPPlusVirtualInputs extends BVIPBase
{
    private const IdentPrefix = 'VIRTUAL_';
    /** Maximale Länge des Alarmtextes (CONF_SET_VIRTUAL_ALARM_ID) */
    private const MaxTextLength = 32;
    /** Mindest-Firmware für den Alarmtext */
    private const MinFirmwareText = 5.0;

    protected static $RCPTags = [RCPTag::TAG_VIRTUAL_ALARM_STATE];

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
     * Setzt einen virtuellen Eingang (Instanz-Funktion BVIP_WriteBoolean).
     *
     * @param string $Ident Ident der Statusvariable, z. B. VIRTUAL_1.
     * @param bool   $Value Neuer Zustand.
     */
    public function WriteBoolean(string $Ident, bool $Value): bool
    {
        $Index = $this->IndexFromIdent($Ident);
        if ($Index == 0) {
            return false;
        }
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_VIRTUAL_ALARM_STATE;
        $RCPData->DataType = RCPDataType::RCP_F_FLAG;
        $RCPData->RW = RCPReadWrite::RCP_DO_WRITE;
        $RCPData->Num = $Index;
        $RCPData->Payload = $Value;
        $Reply = $this->Send($RCPData);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->EchoRCPError('Switch virtual input', $Reply);
            return false;
        }
        // Die Antwort des Geräts enthält den Zustand vor dem Schreiben (live geprüft), der neue Zustand folgt als Message.
        return true;
    }

    /**
     * Setzt den Alarmtext eines virtuellen Eingangs (Instanz-Funktion BVIP_WriteString, ab Firmware 5.0).
     *
     * @param string $Ident Ident der Statusvariable, z. B. VIRTUAL_1.
     * @param string $Value Text, höchstens 32 Zeichen.
     */
    public function WriteString(string $Ident, string $Value): bool
    {
        $Index = $this->IndexFromIdent($Ident);
        if ($Index == 0) {
            return false;
        }
        if (mb_strlen($Value) > self::MaxTextLength) {
            echo $this->Translate('The text of a virtual input must not be longer than 32 characters.') . PHP_EOL;
            return false;
        }
        if ($this->GetFirmware() < self::MinFirmwareText) {
            echo $this->Translate('Device firmware must be 5.0 or higher.') . PHP_EOL;
            return false;
        }
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_SET_VIRTUAL_ALARM_ID;
        $RCPData->DataType = RCPDataType::RCP_P_UNICODE;
        $RCPData->RW = RCPReadWrite::RCP_DO_WRITE;
        $RCPData->Num = $Index;
        $RCPData->Payload = $Value;
        $Reply = $this->Send($RCPData);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->EchoRCPError('Write text of virtual input', $Reply);
            return false;
        }
        return true;
    }

    /**
     * Liest den Zustand aller virtuellen Eingänge (Instanz-Funktion BVIP_RequestState).
     */
    public function RequestState(): bool
    {
        $Count = $this->GetNbrOfVirtualAlarms();
        for ($Index = 1; $Index <= $Count; $Index++) {
            $RCPData = new RCPData();
            $RCPData->Tag = RCPTag::TAG_VIRTUAL_ALARM_STATE;
            $RCPData->DataType = RCPDataType::RCP_F_FLAG;
            $RCPData->RW = RCPReadWrite::RCP_DO_READ;
            $RCPData->Num = $Index;
            $Reply = $this->Send($RCPData);
            if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
                $this->EchoRCPError('Read state', $Reply);
                return false;
            }
            $this->DecodeRCPEvent($Reply);
        }
        return true;
    }

    protected function ProcessAction(string $Ident, mixed $Value): bool
    {
        $this->WriteBoolean($Ident, (bool) $Value);
        return true;
    }

    protected function DecodeRCPEvent(RCPData $RCPData): void
    {
        $Ident = self::IdentPrefix . $RCPData->Num;
        $this->RegisterVariableBoolean($Ident, sprintf($this->Translate('Virtual input %d'), $RCPData->Num), BVIPPresentation::Alert($this->Translate('OK'), $this->Translate('Alarm')));
        $this->SetValueBoolean($Ident, (bool) $RCPData->Payload);
    }

    /**
     * Nummer des Eingangs aus dem Ident; meldet ungültige Idents an den Aufrufer.
     */
    private function IndexFromIdent(string $Ident): int
    {
        if (preg_match('/^' . self::IdentPrefix . '(\d+)$/', $Ident, $Match) && ((int) $Match[1] > 0)) {
            return (int) $Match[1];
        }
        echo $this->Translate('Invalid Ident') . PHP_EOL;
        return 0;
    }
}

/* @} */
