# JuControlConnector — Projekt-Hinweise

Symcon-Modul zur Anbindung einer JUDO-Wasserenthärtungsanlage über die Hersteller-Cloud.
Ursprünglich von tlowcode, seit 2024 hier weitergepflegt.

## Struktur

- `JuControlDevice/` — das einzige Modul (Präfix `JCD`, `type: 3`, kein Parent)
  - `module.php` — Anmeldung, zyklischer Datenabruf, Gerätekommandos, Statusvariablen
  - `form.json` — Konfigurationsformular; **englische Texte sind zugleich die
    Übersetzungsschlüssel**
  - `locale.json` — deutsche Übersetzungen (nur `de`)
- `libs/WebClient.php` — die **einzige** Netzschicht, curl mit `CURLOPT_HEADER`
  (Fremdcode von wolbolar, deshalb im Stil abweichend)
- `libs/DebugHelper.php` — Debug-Ausgaben
- `tests/` — neun Prüfskripte, `harness.php` plus der Kernel-Stub als Submodul (siehe unten)
- `library.json` — Version, Build, Datum (Konvention siehe globale `CLAUDE.md`)

Die Modulklasse erbt **`IPSModule`**, nicht `IPSModuleStrict` — anders als die neueren
eigenen Module. Beim Umstellen wäre der Datenfluss zu beachten (hex statt utf8), hier
allerdings ohne Parent bedeutungslos.

## Prüfen

```bash
C:/php/php tests/check-incomplete-devicedata.php   # unvollständige Cloud-Daten (90 Prüfungen)
C:/php/php tests/check-salt-refill.php             # Salzvorrat und Gerätekennung (56)
C:/php/php tests/check-variable-registration.php   # Positionen der Statusvariablen (4)
C:/php/php tests/check-webclient-response.php      # Zerlegen der HTTP-Antwort (11)
C:/php/php tests/check-request-failures.php        # Fehlschläge, Ursache, Token-Maskierung (33)
C:/php/php tests/check-hardness-command.php        # Wunschhärte hex in Register 60/201 (36)
C:/php/php tests/check-salt-container.php          # Salzbehälter je Gerätekennung (26)
C:/php/php tests/check_locale.php                  # Übersetzungs-Vollständigkeit
```

Style (Punkt 7 der Referenz-Checkliste): gemeinsames Regelwerk im Submodul `.style`
(`bumaas/SymconStylePHP`), **nicht** das volle StylePHP von Symcon. Prüfen wie in der CI:

```bash
php php-cs-fixer-v3.phar fix --config=.style/.php-cs-fixer.php --dry-run --diff --using-cache=no --allow-risky=yes
```

Die CI (`.github/workflows/check.yml`, PHP 8.4) fährt genau diese Schritte plus `php -l`
und JSON-Validität. **Vor dem Commit lokal dasselbe laufen lassen.**

Neu einlesen: `MC_ReloadModule` mit Ordnername `SymconJuControlConnector` (Details global).

## Die Cloud-Anbindung

Zwei Endpunkte, beide über `SendCommand($url, $data)`:

- `SERVER_KNM` = `https://www.myjudo.eu/interface` — Anmeldung und die meisten Kommandos
- `SERVER_JUDO` = `https://www.my-judo.com:8124` — Wasserszenen und einige Abfragen

Der Token kommt aus dem jeweiligen Attribut (`AccessTokenMyJudoEU` bzw.
`AccessTokenMyJudoCom`) und wird angehängt, wenn er nicht schon im Datensatz steht.
Passwort, `nohash` und Token sind in Protokoll und Debug maskiert (`maskToken()`, auch bei
den Gerätekommandos).

**Fehlschläge der Cloud werden gezählt, nicht einzeln gemeldet** (build 32). Die Netz-Naht
ist `httpGet()`, die Ursache liefert `WebClient::getLastError()` („HTTP 503", „curl error
28: …"). Ein einzelner Aussetzer steht nur im Debug — am 26.09.2026 waren es 2 von rund 860
Abrufen, früher jeweils ein `ERROR`. Erst der dritte Fehlschlag in Folge
(`REQUEST_FAILURES_WARN`, Attribute `RequestFailures`/`RequestFailedSince`) gibt einmal eine
Warnung, der nächste Erfolg danach einmal einen Hinweis — dasselbe Muster wie bei den
unvollständigen Daten. Gerätekommandos aus `RequestAction` melden einen Fehlschlag weiterhin
sofort als `ERROR`, weil dort eine Anwenderaktion verloren geht.

**Gerätekommandos** haben die Form
`write%20data&dt=<Kennung>&index=<Register>&data=<Wert>&da=0x1`. Zwei Fallstricke:

- **Die Kennung `dt` stammt aus dem Cloud-Datensatz** (Attribut `DeviceDt`), nicht fest aus
  der Property: `0x33` = i-soft SAFE+, `0x67` = i-soft K SAFE+. Vor dem ersten `RefreshData`
  greift ersatzweise die Property; fehlt beides, wird das Kommando **nicht** gesendet
  (sonst entstünde `dt=&index=…`).
- **Register nicht aus der Dezimaldarstellung des Kommandobytes ableiten.** Für den
  Salzvorrat ist `index=94` richtig, obwohl das JUDO-Kommandobyte 0x56 = 86 wäre — am Gerät
  gemessen (SAFE+ #58649, 08.09.2026): mit 94 übernimmt die Anlage den Wert, mit 86 nicht.
  Mehrbyte-Werte gehen als Little-Endian durch `formatEndian()`.
- **`data` ist immer hexadezimal**, auch bei einem einzelnen Byte. `index=60&data=10` stellte
  16 °dH ein (SAFE+, gemessen 17.12.2026); bis build 35 schickte das Modul die Wunschhärte
  dezimal, was erst ab 10 °dH auffällt. Ausnahme sind die Szenen 202 bis 205: Dort sendet
  auch die Web-App den dezimalen Wert aus dem Cloud-Datensatz, was das Gerät daraus macht,
  ist nicht gemessen. Vorbild für neue Kommandos ist `js/knm_config.js` der Web-App.

## Cloud-Daten und ihre Störungen

`RefreshData()` holt einen Datensatz aus nummerierten **Blöcken**; ausgewertet werden nur
die in `SAFE_BLOCK_LENGTHS` genannten. Ein Block ist erst brauchbar, wenn `st === 'OK'`,
`data` ein String **und** die Länge eine der erwarteten ist (`isBlockUsable()`); die Blöcke
ab 790 müssen zusätzlich der Form `<zahl>:<64 Hexzeichen>` entsprechen.

Das ist kein Selbstzweck: Die Cloud meldet regelmäßig `st=OK` mit unbrauchbarem Datenfeld.
Ohne Prüfung landete das als `decbin()`-TypeError im Log oder als Unsinn in den Variablen.
**Unvollständige Blöcke werden blockweise zurückgehalten**, der Rest des Datensatzes wird
weiterhin ausgewertet (build 13). Gegen 03:00 Uhr liefert die Cloud regelmäßig „online" mit
leeren Blöcken — solche Läufe überspringt das Modul (build 12).

## Tests auf dem offiziellen Kernel-Stub

`tests/stubs` = `symcon/SymconStubs`, gepinnt auf `bf2950f` (einmalig `git submodule update --init`);
`tests/harness.php` ersetzt den Netzzugriff (`SendCommand`, `sendDeviceCommand`). Muster und Regeln: globale Checkliste Punkt 9.

## Stolpersteine, die schon Zeit gekostet haben

- **`WebClient::exec()` zerlegt die Antwort selbst.** Fehlt der Trenner `"\r\n\r\n"` —
  bei einer abgeschnittenen 200-Antwort denkbar —, galt früher `strpos() === false` als 0
  und schnitt dem Rumpf vier Zeichen ab. Heute fängt `splitResponse()` das ab. Der Trenner
  muss als **Escape-Sequenz** im Quelltext stehen, nicht als echte Zeilenumbrüche: Sonst
  entfernen `line_ending` und Gits `text=auto` das CR, und aus `"\r\n\r\n"` wird `"\n\n"`
  (CI rot, lokal grün — build 24).
- **Übersetzungsschlüssel sind englisch.** `Translate('Batterielaufzeit (H:MM:SS)')` stand
  jahrelang mit deutschem Text im Code, während der englische Schlüssel verwaist in der
  `locale.json` lag — auf englischer Oberfläche hieß die Variable dann deutsch (build 26).
  Gerätebezeichnungen des Herstellers (i-soft SAFE+ …) werden nicht übersetzt und stehen in
  der Ausnahmeliste `$keineUebersetzung` des Prüfskripts.
- **`RegisterVariables()` vergibt Positionen über `++$position`.** Ein doppelter
  Registrierungsblock verbrennt still eine Nummer und verschiebt alle folgenden Variablen
  (build 27). `tests/check-variable-registration.php` fängt das ab.

## Geräteabdeckung

Erprobt wird gegen eine **i-soft SAFE+** (`0x33`); die kompakte **i-soft K SAFE+** (`0x67`)
ist nur über Rückmeldungen eines Anwenders abgesichert — Änderungen an Kommandos oder
Registern dort also nicht ohne Gegenprobe. Die **i-soft plus** wird im Formular angeboten,
liefert aber einen anderen Datensatz (`RefreshData_iSoftPlus`) und ist am wenigsten erprobt.

**Gerätekennungen laut Web-App** (`js/deviceList.js` auf www.myjudo.eu, Stand version=2369):
`0x33` und `0x56` heißen dort „i-soft safe“, `0x57` „i-soft SAFE+“, `0x42` und `0x67`
„i-soft K SAFE+“, `0x43` „i-soft K“. Die Namen täuschen: Das Referenzgerät ist laut
Typenschild eine i-soft SAFE+ (Bestellnummer 8203521) und meldet `0x33`. Die neue
Generation erkennt die Web-App an einem Bit in Block 790, Byte 1, nicht an der Kennung.
`0x42` und `0x57` kennt das Modul nicht; ohne Datensatz eines solchen Geräts nicht freischalten.
Die K SAFE+ gehört in der Web-App zur K-Reihe (eigene Ansicht, Salzbehälter 25 kg statt 50 kg).

**Salzbehälter je Kennung** (`SALT_CONTAINER_KG`, seit build 37): K SAFE+ 25 kg laut
Einbau- und Betriebsanleitung 1703662, technische Daten („Inhalt des Salzvorratsbehälters
25 kg“), alle anderen 50 kg. Davon hängen Füllstand in Prozent, Obergrenze beim Setzen und
das Profil (`JCD.kg` bzw. `JCD.kg.KSafe`) ab. Maßgeblich ist die Kennung aus der Cloud;
ändert sie sich, registriert `RefreshData` die Variablen neu, damit das Profil mitzieht.
Der Zähler der Anlage kann über den Behälter steigen (Rest plus voller Sack, an der
K SAFE+ 30 kg gesehen), deshalb ist der Füllstand auf 100 % begrenzt.

Anlagenspezifisches (Instanz-IDs, wer welches Gerät beisteuert) gehört nicht hierher,
sondern in die nicht committete `CLAUDE.local.md`.
