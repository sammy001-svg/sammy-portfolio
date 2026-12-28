<?php
/** Drawings that stand in for each kind of service or project. Colours come from site.css. */

function art(string $kind): string
{
    $k = ['code' => 'web', 'monitor' => 'web', 'Web Development' => 'web', 'server' => 'app', 'package' => 'app', 'smartphone' => 'app', 'Software' => 'app',
          'pen-tool' => 'print', 'megaphone' => 'print', 'Graphic Design' => 'print', 'palette' => 'brand', 'Branding' => 'brand'][$kind] ?? 'brand';
    $r = fn($x, $y, $w, $h, $c, $rx = 0) => "<rect x=\"$x\" y=\"$y\" width=\"$w\" height=\"$h\" class=\"$c\"" . ($rx ? " rx=\"$rx\"" : '') . '/>';
    $g = '';
    if ($k === 'web') {
        $g = $r(70, 74, 470, 340, 'paper', 8) . $r(98, 98, 56, 9, 'ink', 0) . $r(372, 98, 34, 7, 'mute') . $r(420, 98, 34, 7, 'mute') . $r(468, 98, 44, 7, 'mute')
            . $r(98, 146, 190, 22, 'ink') . $r(98, 178, 148, 22, 'ink') . $r(98, 220, 168, 7, 'mute') . $r(98, 235, 140, 7, 'mute') . $r(98, 262, 84, 26, 'wine', 3)
            . $r(312, 142, 200, 152, 'blush') . '<circle cx="412" cy="218" r="52" class="wine"/><path d="M312 294 V250 Q372 214 432 258 T512 240 V294Z" class="deep"/>'
            . $r(98, 326, 128, 60, 'tint') . $r(241, 326, 128, 60, 'tint') . $r(384, 326, 128, 60, 'tint')
            . $r(470, 196, 128, 250, 'ink', 16) . $r(477, 203, 114, 236, 'paper', 11) . $r(491, 224, 34, 6, 'ink') . $r(491, 246, 84, 74, 'blush') . '<circle cx="533" cy="283" r="21" class="wine"/>' . $r(491, 336, 78, 10, 'ink') . $r(491, 352, 56, 10, 'ink') . $r(491, 374, 84, 5, 'mute') . $r(491, 386, 66, 5, 'mute') . $r(491, 405, 48, 16, 'wine', 2);
    } elseif ($k === 'app') {
        $g = $r(60, 68, 520, 352, 'paper', 8) . '<path d="M68 68h92v352H68a8 8 0 0 1-8-8V76a8 8 0 0 1 8-8Z" class="ink"/>' . $r(80, 94, 40, 9, 'blush') . $r(80, 138, 60, 6, 'paper');
        foreach ([162, 186, 210, 234] as $y) $g .= $r(80, $y, 46 + $y % 14, 6, 'mute');
        $g .= $r(188, 96, 110, 12, 'ink') . $r(500, 92, 52, 20, 'wine', 3);
        foreach ([188, 314, 440] as $i => $x) $g .= $r($x, 136, 112, 62, 'tint') . $r($x + 12, 150, 38, 6, 'mute') . $r($x + 12, 168, [64, 50, 72][$i], 13, 'ink');
        foreach ([40, 62, 48, 80, 66, 92, 74, 104, 88] as $i => $h) $g .= $r(188 + $i * 25, 332 - $h, 15, $h, $i === 7 ? 'wine' : 'blush');
        $g .= $r(188, 332, 218, 1.5, 'mute');
        foreach ([226, 254, 282, 310] as $i => $y) $g .= '<circle cx="448" cy="' . ($y + 6) . '" r="7" class="' . ($i ? 'blush' : 'wine') . '"/>' . $r(466, $y + 3, 56 - $i * 7, 6, 'ink') . $r(530, $y + 3, 22, 6, 'mute');
        $g .= $r(188, 358, 364, 34, 'tint') . $r(202, 372, 90, 6, 'ink') . $r(440, 372, 98, 6, 'mute');
    } elseif ($k === 'print') {
        $g = '<g transform="rotate(-6 210 250)">' . $r(92, 78, 232, 330, 'wine') . '<path d="M92 78h232v116a116 116 0 0 1-232 0Z" class="blush"/><circle cx="208" cy="194" r="58" class="deep"/>' . $r(112, 338, 118, 14, 'paper') . $r(112, 360, 84, 14, 'paper') . $r(262, 384, 42, 6, 'blush') . '</g>'
            . '<g transform="rotate(5 440 250)">' . $r(326, 88, 232, 330, 'paper') . '<path d="M326 88h116v116H326Z" class="ink"/><path d="M558 88a116 116 0 0 1-116 116V88Z" class="wine"/><path d="M326 320a116 116 0 0 1 116-116v116Z" class="blush"/><path d="M442 204h116a116 116 0 0 1-116 116Z" class="deep"/>' . $r(344, 342, 148, 13, 'ink') . $r(344, 364, 100, 13, 'ink') . $r(344, 394, 194, 5, 'mute') . '</g>';
    } else {
        $hex = 'M150 34 198 62V118L150 146 102 118V62Z';
        $in = 'M172 74 150 61 128 74V87L172 100V113L150 126 128 113';
        $g = '<g class="hair"><path d="M100 40V440M400 40V440M250 40V440M40 90H600M40 390H600M40 240H600"/><circle cx="250" cy="240" r="150"/><circle cx="250" cy="240" r="86"/></g>'
            . '<g transform="translate(-139 -1) scale(2.6 2.68)" class="mk"><path d="' . $hex . '"/><path d="' . $in . '"/></g>'
            . '<g transform="rotate(-7 480 330)">' . $r(398, 262, 196, 118, 'paper', 5) . '<g transform="translate(362 250) scale(.5)" class="mk red"><path d="' . $hex . '"/><path d="' . $in . '"/></g>' . $r(480, 296, 88, 9, 'ink') . $r(480, 313, 58, 6, 'mute') . $r(480, 346, 74, 5, 'mute') . '</g>';
    }
    return "<svg class=\"art art-$k\" viewBox=\"0 0 640 480\" preserveAspectRatio=\"xMidYMid slice\" aria-hidden=\"true\">$g</svg>";
}
