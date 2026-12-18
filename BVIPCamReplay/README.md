[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FBVIP%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/145136)
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)  
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FBVIP%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v81-v90-q1-2026/)
[![Check Style](https://github.com/Nall-chan/BVIP/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/BVIP/actions) [![Run Tests](https://github.com/Nall-chan/BVIP/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/BVIP/actions)  

# RCP Plus Kamera Aufzeichnung <!-- omit in toc -->

Zustand und Schalter der Aufzeichnung eines Videokanals.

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
- „Aufzeichnung 1“ bzw. „Aufzeichnung 2“ wählt die primäre bzw. sekundäre Aufzeichnung für Zustand und Schalter.
- Keine Wiedergabe: Symcon übernimmt eine geänderte Adresse des Streams (Geschwindigkeit) nicht, und ohne Sprung zu Datum/Uhrzeit oder Zeitstrahl brachte sie keinen Mehrwert.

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

Beispiel für das Ändern einer Eigenschaft per Skript:

```php
IPS_SetProperty(12345, 'Rename', true);
IPS_ApplyChanges(12345);
```

## 5. Statusvariablen

Die Statusvariablen werden automatisch angelegt. `n` steht für die Nummer des Eingangs, Sensors bzw. der Schnittstelle. Neue Variablen erhalten den genannten Namen, vorhandene behalten ihren Namen.

| Ident | Name | Typ | Beschreibung |
| :---- | :--- | :-- | :----------- |
| REC_STATE | Aufnahmezustand | integer | `0` aus, `1` keine Aufnahme, `2` Bereitschaft, `3` Aufnahme vor Alarm, `4` Alarmaufnahme, `5` Aufnahme nach Alarm |
| REC_TRIGGER | Auslöser der Aufnahme | string | Aktive Auslöser (Eingang, Bewegung, Videoverlust, virtueller Alarm), sonst `-` |
| RECORDING | Aufzeichnung | boolean | Aufnahme ein/aus, schaltbar |

> [!NOTE]
> Die Variable „Steuerung“ (`CONTROL`) und das Medienobjekt „Wiedergabe“ (`STREAM`) früherer Versionen werden nicht mehr verwendet. Die Instanz löscht sie nicht selbst; sie können manuell gelöscht werden. „Steuerung“ ist nicht mehr bedienbar.

## 6. Visualisierung

### Kachel Visualisierung

Die Instanz wird als Liste ihrer Statusvariablen dargestellt.

### WebFront Visualisierung

Die Statusvariablen werden direkt angezeigt; es wird empfohlen, mit Links zu arbeiten.

## 7. PHP-Befehlsreferenz

Alle Befehle liefern `true` bei Erfolg. Bei einem Fehler erzeugen sie eine Warnung mit der Ursache und liefern `false`; das gilt auch für ungültige Werte von Parametern.

```php
bool BVIP_RequestState(integer $InstanzID);
```

Liest Zustand, Auslöser und Schalter der Aufnahme.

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

Bedienbar ist die Aufzeichnung (`RECORDING`).

## 9. Anhang

### 1. Changelog

Siehe [Changelog der Library](../README.md#2-changelog).

### 2. Spenden

Schenkungen als Unterstützung für den Autor werden hier akzeptiert:  

[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://paypal.me/Nall4chan)  

[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](https://www.amazon.de/hz/wishlist/ls/YU4AI9AQT9F?ref_=wl_share)

## 10. Lizenz

[Custom NC-SA](../LICENSE)
