<?php

declare(strict_types=1);

/**
 * @addtogroup bvip
 * @{
 *
 * @file          BVIPLineBase.php
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       https://creativecommons.org/licenses/by-nc-sa/4.0/ CC BY-NC-SA 4.0
 *
 * @version       3.10
 */

require_once __DIR__ . '/BVIPBase.php';

/**
 * Basisklasse der Module mit Videokanal (Cam Events, Cam Images, Cam Replay, VidProc):
 * Auswahl des Kanals, Prüfung gegen die Fähigkeiten des Geräts, Name des Kanals.
 */
abstract class BVIPLineBase extends BVIPBase
{
    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyBoolean(BVIPProperty::Rename, false);
        $this->RegisterPropertyInteger(BVIPProperty::Line, 1);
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
     * Interne Funktion des SDK. Das erste Element des Formulars ist die Auswahl des Videokanals.
     */
    public function GetConfigurationForm(): string
    {
        $Form = json_decode(file_get_contents($this->GetModuleDir() . '/form.json'), true);
        $Form['elements'][0]['options'] = $this->GetVideoLineOptions();
        return json_encode($Form);
    }

    /**
     * Übernimmt den Namen des Videokanals aus dem Gerät als Namen der Instanz (Instanz-Funktion BVIP_RequestName).
     */
    public function RequestName(): bool
    {
        if (!$this->CheckLine()) {
            return false;
        }
        $Line = $this->ReadPropertyInteger(BVIPProperty::Line);
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_CAMNAME;
        $RCPData->DataType = RCPDataType::RCP_P_UNICODE;
        $RCPData->RW = RCPReadWrite::RCP_DO_READ;
        $RCPData->Num = $Line;
        $Reply = $this->Send($RCPData);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->EchoRCPError('Read name of video line', $Reply);
            return false;
        }
        if (is_string($Reply->Payload) && ($Reply->Payload != '') && (IPS_GetName($this->InstanceID) != $Reply->Payload)) {
            IPS_SetName($this->InstanceID, $Reply->Payload);
        }
        return true;
    }

    /**
     * Schreibt den Namen des Videokanals in das Gerät (Instanz-Funktion BVIP_SetName).
     * Ist „Instanz automatisch umbenennen“ aktiv, erhält auch die Instanz diesen Namen.
     *
     * @param string $Name  Neuer Name des Videokanals.
     * @param string $Ident Ohne Bedeutung (gleiche Signatur wie bei Inputs/Outputs).
     */
    public function SetName(string $Name, string $Ident): bool
    {
        if (!$this->CheckLine()) {
            return false;
        }
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_CAMNAME;
        $RCPData->DataType = RCPDataType::RCP_P_UNICODE;
        $RCPData->RW = RCPReadWrite::RCP_DO_WRITE;
        $RCPData->Num = $this->ReadPropertyInteger(BVIPProperty::Line);
        $RCPData->Payload = $Name;
        $Reply = $this->Send($RCPData);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->EchoRCPError('Write name of video line', $Reply);
            return false;
        }
        if ($this->ReadPropertyBoolean(BVIPProperty::Rename) && (IPS_GetName($this->InstanceID) != $Name)) {
            IPS_SetName($this->InstanceID, $Name);
        }
        return true;
    }

    /**
     * Wird ausgeführt, wenn sich der Status des Splitters ändert.
     */
    protected function IOChangeState(int $State): void
    {
        parent::IOChangeState($State);
        if ($State != IS_ACTIVE) {
            return;
        }
        if ($this->ReadNbrOfVideoIn() < $this->ReadPropertyInteger(BVIPProperty::Line)) {
            // Der Hinweis steht über Status 202 im Formular
            $this->SetStatus(IS_EBASE + 2);
            return;
        }
        $this->SetStatus(IS_ACTIVE);
        if ($this->ReadPropertyBoolean(BVIPProperty::Rename)) {
            $this->RequestName();
        }
        $this->LineActive();
    }

    /**
     * Wird ausgeführt, wenn die Verbindung steht und der Videokanal gültig ist.
     */
    protected function LineActive(): void
    {
        $this->RequestState();
    }

    /**
     * Prüft den gewählten Videokanal und meldet einen Fehler an den Aufrufer.
     */
    protected function CheckLine(): bool
    {
        $Line = $this->ReadPropertyInteger(BVIPProperty::Line);
        if (($Line < 1) || ($this->ReadNbrOfVideoIn() < $Line)) {
            echo $this->Translate('The selected video line does not exist on this device.') . PHP_EOL;
            return false;
        }
        return true;
    }

    /**
     * Verzeichnis des abgeleiteten Moduls (für form.json).
     */
    private function GetModuleDir(): string
    {
        return dirname((new ReflectionClass($this))->getFileName());
    }
}

/* @} */
