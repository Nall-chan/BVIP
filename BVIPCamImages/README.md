[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Version](https://img.shields.io/badge/Modul%20Version-3.00-blue.svg)]()
[![License](https://img.shields.io/badge/License-CC%20BY--NC--SA%204.0-green.svg)](https://creativecommons.org/licenses/by-nc-sa/4.0/)  
[![Version](https://img.shields.io/badge/Symcon%20Version-5.1%20%3E-green.svg)](https://www.symcon.de/forum/threads/30857-IP-Symcon-5-1-%28Stable%29-Changelog)
[![Check Style](https://github.com/Nall-chan/BVIP/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/BVIP/actions) [![Run Tests](https://github.com/Nall-chan/BVIP/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/BVIP/actions)  

# BVIP Camera Images <!-- omit in toc -->
**todo**  

## Dokumentation <!-- omit in toc -->

**Inhaltsverzeichnis**

- [1. Funktionsumfang](#1-funktionsumfang)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Installation](#3-installation)
- [4. Einrichten der Instanzen in IP-Symcon](#4-einrichten-der-instanzen-in-ip-symcon)
- [5. Statusvariablen und Profile](#5-statusvariablen-und-profile)
- [6. WebFront](#6-webfront)
- [7. PHP-Befehlsreferenz](#7-php-befehlsreferenz)
- [8. Anhang](#8-anhang)
- [9. Lizenz](#9-lizenz)
## 1. Funktionsumfang


## 2. Voraussetzungen

 - IPS 5.1 oder höher

## 3. Installation

**IPS 5.1:**  
   Bei privater Nutzung:
     Über den 'Module-Store' in IPS.  
   **Bei kommerzieller Nutzung (z.B. als Errichter oder Integrator) wenden Sie sich bitte an den Autor.**  

## 4. Einrichten der Instanzen in IP-Symcon

Eine einfache Einrichtung ist über den Konfigurator [BVIP Konfigurator](../../BVIPConfigurator/readme.md) möglich.  
Bei der manuellen Einrichtung ist die Instanz im Dialog 'Instanz hinzufügen' unter dem Hersteller 'BOSCH' zu finden.  
![Instanz hinzufügen](imgs/add.png)  

**Konfigurationsseite:**  
![Instanz hinzufügen](imgs/conf.png)  

| Name  | Eigenschaft |  Typ  | Standardwert | Funktion |
| :---: | :---------: | :---: | :----------: | :------: |


## 5. Statusvariablen und Profile

Folgende Statusvariablen werden automatisch angelegt.  
**Statusvariablen allgemein:**  

| Name  |  Typ  | Ident | Beschreibung |
| :---: | :---: | :---: | :----------: |

**Profile**:

| Name  |  Typ  | verwendet von Statusvariablen |
| :---: | :---: | :---------------------------: |


## 6. Visualisierung

### Kachel Visualisierung

Mit „Eigene Kachel mit dem Stream anzeigen“ (Standard) zeigt die Instanz in der Kachel-Visualisierung den Stream des RTSP-Medienobjekts an (ohne RTSP das MJPEG-Medienobjekt). Der Stream läuft über Symcon, die Zugangsdaten erreichen den Browser nicht.  
Mit „PTZ-Bedienung in der Kachel“ liegen Zoom und Steuerkreuz über dem Bild: Gedrückt halten bewegt die Kamera, Loslassen stoppt sie. Optional zeigt die Kachel Tasten für die Presets 1 bis n.

> [!NOTE]
> Die PTZ-Bedienung ist mangels PTZ-Testgerät ungetestet.

### WebFront Visualisierung

Im klassischen WebFront wird das MJPEG-Medienobjekt angezeigt; die Kachel steht dort nicht zur Verfügung.  
![WebFront Beispiel](imgs/wf1.png)  


## 7. PHP-Befehlsreferenz

Für alle Befehle gilt:  
Tritt ein Fehler auf, wird eine Warnung erzeugt.  
Dies gilt auch wenn ein übergebender Wert für einen Parameter nicht gültig ist, oder außerhalb seines zulässigen Bereiches liegt.  

```php
bool BVIP_RequestState(integer $InstanzID);
```

Aktualisiert die Adressen der Medienobjekte (legt gewählte Medienobjekte bei Bedarf an).

---

### PTZ

> [!NOTE]
> Die PTZ-Befehle sind nach der Bosch-Dokumentation (BICOM, PTZ-Server) umgesetzt und mangels PTZ-Testgerät ungetestet. Kameras ohne PTZ nehmen die Befehle an, ohne sich zu bewegen.

```php
bool BVIP_PTZMove(integer $InstanzID, integer $Pan, integer $Tilt, integer $Zoom);
```

Startet eine kontinuierliche Bewegung, bis ein neuer Befehl oder `BVIP_PTZStop` folgt.  
`$Pan`: `-15` (links, schnell) bis `15` (rechts, schnell), `0` = Achse steht.  
`$Tilt`: `-15` (runter) bis `15` (hoch), `0` = Achse steht.  
`$Zoom`: `-7` (weit) bis `7` (nah), `0` = kein Zoom.

```php
BVIP_PTZMove(12345, -8, 0, 0); // mit mittlerer Geschwindigkeit nach links schwenken
```

```php
bool BVIP_PTZStop(integer $InstanzID);
```

Stoppt alle Bewegungen.

```php
bool BVIP_PTZGotoPreset(integer $InstanzID, integer $Preset);
bool BVIP_PTZSetPreset(integer $InstanzID, integer $Preset);
```

Fährt das Preset `$Preset` (1–99) an bzw. speichert die aktuelle Position unter dieser Nummer.

---


## 8. Anhang

**Changelog:**  

Version 3.0:  
 - Release für IPS 5.1 und den Module-Store  
 
Version 2.0:  
 - Komplett überarbeitete Version für IPS 4.3 und höher  

Version 1.0:  
 - Erstes offizielles Release  

## 9. Lizenz

  IPS-Modul:  
  [CC BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/)  
