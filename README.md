[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FBVIP%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/145136)
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#6-lizenz)  
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FBVIP%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v81-v90-q1-2026/)
[![Check Style](https://github.com/Nall-chan/BVIP/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/BVIP/actions) [![Run Tests](https://github.com/Nall-chan/BVIP/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/BVIP/actions)  

# Symcon-Library: RCP Plus für Bosch- und iqsight-Videogeräte <!-- omit in toc -->
Ermöglicht die Einbindung von RCP+ Geräten in Symcon.  

## Dokumentation <!-- omit in toc -->

**Inhaltsverzeichnis**
- [1. Funktionsumfang](#1-funktionsumfang)
  - [RCP Plus Konfigurator](#rcp-plus-konfigurator)
  - [RCP Plus Splitter](#rcp-plus-splitter)
  - [RCP Plus Kamera Ereignisse](#rcp-plus-kamera-ereignisse)
  - [RCP Plus Kamerabild](#rcp-plus-kamerabild)
  - [RCP Plus Kamera Aufzeichnung](#rcp-plus-kamera-aufzeichnung)
  - [RCP Plus Gerätezustand](#rcp-plus-gerätezustand)
  - [RCP Plus Eingänge](#rcp-plus-eingänge)
  - [RCP Plus Ausgänge](#rcp-plus-ausgänge)
  - [RCP Plus Serielle Schnittstelle](#rcp-plus-serielle-schnittstelle)
  - [RCP Plus Videoanalyse](#rcp-plus-videoanalyse)
  - [RCP Plus Virtuelle Eingänge](#rcp-plus-virtuelle-eingänge)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
- [5. Anhang](#5-anhang)
  - [1. GUID der Module](#1-guid-der-module)
  - [2. Changelog](#2-changelog)
  - [3. Spenden](#3-spenden)
- [6. Lizenz](#6-lizenz)
- [7. Rechtliche Hinweise](#7-rechtliche-hinweise)

## 1. Funktionsumfang

### [RCP Plus Konfigurator](BVIPConfigurator/)  
### [RCP Plus Splitter](BVIPSplitter/)  
### [RCP Plus Kamera Ereignisse](BVIPCamEvents/)  
### [RCP Plus Kamerabild](BVIPCamImages/)  
### [RCP Plus Kamera Aufzeichnung](BVIPCamReplay/)  
### [RCP Plus Gerätezustand](BVIPHealth/)  
### [RCP Plus Eingänge](BVIPInputs/)  
### [RCP Plus Ausgänge](BVIPOutputs/)  
### [RCP Plus Serielle Schnittstelle](BVIPSerialPort/)  
### [RCP Plus Videoanalyse](BVIPVidProc/)  
### [RCP Plus Virtuelle Eingänge](BVIPVirtualInputs/)  

 
## 2. Voraussetzungen

 - Symcon 9.0 oder höher
 
## 3. Software-Installation

Die Library wird über den Module Store in Symcon installiert.  

## 4. Einrichten der Instanzen in Symcon

Ist direkt in der Dokumentation der jeweiligen Module beschrieben.  
Es wird empfohlen, die Einrichtung mit der RCP Plus Discovery zu starten. Sie legt je Gerät Client Socket, Splitter und RCP Plus Konfigurator an.  

Geräte, die auf die Suche nicht antworten (z. B. in einem anderen Netz), werden von Hand eingerichtet:

1. Über „Instanz hinzufügen“ einen **RCP Plus Konfigurator** anlegen. Symcon legt dabei einen neuen RCP Plus Splitter und einen Client Socket mit an.
2. Im [RCP Plus Splitter](BVIPSplitter/README.md) Protokoll, Port und Zugangsdaten einstellen.
3. Im Client Socket (Schaltfläche „I/O-Instanz öffnen“ im Splitter) die Adresse des Geräts eintragen und „Aktiv“ einschalten.
4. Danach zeigt der Konfigurator die Instanzen des Geräts.

## 5. Anhang

###  1. GUID der Module

 
| Modul             | Typ          |Prefix  | GUID                                   |
| :---------------: | :----------: | :----: | :------------------------------------: |
| RCP Plus Splitter | Splitter     | BVIP   | {58E3A4FB-61F2-4C30-8563-859722F6522D} |
| RCP Plus Camera Events | Device       | BVIP   | {5E82180C-E0AD-489B-BFFB-BA2F9653CD4A} |
| RCP Plus Camera Recording | Device       | BVIP   | {95A5679D-1FBE-4ABC-9039-4D98802D337C} |
| RCP Plus Camera Images | Device       | BVIP   | {9CD9975F-D6DF-4287-956D-53C65B8675F3} |
| RCP Plus Health | Device       | BVIP   | {C42D8967-BF82-4D37-8309-2581F484B3BD} |
| RCP Plus Inputs | Device       | BVIP   | {1DC90109-FBDD-4F5B-8E29-5E95B8029F20} |
| RCP Plus Outputs | Device       | BVIP   | {C900EEDF-60C3-4BDC-BC7D-39109CA05042} |
| RCP Plus Serial Port | Splitter     | BVIP   | {CBEA6475-2EE1-4EC7-85F0-0B042FED87BB} |
| RCP Plus Video Analytics | Device       | BVIP   | {6A046B86-C098-4A96-9038-800AE0BBFA10} |
| RCP Plus Virtual Inputs | Device       | BVIP   | {3B02A316-33AE-4DCF-8AAF-A40453904DFF} |
| RCP Plus Configurator | Configurator | BVIP   | {F9C6AC71-533B-4F93-8C9C-B348FAA336D2} |
| RCP Plus Discovery | Discovery    | BVIP   | {7013126D-4AAB-41C2-BAE0-FD7A5C59B89C} |

### 2. Changelog

Version 3.13:  
 - Discovery: Die Hintergrundsuche schreibt keinen Eintrag mehr ins Meldungsprotokoll  

Version 3.12:  
 - Cam Images: Eigene Kachel im Design der Kachel-Visualisierung (Farben, hell/dunkel), gleich aufgebaut wie im ONVIF-Modul. Der Inhalt richtet sich nach der Größe der Kachel: 1 × 1 zeigt nur das Bild, die PTZ-Steuerung erscheint ab 2 × 2, die Preset-Tasten ab 3 × 2  
 - Cam Images: Das Bild füllt die Kachel auch bei kleiner Auflösung. Ohne Stream erscheint ein Hinweis mit „Neu laden“, ohne Verbindung zum Gerät ist die Steuerung abgeblendet  
 - Cam Images: Die Kamera stoppt auch, wenn die Kachel während einer Bewegung verdeckt, verkleinert oder geschlossen wird  

Version 3.11:  
 - Splitter: Die Option „Zertifikat prüfen“ entfällt. Die Zertifikatsprüfung wird in der I/O-Instanz (Client Socket) eingestellt; Cam Images übernimmt sie von dort für Snapshots über HTTPS  
 - Discovery: Zugangsdaten für neue Geräte im Bereich „Zugangsdaten“ mit „Speichern & Neu laden“ (keine Eigenschaften mehr, bisherige Werte werden übernommen)  
 - Discovery: Bei bereits eingerichteten Geräten vergleicht die Liste nur Adresse, Protokoll, Port und „Öffnen“ mit der vorhandenen Kette; Zugangsdaten und Zertifikatsprüfung gehören dem Nutzer und erscheinen nicht als Abweichung  

Version 3.10:  

> [!IMPORTANT]
> - Voraussetzung ist jetzt Symcon 9.0.
> - Neue Namen: Die Library heißt „RCP Plus for Bosch and iqsight Video“, die Module „RCP Plus …“ (z. B. „RCP Plus Splitter“, „RCP Plus Kamera Ereignisse“). Die alten Namen „BVIP …“ sowie „Bosch Video …“ und „iqsight Video …“ finden die Module weiterhin beim Hinzufügen. Bestehende Instanzen behalten ihren Namen, das Präfix `BVIP_` der Befehle bleibt.
> - Neue Instanzen übernehmen Namen nicht mehr automatisch vom Gerät: „Instanz automatisch umbenennen“ bzw. „Variablen automatisch umbenennen“ ist standardmäßig deaktiviert. Bestehende Instanzen behalten ihre Einstellung.
> - Cam Images: Die HTMLBox-Variable und der Medientyp HTTP / h.26x entfallen. Stattdessen gibt es je ein Medienobjekt für RTSP (H.264, Kachel-Visualisierung) und MJPEG (HTTP, klassisches WebFront), einzeln wählbar. Die bisherigen Objekte `IMAGE` und `STREAM` werden nicht mehr aktualisiert und können gelöscht werden.
> - Cam Images: Die Option „Benutze Authentifizierung“ entfällt. Die Zugangsdaten werden immer aus dem Splitter übernommen und stehen nur im Medienobjekt.
> - Cam Replay heißt jetzt „Kamera Aufzeichnung“ und zeigt nur noch Zustand und Schalter der Aufnahme. Die Wiedergabe als Medienobjekt, die Variable „Steuerung“ und die Option „Automatisch abspielen“ entfallen: Symcon übernimmt eine geänderte Adresse (Geschwindigkeit) nicht. Vorhandene Objekte `CONTROL` und `STREAM` bleiben erhalten und können manuell gelöscht werden.
> - Konfigurator: Neue Instanzen werden mit dem Splitter des Konfigurators verbunden und ohne eigene Kategorie in der Wurzel angelegt. Splitter und Client Socket legt die Discovery an.
> - Fehler melden die Befehle jetzt als Warnung mit verständlichem Text und geben `false` zurück (bisher Hinweis mit Instanz-ID, Datei und Zeile). Die Befehle `BVIP_KeepAlive` (intern) und `BVIP_GetCapability` (Konfigurator) entfallen.
> - Health: Fehler der zyklischen Abfrage stehen nur noch im Debug; ein manueller Aufruf von `BVIP_RequestState` meldet sie weiterhin.

**Neue Funktionen**  
 - Splitter: RCP+ auch über HTTP oder HTTPS (Webserver des Gerätes), einschließlich Ereignissen. Protokoll, Port und Zertifikatsprüfung sind einstellbar  
 - Discovery: Zeigt die erreichbaren Protokolle mit den vom Gerät gemeldeten Ports an. Beim Anlegen wird das Protokoll gewählt  
 - Cam Images: Eigene Kachel (instanzspezifische Darstellung) mit dem Stream und PTZ-Steuerung (Steuerkreuz, Zoom, Preset-Tasten; Stream über Symcon, ohne Zugangsdaten im Browser). Vorschau der Medienobjekte im Formular. Ab Symcon 9.1 auch maximiert als eigene Kachel  
 - Cam Images: Popup „Schwenk/Neige/Zoom“ mit Invertierung je Achse (für alle PTZ-Befehle), Größe und Deckkraft je Bedienelement sowie Geschwindigkeit je Achse für die Kachel  
 - Cam Images: MJPEG-Stream und Snapshot folgen dem Protokoll des Splitters (HTTP oder HTTPS mit dessen Port); steht er auf RCP+, wird HTTP bzw. HTTPS beim Gerät erfragt (bisher immer HTTP auf Port 80)  
 - Cam Images: Snapshot als Bild-Medienobjekt (JPEG), alle x Sekunden oder per Skript (`BVIP_UpdateImage`), mit eigener Bildgröße und Qualität und wahlweise Cache im Arbeitsspeicher  
 - Serial Port: Eine deaktivierte Instanz stellt die Schnittstelle des Geräts nicht mehr auf „transparent“ um (geschah beim Neuladen der Module)  
 - Cam Images: PTZ-Steuerung `BVIP_PTZMove`, `BVIP_PTZStop`, `BVIP_PTZGotoPreset`, `BVIP_PTZSetPreset` und Bedienung im Formular (nach Bosch-Dokumentation; an einem Encoder mit seriellem PTZ-Protokoll ohne angeschlossenen Kopf geprüft). Kanäle ohne PTZ werden erkannt: PTZ gilt als vorhanden, wenn das Gerät einen PTZ-Controller für den Kanal meldet (Kameras mit eingebautem PTZ) oder eine serielle Schnittstelle auf ein PTZ-Protokoll eingestellt ist (Encoder mit externem Kopf)  
 - Videoanalyse: Alarm je VCA-Task (Regel) mit dem Namen aus dem Gerät, aktives VCA-Profil, schaltbarer VCA-Modus (`BVIP_SetVcaMode`), IVA-Zähler (`BVIP_ResetVcaCounters`), Zustand der VCA-Engine sowie Flammen-, Rauch- und Ausrichtungsalarm  
 - Kamera Aufzeichnung (bisher Cam Replay): Aufnahmezustand mit Auslöser und Aufnahme ein/aus (`BVIP_SetRecording`), auch für Aufzeichnung über einen VRM. Der Konfigurator bietet das Modul je Videokanal an  
 - Kamera Ereignisse: Sabotagealarm; in der Instanz von Videokanal 1 Nachtmodus, Weißlicht (schaltbar, `BVIP_SetIlluminator`), Privatsphäre-Modus, Bewegungsmelder (PIR) und Audio-Alarm, soweit das Gerät sie unterstützt  

**Geändertes Verhalten**  
 - Splitter: Konfigurationsseite überarbeitet. Schaltfläche zum Öffnen der I/O-Instanz, Benutzer als freies Textfeld (die Geräte kennen mehr als die drei Standardbenutzer), Zugangsdaten in einem eigenen Bereich  
 - Konfigurator: Zeigt die im Gerät hinterlegten Kanalnamen. Neue Kamera-Instanzen erhalten den Kanalnamen als Namen  
 - Discovery: Benutzer als freies Textfeld. Mehrere Geräte unter derselben Adresse (z. B. VRM und Video Streaming Gateway) werden getrennt erkannt. Die Suche fragt alle Netzwerkschnittstellen gleichzeitig ab, wartet nur noch die von Bosch angegebenen 2 Sekunden auf Antworten und prüft die Ports aller Geräte parallel (Liste nach ca. 2,5 statt über 5 Sekunden). Geräte erscheinen nicht mehr doppelt  
 - Cam Images: Konfigurationsseite in Bereiche gegliedert  
 - Kamera-Instanzen und Video-Analyse: Die Auswahl des Videokanals zeigt die im Gerät hinterlegten Kanalnamen, die Zusammenfassung den Videokanal statt der Adresse  
 - Kamera-Instanzen, Video-Analyse und SerialPort zeigen im Formular an, wenn der gewählte Videokanal bzw. Port am Gerät nicht existiert  
 - `BVIP_SetName` benennt die Instanz bzw. Variable in Symcon nur noch um, wenn das Umbenennen aktiviert ist  
 - Splitter: Eigene Status bei fehlgeschlagener Anmeldung: abgelehnt (202), Verbindung vom Gerät bei der Anmeldung getrennt (203, z. B. HTTP/HTTPS) und nur eingeschränkte Rechte (204, Standardbenutzer `service`, `user` oder `live` mit falschem Passwort, das Gerät meldet dann eine niedrigere Stufe). Der Status bleibt stehen, auch wenn das Gerät die Verbindung danach trennt  
 - Passwort und Anmeldedaten erscheinen nicht mehr in den Debug-Ausgaben  
 - Neue Statusvariablen erhalten verständliche, übersetzte Namen (z. B. „Bewegung“, „Temperatur 1“, „CPU 1 Last“); vorhandene Variablen behalten ihren Namen  
 - Alle Statusvariablen nutzen Darstellungen statt Variablenprofilen (z. B. „OK“/„Alarm“ statt `~Alert`, Schalter statt `~Switch`, Einheiten °C, %, U/min). Vorhandene Variablen werden beim nächsten Lesen umgestellt. Die eigenen Profile `BVIP.LinkState` und `BVIP.ReplayControl` entfallen (die alten Profile werden gelöscht, sobald keine Variable sie mehr nutzt)  
 - Cam Events und Video-Analyse lesen ihren Zustand beim Verbinden sofort  
 - Videoanalyse: Die Variable „Signal zu verrauscht“ wird nicht mehr angelegt (laut aktueller Bosch-Dokumentation ein reserviertes Bit); vorhandene Variablen bleiben erhalten  

**Fehlerbehebungen**  
 - `BVIP_SetName` schrieb einen leeren Namen in das Gerät  
 - Splitter: Geräte, die Texte ohne abschließende Null senden (z. B. Video Recording Manager), konnten sich nicht anmelden  
 - Virtuelle Eingänge und Relais meldeten beim Schalten einen Fehler, obwohl geschaltet wurde  
 - Cam Replay: Die Auswahl des Videokanals im Formular war ohne Wirkung  

Version 3.0:  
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
  
  Schenkungen als Unterstützung für den Autor werden hier akzeptiert:  

[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://paypal.me/Nall4chan)  

[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](https://www.amazon.de/hz/wishlist/ls/YU4AI9AQT9F?ref_=wl_share)

## 6. Lizenz

  [Custom NC-SA](LICENSE)  

## 7. Rechtliche Hinweise

Diese Library ist ein privates, unabhängiges Projekt. Es besteht keine Verbindung zur IQSIGHT B.V. (Eindhoven, Niederlande; ehemals Bosch Video Systems), zur Keenfinity GmbH (München) oder zur Robert Bosch GmbH. Die Library wird von diesen Unternehmen weder unterstützt noch geprüft oder freigegeben.

Die Kenntnisse über das RCP+-Protokoll stammen aus der Dokumentation („RCP Plus Reference“), die der frei verfügbaren Firmware der Kameras beiliegt.

Bosch, IQSIGHT und Keenfinity sind Marken bzw. eingetragene Marken ihrer jeweiligen Inhaber. Sie werden hier nur verwendet, um die kompatiblen Geräte zu bezeichnen.
