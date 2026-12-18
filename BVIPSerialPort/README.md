[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FBVIP%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/145136)
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)  
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FBVIP%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v81-v90-q1-2026/)
[![Check Style](https://github.com/Nall-chan/BVIP/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/BVIP/actions) [![Run Tests](https://github.com/Nall-chan/BVIP/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/BVIP/actions)  

# RCP Plus Serielle Schnittstelle <!-- omit in toc -->

Serielle Schnittstelle des Geräts als I/O für andere Instanzen.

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

- Stellt eine serielle Schnittstelle des Geräts (transparente Daten) als I/O bereit, z. B. für Module, die einen Serial Port erwarten.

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
| Port | Number | integer | 1 | Nummer der seriellen Schnittstelle (COM1 …) |
| Baudrate | Speed | integer | 9600 | 300, 600, 1200, 2400, 4800, 9600 oder 19200 |
| Datenbits | Bits | integer | 8 | 7 oder 8 |
| Stoppbits | StopBits | integer | 1 | 1 oder 2 |
| Parität | Par | integer | 0 | `0` = keine, `1` = gerade, `2` = ungerade |
| Modus | Mode | integer | 1 | `1` = RS232, `2` = RS422/RS485 |
| Duplex | HalfDuplex | integer | 0 | `0` = voll, `2` = halb |

Beispiel für das Ändern einer Eigenschaft per Skript:

```php
IPS_SetProperty(12345, 'Number', 1);
IPS_ApplyChanges(12345);
```

## 5. Statusvariablen

Die Instanz legt keine Statusvariablen an.

## 6. Visualisierung

### Kachel Visualisierung

Die Instanz hat keine eigene Darstellung.

### WebFront Visualisierung

Die Instanz hat keine eigene Darstellung.

## 7. PHP-Befehlsreferenz

Die Instanz hat keine eigenen Befehle.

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
