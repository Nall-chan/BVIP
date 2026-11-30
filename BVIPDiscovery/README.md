[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Version](https://img.shields.io/badge/Modul%20Version-3.10-blue.svg)]()
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)  
[![Version](https://img.shields.io/badge/Symcon%20Version-9.0%20%3E-green.svg)](https://www.symcon.de/de/service/dokumentation/)
[![Check Style](https://github.com/Nall-chan/BVIP/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/BVIP/actions) [![Run Tests](https://github.com/Nall-chan/BVIP/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/BVIP/actions)  

# RCP Plus Discovery <!-- omit in toc -->

Sucht Bosch Video IP Geräte im Netzwerk.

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

- Findet die Geräte per Broadcast (UDP-Port 1757) in allen lokalen Netzen (alle Netzwerkschnittstellen gleichzeitig). Die Liste steht nach ca. 2,5 Sekunden bereit.
- Zeigt die erreichbaren Protokolle mit den vom Gerät gemeldeten Ports (RCP+, HTTP, HTTPS).
- Legt je Gerät Konfigurator, Splitter und Client Socket an; bei mehreren möglichen Protokollen wird beim Anlegen gewählt.

## 2. Voraussetzungen

- Symcon 9.0 oder höher
- Bosch Video IP Gerät (Kamera, Encoder, Decoder, VRM) mit RCP+

## 3. Software-Installation

Die Library „BOSCH Video Library“ wird über den Module Store installiert.  

## 4. Einrichten der Instanzen in Symcon

Die Instanz ist im Dialog „Instanz hinzufügen“ unter dem Hersteller „BOSCH“ zu finden. Die Geräte erscheinen auch in der Gerätesuche der Konsole.

![Config](imgs/config.png)  

| Eigenschaft | Name | Typ | Standardwert | Beschreibung |
| :---------- | :--- | :-- | :----------- | :----------- |
| Benutzer | User | string | service | Benutzer für neu angelegte Splitter. Standardbenutzer: `service`, `user`, `live`. Ohne Leerzeichen, `:` und `+` |
| Passwort | Password | string |  | Passwort für neu angelegte Splitter |

Beispiel für das Ändern einer Eigenschaft per Skript:

```php
IPS_SetProperty(12345, 'User', 'service');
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
