[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Version](https://img.shields.io/badge/Modul%20Version-3.10-blue.svg)]()
[![License](https://img.shields.io/badge/License-CC%20BY--NC--SA%204.0-green.svg)](https://creativecommons.org/licenses/by-nc-sa/4.0/)  
[![Version](https://img.shields.io/badge/Symcon%20Version-9.0%20%3E-green.svg)](https://www.symcon.de/de/service/dokumentation/)
[![Check Style](https://github.com/Nall-chan/BVIP/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/BVIP/actions) [![Run Tests](https://github.com/Nall-chan/BVIP/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/BVIP/actions)  

# Symcon-Modul: BVIP <!-- omit in toc -->
Ermöglicht die Einbindung von RCP+ Geräten in IP-Symcon.  

## Dokumentation <!-- omit in toc -->

**Inhaltsverzeichnis**
- [1. Funktionsumfang](#1-funktionsumfang)
  - [BVIPConfigurator:](#bvipconfigurator)
  - [BVIPSplitter:](#bvipsplitter)
  - [BVIPCamEvents:](#bvipcamevents)
  - [BVIPCamImages:](#bvipcamimages)
  - [BVIPCamReplay:](#bvipcamreplay)
  - [BVIPHealth:](#bviphealth)
  - [BVIPInputs:](#bvipinputs)
  - [BVIPOutputs:](#bvipoutputs)
  - [BVIPSerialPort:](#bvipserialport)
  - [BVIPVidProc:](#bvipvidproc)
  - [BVIPVirtualInputs:](#bvipvirtualinputs)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Einrichten der Instanzen in IP-Symcon](#4-einrichten-der-instanzen-in-ip-symcon)
- [5. Anhang](#5-anhang)
  - [1. GUID der Module](#1-guid-der-module)
  - [2. Changelog](#2-changelog)
  - [3. Spenden](#3-spenden)
- [6. Lizenz](#6-lizenz)

## 1. Funktionsumfang

### [BVIPConfigurator:](BVIPConfigurator/)  
### [BVIPSplitter:](BVIPSplitter/)  
### [BVIPCamEvents:](BVIPCamEvents/)  
### [BVIPCamImages:](BVIPCamImages/)  
### [BVIPCamReplay:](BVIPCamReplay/)  
### [BVIPHealth:](BVIPHealth/)  
### [BVIPInputs:](BVIPInputs/)  
### [BVIPOutputs:](BVIPOutputs/)  
### [BVIPSerialPort:](BVIPSerialPort/)  
### [BVIPVidProc:](BVIPVidProc/)  
### [BVIPVirtualInputs:](BVIPVirtualInputs/)  

 
## 2. Voraussetzungen

 - Symcon 9.0 oder höher
 
## 3. Software-Installation

**Symcon 9.0:**  
   Bei privater Nutzung:
     Über den 'Module-Store' in IPS.  
   **Bei kommerzieller Nutzung (z.B. als Errichter oder Integrator) wenden Sie sich bitte an den Autor.**  

## 4. Einrichten der Instanzen in IP-Symcon

Ist direkt in der Dokumentation der jeweiligen Module beschrieben.  
Es wird empfohlen die Einrichtung mit dem BVIP Konfigurator zu starten (BVIPConfigurator).  

## 5. Anhang

###  1. GUID der Module

 
| Modul             | Typ          |Prefix  | GUID                                   |
| :---------------: | :----------: | :----: | :------------------------------------: |
| BVIPSplitter      | Splitter     | BVIP   | {58E3A4FB-61F2-4C30-8563-859722F6522D} |
| BVIPCamEvents     | Device       | BVIP   | {5E82180C-E0AD-489B-BFFB-BA2F9653CD4A} |
| BVIPCamReplay     | Device       | BVIP   | {95A5679D-1FBE-4ABC-9039-4D98802D337C} |
| BVIPCamImages     | Device       | BVIP   | {9CD9975F-D6DF-4287-956D-53C65B8675F3} |
| BVIPHealth        | Device       | BVIP   | {C42D8967-BF82-4D37-8309-2581F484B3BD} |
| BVIPInputs        | Device       | BVIP   | {1DC90109-FBDD-4F5B-8E29-5E95B8029F20} |
| BVIPOutputs       | Device       | BVIP   | {C900EEDF-60C3-4BDC-BC7D-39109CA05042} |
| BVIPSerialPort    | Splitter     | BVIP   | {CBEA6475-2EE1-4EC7-85F0-0B042FED87BB} |
| BVIPVidProc       | Device       | BVIP   | {6A046B86-C098-4A96-9038-800AE0BBFA10} |
| BVIPVirtualInputs | Device       | BVIP   | {3B02A316-33AE-4DCF-8AAF-A40453904DFF} |
| BVIPConfigurator  | Configurator | BVIP   | {F9C6AC71-533B-4F93-8C9C-B348FAA336D2} |
| BVIPDiscovery     | Discovery    | BVIP   | {7013126D-4AAB-41C2-BAE0-FD7A5C59B89C} |

### 2. Changelog

Version 3.10:  

> [!IMPORTANT]
> - Voraussetzung ist jetzt Symcon 9.0.
> - Neue Instanzen übernehmen Namen nicht mehr automatisch vom Gerät: „Instanz automatisch umbenennen“ bzw. „Variablen automatisch umbenennen“ ist standardmäßig deaktiviert. Bestehende Instanzen behalten ihre Einstellung.
> - Cam Images: Die HTMLBox-Variable und der Medientyp HTTP / h.26x entfallen. Stattdessen gibt es je ein Medienobjekt für RTSP (H.264, Kachel-Visualisierung) und MJPEG (HTTP, klassisches WebFront), einzeln wählbar. Die bisherigen Objekte `IMAGE` und `STREAM` werden nicht mehr aktualisiert und können gelöscht werden.
> - Cam Images und Cam Replay: Die Option „Benutze Authentifizierung“ entfällt. Die Zugangsdaten werden immer aus dem Splitter übernommen und stehen nur im Medienobjekt.
> - Konfigurator: Neue Instanzen werden mit dem Splitter des Konfigurators verbunden und ohne eigene Kategorie in der Wurzel angelegt. Splitter und Client Socket legt die Discovery an.
> - Fehler melden die Befehle jetzt als Warnung mit verständlichem Text und geben `false` zurück (bisher Hinweis mit Instanz-ID, Datei und Zeile). Die Befehle `BVIP_KeepAlive` (intern) und `BVIP_GetCapability` (Konfigurator) entfallen.
> - Health: Fehler der zyklischen Abfrage stehen nur noch im Debug; ein manueller Aufruf von `BVIP_RequestState` meldet sie weiterhin.

**Neue Funktionen**  
 - Splitter: RCP+ auch über HTTP oder HTTPS (Webserver des Gerätes), einschließlich Ereignissen. Protokoll, Port und Zertifikatsprüfung sind einstellbar  
 - Discovery: Zeigt die erreichbaren Protokolle mit den vom Gerät gemeldeten Ports an. Beim Anlegen wird das Protokoll gewählt  
 - Cam Images: Eigene Kachel mit dem Stream (über Symcon, ohne Zugangsdaten im Browser), optional mit PTZ-Bedienung und Preset-Tasten  
 - Cam Images: PTZ-Steuerung `BVIP_PTZMove`, `BVIP_PTZStop`, `BVIP_PTZGotoPreset`, `BVIP_PTZSetPreset` und Bedienung im Formular (nach Bosch-Dokumentation, ungetestet)  

**Geändertes Verhalten**  
 - Splitter: Konfigurationsseite überarbeitet. Schaltfläche zum Öffnen der I/O-Instanz, Benutzer als freies Textfeld (die Geräte kennen mehr als die drei Standardbenutzer), Zugangsdaten in einem eigenen Bereich  
 - Discovery: Benutzer als freies Textfeld. Mehrere Geräte unter derselben Adresse (z. B. VRM und Video Streaming Gateway) werden getrennt erkannt  
 - Cam Images: Konfigurationsseite in Bereiche gegliedert  
 - Kamera-Instanzen und Video-Analyse: Die Auswahl des Videokanals zeigt die im Gerät hinterlegten Kanalnamen, die Zusammenfassung den Videokanal statt der Adresse  
 - Kamera-Instanzen, Video-Analyse und SerialPort zeigen im Formular an, wenn der gewählte Videokanal bzw. Port am Gerät nicht existiert  
 - `BVIP_SetName` benennt die Instanz bzw. Variable in Symcon nur noch um, wenn das Umbenennen aktiviert ist  
 - Passwort und Anmeldedaten erscheinen nicht mehr in den Debug-Ausgaben  
 - Neue Statusvariablen erhalten verständliche, übersetzte Namen (z. B. „Bewegung“, „Temperatur 1“, „CPU 1 Last“); vorhandene Variablen behalten ihren Namen  
 - Health und Cam Replay: Netzwerkverbindung und Steuerung nutzen Darstellungen statt der Variablenprofile `BVIP.LinkState` und `BVIP.ReplayControl` (die alten Profile werden gelöscht, sobald keine Variable sie mehr nutzt)  
 - Cam Events und Video-Analyse lesen ihren Zustand beim Verbinden sofort  

**Fehlerbehebungen**  
 - `BVIP_SetName` schrieb einen leeren Namen in das Gerät  
 - Virtuelle Eingänge und Relais meldeten beim Schalten einen Fehler, obwohl geschaltet wurde  
 - Cam Replay: Die Auswahl des Videokanals im Formular war ohne Wirkung  

Version 3.0:  
 - Release für IPS 5.1 und den Module-Store  
 - Replay-Instanz hinzugefügt (beta)  

Version 2.5:  
 - Konfigurationform überarbeitet  
 - Discovery-Instanz hinzugefügt  
 - RTSP-Stream ergänzt  
 - JPEG-Push und h.26x für Media-Objekt ergänzt  

Version 2.01:  
 - Fixes für IPS 5.0

Version 2.0:  
 - Komplett überarbeitete Version für IPS 4.3 und höher  

Version 1.0:  
 - Erstes offizielles Release  für IPS 3.4

### 3. Spenden  
  
  Die Library ist für die nicht kommerzielle Nutzung kostenlos, Schenkungen als Unterstützung für den Autor werden hier akzeptiert:  

[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://paypal.me/Nall4chan)  

## 6. Lizenz

  IPS-Modul:  
  [CC BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/)  