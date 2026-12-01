<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/BVIPPinBase.php';

/*
 * @addtogroup bvip
 * @{
 *
 * @package       BVIP
 * @file          module.php
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       3.11
 *
 */

/**
 * RCPPlusOutputs: Relaisausgänge des Geräts (schaltbar).
 */
class RCPPlusOutputs extends BVIPPinBase
{
    protected const IdentPrefix = 'RELAY_';
    protected const VariableName = 'Relay %d';
    protected const TagNumber = RCPTag::TAG_NBR_OF_ALARM_OUT;
    protected const TagState = RCPTag::TAG_RELAY_OUTPUT_STATE;
    protected const TagName = RCPTag::TAG_RELAIS_NAME;

    protected static $RCPTags = [RCPTag::TAG_RELAY_OUTPUT_STATE];

    /**
     * Schaltet ein Relais (Instanz-Funktion BVIP_WriteBoolean).
     *
     * @param string $Ident Ident der Statusvariable, z. B. RELAY_1.
     * @param bool   $Value Neuer Zustand.
     */
    public function WriteBoolean(string $Ident, bool $Value): bool
    {
        $Index = $this->IndexFromIdent($Ident);
        if ($Index == 0) {
            return false;
        }
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_RELAY_OUTPUT_STATE;
        $RCPData->DataType = RCPDataType::RCP_F_FLAG;
        $RCPData->RW = RCPReadWrite::RCP_DO_WRITE;
        $RCPData->Num = $Index;
        $RCPData->Payload = $Value;
        $Reply = $this->Send($RCPData);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->EchoRCPError('Switch relay', $Reply);
            return false;
        }
        // Die Antwort des Geräts enthält den Zustand vor dem Schreiben (live geprüft), der neue Zustand folgt als Message.
        $this->RegisterPinVariable($Ident, $Index);
        $this->SetValueBoolean($Ident, $Value);
        return true;
    }

    protected function ProcessAction(string $Ident, mixed $Value): bool
    {
        $this->WriteBoolean($Ident, (bool) $Value);
        return true;
    }

    protected function RegisterPinVariable(string $Ident, int $Index): void
    {
        $this->RegisterVariableBoolean($Ident, sprintf($this->Translate(static::VariableName), $Index), BVIPPresentation::SwitchOnOff());
        $this->EnableAction($Ident);
    }
}

/* @} */
