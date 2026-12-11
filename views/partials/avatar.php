<?php /** @var string $avatarName full name the initials come from; @var int $avatarSize pixels */
$words = preg_split('/\s+/', trim($avatarName), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
$initials = mb_strtoupper(mb_substr(array_first($words), 0, 1) . (count($words) > 1 ? mb_substr(array_last($words), 0, 1) : ''));
?>
<span class="avatar" style="--avatar: <?= (int) $avatarSize ?>px" role="img" aria-label="<?= htmlspecialchars($avatarName) ?>"><?= htmlspecialchars($initials) ?></span>
