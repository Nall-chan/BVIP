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
 * RCPPlusVideoAnalytics: Videoanalyse (VCA) eines Videokanals.
 * Alarme, Zustand der VCA-Tasks (Regeln), aktives Profil, VCA-Modus, Zähler und Zustand der VCA-Engine
 * (RCP Plus Reference, Firmware 29.80; Task-Namen und Alarm live geprüft an einer FLEXIDOME IP 4000i).
 */
class RCPPlusVideoAnalytics extends BVIPLineBase
{
    /**
     * Alarm-Flags (Byte 0–1 von CONF_VIPROC_ALARM): Ident => [Name (wird übersetzt), Bitmaske, immer anlegen].
     * 0x0800 war bis FW 6.x „Signal too noisy“ und ist laut FW 29.80 reserviert; die Variable wird nicht mehr angelegt.
     * Flamme, Rauch und Ausrichtung entstehen erst beim ersten Alarm (nur Kameras mit dieser Erkennung).
     */
    private const Alarms = [
        'MOTION'                 => ['Motion', 0x8000, true], // „default task“
        'GLOBAL_CHANGE'          => ['Global change', 0x4000, true],
        'SIGNAL_TOO_BRIGHT'      => ['Signal too bright', 0x2000, true],
        'SIGNAL_TOO_DARK'        => ['Signal too dark', 0x1000, true],
        'SIGNAL_TOO_BLURRY'      => ['Signal too blurry', 0x0400, true],
        'SIGNAL_LOSS'            => ['Signal loss', 0x0200, true],
        'REFERENCE_IMAGE_FAILED' => ['Reference image check failed', 0x0100, true],
        'INVALID_CONFIGURATION'  => ['Invalid configuration', 0x0080, true],
        'FLAME'                  => ['Flame detected', 0x0040, false],
        'SMOKE'                  => ['Smoke detected', 0x0020, false],
        'ORIENTATION_CHANGED'    => ['Orientation changed', 0x0010, false]
    ];
    /** Anzahl der Tasks in CONF_VIPROC_ALARM (2 Byte) */
    private const MaxTasks = 16;
    /** Statusvariablen */
    private const VariableTaskPrefix = 'TASK_';
    private const VariableCounterPrefix = 'COUNTER_';
    private const VariableProfile = 'PROFILE';
    private const VariableMode = 'VCA_MODE';
    private const VariableRunning = 'VCA_RUNNING';
    /** Attribut: Anzahl der VCA-Profile des Kanals (für die Auswahl des Modus) */
    private const AttributeProfiles = 'Profiles';

    protected static $RCPTags = [
        RCPTag::TAG_VIPROC_ALARM,
        RCPTag::TAG_VIPROC_RE_TASK_NAMES,
        RCPTag::TAG_IVA_COUNTER_VALUES,
        RCPTag::TAG_VCA_TASK_RUNNING_STATE
    ];

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterAttributeInteger(self::AttributeProfiles, 2);
    }

    /**
     * Liest Alarme, Tasks, Zähler und Modus der Videoanalyse vom Gerät (Instanz-Funktion BVIP_RequestState).
     * Nur die Alarme sind Pflicht; was ein Gerät nicht unterstützt, steht nur im Debug.
     */
    public function RequestState(): bool
    {
        if (!$this->CheckLine()) {
            return false;
        }
        $Reply = $this->ReadLine(RCPTag::TAG_VIPROC_ALARM, RCPDataType::RCP_P_OCTET);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->EchoRCPError('Read video analysis alarms', $Reply);
            return false;
        }
        // Task-Namen vor den Alarmen, damit neue Task-Variablen ihren Namen erhalten
        $this->ReadOptional(RCPTag::TAG_VIPROC_RE_TASK_NAMES, RCPDataType::RCP_P_OCTET);
        $this->DecodeRCPEvent($Reply);
        $this->ReadOptional(RCPTag::TAG_IVA_COUNTER_VALUES, RCPDataType::RCP_P_OCTET);
        $this->ReadOptional(RCPTag::TAG_VCA_TASK_RUNNING_STATE, RCPDataType::RCP_F_FLAG);
        $Profiles = $this->ReadLine(RCPTag::TAG_NUMBER_OF_VIPROC_CONFIGS, RCPDataType::RCP_T_DWORD);
        if (($Profiles->Error == RCPError::RCP_ERROR_NO_ERROR) && ((int) $Profiles->Payload > 0)) {
            $this->WriteAttributeInteger(self::AttributeProfiles, min((int) $Profiles->Payload, BVIPVCA::MaxProfiles));
        }
        $Mode = $this->ReadLine(RCPTag::TAG_VIPROC_MODE, RCPDataType::RCP_T_OCTET);
        if ($Mode->Error == RCPError::RCP_ERROR_NO_ERROR) {
            $this->SetMode((int) $Mode->Payload);
        } else {
            $this->SendDebug('VIPROC_MODE', RCPError::ToString($Mode->Error), 0);
        }
        return true;
    }

    /**
     * Setzt den VCA-Modus (Instanz-Funktion BVIP_SetVcaMode).
     *
     * @param int $Mode 0 = stilles VCA, 1–32 = Profil, 253 = aus, 254 = Zeitplan, 255 = Skript.
     */
    public function SetVcaMode(int $Mode): bool
    {
        if (!array_key_exists($Mode, $this->GetModeOptions())) {
            echo $this->Translate('Invalid VCA mode.') . PHP_EOL;
            return false;
        }
        if (!$this->CheckLine()) {
            return false;
        }
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_VIPROC_MODE;
        $RCPData->DataType = RCPDataType::RCP_T_OCTET;
        $RCPData->RW = RCPReadWrite::RCP_DO_WRITE;
        $RCPData->Num = $this->ReadPropertyInteger(BVIPProperty::Line);
        $RCPData->Payload = $Mode;
        $Reply = $this->Send($RCPData);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->EchoRCPError('Set VCA mode', $Reply);
            return false;
        }
        $this->SetMode($Mode);
        return true;
    }

    /**
     * Setzt alle Zähler der Videoanalyse zurück (Instanz-Funktion BVIP_ResetVcaCounters). Nach Doku, ungetestet.
     */
    public function ResetVcaCounters(): bool
    {
        if (!$this->CheckLine()) {
            return false;
        }
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_IVA_COUNTER_VALUES;
        $RCPData->DataType = RCPDataType::RCP_P_OCTET;
        $RCPData->RW = RCPReadWrite::RCP_DO_WRITE;
        $RCPData->Num = $this->ReadPropertyInteger(BVIPProperty::Line);
        $RCPData->Payload = '';
        $Reply = $this->Send($RCPData);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->EchoRCPError('Reset VCA counters', $Reply);
            return false;
        }
        $this->ReadOptional(RCPTag::TAG_IVA_COUNTER_VALUES, RCPDataType::RCP_P_OCTET);
        return true;
    }

    /**
     * Liest die Namen der VCA-Tasks und legt ihre Variablen an (Instanz-Funktion BVIP_RequestVcaName).
     */
    public function RequestVcaName(): bool
    {
        if (!$this->CheckLine()) {
            return false;
        }
        $Reply = $this->ReadLine(RCPTag::TAG_VIPROC_RE_TASK_NAMES, RCPDataType::RCP_P_OCTET);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->EchoRCPError('Read names of video analysis tasks', $Reply);
            return false;
        }
        $this->DecodeRCPEvent($Reply);
        return true;
    }

    protected function ProcessAction(string $Ident, mixed $Value): bool
    {
        if ($Ident != self::VariableMode) {
            return false;
        }
        $this->SetVcaMode((int) $Value);
        return true;
    }

    protected function DecodeRCPEvent(RCPData $RCPData): void
    {
        if ($RCPData->Num != $this->ReadPropertyInteger(BVIPProperty::Line)) {
            return;
        }
        switch ($RCPData->Tag) {
            case RCPTag::TAG_VIPROC_ALARM:
                $this->DecodeAlarm((string) $RCPData->Payload);
                break;
            case RCPTag::TAG_VIPROC_RE_TASK_NAMES:
                foreach (BVIPVCA::ParseTaskNames((string) $RCPData->Payload) as $Id => $Task) {
                    if (($Id >= 1) && ($Id <= self::MaxTasks)) {
                        $this->RegisterTaskVariable($Id, $Task['Name']);
                    }
                }
                break;
            case RCPTag::TAG_IVA_COUNTER_VALUES:
                foreach (BVIPVCA::ParseCounters((string) $RCPData->Payload) as $Id => $Counter) {
                    $Ident = self::VariableCounterPrefix . $Id;
                    $Name = ($Counter['Name'] != '') ? $Counter['Name'] : sprintf($this->Translate('VCA counter %d'), $Id);
                    $this->RegisterVariableInteger($Ident, $Name, BVIPPresentation::Number('', 0, 'calculator'));
                    $this->SetValueInteger($Ident, $Counter['Value']);
                }
                break;
            case RCPTag::TAG_VCA_TASK_RUNNING_STATE:
                $this->RegisterVariableBoolean(self::VariableRunning, $this->Translate('VCA running'), BVIPPresentation::Alert($this->Translate('OK'), $this->Translate('CPU load too high'), true));
                $this->SetValueBoolean(self::VariableRunning, (bool) $RCPData->Payload);
                break;
        }
    }

    /**
     * Alarm-Flags, Zustand der Tasks und aktives Profil. Fehlt ein Teil der Payload, behalten die Variablen ihren Wert.
     */
    private function DecodeAlarm(string $Payload): void
    {
        if (strlen($Payload) < 2) {
            return;
        }
        $Alarm = BVIPVCA::ParseAlarm($Payload);
        foreach (self::Alarms as $Ident => [$Name, $Mask, $Always]) {
            $Value = ($Alarm['Flags'] & $Mask) != 0;
            if ($Always || $Value || ($this->FindIDForIdent($Ident) > 0)) {
                $this->RegisterVariableBoolean($Ident, $this->Translate($Name), BVIPPresentation::Alert($this->Translate('OK'), $this->Translate('Alarm')));
                $this->SetValueBoolean($Ident, $Value);
            }
        }
        if ($Alarm['Tasks'] !== null) {
            for ($Id = 1; $Id <= self::MaxTasks; $Id++) {
                $Value = ($Alarm['Tasks'] & (1 << ($Id - 1))) != 0;
                $Ident = self::VariableTaskPrefix . $Id;
                // Tasks ohne Variable nur bei Alarm anlegen (Name dann noch unbekannt)
                if ($Value && ($this->FindIDForIdent($Ident) == 0)) {
                    $this->RegisterTaskVariable($Id, '');
                }
                if ($this->FindIDForIdent($Ident) > 0) {
                    $this->SetValueBoolean($Ident, $Value);
                }
            }
        }
        if ($Alarm['ConfigId'] !== null) {
            $this->RegisterVariableInteger(self::VariableProfile, $this->Translate('Active VCA profile'), BVIPPresentation::Number('', 0, 'list'));
            $this->SetValueInteger(self::VariableProfile, $Alarm['ConfigId']);
        }
    }

    /**
     * Legt die Variable eines VCA-Tasks an. Vorhandene Variablen behalten ihren Namen.
     */
    private function RegisterTaskVariable(int $Id, string $Name): void
    {
        $this->RegisterVariableBoolean(
            self::VariableTaskPrefix . $Id,
            ($Name != '') ? $Name : sprintf($this->Translate('VCA task %d'), $Id),
            BVIPPresentation::Alert($this->Translate('OK'), $this->Translate('Alarm'))
        );
    }

    /**
     * Schreibt den VCA-Modus in die schaltbare Variable.
     */
    private function SetMode(int $Mode): void
    {
        $this->RegisterVariableInteger(self::VariableMode, $this->Translate('VCA mode'), BVIPPresentation::Enumeration($this->GetModeOptions()));
        $this->EnableAction(self::VariableMode);
        $this->SetValueInteger(self::VariableMode, $Mode);
    }

    /**
     * Auswahl des VCA-Modus: aus, stilles VCA, Profile des Kanals, Zeitplan, Skript.
     */
    private function GetModeOptions(): array
    {
        $Options = [
            BVIPVCA::ModeOff    => $this->Translate('Off'),
            BVIPVCA::ModeSilent => $this->Translate('Silent VCA')
        ];
        for ($Profile = 1; $Profile <= $this->ReadAttributeInteger(self::AttributeProfiles); $Profile++) {
            $Options[$Profile] = sprintf($this->Translate('Profile %d'), $Profile);
        }
        $Options[BVIPVCA::ModeScheduler] = $this->Translate('Scheduler');
        $Options[BVIPVCA::ModeScript] = $this->Translate('Alarm task script');
        return $Options;
    }

    /**
     * Liest einen Wert des gewählten Videokanals.
     */
    private function ReadLine(int $Tag, int $DataType): RCPData
    {
        $RCPData = new RCPData();
        $RCPData->Tag = $Tag;
        $RCPData->DataType = $DataType;
        $RCPData->RW = RCPReadWrite::RCP_DO_READ;
        $RCPData->Num = $this->ReadPropertyInteger(BVIPProperty::Line);
        return $this->Send($RCPData);
    }

    /**
     * Optionale Abfrage: auswerten, Fehler nur im Debug (nicht jedes Gerät bzw. jede Firmware kennt den Befehl).
     */
    private function ReadOptional(int $Tag, int $DataType): void
    {
        $Reply = $this->ReadLine($Tag, $DataType);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->SendDebug(RCPTag::ToString($Tag), RCPError::ToString($Reply->Error), 0);
            return;
        }
        $this->DecodeRCPEvent($Reply);
    }
}

/* @} */
