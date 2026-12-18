[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FBVIP%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/145136)
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)  
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FBVIP%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v81-v90-q1-2026/)
[![Check Style](https://github.com/Nall-chan/BVIP/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/BVIP/actions) [![Run Tests](https://github.com/Nall-chan/BVIP/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/BVIP/actions)  

# RCP Plus Kamerabild <!-- omit in toc -->

Stream eines Videokanals als Medienobjekt, eigene Kachel und PTZ-Steuerung.

## Dokumentation <!-- omit in toc -->

**Inhaltsverzeichnis**

- [1. Funktionsumfang](#1-funktionsumfang)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
- [5. Statusvariablen](#5-statusvariablen)
- [6. Visualisierung](#6-visualisierung)
  - [Kachel Visualisierung](#kachel-visualisierung)
  - [WebFront Visualisierung](#webfront-visualisierung)
- [7. PHP-Befehlsreferenz](#7-php-befehlsreferenz)
- [8. Aktionen](#8-aktionen)
- [9. Anhang](#9-anhang)
  - [1. Changelog](#1-changelog)
  - [2. Spenden](#2-spenden)
- [10. Lizenz](#10-lizenz)

## 1. Funktionsumfang

- Medienobjekt für den RTSP-Stream (H.264, Kachel-Visualisierung) und/oder den MJPEG-Stream (HTTP, klassisches WebFront). Die Zugangsdaten stammen aus dem Splitter und stehen nur im Medienobjekt.
- Snapshot: Ein JPEG-Bild des Videokanals als Bild-Medienobjekt, alle x Sekunden oder per Skript (`BVIP_UpdateImage`). Bildgröße und Qualität sind getrennt vom MJPEG-Stream einstellbar.
- MJPEG-Stream und Snapshot nutzen das Protokoll des Splitters: HTTP bzw. HTTPS mit dessen Port (bei HTTPS mit der Zertifikatsprüfung der I/O-Instanz). Steht der Splitter auf RCP+, fragt die Instanz beim Verbinden die Ports des Geräts ab und nimmt HTTP, wenn es eingeschaltet ist, sonst HTTPS (ohne Zertifikatsprüfung). Dafür braucht der Benutzer des Splitters das Recht „service“; sonst gilt HTTP auf Port 80. Ob Symcon einen MJPEG-Stream über HTTPS mit dem Zertifikat des Geräts annimmt, liegt außerhalb des Moduls.
- Eigene Kachel (instanzspezifische Darstellung) mit dem Stream und PTZ-Steuerung (Steuerkreuz, Zoom, Preset-Tasten).
- PTZ-Befehle (nach Bosch-Dokumentation). PTZ gilt als vorhanden, wenn das Gerät für den Videokanal einen PTZ-Controller meldet (Kamera mit eingebautem PTZ) oder eine serielle Schnittstelle des Geräts auf ein PTZ-Protokoll eingestellt ist (Encoder mit externem Kopf, nicht „Transparent“ oder „Terminal“). Die Schnittstelle gilt dann für alle Videokanäle: Der Encoder spricht den Kopf jedes Kanals über die eingestellte Kamera-ID an (erster Videoeingang = Kamera-ID, jeder weitere Eingang eine ID höher). Ist beides nicht der Fall, zeigt das Formular statt der PTZ-Optionen einen Hinweis, die eigene Kachel nur den Stream, und die PTZ-Befehle melden „Diese Kamera hat kein PTZ.“

## 2. Voraussetzungen

- Symcon 9.0 oder höher
- Bosch Video IP Gerät (Kamera, Encoder, Decoder, VRM) mit RCP+

## 3. Software-Installation

Die Library „BOSCH Video Library“ wird über den Module Store installiert.  

## 4. Einrichten der Instanzen in Symcon

Die Instanz wird am einfachsten über den [RCP Plus Konfigurator](../BVIPConfigurator/README.md) angelegt. Bei der manuellen Einrichtung ist sie im Dialog „Instanz hinzufügen“ unter dem Hersteller „BOSCH“ zu finden und wird mit einem [RCP Plus Splitter](../BVIPSplitter/README.md) verbunden.

![Config](imgs/config.png)  

| Eigenschaft | Name | Typ | Standardwert | Beschreibung |
| :---------- | :--- | :-- | :----------- | :----------- |
| Instanz automatisch umbenennen | Rename | boolean | false | Übernimmt beim Verbinden den im Gerät hinterlegten Namen des Videokanals als Namen der Instanz |
| Videokanal | Line | integer | 1 | Videokanal des Geräts (1 bis Anzahl der Videoeingänge); die Auswahl zeigt die Namen der Kanäle |
| Medienobjekt anlegen (RTSP) | RTSP | boolean | true | Medienobjekt für den RTSP-Stream; abwählen löscht das Medienobjekt |
| Stream | Stream | integer | 1 | Stream des Geräts (`1` oder `2`) |
| Medienobjekt anlegen (MJPEG) | MJPEG | boolean | false | Medienobjekt für den MJPEG-Stream; abwählen löscht das Medienobjekt |
| Bildgröße | JPEGSize | string | XL | `S`, `M`, `L`, `XL` oder `720P` |
| Qualität | JPEGQuality | integer | 5 | `1` (beste) bis `32` (geringste) |
| Medienobjekt anlegen (Snapshot) | Snapshot | boolean | false | Bild-Medienobjekt für den Snapshot (JPEG); abwählen löscht das Medienobjekt |
| Bildgröße (Snapshot) | SnapshotSize | string | XL | `S`, `M`, `L`, `XL` oder `720P` |
| Qualität (Snapshot) | SnapshotQuality | integer | 5 | `1` (beste) bis `32` (geringste) |
| Intervall | SnapshotInterval | integer | 0 | Neues Bild alle x Sekunden; `0` = nur per Skript bzw. Schaltfläche „Bild aktualisieren“ |
| Cache im Arbeitsspeicher verwenden | SnapshotCaching | boolean | true | Hält das Bild im Arbeitsspeicher statt es bei jedem Bild auf den Datenträger zu schreiben; auf einer SymBox oder auf SD-/SSD-Speicher nicht abschalten |
| Invertiere Schwenken | InvertPan | boolean | false | Popup „Schwenk/Neige/Zoom“: kehrt die Richtung um; gilt für alle PTZ-Befehle (Kachel, Formular, Skripte) |
| Invertiere Neigen | InvertTilt | boolean | false | wie oben, für Neigen |
| Invertiere Zoom | InvertZoom | boolean | false | wie oben, für Zoom |
| Breite Schwenk/Neige-Element | PanTiltWidth | integer | 100 | in Pixel (20–400), nur für die instanzspezifische Darstellung |
| Höhe Schwenk/Neige-Element | PanTiltHeight | integer | 100 | in Pixel (20–400), nur für die instanzspezifische Darstellung |
| Deckkraft Schwenk/Neige-Element | PanTiltOpacity | integer | 60 | in Prozent (10–100), nur für die instanzspezifische Darstellung |
| Breite Zoom-Element | ZoomWidth | integer | 50 | in Pixel (20–400), nur für die instanzspezifische Darstellung |
| Höhe Zoom-Element | ZoomHeight | integer | 100 | in Pixel (20–400), nur für die instanzspezifische Darstellung |
| Deckkraft Zoom-Element | ZoomOpacity | integer | 60 | in Prozent (10–100), nur für die instanzspezifische Darstellung |
| Preset-Tasten | TilePresets | integer | 0 | Anzahl der Tasten für die Presets 1 bis n (`0` = keine), nur für die instanzspezifische Darstellung |
| Schwenkgeschwindigkeit | SpeedPan | integer | 8 | Geschwindigkeit der Bedienung in der Kachel (1–15) |
| Neigegeschwindigkeit | SpeedTilt | integer | 8 | Geschwindigkeit der Bedienung in der Kachel (1–15) |
| Zoomgeschwindigkeit | SpeedZoom | integer | 7 | Geschwindigkeit der Bedienung in der Kachel (1–7) |

Beispiel für das Ändern einer Eigenschaft per Skript:

```php
IPS_SetProperty(12345, 'Rename', true);
IPS_ApplyChanges(12345);
```

## 5. Statusvariablen

**Medienobjekte:**

| Ident | Name | Typ | Beschreibung |
| :---- | :--- | :-- | :----------- |
| RTSP | Stream (RTSP) | Medienobjekt (Stream) | RTSP-Stream des Videokanals |
| MJPEG | Stream (MJPEG) | Medienobjekt (Stream) | MJPEG-Stream des Videokanals |
| SNAPSHOT | Snapshot | Medienobjekt (Bild) | Letzter Snapshot (JPEG) des Videokanals |

## 6. Visualisierung

### Kachel Visualisierung

Die Darstellung der Kachel wird in der Kachel-Visualisierung gewählt: „Einzelnes Element“ und „Liste“ zeigen die Medienobjekte, die „Instanzspezifische Darstellung“ zeigt den Stream des RTSP-Medienobjekts (ohne RTSP das MJPEG-Medienobjekt) mit Zoom und Steuerkreuz über dem Bild: Gedrückt halten bewegt die Kamera, Loslassen stoppt sie. Der Stream läuft über Symcon, die Zugangsdaten erreichen den Browser nicht. Ab Symcon 9.1 zeigt auch die maximierte Kachel Stream und PTZ-Steuerung, davor nur die Kachel im Raster.

Die Kachel übernimmt Farben und helles bzw. dunkles Design der Kachel-Visualisierung und passt sich der Größe an:

| Größe im Raster | Inhalt |
| :-------------- | :----- |
| 1 × 1 | nur das Bild (Ausschnitt) |
| ab 2 × 2 | ganzes Bild mit Zoom und Steuerkreuz |
| ab 3 × 2 | zusätzlich die Preset-Tasten unten links (bei vielen Tasten seitlich scrollbar) |

![Kachel 1 × 1](imgs/tile_instance_1x1.png)  
![Kachel 3 × 2](imgs/tile_instance_3x2.png)  
![Kachel 7 × 4](imgs/tile_instance_7x4.png)  

Die Bilder zeigen die Rastergrößen 1 × 1, 3 × 2 und 7 × 4 an einem Encoder ohne angeschlossene Kamera und ohne Preset-Tasten.

Ohne Verbindung zum Gerät ist die Steuerung abgeblendet. Lässt sich der Stream nicht laden, zeigt die Kachel „Kein Videobild“ und die Schaltfläche „Neu laden“.

> [!NOTE]
> Die PTZ-Bedienung ist nach der Bosch-Dokumentation umgesetzt. Geprüft wurde sie an einem Encoder mit seriellem PTZ-Protokoll, aber ohne angeschlossenen Kopf: Das Gerät nimmt die Befehle an, die Bedienung in der Kachel (Raster und maximiert) funktioniert, die Bewegung eines Kopfes ist ungetestet.

### WebFront Visualisierung

Im klassischen WebFront wird das MJPEG-Medienobjekt angezeigt; die eigene Kachel steht dort nicht zur Verfügung.

## 7. PHP-Befehlsreferenz

Alle Befehle liefern `true` bei Erfolg. Bei einem Fehler erzeugen sie eine Warnung mit der Ursache und liefern `false`; das gilt auch für ungültige Werte von Parametern.

```php
bool BVIP_RequestState(integer $InstanzID);
```

Aktualisiert die Adressen der Medienobjekte und legt gewählte bei Bedarf an.

```php
BVIP_RequestState(12345);
```

---

```php
bool BVIP_UpdateImage(integer $InstanzID);
```

Lädt einen Snapshot (JPEG) des Videokanals in das Bild-Medienobjekt. Voraussetzung ist „Medienobjekt anlegen (Snapshot)“.

```php
BVIP_UpdateImage(12345);
```

---

```php
bool BVIP_PTZMove(integer $InstanzID, integer $Pan, integer $Tilt, integer $Zoom);
```

Startet eine kontinuierliche Bewegung, bis ein neuer Befehl oder `BVIP_PTZStop` folgt.  
`$Pan`: `-15` (links) bis `15` (rechts), `$Tilt`: `-15` (runter) bis `15` (hoch), `$Zoom`: `-7` (weit) bis `7` (nah); `0` = Achse steht.

```php
BVIP_PTZMove(12345, -8, 0, 0); // mit mittlerer Geschwindigkeit nach links
```

---

```php
bool BVIP_PTZStop(integer $InstanzID);
```

Stoppt alle Bewegungen.

```php
BVIP_PTZStop(12345);
```

---

```php
bool BVIP_PTZGotoPreset(integer $InstanzID, integer $Preset);
```

Fährt das Preset `$Preset` (1–99) an.

```php
BVIP_PTZGotoPreset(12345, 1);
```

---

```php
bool BVIP_PTZSetPreset(integer $InstanzID, integer $Preset);
```

Speichert die aktuelle Position als Preset `$Preset` (1–99).

```php
BVIP_PTZSetPreset(12345, 1);
```

---

```php
bool BVIP_RequestName(integer $InstanzID);
```

Übernimmt den im Gerät hinterlegten Namen des Videokanals als Namen der Instanz.

```php
BVIP_RequestName(12345);
```

---

```php
bool BVIP_SetName(integer $InstanzID, string $Name, string $Ident);
```

Schreibt `$Name` als Namen des Videokanals in das Gerät. `$Ident` hat hier keine Bedeutung (leerer Text). Ist „Instanz automatisch umbenennen“ aktiv, erhält auch die Instanz diesen Namen.

```php
BVIP_SetName(12345, 'Haustür', '');
```

---

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**

Diese Instanz hat keine bedienbaren Statusvariablen.

## 9. Anhang

### 1. Changelog

Siehe [Changelog der Library](../README.md#2-changelog).

### 2. Spenden

Schenkungen als Unterstützung für den Autor werden hier akzeptiert:  

[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://paypal.me/Nall4chan)  

[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](https://www.amazon.de/hz/wishlist/ls/YU4AI9AQT9F?ref_=wl_share)

## 10. Lizenz

[Custom NC-SA](../LICENSE)
