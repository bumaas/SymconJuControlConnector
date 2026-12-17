<?php

declare(strict_types=1);

/*
 * Salzbehälter je Gerätetyp: Die i-soft SAFE+ fasst 50 kg, die i-soft K SAFE+ 25 kg.
 *
 * Belege: Einbau- und Betriebsanleitung i-soft K SAFE+ (1703662, 2023/09), technische Daten
 * „Inhalt des Salzvorratsbehälters 25 kg“. Die Web-App auf www.myjudo.eu rechnet den Füllstand
 * der K SAFE+ ebenfalls auf 25 kg (stand_1 = 25) und bietet beim Setzen höchstens 25 kg an.
 *
 * Der Zähler der Anlage kann trotzdem über 25 kg steigen: Die K SAFE+ am nuc meldete am
 * 20.10.2026 noch 5 kg und am 24.10.2026 nach dem Nachfüllen eines 25-kg-Sacks 30 kg. Der
 * Füllstand in Prozent wird deshalb auf 100 begrenzt.
 *
 * Werte aus dem Archiv der K SAFE+ (#58718): 22 kg bei 156 Tagen Reichweite (Stand 17.12.2026)
 * und 30 kg (24.10.2026). Block 94 trägt sie im Format, das die Messung vom 08.09.2026 belegt
 * (Gramm und Tage je 2 Byte little-endian), die übrigen Blöcke stammen aus der echten Fixture.
 *
 * Aufruf: git submodule update --init (einmalig), dann
 *         php tests/check-salt-container.php (Exit-Code 1 bei Fehlern)
 */

require_once __DIR__ . '/harness.php';

$fixture = json_decode(file_get_contents(__DIR__ . '/fixtures/devicedata_isoft_safe_plus.json'), true, 512, JSON_THROW_ON_ERROR);

/** Datensatz mit gesetztem Block 94 (Salz in Gramm, Reichweite in Tagen, je 2 Byte little-endian) */
function mitSalz(array $fixture, string $block94): array
{
    $fixture[94]['data'] = $block94;
    return $fixture;
}

function geraetMit(array $deviceData, string $dt): array
{
    return [
        'serialnumber' => 'k-safe', 'status' => 'online', 'installation_date' => '2024-05-01', 'waterscene' => 'normal',
        'waterscene_normal' => 8, 'hardness_shower' => 4, 'hardness_heater' => 1, 'hardness_watering' => 10, 'hardness_washing' => 1,
        'disable_time' => '', 'data' => [['dt' => $dt, 'sv' => '4.2p', 'data' => $deviceData]],
    ];
}

function profilMax(JuControlHarness $m): float
{
    $profil = IPS_GetVariable(IPS_GetObjectIDByIdent('saltLevel', $m->id()))['VariableProfile'];
    return (float)IPS_GetVariableProfile($profil)['MaxValue'];
}

function setzeSalz(JuControlHarness $m, int $kg, string $titel): void
{
    echo "\n$titel\n";
    $m->logsZuruecksetzen();
    $m->kommandos = [];
    try {
        $m->RequestAction('saltLevel', $kg);
        pruefe(true, 'kein Abbruch');
    } catch (Throwable $t) {
        pruefe(false, 'kein Abbruch: ' . get_class($t) . ': ' . $t->getMessage());
    }
}

$salz22 = mitSalz($fixture, 'F0559C00'); // 22000 g, 156 Tage
$salz30 = mitSalz($fixture, '3075B400'); // 30000 g, 180 Tage

/* A. K SAFE+: 22 kg sind 88 % eines 25-kg-Behälters */
$k = neueInstanz('0x67');
echo "\nA. K SAFE+ meldet 22 kg\n";
$k->refresh(geraetMit($salz22, '0x67'));
$w = $k->werte();
pruefe($w['saltLevel'] === 22, 'Salzvorrat 22 kg (' . var_export($w['saltLevel'], true) . ')');
pruefe($w['rangeSaltDays'] === 156, 'Reichweite 156 Tage (' . var_export($w['rangeSaltDays'], true) . ')');
pruefe($w['rangeSaltPercent'] === 88, 'Füllstand 88 % (' . var_export($w['rangeSaltPercent'], true) . ')');
pruefe(profilMax($k) === 25.0, 'Profil der Variable saltLevel endet bei 25 kg (' . profilMax($k) . ')');

/* B. K SAFE+ nach dem Nachfüllen: 30 kg, Füllstand höchstens 100 % */
echo "\nB. K SAFE+ meldet 30 kg\n";
$k->refresh(geraetMit($salz30, '0x67'));
$w = $k->werte();
pruefe($w['saltLevel'] === 30, 'Salzvorrat 30 kg (' . var_export($w['saltLevel'], true) . ')');
pruefe($w['rangeSaltPercent'] === 100, 'Füllstand auf 100 % begrenzt (' . var_export($w['rangeSaltPercent'], true) . ')');

/* C. SAFE+: dieselben 22 kg sind 44 % eines 50-kg-Behälters (unverändert) */
$s = neueInstanz('0x33');
echo "\nC. SAFE+ meldet 22 kg\n";
$s->refresh(geraetMit($salz22, '0x33'));
$w = $s->werte();
pruefe($w['saltLevel'] === 22, 'Salzvorrat 22 kg');
pruefe($w['rangeSaltPercent'] === 44, 'Füllstand 44 % (' . var_export($w['rangeSaltPercent'], true) . ')');
pruefe(profilMax($s) === 50.0, 'Profil der Variable saltLevel endet bei 50 kg (' . profilMax($s) . ')');

/* D. Property 0x33, Cloud meldet 0x67 (so ist die K SAFE+ am nuc eingerichtet): maßgeblich ist die Cloud */
$g = neueInstanz('0x33');
$g->cloudAntwort = json_encode(['status' => 'ok', 'data' => [geraetMit($salz22, '0x67')]], JSON_THROW_ON_ERROR);
echo "\nD. Property 0x33, Cloud meldet dt=0x67 und 22 kg\n";
pruefe($g->RefreshData() === true, 'RefreshData erfolgreich');
$w = $g->werte();
pruefe($w['rangeSaltPercent'] === 88, 'Füllstand 88 % nach der Cloud-Kennung (' . var_export($w['rangeSaltPercent'], true) . ')');
pruefe(profilMax($g) === 25.0, 'Profil auf 25 kg umgestellt (' . profilMax($g) . ')');

/* E. Setzen: K SAFE+ höchstens 25 kg */
setzeSalz($k, 25, 'E. K SAFE+: Salzvorrat 25 kg setzen');
pruefe(count($k->kommandos) === 1 && str_contains(strtolower(end($k->kommandos)), 'dt=0x67&index=94&data=a861&da=0x1'), '25 kg gesendet (A861)');
pruefe($k->werte()['saltLevel'] === 25, 'Variable saltLevel auf 25');
setzeSalz($k, 26, 'E. K SAFE+: 26 kg (über Behältergröße)');
pruefe($k->kommandos === [], 'kein Gerätekommando abgesetzt (' . count($k->kommandos) . ')');
pruefe($k->werte()['saltLevel'] === 25, 'Variable saltLevel unverändert (25)');
pruefeProtokoll($k, 1, 0);
setzeSalz($g, 26, 'E. Property 0x33, Cloud 0x67: 26 kg');
pruefe($g->kommandos === [], 'kein Gerätekommando abgesetzt (' . count($g->kommandos) . ')');

/* F. SAFE+ nimmt weiter bis 50 kg */
setzeSalz($s, 50, 'F. SAFE+: 50 kg');
pruefe(count($s->kommandos) === 1 && str_contains(strtolower(end($s->kommandos)), 'dt=0x33&index=94&data=50c3&da=0x1'), '50 kg gesendet (50C3)');
setzeSalz($s, 51, 'F. SAFE+: 51 kg');
pruefe($s->kommandos === [], 'kein Gerätekommando abgesetzt');

ergebnis();
