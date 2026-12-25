<?php
/**
 * Visuel décoratif d'une diapositive du hero (SVG/CSS, sans image externe, sans style en ligne).
 * Le visuel dépend de l'icône du service choisie dans l'administration : code, cloud, ai, automation, consulting.
 * Toute autre valeur (et la diapositive d'accueil) affiche le noyau orbital.
 *
 * @var string $visual
 * @var bool   $active
 */
$visual = in_array($visual ?? '', ['code', 'cloud', 'ai', 'automation', 'consulting'], true) ? $visual : 'orbit';

// Réseau neuronal : segments et nœuds calculés une seule fois par rendu (même portée que la vue appelante).
if ($visual === 'ai' && !isset($heroNet)) {
    $cols = [[60, 4], [230, 6], [400, 6], [580, 3]];
    $pts = [];
    foreach ($cols as [$x, $n]) {
        $col = [];
        for ($k = 0; $k < $n; $k++) {
            $col[] = [$x, 270 + ($k - ($n - 1) / 2) * 80];
        }
        $pts[] = $col;
    }
    $lines = $pulse = $nodes = '';
    $c = 0;
    for ($a = 0; $a < count($pts) - 1; $a++) {
        foreach ($pts[$a] as $p) {
            foreach ($pts[$a + 1] as $q) {
                $seg = 'M' . $p[0] . ' ' . $p[1] . 'L' . $q[0] . ' ' . $q[1];
                $lines .= $seg;
                if ($c++ % 3 === 0) {
                    $pulse .= $seg;
                }
            }
        }
    }
    foreach (array_merge(...$pts) as [$x, $y]) {
        $nodes .= 'M' . ($x - 9) . ' ' . $y . 'a9 9 0 1 0 18 0a9 9 0 1 0 -18 0';
    }
    $heroNet = ['lines' => $lines, 'pulse' => $pulse, 'nodes' => $nodes];
}
?>
<div class="hero-visual<?= !empty($active) ? ' is-active' : '' ?>" data-visual aria-hidden="true">
    <div class="hv-stage">
        <?php if ($visual === 'code'): ?>
            <div class="hv-window">
                <div class="hv-window-bar"><i></i><i></i><i></i><span>app/business.ts</span></div>
<div class="hv-code"><span><span class="tok-k">import</span> { process } <span class="tok-k">from</span> <span class="tok-s">'./company'</span>;</span>
<span> </span>
<span><span class="tok-k">export const</span> app = <span class="tok-f">build</span>({</span>
<span>  needs: process.<span class="tok-f">analyze</span>(),</span>
<span>  constraints: [<span class="tok-s">'security'</span>, <span class="tok-s">'scale'</span>],</span>
<span>  users: <span class="tok-s">'your-team'</span>,</span>
<span>});</span>
<span> </span>
<span><span class="tok-k">await</span> app.<span class="tok-f">deploy</span>(); <span class="tok-c">// ✓ custom-made</span></span></div>
            </div>
        <?php elseif ($visual === 'cloud'): ?>
            <svg class="hv-svg hv-glow-c" viewBox="0 0 600 600" fill="none" focusable="false">
                <path d="M130 190V430M470 190V430M300 105V345M300 275V515" stroke="#38e1ff" stroke-opacity=".35" stroke-dasharray="4 6"/>
                <polygon points="300,345 470,430 300,515 130,430" fill="#38e1ff" fill-opacity=".06" stroke="#38e1ff" stroke-opacity=".5"/>
                <polygon points="300,225 470,310 300,395 130,310" fill="#9d6bff" fill-opacity=".12" stroke="#9d6bff" stroke-opacity=".8"/>
                <g class="hv-float">
                    <polygon points="300,105 470,190 300,275 130,190" fill="#38e1ff" fill-opacity=".16" stroke="#38e1ff" stroke-width="1.5"/>
                    <polygon points="300,145 390,190 300,235 210,190" fill="#38e1ff" fill-opacity=".25" stroke="#8eeeff"/>
                </g>
                <g font-family="Geist Mono, monospace" font-size="13" fill="#8c89a6"><text x="490" y="194">PRODUCT</text><text x="490" y="314">PLATFORM</text><text x="490" y="434">INFRA</text></g>
            </svg>
        <?php elseif ($visual === 'ai'): ?>
            <svg class="hv-svg hv-glow-v" viewBox="0 0 640 540" fill="none" focusable="false">
                <path d="<?= e($heroNet['lines']) ?>" stroke="#b693ff" stroke-opacity=".28"/>
                <path class="hv-dash" d="<?= e($heroNet['pulse']) ?>" stroke="#38e1ff" stroke-width="1.6" stroke-dasharray="10 260"/>
                <path d="<?= e($heroNet['nodes']) ?>" fill="#0d0a1c" stroke="#b693ff" stroke-width="2"/>
            </svg>
        <?php elseif ($visual === 'automation'): ?>
            <svg class="hv-svg" viewBox="0 0 620 520" fill="none" focusable="false">
                <path d="M170 120C320 120 300 260 450 260M450 260C300 260 320 400 170 400" stroke="#38e1ff" stroke-opacity=".3" stroke-width="2"/>
                <path class="hv-dash" d="M170 120C320 120 300 260 450 260M450 260C300 260 320 400 170 400" stroke="#38e1ff" stroke-width="2.5" stroke-dasharray="14 40"/>
                <g font-family="Geist Mono, monospace" font-size="14" text-anchor="middle">
                    <rect x="40" y="80" width="200" height="80" rx="16" fill="#0d0a1c" stroke="#9d6bff"/><text x="140" y="126" fill="#c9bbf5">TRIGGER</text>
                    <rect x="380" y="220" width="200" height="80" rx="16" fill="#0d0a1c" stroke="#38e1ff"/><text x="480" y="266" fill="#8eeeff">PROCESS</text>
                    <rect x="40" y="360" width="200" height="80" rx="16" fill="#0d0a1c" stroke="#9d6bff"/><text x="140" y="406" fill="#c9bbf5">ACTION</text>
                </g>
                <circle cx="450" cy="260" r="6" fill="#38e1ff"/><circle cx="170" cy="120" r="6" fill="#9d6bff"/><circle cx="170" cy="400" r="6" fill="#9d6bff"/>
            </svg>
        <?php elseif ($visual === 'consulting'): ?>
            <div class="hv-radar"><div class="hv-sweep"></div><span class="hv-blip hv-blip-1"></span><span class="hv-blip hv-blip-2"></span><span class="hv-blip hv-blip-3"></span></div>
        <?php else: ?>
            <div class="hv-ring"></div>
            <div class="hv-ring hv-ring-2"></div>
            <div class="hv-core"></div>
        <?php endif; ?>
    </div>
</div>
