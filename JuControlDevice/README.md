# JuControlDevice
Instanz der Enthärtungsanlage.

### Inhaltsverzeichnis

1. [Funktionsumfang](#1-funktionsumfang)
2. [Voraussetzungen](#2-voraussetzungen)
3. [Software-Installation](#3-software-installation)
4. [Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
5. [Statusvariablen und Profile](#5-statusvariablen-und-profile)
6. [WebFront](#6-webfront)
7. [PHP-Befehlsreferenz](#7-php-befehlsreferenz)

### 1. Funktionsumfang

Stellt die Verbindung zur Judo Wasserenthärtungsanlage her. Die Verbindung läuft über die API des Herstellers (myjudo) mittels Benutzername und Passwort. Unterstützt werden folgende Gerätetypen:
* Judo i-soft SAFE+
* Judo i-soft K SAFE+
* Judo i-soft plus

Erprobt ist das Modul an einer i-soft SAFE+. Die i-soft K SAFE+ ist über Rückmeldungen eines Anwenders abgesichert. Die i-soft plus liefert einen anderen Datensatz und ist am wenigsten erprobt; für sie steht derzeit kein Testgerät zur Verfügung.

### 2. Voraussetzungen

- Symcon ab Version 7.0

### 3. Software-Installation

Über den Module Store das 'JuControlDevice'-Modul installieren.

### 4. Einrichten der Instanzen in Symcon

 Unter 'Instanz hinzufügen' kann das 'JuControlDevice'-Modul mithilfe des Schnellfilters gefunden werden.  
	- Weitere Informationen zum Hinzufügen von Instanzen in der [Dokumentation der Instanzen](https://www.symcon.de/service/dokumentation/konzepte/instanzen/#Instanz_hinzufügen)

__Konfigurationsseite__:

| Eigenschaft            | Bezeichnung     		    | Beschreibung                                                                                             |
|------------------------|-----------------------|----------------------------------------------------------------------------------------------------------|
| Username               | Benutzername        	 | Benutzername des myjudo-Accounts                                                                         |
| Password               | Passwort      		      | zugehöriges Benutzerpasswort                                                                             |
| DeviceType             | Gerätetyp		           | Auswahl des Gerätetyps (i-soft SAFE+, i-soft K SAFE+ oder i-soft plus)                                   |
| SerialNumber | Gerätenummer		     | Angabe der Gerätenummer. Falls keine Gerätenummer angegeben ist, wird das erste gefundene Gerät genommen |
| RefreshRate            | Refreshrate		         | Aktualisierungsintervall in Sekunden                                                                     |

### 5. Statusvariablen und Profile

Die Statusvariablen/Kategorien werden automatisch angelegt. Das Löschen einzelner kann zu Fehlfunktionen führen.

#### Statusvariablen

| Default Name		                 | Ident | Typ     	 | Beschreibung                    |
|--------------------------------|-------|-----------|---------------------------------|
| Geräte-ID		                    |       | String	   | Geräte-ID |
| Geräte-Typ		                   |       | String	   | Geräte-Typ |
| Status			                      |       | String	   | Aktueller Status |
| Seriennummer		                 |       | String	   | Seriennummer der Anlage |
| Ziel-Wasserhärte	              |       | Integer	  | Aktuell eingestellte Zielwasserhärte |
| Ist-Wasserhärte	               |       | Float		   | Wasserhärte eingangseitig (vom Versorger) |
| Füllstand Salz	                |       | Integer	  | Aktueller Füllstand des Salzbehälters in Prozent, bezogen auf 50 kg (i-soft SAFE+) bzw. 25 kg (i-soft K SAFE+), höchstens 100 % |
| Salzvorrat                     | saltLevel | Integer | Salzvorrat in kg. Schaltbar (nur i-soft SAFE+/K SAFE+): nach dem Nachfüllen den neuen Gesamtbestand eintragen (angezeigter Bestand plus nachgefüllte Menge, bei der i-soft SAFE+ bis 50 kg, bei der i-soft K SAFE+ bis 25 kg). Die Anlage kennt kein „Nachfüllen“, nur das Setzen des Bestands |
| Aktueller Durchfluss           |       | Integer	  | Aktueller Wasserdurchfluss |
| Batteriezustand Notstrommodul  |       | Integer	  | Zustand der Notstromversorgung |
| Aktive Wasserszene	            |       | Integer	  | Aktiver Wasserszene |
| SW-Version			                  |       | String	   | Sofware Version Gerätesteuerung |
| HW-Version			                  |       | String	   | Hardware Version Gerätesteuerung |
| CCU-Version			                 |       | String	   | CCU Version Gerätesteuerung |
| Tage bis zur Wartung	          |       | Integer	  | Anzahl der Tage bis zur nächsten Wartung |
| Notstrommodul verbaut          |       | String	   | Notstrommodul verbaut ja/nein |
| Gesamt-Durchfluss	             |       | Integer	  | Gesamt-Durchfluss der Anlage seit Inbetriebnahme |
| Gesamt-Regenerationen          |       | Integer	  | Anzahl der durchgeführten Regenerationen |
| Gesamt-Wartungen		             |       | Integer	  | Anzahl der durchgeführten Wartungen |
| Szenen-Wasserhärte Waschen     |       | Integer	  | Ziel-Wasserhärte der Wasserszene "Waschen" |
| Szenen-Wasserhärte Heizung     |       | Integer	  | Ziel-Wasserhärte der Wasserszene "Heizung" |
| Szenen-Wasserhärte Bewässerung |       | Integer	  | Ziel-Wasserhärte der Wasserszene "Bewässerung" |
| Szenen-Wasserhärte Duschen     |       | Integer	  | Ziel-Wasserhärte der Wasserszene "Duschen" |
| Restlaufzeit Szene			          |       | Integer	  | Aktuelle Restlaufzeit der Wasserszene |
| Szenen-Wasserhärte Normal		    |       | Integer	  | Ziel-Wasserhärte im Normalbetrieb |


#### Profile

| Name | Typ |
|------|-----|
| JCD.Days | Integer |
| JCD.Liter| Integer |
| JCD.lph | Integer |
| JCD.Minutes | Integer |
| JCD.dH_int | Integer |
| JCD.Hours | Integer |
| JCD.Minutes.WSMaxPeriodOfUse | Integer |
| JCD.Liters.WSMaxQuantity | Integer |
| JCD.lph.WSMaxWaterFlow | Integer |
| JCD.Waterscene | Integer |
| JCD.WSHolidayMode | Integer |
| JCD.kg | Integer |
| JCD.kg.KSafe | Integer |
| JCD.dH_float | Float |
| JCD.NoYes | Boolean |

### 6. WebFront

Anzeige der aktuellen Betriebsdaten der Enthärtungsanlage und Möglichkeit, Betriebsparameter zu verändern: Wasserstopp, Wunschhärte und Härten der Wasserszenen, Dauer der Wasserszenen sowie die Grenzwerte des Leckageschutzes (maximale Entnahmezeit, Entnahmemenge und Durchfluss). Bei der i-soft SAFE+ und der i-soft K SAFE+ lassen sich zusätzlich die aktive Wasserszene, Urlaubs- und Sleepmodus, die Regeneration und der Salzvorrat schalten.

### 7. PHP-Befehlsreferenz

`boolean JCD_TestConnection(integer $InstanzID);`
Testet die Verbindung zum Cloud-Service von Judo.

Beispiel:
`JCD_TestConnection(12345);`

`boolean JCD_RefreshData(integer $InstanzID);`
Aktualisiert die Daten der Anlage manuell.

Beispiel:
`JCD_RefreshData(12345);`

### 8. Version-History
08.09.2026
V1.4
- Salzvorrat setzbar (nach dem Nachfüllen den neuen Bestand eintragen)
- Gerätekommandos tragen die Gerätekennung der Instanz (i-soft K SAFE+ sendet 0x67 statt 0x33)
- Einzelne Aussetzer der JUDO-Cloud erscheinen nicht mehr als Fehler im Meldungsprotokoll. Erst nach
  drei fehlgeschlagenen Abrufen in Folge kommt eine Warnung mit der Ursache (HTTP-Code bzw.
  Verbindungsfehler), bei Erholung ein Hinweis. Das Zugriffstoken steht nicht mehr im Protokoll.
- Korrektur: Eine Wunschhärte ab 10 °dH kam falsch an der Anlage an (10 °dH wurden zu 16 °dH).
  Das betraf die Variable für die Härte im Normalbetrieb und das Umschalten auf die Szene „Normal“.
- Korrektur: Bei der i-soft K SAFE+ bezieht sich der Füllstand jetzt auf ihren 25-kg-Salzbehälter, vorher
  zeigte er nur die Hälfte an. Der Salzvorrat lässt sich dort bis 25 kg setzen. Der Füllstand zeigt
  höchstens 100 %, auch wenn die Anlage nach dem Nachfüllen mehr Salz zählt, als in den Behälter passt.

20.01.2023
V1.3
- Unterstützung mehrerer angemeldeter Geräte
- Unterstützung des Gerätetyps 'i-soft plus'

10.12.2022
V1.2
- Wasserszenen-Dauer einstellbar
- Einschalten der Regeneration ermöglicht
- Robustheit bei unvollständigen Antworten erhöht

02.12.2022
V1.1 
- Code cleanup; Translations added

30.11.2022
V1.0
- Initial Release for store