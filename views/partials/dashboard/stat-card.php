<?php
if (!function_exists('stat_card')) {
    /** A figure with a label, an optional note and an optional progress bar (0-100). */
    function stat_card(string $label, int|string $value, string $note = '', ?int $progress = null, string $tone = 'primary'): void
    { ?>
        <div class="card h-100 border rounded-4 shadow-sm">
            <div class="card-body">
                <p class="text-muted small mb-2"><?= htmlspecialchars($label) ?></p>
                <h4 class="fw-bold mb-0 mt-3"><?= htmlspecialchars((string) $value) ?></h4>
                <?php if ($note !== ''): ?><small class="text-muted"><?= htmlspecialchars($note) ?></small><?php endif; ?>
                <?php if ($progress !== null): ?>
                    <div class="progress mt-2" style="height: 5px;">
                        <div class="progress-bar bg-<?= $tone ?>" role="progressbar" style="width: <?= $progress ?>%;"
                            aria-valuenow="<?= $progress ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php }
}
