<?php

declare(strict_types=1);

use App\Core\Session;

$flashes = Session::pullFlashes();
if ($flashes !== []):
?>
<div class="mb-5 space-y-2.5">
    <?php foreach ($flashes as $type => $messages): ?>
        <?php
        [$bgClass, $iconClass, $iconSvg] = match ($type) {
            'success' => [
                'bg-emerald-50 text-emerald-900',
                'text-emerald-600',
                '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
            ],
            'error' => [
                'bg-red-50 text-red-900',
                'text-red-600',
                '<circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>',
            ],
            'warning' => [
                'bg-amber-50 text-amber-900',
                'text-amber-600',
                '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>',
            ],
            default => [
                'bg-slate-100 text-slate-800',
                'text-brand-700',
                '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
            ],
        };
        ?>
        <?php foreach ($messages as $message): ?>
            <div class="rounded-2xl px-4 py-3.5 text-sm shadow-xs flex items-start justify-between gap-3 <?= $bgClass ?>" role="alert">
                <div class="flex items-start gap-2.5">
                    <svg class="h-5 w-5 shrink-0 mt-0.5 <?= $iconClass ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <?= $iconSvg ?>
                    </svg>
                    <span><?= e($message) ?></span>
                </div>
                <button type="button" onclick="this.closest('[role=alert]').remove()" aria-label="Fermer"
                        class="text-current opacity-50 hover:opacity-90 transition cursor-pointer shrink-0">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
        <?php endforeach; ?>
    <?php endforeach; ?>
</div>
<?php endif; ?>
