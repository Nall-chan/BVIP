[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Version](https://img.shields.io/badge/Modul%20Version-3.10-blue.svg)]()
[![License](https://img.shields.io/badge/License-CC%20BY--NC--SA%204.0-green.svg)](https://creativecommons.org/licenses/by-nc-sa/4.0/)  
[![Version](https://img.shields.io/badge/Symcon%20Version-9.0%20%3E-green.svg)](https://www.symcon.de/de/service/dokumentation/)
[![Check Style](https://github.com/Nall-chan/BVIP/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/BVIP/actions) [![Run Tests](https://github.com/Nall-chan/BVIP/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/BVIP/actions)  

# BVIP VidProc <!-- omit in toc -->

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

- Zeigt die Alarme der Videoanalyse als Statusvariablen; Änderungen meldet das Gerät sofort.

## 2. Voraussetzungen

- Symcon 9.0 oder höher
- Bosch Video IP Gerät (Kamera, Encoder, Decoder, VRM) mit RCP+

## 3. Software-Installation

Die Library „BOSCH Video Library“ wird über den Module Store installiert.  
**Bei kommerzieller Nutzung (z.B. als Errichter oder Integrator) wenden Sie sich bitte an den Autor.**

## 4. Einrichten der Instanzen in Symcon

Die Instanz wird am einfachsten über den [BVIP Konfigurator](../BVIPConfigurator/README.md) angelegt. Bei der manuellen Einrichtung ist sie im Dialog „Instanz hinzufügen“ unter dem Hersteller „BOSCH“ zu finden und wird mit einem [BVIP Splitter](../BVIPSplitter/README.md) verbunden.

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
| SIGNAL_TOO_NOISY | Signal zu verrauscht | boolean | Bild zu verrauscht |
| SIGNAL_TOO_BLURRY | Signal zu unscharf | boolean | Bild zu unscharf |
| SIGNAL_LOSS | Signalverlust | boolean | Kein Videosignal |
| REFERENCE_IMAGE_FAILED | Referenzbildprüfung fehlgeschlagen | boolean | Das Bild weicht vom Referenzbild ab |
| INVALID_CONFIGURATION | Ungültige Konfiguration | boolean | Die Videoanalyse ist ungültig konfiguriert |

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

Liest die Alarme der Videoanalyse vom Gerät.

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

## 10. Lizenz

[CC BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/)
