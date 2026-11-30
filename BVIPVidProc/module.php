<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/BVIPLineBase.php';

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
 * RCPPlusVideoAnalytics: Alarme der Videoanalyse (VCA) eines Videokanals.
 *
 * @todo VCA Alarme und Task Namen
 */
class RCPPlusVideoAnalytics extends BVIPLineBase
{
    /**
     * Statusvariablen: Ident => [Name (wird übersetzt), Byte der Payload, Bitmaske] (CONF_VIPROC_ALARM).
     */
    private const Alarms = [
        'MOTION'                 => ['Motion', 0, 0b10000000],
        'GLOBAL_CHANGE'          => ['Global change', 0, 0b01000000],
        'SIGNAL_TOO_BRIGHT'      => ['Signal too bright', 0, 0b00100000],
        'SIGNAL_TOO_DARK'        => ['Signal too dark', 0, 0b00010000],
        'SIGNAL_TOO_NOISY'       => ['Signal too noisy', 0, 0b00001000],
        'SIGNAL_TOO_BLURRY'      => ['Signal too blurry', 0, 0b00000100],
        'SIGNAL_LOSS'            => ['Signal loss', 0, 0b00000010],
        'REFERENCE_IMAGE_FAILED' => ['Reference image check failed', 0, 0b00000001],
        'INVALID_CONFIGURATION'  => ['Invalid configuration', 1, 0b10000000]
    ];

    protected static $RCPTags = [RCPTag::TAG_VIPROC_ALARM];

    /**
     * Liest die Alarme der Videoanalyse vom Gerät (Instanz-Funktion BVIP_RequestState).
     */
    public function RequestState(): bool
    {
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_VIPROC_ALARM;
        $RCPData->DataType = RCPDataType::RCP_P_OCTET;
        $RCPData->RW = RCPReadWrite::RCP_DO_READ;
        $RCPData->Num = $this->ReadPropertyInteger(BVIPProperty::Line);
        $Reply = $this->Send($RCPData);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->EchoRCPError('Read video analysis alarms', $Reply);
            return false;
        }
        $this->DecodeRCPEvent($Reply);
        return true;
    }

    /**
     * Liest die Namen der VCA-Aufgaben (Instanz-Funktion BVIP_RequestVcaName). Noch ohne Auswertung.
     */
    public function RequestVcaName(): bool
    {
        if (!$this->CheckLine()) {
            return false;
        }
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_VIPROC_RE_TASK_NAMES;
        $RCPData->DataType = RCPDataType::RCP_P_OCTET;
        $RCPData->RW = RCPReadWrite::RCP_DO_READ;
        $RCPData->Num = $this->ReadPropertyInteger(BVIPProperty::Line);
        $Reply = $this->Send($RCPData);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->EchoRCPError('Read names of video analysis tasks', $Reply);
            return false;
        }
        $this->SendDebug('VCA task names', $Reply->Payload, 1);
        return true;
    }

    protected function DecodeRCPEvent(RCPData $RCPData): void
    {
        if ($RCPData->Num != $this->ReadPropertyInteger(BVIPProperty::Line)) {
            return;
        }
        $Payload = (string) $RCPData->Payload;
        foreach (self::Alarms as $Ident => [$Name, $Byte, $Mask]) {
            if (strlen($Payload) <= $Byte) {
                continue; // Byte fehlt: Variable behält ihren Wert
            }
            $this->RegisterVariableBoolean($Ident, $this->Translate($Name), BVIPPresentation::Alert($this->Translate('OK'), $this->Translate('Alarm')));
            $this->SetValueBoolean($Ident, (ord($Payload[$Byte]) & $Mask) != 0);
        }
    }
}

/* @} */
