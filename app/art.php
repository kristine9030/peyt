<?php
// Original illustrations drawn for this app.

/** The dancing companion: the sender's own uploaded image if there is one, else the original Persian cat. */
function companion(): string
{
    $custom = media_url('companion');
    if ($custom !== '') {
        return '<div class="companion"><img class="companion-img" src="' . e($custom) . '" alt="Dancing companion"></div>';
    }
    $fur = '#a9a6a2';
    $light = '#d9d5ce';
    $stripe = '#6f6b68';
    $line = '#77726e';
    $head = fluff(68, 55, 31, 27, 22, 5);
    $body = fluff(68, 97, 27, 22, 18, 5);
    $tail = fluff(105, 89, 12, 21, 14, 5);
    return <<<SVG
<div class="companion" aria-label="A fluffy grey Persian cat with a grumpy look with a red ribbon and a Santa hat, dancing and saying hi, eomma!" role="img">
<svg viewBox="0 0 170 132" width="221" height="172">
  <ellipse cx="72" cy="122" rx="48" ry="5" fill="#e6d296" opacity=".55"/>
  <g class="pup">
    <g class="tail"><path d="$tail" transform="rotate(32 105 89)" fill="#96928e" stroke="$line" stroke-width="1.4"/></g>
    <path d="$body" fill="$fur" stroke="$line" stroke-width="1.4"/>
    <ellipse cx="68" cy="100" rx="15" ry="19" fill="$light"/>
    <g class="foot foot-l"><ellipse cx="54" cy="117" rx="12" ry="7" fill="$fur" stroke="$line" stroke-width="1.4"/><path d="M50 119v4m7-4v4" stroke="$line" stroke-width="1.2" stroke-linecap="round"/></g>
    <g class="foot foot-r"><ellipse cx="82" cy="117" rx="12" ry="7" fill="$fur" stroke="$line" stroke-width="1.4"/><path d="M79 119v4m7-4v4" stroke="$line" stroke-width="1.2" stroke-linecap="round"/></g>
    <g class="paw paw-l" fill="none" stroke-linecap="round"><path d="M49 88q-12 4-13 14" stroke="$line" stroke-width="12"/><path d="M49 88q-12 4-13 14" stroke="$fur" stroke-width="9.4"/></g>
    <g class="paw paw-r" fill="none" stroke-linecap="round"><path d="M87 88q12 4 13 14" stroke="$line" stroke-width="12"/><path d="M87 88q12 4 13 14" stroke="$fur" stroke-width="9.4"/></g>
    <path d="M40 48L35 15q18 6 28 20zM96 48l5-33q-18 6-28 20z" fill="$fur" stroke="$line" stroke-width="1.4" stroke-linejoin="round"/>
    <path d="M43 39l-4-18q10 5 16 14zM93 39l4-18q-10 5-16 14z" fill="#b7918d"/>
    <path d="$head" fill="$fur" stroke="$line" stroke-width="1.4"/>
    <path d="M60 33l3 11M68 31v12M76 33l-3 11M39 57l10 3M41 67l8 0M97 57l-10 3M95 67l-8 0" fill="none" stroke="$stripe" stroke-width="2.4" stroke-linecap="round" opacity=".75"/>
    <ellipse cx="68" cy="68" rx="14" ry="10" fill="$light"/>
    <g class="mood-sungit">
      <path d="M47 54.500h18q-1 9-9 9t-9-9zM71 54.500h18q-1 9-9 9t-9-9z" fill="#b3ad72" stroke="#3f3a37" stroke-width="1.3" stroke-linejoin="round"/>
      <g fill="#241d1a"><ellipse cx="56" cy="58.500" rx="3" ry="4"/><ellipse cx="80" cy="58.500" rx="3" ry="4"/></g>
      <g fill="#fff"><circle cx="57.400" cy="57" r="1.100"/><circle cx="81.400" cy="57" r="1.100"/></g>
      <path d="M46.500 54l19 .800M89.500 54l-19 .800" fill="none" stroke="#4a4441" stroke-width="2.200" stroke-linecap="round"/>
    </g>
    <g class="mood-paawa">
      <g fill="#b3ad72" stroke="#3f3a37" stroke-width="1.3"><circle cx="55.500" cy="56" r="9.500"/><circle cx="80.500" cy="56" r="9.500"/></g>
      <g fill="#241d1a"><circle cx="56" cy="56.500" r="7.600"/><circle cx="80" cy="56.500" r="7.600"/></g>
      <g class="shine" fill="#fff"><circle cx="59" cy="53" r="2.800"/><circle cx="83" cy="53" r="2.800"/><circle cx="52.500" cy="59.500" r="1.500"/><circle cx="76.500" cy="59.500" r="1.500"/></g>
      <path d="M46 45q9-.500 15-5M90 45q-9-.500-15-5" fill="none" stroke="#4a4441" stroke-width="2" stroke-linecap="round"/>
      <path class="tear" d="M48.500 63q-4 6 0 7.500t0-7.500z" fill="#a9d8f0" stroke="#6fb3d6" stroke-width=".7"/>
    </g>
    <path d="M63.500 63q4.500-2 9 0l-4.500 4.500z" fill="#5c4644"/>
    <path class="mood-sungit" d="M68 67v2.500m-6 2q6-2.500 12 0" fill="none" stroke="#453a36" stroke-width="1.6" stroke-linecap="round"/>
    <path class="mood-paawa" d="M68 67v2.500m-5 2.500q2.500-3 5-.500q2.500-2.500 5 .500" fill="none" stroke="#453a36" stroke-width="1.6" stroke-linecap="round"/>
    <path d="M43 62l-14-2m14 7l-13 3M93 62l14-2m-14 7l13 3" stroke="#f4f1ea" stroke-width="1.1" stroke-linecap="round"/>
    <path d="M47 76q21 11 42 0" fill="none" stroke="#cf3341" stroke-width="5.500" stroke-linecap="round"/>
    <g fill="#e03e4c" stroke="#a92432" stroke-width="1.2" stroke-linejoin="round">
      <path d="M66 83l-8 17 6-2 3 5 4-18zM70 83l8 17-6-2-3 5-4-18z"/>
      <path d="M68 82q-17-13-19-3t19 3zM68 82q17-13 19-3t-19 3z"/>
      <ellipse cx="68" cy="82" rx="5" ry="5.500"/>
    </g>
    <g transform="rotate(14 76 30)">
      <path d="M62 30q9-27 30-13l7 13-11-4-1 4z" fill="#d6404d"/>
      <path d="M61 31q13-7 27 0" fill="none" stroke="#fffdf8" stroke-width="7" stroke-linecap="round"/>
      <circle cx="99" cy="31" r="5" fill="#fffdf8" stroke="$line" stroke-width=".8"/>
    </g>
  </g>
  <g class="hello">
    <path d="M118 40h40a10 10 0 0 1 10 10v6a10 10 0 0 1-10 10h-34l-14 8 5-11q-7-2-7-9v-4a10 10 0 0 1 10-10z" fill="#fffdf8" stroke="#e8919c" stroke-width="1.5" stroke-linejoin="round"/>
    <text x="138" y="57" text-anchor="middle" font-family="Caveat, cursive" font-weight="600" font-size="13.5" fill="#503c2d">hi, eomma!</text>
  </g>
  <text class="twinkle" x="8" y="40" font-size="15" fill="#e9b949">✦</text>
</svg>
</div>
SVG;
}

/** Outline of a fur ball: an ellipse edged with small soft tufts. */
function fluff(float $cx, float $cy, float $rx, float $ry, int $tufts, float $puff): string
{
    $at = fn(float $a, float $extra = 0) => round($cx + ($rx + $extra) * cos($a), 1) . ' ' . round($cy + ($ry + $extra) * sin($a), 1);
    $step = 2 * M_PI / $tufts;
    $d = 'M' . $at(0);
    for ($i = 0; $i < $tufts; $i++) {
        $d .= 'Q' . $at(($i + .5) * $step, $puff) . ' ' . $at(($i + 1) * $step);
    }
    return $d . 'Z';
}

function wreath(): string
{
    $leaves = '';
    $greens = ['#4f7a4a', '#6f9a5c', '#87ad6d'];
    for ($i = 0; $i < 36; $i++) {
        $angle = $i * 10;
        $leaves .= '<ellipse cx="60" cy="' . ($i % 2 ? 17 : 24) . '" rx="7" ry="15" fill="' . $greens[$i % 3] . '" transform="rotate(' . $angle . ' 60 60) rotate(' . ($i % 2 ? 48 : -48) . ' 60 ' . ($i % 2 ? 17 : 24) . ')"/>';
    }
    $berries = '';
    foreach ([[28,32],[92,32],[18,70],[102,70],[60,15]] as [$x, $y]) {
        $berries .= '<circle cx="' . $x . '" cy="' . $y . '" r="5" fill="#e0424f"/><circle cx="' . ($x - 1.5) . '" cy="' . ($y - 1.5) . '" r="1.4" fill="#fff"/>';
    }
    return '<svg viewBox="0 0 120 130">' . $leaves . $berries
        . '<g fill="#ffd66b" stroke="#c99a2e" stroke-width="1.5" stroke-linejoin="round"><path d="M56 101l-13 24 9-3 5 7 6-25zM64 101l13 24-9-3-5 7-6-25z"/>'
        . '<path d="M60 100q-27-19-29-3t29 3zM60 100q27-19 29-3t-29 3z"/><circle cx="60" cy="100" r="7"/></g></svg>';
}

function stethoscope(): string
{
    return '<svg class="steth" viewBox="0 0 64 34" aria-hidden="true" fill="none" stroke="#b4525f" stroke-width="2.6" stroke-linecap="round">'
        . '<path d="M8 3v7a9 9 0 0 0 18 0V3M17 19v3a9 9 0 0 0 9 9h8a10 10 0 0 0 10-10v-3"/><circle cx="44" cy="12" r="6" fill="#ffe58a"/>'
        . '<path d="M55 30c-9-6-6-12-2-11q2 0 2 2 0-2 2-2c4-1 7 5-2 11z" fill="#e8919c" stroke="none"/></svg>';
}

/** Fairy lights that follow the arch of the doorway. */
function arch_lights(): string
{
    $colors = ['#ffe58a', '#f4a3a0', '#fffdf4', '#a9d8f0'];
    $points = [];
    for ($y = 520; $y > 190; $y -= 40) $points[] = [12, $y];
    for ($a = 180; $a <= 360; $a += 12) $points[] = [round(190 + 178 * cos(deg2rad($a))), round(190 + 178 * sin(deg2rad($a)))];
    for ($y = 240; $y <= 520; $y += 40) $points[] = [368, $y];
    $out = '';
    foreach ($points as $i => [$x, $y]) {
        $out .= '<circle class="bulb b' . ($i % 3) . '" cx="' . $x . '" cy="' . $y . '" r="7" fill="' . $colors[$i % 4] . '"/>';
    }
    return '<svg class="arch-lights" viewBox="0 0 380 540" preserveAspectRatio="none" aria-hidden="true">' . $out . '</svg>';
}

/** Animated background: a string of lights, falling snow and little trees. Purely decorative. */
function festive_background(): string
{
    $colors = ['#e8606c', '#f2c14e', '#7fb069', '#7cc0e0', '#f29bb0'];
    $out = '<div class="festive" aria-hidden="true"><div class="garland">';
    for ($i = 0; $i < 24; $i++) {
        $out .= '<i style="--c:' . $colors[$i % 5] . ';--d:' . ($i % 3) * .5 . 's"></i>';
    }
    $out .= '</div>';
    for ($i = 0; $i < 26; $i++) {
        $out .= '<b class="flake" style="left:' . (($i * 37) % 100) . '%;font-size:' . (10 + $i % 4 * 3) . 'px;'
            . 'animation-duration:' . (9 + $i % 5 * 2) . 's;animation-delay:-' . ($i * 13 % 17) . 's">' . ($i % 3 ? '•' : '❄') . '</b>';
    }
    $tree = '<svg viewBox="0 0 60 80"><rect x="26" y="66" width="8" height="12" fill="#a9744a"/>'
        . '<path d="M30 8l16 22h-8l14 20h-9l13 19H4l13-19H8l14-20h-8z" fill="#86a874"/>'
        . '<path d="M30 0l3 6 7 1-5 5 1 7-6-3-6 3 1-7-5-5 7-1z" fill="#f2c14e"/>'
        . '<g class="dots"><circle cx="26" cy="27" r="3" fill="#e8606c"/><circle cx="37" cy="44" r="3" fill="#ffe58a"/><circle cx="21" cy="48" r="3" fill="#7cc0e0"/>'
        . '<circle cx="42" cy="62" r="3" fill="#f29bb0"/><circle cx="23" cy="63" r="3" fill="#ffe58a"/></g></svg>';
    foreach (['t1', 't2', 't3', 't4'] as $t) $out .= '<span class="mini ' . $t . '">' . $tree . '</span>';
    return $out . '</div>';
}

/** The big tree behind the door. */
function big_tree(): string
{
    $lights = '';
    $colors = ['#ffe58a', '#f4a3a0', '#fffaf0', '#f7c4a5'];
    $spots = [[150,75],[128,108],[172,112],[108,150],[148,146],[194,152],[96,188],[134,196],[176,186],[210,194],[76,240],[118,232],[160,238],[202,228],[232,244],[62,286],[106,292],[150,282],[196,290],[240,286]];
    foreach ($spots as $i => [$x, $y]) {
        $lights .= '<circle class="bulb b' . ($i % 3) . '" cx="' . $x . '" cy="' . $y . '" r="6" fill="' . $colors[$i % 4] . '"/>';
    }
    return '<svg class="big-tree" viewBox="0 0 300 370" aria-hidden="true">'
        . '<rect x="132" y="305" width="36" height="40" rx="4" fill="#9a6b45"/>'
        . '<g fill="#6f9163" stroke="#6f9163" stroke-width="14" stroke-linejoin="round">'
        . '<path d="M150 48L215 138H85z"/><path d="M150 100L240 215H60z"/><path d="M150 160L268 310H32z"/></g>'
        . '<path d="M100 134q55 26 100-4M76 208q80 36 150-6M52 296q100 36 196-8" fill="none" stroke="#f2c14e" stroke-width="4" stroke-linecap="round"/>'
        . $lights
        . '<path class="star" d="M150 6l9 21 23 2-17 15 5 23-20-12-20 12 5-23-17-15 23-2z" fill="#ffd34d" stroke="#e0a92c" stroke-width="2"/>'
        . '<g><rect x="34" y="322" width="48" height="38" rx="4" fill="#d9606b"/><path d="M58 322v38M34 338h48" stroke="#ffe58a" stroke-width="6"/>'
        . '<rect x="228" y="330" width="40" height="30" rx="4" fill="#f7c65f"/><path d="M248 330v30" stroke="#d9606b" stroke-width="6"/></g></svg>';
}

function art(string $name): string
{
    $svg = [
        'envelope' => '<rect x="6" y="14" width="52" height="38" rx="6" fill="#fff6dc" stroke="#b08b62" stroke-width="2.5"/><path d="M8 18l24 20 24-20" fill="none" stroke="#b08b62" stroke-width="2.5" stroke-linejoin="round"/><path d="M32 47c-12-7-11-16-5-16 3 0 4 2 5 3 1-1 2-3 5-3 6 0 7 9-5 16z" fill="#e8919c"/>',
        'frame' => '<rect x="10" y="8" width="44" height="50" rx="4" transform="rotate(-5 32 32)" fill="#fffaf0" stroke="#b08b62" stroke-width="2.5"/><rect x="16" y="14" width="32" height="30" rx="2" transform="rotate(-5 32 32)" fill="#ffe59a"/><path d="M32 38c-14-8-12-18-6-18 3 0 5 2 6 4 1-2 3-4 6-4 6 0 8 10-6 18z" fill="#e8919c"/><rect x="22" y="3" width="18" height="9" rx="2" fill="#f7c4a5" opacity=".85"/>',
        'notebook' => '<rect x="10" y="8" width="36" height="48" rx="5" fill="#fff6dc" stroke="#b08b62" stroke-width="2.5"/><path d="M18 8v48" stroke="#e8919c" stroke-width="2.5"/><path d="M24 20h16M24 29h16M24 38h11" stroke="#cdb08c" stroke-width="2.5" stroke-linecap="round"/><g transform="rotate(35 49 38)"><rect x="45" y="16" width="8" height="34" rx="2" fill="#f7c65f" stroke="#8a6a4a" stroke-width="2"/><path d="M45 50l4 9 4-9z" fill="#f3dcc0" stroke="#8a6a4a" stroke-width="2" stroke-linejoin="round"/><rect x="45" y="12" width="8" height="6" rx="2" fill="#e8919c"/></g>',
        'tree' => '<path d="M32 8l14 18h-7l13 17H12l13-17h-7z" fill="#9db98a"/><rect x="28" y="43" width="8" height="10" fill="#a9744a"/><path d="M32 2l2 5 5 1-4 3 1 5-4-3-4 3 1-5-4-3 5-1z" fill="#f2c14e"/><g fill="#e8919c"><circle cx="28" cy="24" r="2.5"/><circle cx="37" cy="34" r="2.5"/><circle cx="24" cy="38" r="2.5"/></g>',
    ][$name] ?? '';
    return '<svg class="art art-' . e($name) . '" viewBox="0 0 64 64" aria-hidden="true">' . $svg . '</svg>';
}
