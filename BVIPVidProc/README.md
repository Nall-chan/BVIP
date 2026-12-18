[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FBVIP%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/145136)
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)  
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FBVIP%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v81-v90-q1-2026/)
[![Check Style](https://github.com/Nall-chan/BVIP/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/BVIP/actions) [![Run Tests](https://github.com/Nall-chan/BVIP/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/BVIP/actions)  

# RCP Plus Videoanalyse <!-- omit in toc -->

Alarme der Videoanalyse (VCA) eines Videokanals.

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

- Zeigt die Alarme der Videoanalyse (VCA) als Statusvariablen; Änderungen meldet das Gerät sofort.
- Je VCA-Task (Regel, z. B. Linienüberschreitung, Objekt im Feld) eine Alarm-Variable mit dem im Gerät hinterlegten Namen.
- Aktives VCA-Profil, schaltbarer VCA-Modus (aus, stilles VCA, Profil, Zeitplan, Skript) und Zustand der VCA-Engine.
- Zähler der Videoanalyse (IVA-Zähler) mit Name und Wert.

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

Beispiel für das Ändern einer Eigenschaft per Skript:

```php
IPS_SetProperty(12345, 'Rename', true);
IPS_ApplyChanges(12345);
```

## 5. Statusvariablen

Die Statusvariablen werden automatisch angelegt. `n` steht für die Nummer des Eingangs, Sensors bzw. der Schnittstelle. Neue Variablen erhalten den genannten Namen, vorhandene behalten ihren Namen.

| Ident | Name | Typ | Beschreibung |
| :---- | :--- | :-- | :----------- |
| MOTION | Bewegung | boolean | Bewegung erkannt |
| GLOBAL_CHANGE | Globale Änderung | boolean | Großflächige Änderung des Bildes |
| SIGNAL_TOO_BRIGHT | Signal zu hell | boolean | Bild zu hell |
| SIGNAL_TOO_DARK | Signal zu dunkel | boolean | Bild zu dunkel |
| SIGNAL_TOO_BLURRY | Signal zu unscharf | boolean | Bild zu unscharf |
| SIGNAL_LOSS | Signalverlust | boolean | Kein Videosignal |
| REFERENCE_IMAGE_FAILED | Referenzbildprüfung fehlgeschlagen | boolean | Das Bild weicht vom Referenzbild ab |
| INVALID_CONFIGURATION | Ungültige Konfiguration | boolean | Die Videoanalyse ist ungültig konfiguriert |
| FLAME | Flamme erkannt | boolean | Flammenerkennung; wird beim ersten Alarm angelegt |
| SMOKE | Rauch erkannt | boolean | Raucherkennung; wird beim ersten Alarm angelegt |
| ORIENTATION_CHANGED | Ausrichtung geändert | boolean | Die Kamera wurde bewegt; wird beim ersten Alarm angelegt |
| TASK_n | Name des Tasks im Gerät (sonst VCA-Task n) | boolean | Alarm des VCA-Tasks mit der Id `n` (1–16) |
| PROFILE | Aktives VCA-Profil | integer | Nummer des Profils, das den letzten Alarm ausgewertet hat |
| VCA_MODE | VCA-Modus | integer | Aus (253), stilles VCA (0), Profil 1–n, Zeitplan (254), Alarm-Task-Skript (255); schaltbar |
| VCA_RUNNING | VCA läuft | boolean | `false`, wenn die CPU-Leistung für die Videoanalyse nicht reicht |
| COUNTER_n | Name des Zählers im Gerät (sonst VCA-Zähler n) | integer | Wert des IVA-Zählers mit der Id `n` |

Die Variable „Signal zu verrauscht“ wird nicht mehr angelegt: Das Bit ist laut aktueller Bosch-Dokumentation reserviert. Eine vorhandene Variable bleibt erhalten.

## 6. Visualisierung

### Kachel Visualisierung

Die Instanz wird als Liste ihrer Statusvariablen bzw. Medienobjekte dargestellt.

### WebFront Visualisierung

Die Statusvariablen werden direkt angezeigt; es wird empfohlen, mit Links zu arbeiten.

## 7. PHP-Befehlsreferenz

Alle Befehle liefern `true` bei Erfolg. Bei einem Fehler erzeugen sie eine Warnung mit der Ursache und liefern `false`; das gilt auch für ungültige Werte von Parametern.

```php
bool BVIP_RequestState(integer $InstanzID);
```

Liest die Alarme der Videoanalyse vom Gerät, dazu die Namen der VCA-Tasks, die Zähler, den VCA-Modus und den Zustand der VCA-Engine (soweit das Gerät sie unterstützt).

```php
BVIP_RequestState(12345);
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

```php
bool BVIP_RequestVcaName(integer $InstanzID);
```

Liest die Namen der VCA-Tasks und legt fehlende Task-Variablen an.

```php
BVIP_RequestVcaName(12345);
```

---

```php
bool BVIP_SetVcaMode(integer $InstanzID, integer $Mode);
```

Setzt den VCA-Modus: `0` stilles VCA, `1` bis Anzahl der Profile = Profil, `253` aus, `254` Zeitplan, `255` Alarm-Task-Skript. Benötigt einen Benutzer mit Service-Rechten.

```php
BVIP_SetVcaMode(12345, 2); // Profil 2
```

---

```php
bool BVIP_ResetVcaCounters(integer $InstanzID);
```

Setzt alle Zähler der Videoanalyse zurück (nach Bosch-Dokumentation, mangels Gerät mit Zählern ungetestet).

```php
BVIP_ResetVcaCounters(12345);
```

---

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**

Bedienbar ist der VCA-Modus (`VCA_MODE`).

## 9. Anhang

### 1. Changelog

Siehe [Changelog der Library](../README.md#2-changelog).

### 2. Spenden

Schenkungen als Unterstützung für den Autor werden hier akzeptiert:  

[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://paypal.me/Nall4chan)  

[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](https://www.amazon.de/hz/wishlist/ls/YU4AI9AQT9F?ref_=wl_share)

## 10. Lizenz

[Custom NC-SA](../LICENSE)
