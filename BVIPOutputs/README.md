[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Version](https://img.shields.io/badge/Modul%20Version-3.10-blue.svg)]()
[![License](https://img.shields.io/badge/License-CC%20BY--NC--SA%204.0-green.svg)](https://creativecommons.org/licenses/by-nc-sa/4.0/)  
[![Version](https://img.shields.io/badge/Symcon%20Version-9.0%20%3E-green.svg)](https://www.symcon.de/de/service/dokumentation/)
[![Check Style](https://github.com/Nall-chan/BVIP/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/BVIP/actions) [![Run Tests](https://github.com/Nall-chan/BVIP/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/BVIP/actions)  

# BVIP Outputs <!-- omit in toc -->

Relaisausgänge des Geräts.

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

- Zeigt und schaltet die Relaisausgänge; Änderungen meldet das Gerät sofort.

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
| Variablen automatisch umbenennen | Rename | boolean | false | Übernimmt beim Verbinden die im Gerät hinterlegten Namen der Relais als Namen der Statusvariablen |

Beispiel für das Ändern einer Eigenschaft per Skript:

```php
IPS_SetProperty(12345, 'Rename', true);
IPS_ApplyChanges(12345);
```

## 5. Statusvariablen

Die Statusvariablen werden automatisch angelegt. `n` steht für die Nummer des Eingangs, Sensors bzw. der Schnittstelle. Neue Variablen erhalten den genannten Namen, vorhandene behalten ihren Namen.

| Ident | Name | Typ | Beschreibung |
| :---- | :--- | :-- | :----------- |
| RELAY_n | Relais n | boolean | Zustand des Relais n (schaltbar) |

## 6. Visualisierung

### Kachel Visualisierung

Die Instanz wird als Liste ihrer Statusvariablen bzw. Medienobjekte dargestellt.

### WebFront Visualisierung

Die Statusvariablen werden direkt angezeigt; es wird empfohlen, mit Links zu arbeiten.

## 7. PHP-Befehlsreferenz

Alle Befehle liefern `true` bei Erfolg. Bei einem Fehler erzeugen sie eine Warnung mit der Ursache und liefern `false`; das gilt auch für ungültige Werte von Parametern.

```php
bool BVIP_WriteBoolean(integer $InstanzID, string $Ident, bool $Value);
```

Schaltet das Relais `$Ident` (z. B. `RELAY_1`).

```php
BVIP_WriteBoolean(12345, 'RELAY_1', true);
```

---

```php
bool BVIP_RequestState(integer $InstanzID);
```

Liest den Zustand aller Relais.

```php
BVIP_RequestState(12345);
```

---

```php
bool BVIP_Scan(integer $InstanzID);
```

Ermittelt die Anzahl der Relais neu.

```php
BVIP_Scan(12345);
```

---

```php
bool BVIP_RequestName(integer $InstanzID);
```

Übernimmt die im Gerät hinterlegten Namen der Relais als Namen der Statusvariablen.

```php
BVIP_RequestName(12345);
```

---

```php
bool BVIP_SetName(integer $InstanzID, string $Name, string $Ident);
```

Schreibt `$Name` als Namen des Relais `$Ident` (z. B. `RELAY_1`) in das Gerät. Ist „Variablen automatisch umbenennen“ aktiv, erhält auch die Statusvariable diesen Namen.

```php
BVIP_SetName(12345, 'Licht', 'RELAY_1');
```

---

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**

## 9. Anhang

### 1. Changelog

Siehe [Changelog der Library](../README.md#2-changelog).

### 2. Spenden

Schenkungen als Unterstützung für den Autor werden hier akzeptiert:  

[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://paypal.me/Nall4chan)  

## 10. Lizenz

[CC BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/)
