[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FBVIP%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/145136)
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)  
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FBVIP%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v81-v90-q1-2026/)
[![Check Style](https://github.com/Nall-chan/BVIP/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/BVIP/actions) [![Run Tests](https://github.com/Nall-chan/BVIP/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/BVIP/actions)  

# RCP Plus Splitter <!-- omit in toc -->

Verbindung zu einem Bosch Video IP Gerät per RCP+.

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

- Anmeldung am Gerät und Empfang der Ereignisse (Alarme, Eingänge, Relais, Videoanalyse …).
- Protokoll RCP+ (TCP-Port 1756) oder RCP+ über den Webserver des Geräts (HTTP bzw. HTTPS), z. B. wenn der RCP+ Port abgeschaltet oder durch eine Firewall gesperrt ist.
- Liest Firmware und Fähigkeiten des Geräts (Videokanäle, serielle Ports, Ein- und Ausgänge) für Konfigurator und Geräte-Instanzen.

## 2. Voraussetzungen

- Symcon 9.0 oder höher
- Bosch Video IP Gerät (Kamera, Encoder, Decoder, VRM) mit RCP+

## 3. Software-Installation

Die Library „BOSCH Video Library“ wird über den Module Store installiert.  

## 4. Einrichten der Instanzen in Symcon

Der Splitter wird am einfachsten über die [RCP Plus Discovery](../BVIPDiscovery/README.md) zusammen mit Konfigurator und Client Socket angelegt.  
Die Schaltfläche **I/O-Instanz öffnen** öffnet den übergeordneten Client Socket. Dort werden die Adresse (Host) des Geräts und „Aktiv“ eingestellt. Port und TLS-Einstellungen des Client Socket verwaltet der Splitter: Er setzt sie beim Übernehmen passend zum Protokoll.

![Config](imgs/config.png)  

| Eigenschaft | Name | Typ | Standardwert | Beschreibung |
| :---------- | :--- | :-- | :----------- | :----------- |
| Protokoll | Transport | integer | 0 | `0` = RCP+ (TCP-Port 1756), `1` = HTTP, `2` = HTTPS |
| Port | Port | integer | 0 | `0` = Standard des Protokolls (1756, 80 bzw. 443), sonst der verwendete Port (1–65535), z. B. 8080 |
| Benutzer | User | string | service | Benutzer am Gerät (Bereich „Zugangsdaten“). Standardbenutzer: `service`, `user`, `live`. Ohne Leerzeichen, `:` und `+` |
| Passwort | Password | string |  | Passwort des Benutzers |

Beispiel für das Ändern einer Eigenschaft per Skript:

```php
IPS_SetProperty(12345, 'Transport', 2); // HTTPS
IPS_ApplyChanges(12345);
```

> [!NOTE]
> Die Geräte nutzen Zertifikate der „Bosch ST Root CA“, die in keinem öffentlichen Zertifikatsspeicher enthalten ist. Die Zertifikatsprüfung wird deshalb in der I/O-Instanz (Client Socket, „Zertifikat prüfen“/„Hostnamen prüfen“) eingestellt; die Discovery legt sie ausgeschaltet an. Der Aufbau einer HTTPS-Verbindung kann bei manchen Geräten mehrere Sekunden dauern.

**Status der Instanz**

| Status | Bedeutung |
| :----: | :-------- |
| 102 | Verbunden und angemeldet |
| 104 | Verbindung geschlossen (Client Socket inaktiv) |
| 201 | Keine Verbindung: Adresse, Port oder Protokoll prüfen |
| 202 | Anmeldung vom Gerät abgelehnt: Benutzer und Passwort prüfen |
| 203 | Das Gerät hat die Verbindung bei der Anmeldung getrennt (typisch bei HTTP/HTTPS): Benutzer und Passwort prüfen |
| 204 | Nur mit eingeschränkten Rechten angemeldet: Bei `service`, `user` oder `live` mit falschem Passwort meldet das Gerät eine niedrigere Stufe, wenn diese kein Passwort hat |

## 5. Statusvariablen

Die Statusvariablen werden automatisch angelegt. `n` steht für die Nummer des Eingangs, Sensors bzw. der Schnittstelle. Neue Variablen erhalten den genannten Namen, vorhandene behalten ihren Namen.

| Ident | Name | Typ | Beschreibung |
| :---- | :--- | :-- | :----------- |
| Firmware | Firmware | string | Firmware des Geräts |
| Modul | Steckplatz | integer | Nur bei Geräten in einem Rahmen: Nummer des Steckplatzes |

## 6. Visualisierung

### Kachel Visualisierung

Die Instanz wird als Liste ihrer Statusvariablen bzw. Medienobjekte dargestellt.

### WebFront Visualisierung

Die Statusvariablen werden direkt angezeigt; es wird empfohlen, mit Links zu arbeiten.

## 7. PHP-Befehlsreferenz

Alle Befehle liefern `true` bei Erfolg. Bei einem Fehler erzeugen sie eine Warnung mit der Ursache und liefern `false`; das gilt auch für ungültige Werte von Parametern.

```php
bool BVIP_RefreshCapability(integer $InstanzID);
```

Liest Firmware, Steckplatz und Fähigkeiten des Geräts neu ein (geschieht automatisch bei jeder Verbindung).

```php
BVIP_RefreshCapability(12345);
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
