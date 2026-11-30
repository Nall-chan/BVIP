<?php

declare(strict_types=1);

/**
 * @addtogroup bvip
 * @{
 *
 * @file          BVIPBase.php
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       https://creativecommons.org/licenses/by-nc-sa/4.0/ CC BY-NC-SA 4.0
 *
 * @version       3.10
 */

require_once __DIR__ . '/BVIPLibrary.php';

/**
 * Basisklasse aller Geräte-Module (Kinder des Splitters).
 *
 * @property int $ParentID Die InstanzID des Splitters.
 */
abstract class BVIPBase extends IPSModuleStrict
{
    use \BVIP\DebugHelper,
        \BVIP\BufferHelper,
        \BVIP\VariableHelper,
        \BVIP\InstanceStatus {
            \BVIP\InstanceStatus::MessageSink as IOMessageSink;
            \BVIP\InstanceStatus::RegisterParent as IORegisterParent;
            \BVIP\InstanceStatus::RequestAction as IORequestAction;
        }

    /**
     * RCP-Tags der Meldungen, die das Modul vom Splitter erhalten möchte.
     *
     * @var int[]
     */
    protected static $RCPTags = [];

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();
        $this->ParentID = 0;
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        // ParentID wird hier bewusst nicht zurückgesetzt: RegisterParent meldet sich damit beim bisherigen Parent ab.
        parent::ApplyChanges();
        if (count(static::$RCPTags) > 0) {
            $Lines = [];
            foreach (static::$RCPTags as $RCPTag) {
                $Lines[] = '.*"Tag":' . $RCPTag . ',.*';
            }
            $Line = implode('|', $Lines);
            $this->SetReceiveDataFilter('(' . $Line . ')');
            $this->SendDebug('FILTER', $Line, 0);
        } else {
            $this->SetReceiveDataFilter('.*"Tag":"NOTHING".*');
            $this->SendDebug('FILTER', 'NOTHING', 0);
        }

        $this->RegisterMessage(0, IPS_KERNELSTARTED);
        $this->RegisterMessage($this->InstanceID, FM_CONNECT);
        $this->RegisterMessage($this->InstanceID, FM_DISCONNECT);
        if (IPS_GetKernelRunlevel() != KR_READY) {
            return;
        }
        $this->RegisterParent();
    }

    /**
     * Interne Funktion des SDK.
     */
    public function MessageSink(int $TimeStamp, int $SenderID, int $Message, array $Data): void
    {
        $this->IOMessageSink($TimeStamp, $SenderID, $Message, $Data);
        if ($Message == IPS_KERNELSTARTED) {
            $this->KernelReady();
        }
    }

    /**
     * Interne Funktion des SDK.
     */
    public function RequestAction(string $Ident, mixed $Value): void
    {
        if ($this->IORequestAction($Ident, $Value)) {
            return;
        }
        if (!$this->ProcessAction($Ident, $Value)) {
            echo $this->Translate('Invalid Ident') . PHP_EOL;
        }
    }

    /**
     * Kompatible Parents für die Konsole: der Splitter der Library.
     */
    public function GetCompatibleParents(): string
    {
        return json_encode(['type' => 'connect', 'moduleIDs' => [BVIPGUID::Splitter]]);
    }

    /**
     * Interne Funktion des SDK. Meldungen (Events) des Geräts vom Splitter.
     */
    public function ReceiveData(string $JSONString): string
    {
        $RCPData = new RCPData();
        if (!$RCPData->FromJSONString($JSONString)) {
            return '';
        }
        $this->SendDebug('Event', $RCPData, 0);
        $this->DecodeRCPEvent($RCPData);
        return '';
    }

    /**
     * Liest den Zustand vom Gerät (Instanz-Funktion BVIP_RequestState).
     */
    abstract public function RequestState(): bool;

    /**
     * Verarbeitet Aktionen (Statusvariablen, Formular, Kachel).
     *
     * @return bool True, wenn der Ident verarbeitet wurde.
     */
    protected function ProcessAction(string $Ident, mixed $Value): bool
    {
        return false;
    }

    /**
     * Verarbeitet eine Meldung des Geräts.
     */
    abstract protected function DecodeRCPEvent(RCPData $RCPData): void;

    protected function RegisterParent(): int
    {
        $ParentID = $this->IORegisterParent();
        $this->UpdateSummary(false);
        return $ParentID;
    }

    /**
     * Wird ausgeführt, wenn sich der Status des Parent ändert.
     */
    protected function IOChangeState(int $State): void
    {
        $this->UpdateSummary($State == IS_ACTIVE);
    }

    /**
     * Zusammenfassung: Instanzen mit Videokanal zeigen den Kanal (bei aktiver Verbindung mit dem
     * im Gerät hinterlegten Namen), alle anderen den Host des Geräts. Nur Anzeige, keine Datenquelle.
     *
     * @param bool $ReadName Kanalnamen vom Gerät lesen.
     */
    protected function UpdateSummary(bool $ReadName): void
    {
        $ConfigJSON = @IPS_GetConfiguration($this->InstanceID);
        if (!is_string($ConfigJSON)) {
            return; // z. B. während eines Modul-Reloads
        }
        $Config = json_decode($ConfigJSON, true);
        if (array_key_exists(BVIPProperty::Line, $Config)) {
            $Summary = $this->Translate('Video line') . ' ' . $Config[BVIPProperty::Line];
            if ($ReadName && $this->HasActiveParent()) {
                $Name = $this->ReadLineName((int) $Config[BVIPProperty::Line]);
                if ($Name != '') {
                    $Summary .= ' - ' . $Name;
                }
            }
            $this->SetSummary($Summary);
            return;
        }
        $Host = '';
        if ($this->ParentID > 0) {
            $IOId = @IPS_GetInstance($this->ParentID)['ConnectionID'];
            if ($IOId > 0) {
                $Host = (string) IPS_GetProperty($IOId, 'Host');
            }
        }
        $this->SetSummary(($Host == '') ? $this->Translate('none') : $Host);
    }

    /**
     * Wird ausgeführt, wenn der Kernel hochgefahren ist.
     */
    protected function KernelReady(): void
    {
        $this->RegisterParent();
    }

    /**
     * Sendet ein RCPData an den Splitter und liefert die Antwort.
     * Fehler stehen in RCPData::Error, die Meldung an den Aufrufer erzeugt das jeweilige Modul.
     */
    protected function Send(RCPData $RCPData): RCPData
    {
        if (!$this->HasActiveParent()) {
            $this->SendDebug('Send', 'no active parent', 0);
            $RCPData->Error = RCPError::RCP_ERROR_SEND_ERROR;
            return $RCPData;
        }
        $this->SendDebug('Send', $RCPData, 0);
        $Answer = $this->SendDataToParent($RCPData->ToJSONString(BVIPGUID::ToSplitter));
        $Reply = new RCPData();
        if (!is_string($Answer) || ($Answer === '') || !$Reply->FromJSONString($Answer)) {
            $this->SendDebug('Response', 'No valid answer', 0);
            $RCPData->Error = RCPError::RCP_ERROR_SEND_ERROR;
            return $RCPData;
        }
        $this->SendDebug('Response', $Reply, 0);
        return $Reply;
    }

    /**
     * Meldet einen Fehler einer Anfrage an den Aufrufer (echo, siehe Fehlerbehandlung).
     * Ohne aktive Verbindung wird nur einmal „keine aktive übergeordnete Instanz“ gemeldet.
     *
     * @param string  $Context Beschreibung der Anfrage (wird übersetzt).
     * @param RCPData $Reply   Antwort mit Fehlercode.
     */
    protected function EchoRCPError(string $Context, RCPData $Reply): void
    {
        if ($Reply->Error == RCPError::RCP_ERROR_SEND_ERROR) {
            echo $this->Translate('Instance has no active parent.') . PHP_EOL;
            return;
        }
        echo $this->Translate($Context) . ': ' . $this->Translate(RCPError::ToString($Reply->Error)) . PHP_EOL;
    }

    /**
     * Liest den im Gerät hinterlegten Namen eines Videokanals.
     *
     * @return string Name oder leer bei Fehler.
     */
    protected function ReadLineName(int $Line): string
    {
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_CAMNAME;
        $RCPData->DataType = RCPDataType::RCP_P_UNICODE;
        $RCPData->RW = RCPReadWrite::RCP_DO_READ;
        $RCPData->Num = $Line;
        $Reply = $this->Send($RCPData);
        if (($Reply->Error == RCPError::RCP_ERROR_NO_ERROR) && is_string($Reply->Payload)) {
            return $Reply->Payload;
        }
        return '';
    }

    /**
     * Fragt eine der freigegebenen Methoden des Splitters ab.
     *
     * @return mixed Ergebnis oder null ohne Verbindung.
     */
    protected function CallSplitter(string $Method): mixed
    {
        if (!$this->HasActiveParent()) {
            return null;
        }
        $Answer = $this->SendDataToParent(json_encode(['DataID' => BVIPGUID::ToSplitter, 'Method' => $Method]));
        if (!is_string($Answer) || ($Answer === '')) {
            $this->SendDebug($Method, 'No valid answer', 0);
            return null;
        }
        return json_decode($Answer, true);
    }

    /**
     * Firmware des Geräts als Zahl (z. B. 6.3), 0 wenn unbekannt.
     */
    protected function GetFirmware(): float
    {
        $Firmware = $this->CallSplitter(BVIPSplitterMethod::ReadFirmware);
        return is_string($Firmware) ? (float) substr($Firmware, 0, 5) : 0.0;
    }

    /**
     * Fähigkeiten des Geräts (Videokanäle, serielle Ports, Ein- und Ausgänge).
     */
    protected function GetCapability(): array
    {
        $Capability = $this->CallSplitter(BVIPSplitterMethod::ReadCapability);
        return is_array($Capability) ? $Capability : BVIPCapability::Empty;
    }

    /**
     * Optionen für die Auswahl des Videokanals im Formular: Nummer und, bei aktiver Verbindung,
     * der im Gerät hinterlegte Kanalname.
     */
    protected function GetVideoLineOptions(): array
    {
        $Lines = $this->ReadNbrOfVideoIn();
        $Online = $this->HasActiveParent();
        $Options = [];
        for ($Line = 1; $Line <= $Lines; $Line++) {
            $Caption = (string) $Line;
            if ($Online) {
                $Name = $this->ReadLineName($Line);
                if ($Name != '') {
                    $Caption .= ' - ' . $Name;
                }
            }
            $Options[] = ['caption' => $Caption, 'value' => $Line];
        }
        return $Options;
    }

    /**
     * Anzahl der Videoeingänge, 16 wenn unbekannt.
     */
    protected function ReadNbrOfVideoIn(): int
    {
        $VideoIn = count($this->GetCapability()['Video']['Encoder']);
        return ($VideoIn == 0) ? 16 : $VideoIn;
    }

    protected function GetNbrOfSerialPorts(): int
    {
        return (int) $this->GetCapability()['SerialPorts'];
    }

    protected function GetNbrOfInputs(): int
    {
        return (int) $this->GetCapability()['IO']['Input'];
    }

    protected function GetNbrOfOutputs(): int
    {
        return (int) $this->GetCapability()['IO']['Output'];
    }

    protected function GetNbrOfVirtualAlarms(): int
    {
        return (int) $this->GetCapability()['IO']['Virtual'];
    }
}

/* @} */
