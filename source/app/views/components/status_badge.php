<?php
declare(strict_types=1);
use App\Core\Labels;

$label = Labels::get((string) ($group ?? ''), $code ?? null);
$cls = Labels::badgeClass($code ?? null);
?>
<span class="mingu-badge <?= e($cls) ?>"><?= e($label) ?></span>
