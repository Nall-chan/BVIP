[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FBVIP%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/145136)
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)  
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FBVIP%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v81-v90-q1-2026/)
[![Check Style](https://github.com/Nall-chan/BVIP/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/BVIP/actions) [![Run Tests](https://github.com/Nall-chan/BVIP/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/BVIP/actions)  

# RCP Plus Konfigurator <!-- omit in toc -->

Legt die Instanzen eines Bosch Video IP Geräts an.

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

- Listet je nach Fähigkeiten des Geräts die möglichen Instanzen: Kamera-Ereignisse, Kamerabilder und Videoanalyse je Videokanal, serielle Ports, Eingänge, Relais, virtuelle Eingänge und Health.
- Neue Instanzen werden mit dem Splitter dieses Konfigurators verbunden.

## 2. Voraussetzungen

- Symcon 9.0 oder höher
- Bosch Video IP Gerät (Kamera, Encoder, Decoder, VRM) mit RCP+

## 3. Software-Installation

Die Library „BOSCH Video Library“ wird über den Module Store installiert.  

## 4. Einrichten der Instanzen in Symcon

Der Konfigurator wird am einfachsten über die [RCP Plus Discovery](../BVIPDiscovery/README.md) angelegt. Er benötigt einen aktiven [RCP Plus Splitter](../BVIPSplitter/README.md); ohne Verbindung zeigt das Formular einen Hinweis.

![Config](imgs/config.png)  

Geräte, die auf die Suche nicht antworten (z. B. in einem anderen Netz), werden von Hand eingerichtet:

1. Über „Instanz hinzufügen“ einen **RCP Plus Konfigurator** anlegen. Symcon legt dabei einen neuen RCP Plus Splitter und einen Client Socket mit an.
2. Im [RCP Plus Splitter](../BVIPSplitter/README.md) Protokoll, Port und Zugangsdaten einstellen.
3. Im Client Socket (Schaltfläche „I/O-Instanz öffnen“ im Splitter) die Adresse des Geräts eintragen und „Aktiv“ einschalten.
4. Danach zeigt der Konfigurator die Instanzen des Geräts.

Die Instanz hat keine Eigenschaften.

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
