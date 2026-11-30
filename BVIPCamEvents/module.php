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
 * RCPPlusCameraEvents: Videoverlust und Bewegung eines Videokanals.
 */
class RCPPlusCameraEvents extends BVIPLineBase
{
    /** Statusvariablen: Ident => Name (wird übersetzt) */
    private const VariableVideoLoss = 'VIDEOLOSS';
    private const VariableMotion = 'MOTION_SUMMARY';
    private const VariableNames = [
        self::VariableVideoLoss => 'Video loss',
        self::VariableMotion    => 'Motion'
    ];

    protected static $RCPTags = [RCPTag::TAG_VIDEO_ALARM_STATE, RCPTag::TAG_MOTION_ALARM_STATE];

    /**
     * Liest Videoverlust und Bewegung vom Gerät (Instanz-Funktion BVIP_RequestState).
     */
    public function RequestState(): bool
    {
        $Result = true;
        foreach ([RCPTag::TAG_VIDEO_ALARM_STATE => 'Read video loss', RCPTag::TAG_MOTION_ALARM_STATE => 'Read motion'] as $Tag => $Context) {
            $RCPData = new RCPData();
            $RCPData->Tag = $Tag;
            $RCPData->DataType = RCPDataType::RCP_F_FLAG;
            $RCPData->RW = RCPReadWrite::RCP_DO_READ;
            $RCPData->Num = $this->ReadPropertyInteger(BVIPProperty::Line);
            $Reply = $this->Send($RCPData);
            if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
                $this->EchoRCPError($Context, $Reply);
                return false; // keine Folgeanfrage, damit keine Doppelmeldung entsteht
            }
            $this->DecodeRCPEvent($Reply);
        }
        return $Result;
    }

    protected function DecodeRCPEvent(RCPData $RCPData): void
    {
        if ($RCPData->Num != $this->ReadPropertyInteger(BVIPProperty::Line)) {
            return;
        }
        switch ($RCPData->Tag) {
            case RCPTag::TAG_VIDEO_ALARM_STATE:
                $this->SetAlarm(self::VariableVideoLoss, (bool) $RCPData->Payload);
                break;
            case RCPTag::TAG_MOTION_ALARM_STATE:
                $this->SetAlarm(self::VariableMotion, (bool) $RCPData->Payload);
                break;
        }
    }

    private function SetAlarm(string $Ident, bool $Value): void
    {
        $this->RegisterVariableBoolean($Ident, $this->Translate(self::VariableNames[$Ident]), BVIPPresentation::Alert($this->Translate('OK'), $this->Translate('Alarm')));
        $this->SetValueBoolean($Ident, $Value);
    }
}

/* @} */
