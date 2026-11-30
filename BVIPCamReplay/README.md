[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Version](https://img.shields.io/badge/Modul%20Version-3.10-blue.svg)]()
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)  
[![Version](https://img.shields.io/badge/Symcon%20Version-9.0%20%3E-green.svg)](https://www.symcon.de/de/service/dokumentation/)
[![Check Style](https://github.com/Nall-chan/BVIP/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/BVIP/actions) [![Run Tests](https://github.com/Nall-chan/BVIP/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/BVIP/actions)  

# RCP Plus Kamera Aufzeichnung <!-- omit in toc -->

Zustand und Schalter der Aufzeichnung eines Videokanals sowie Wiedergabe als RTSP-Medienobjekt (ab Firmware 5.7).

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

- Zustand der Aufnahme (aus, keine Aufnahme, Bereitschaft, vor/während/nach Alarm) und Auslöser; Änderungen meldet das Gerät sofort.
- Aufnahme ein- und ausschalten (Aufnahme-Manager des Geräts). Zeichnet ein VRM auf, steuert dieser die Aufnahme ebenfalls.
- Medienobjekt mit der Wiedergabe der Aufzeichnung eines Videokanals; die Statusvariable „Steuerung“ wählt Richtung und Geschwindigkeit.
- „Aufzeichnung 1“ bzw. „Aufzeichnung 2“ wählt die primäre bzw. sekundäre Aufzeichnung für Zustand, Schalter und Wiedergabe.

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
| Aufzeichnung | Recording | integer | 1 | Aufzeichnung `1` oder `2` |
| Automatisch abspielen | Autoplay | boolean | true | Startet die Wiedergabe beim Übernehmen der Konfiguration |

Beispiel für das Ändern einer Eigenschaft per Skript:

```php
IPS_SetProperty(12345, 'Rename', true);
IPS_ApplyChanges(12345);
```

## 5. Statusvariablen

Die Statusvariablen werden automatisch angelegt. `n` steht für die Nummer des Eingangs, Sensors bzw. der Schnittstelle. Neue Variablen erhalten den genannten Namen, vorhandene behalten ihren Namen.

| Ident | Name | Typ | Beschreibung |
| :---- | :--- | :-- | :----------- |
| CONTROL | Steuerung | integer | Wiedergabe: `-16` bis `-1` rückwärts, `0` Pause, `1` bis `16` vorwärts (Geschwindigkeit) |
| REC_STATE | Aufnahmezustand | integer | `0` aus, `1` keine Aufnahme, `2` Bereitschaft, `3` Aufnahme vor Alarm, `4` Alarmaufnahme, `5` Aufnahme nach Alarm |
| REC_TRIGGER | Auslöser der Aufnahme | string | Aktive Auslöser (Eingang, Bewegung, Videoverlust, virtueller Alarm), sonst `-` |
| RECORDING | Aufzeichnung | boolean | Aufnahme ein/aus, schaltbar |

**Medienobjekte:**

| Ident | Name | Typ | Beschreibung |
| :---- | :--- | :-- | :----------- |
| STREAM | Wiedergabe | Medienobjekt (Stream) | RTSP-Stream der Aufzeichnung |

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

Setzt die Adresse des Medienobjekts für die aktuelle Geschwindigkeit.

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
bool BVIP_SetRecording(integer $InstanzID, boolean $Value);
```

Schaltet die Aufnahme der gewählten Aufzeichnung ein (`true`) oder aus (`false`).

```php
BVIP_SetRecording(12345, true);
```

---

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**

Bedienbar sind die Steuerung der Wiedergabe (`CONTROL`) und die Aufzeichnung (`RECORDING`).

## 9. Anhang

### 1. Changelog

Siehe [Changelog der Library](../README.md#2-changelog).

### 2. Spenden

Schenkungen als Unterstützung für den Autor werden hier akzeptiert:  

[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://paypal.me/Nall4chan)  

[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](https://www.amazon.de/hz/wishlist/ls/YU4AI9AQT9F?ref_=wl_share)

## 10. Lizenz

[Custom NC-SA](../LICENSE)
