<?php

declare(strict_types=1);

/*
 * Wunschhärte im Normalbetrieb: Register 60 und Wasserszene „Normal“ (Register 201) tragen die
 * Härte in `data` hexadezimal.
 *
 * Gemessen an der i-soft SAFE+ (#58649, 17.12.2026): Mit `index=60&data=10` übernahm die Anlage
 * 16 °dH (Block 790, Byte 8 = 0x10, Cloud-Feld waterscene_normal = 16). Die Web-App auf
 * www.myjudo.eu sendet für beide Register `(härte).toString(16)`, also 10 °dH als `a`.
 *
 * Die Szenen Duschen, Heizung, Garten und Waschen (Register 202 bis 205) schickt die Web-App
 * dagegen mit dem dezimalen Wert aus dem Cloud-Datensatz. Die bleiben unverändert.
 *
 * Aufruf: git submodule update --init (einmalig), dann
 *         php tests/check-hardness-command.php (Exit-Code 1 bei Fehlern)
 */

require_once __DIR__ . '/harness.php';

function schalteHaerte(JuControlHarness $m, string $ident, mixed $wert, string $titel): void
{
    echo "\n$titel\n";
    $m->logsZuruecksetzen();
    $m->kommandos = [];
    try {
        $m->RequestAction($ident, $wert);
        pruefe(true, 'kein Abbruch');
    } catch (Throwable $t) {
        pruefe(false, 'kein Abbruch: ' . get_class($t) . ': ' . $t->getMessage());
    }
}

function kommando(JuControlHarness $m): string
{
    return $m->kommandos === [] ? '' : end($m->kommandos);
}

/** Variable direkt im Kernel setzen, ohne Gerätekommando (Stand nach einem RefreshData) */
function setzeVariable(JuControlHarness $m, string $ident, int $wert): void
{
    SetValue(IPS_GetObjectIDByIdent($ident, $m->id()), $wert);
}

/* A. SAFE+: Wunschhärte 10 °dH, der gemessene Fall */
$m = neueInstanz('0x33');
schalteHaerte($m, 'Hardness_Normal', 10, 'A. SAFE+: Wunschhärte 10 °dH');
pruefe(count($m->kommandos) === 1, 'genau ein Gerätekommando (' . count($m->kommandos) . ')');
pruefe(
    str_contains(kommando($m), 'command=write%20data&dt=0x33&index=60&data=a&da=0x1&action=normal'),
    '10 °dH als data=a (hex), nicht data=10 (= 16 °dH): ' . kommando($m)
);
pruefe($m->werte()['Hardness_Normal'] === 10, 'Variable Hardness_Normal auf 10 (dezimal)');
pruefe(logsMitStufe($m, KL_ERROR) === [], 'kein Fehler protokolliert');

/* B. Weitere Werte: unter 10 unverändert, darüber hex */
foreach ([8 => '8', 9 => '9', 15 => 'f', 16 => '10', 20 => '14'] as $haerte => $hex) {
    schalteHaerte($m, 'Hardness_Normal', $haerte, "B. SAFE+: Wunschhärte $haerte °dH");
    pruefe(str_contains(kommando($m), "index=60&data=$hex&da=0x1"), "$haerte °dH als data=$hex: " . kommando($m));
    pruefe($m->werte()['Hardness_Normal'] === $haerte, "Variable Hardness_Normal auf $haerte");
}

/* C. K SAFE+ (0x67): dieselbe Kodierung */
$k = neueInstanz('0x67');
schalteHaerte($k, 'Hardness_Normal', 12, 'C. K SAFE+: Wunschhärte 12 °dH');
pruefe(str_contains(kommando($k), 'dt=0x67&index=60&data=c&da=0x1'), '12 °dH als data=c: ' . kommando($k));

/* D. Wasserszene „Normal“ aktivieren (Register 201): Härte der Normal-Szene hex */
setzeVariable($m, 'Hardness_Normal', 12);
schalteHaerte($m, 'activeScene', 0, 'D. SAFE+: Szene Normal mit 12 °dH');
pruefe(
    str_contains(kommando($m), 'dt=0x33&index=201&data=c&da=0x1&disable_time=&action=normal'),
    'Register 201 mit data=c: ' . kommando($m)
);

/* E. Szenen 202 bis 205 bleiben dezimal (wie die Web-App) */
setzeVariable($m, 'Hardness_Shower', 12);
setzeVariable($m, 'Hardness_Heater', 11);
setzeVariable($m, 'Hardness_Watering', 10);
setzeVariable($m, 'Hardness_Washing', 13);
foreach ([1 => [202, 12, 'shower'], 2 => [204, 11, 'heaterfilling'], 3 => [203, 10, 'watering'], 4 => [205, 13, 'washing']] as $szene => [$index, $haerte, $action]) {
    schalteHaerte($m, 'activeScene', $szene, "E. SAFE+: Szene $action mit $haerte °dH");
    pruefe(str_contains(kommando($m), "index=$index&data=$haerte&da=0x1&disable_time="), "Register $index dezimal data=$haerte: " . kommando($m));
    pruefe(str_contains(kommando($m), "&action=$action"), "action=$action");
}

ergebnis();
