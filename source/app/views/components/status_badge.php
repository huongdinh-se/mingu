<?php
declare(strict_types=1);
use App\Core\Labels;
/** @var string $group */
/** @var string|null $code */
$label = Labels::get((string) ($group ?? ''), $code ?? null);
$cls = Labels::badgeClass($code ?? null);
?>
<span class="mingu-badge <?= e($cls) ?>"><?= e($label) ?></span>
