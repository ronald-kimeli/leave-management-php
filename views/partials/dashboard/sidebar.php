<?php /** @var array $shell role, name and the role's menu items from the controller */
$role = $shell['role'];
$current = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$href = fn(string $path) => "/$role/$path";
$under = fn(array $stems) => array_filter($stems, fn($s) => str_starts_with($current, "/$role/$s")) !== [];
?>
<div id="layoutSidenav_nav">
    <nav class="sb-sidenav accordion sb-sidenav-dark" id="sidenavAccordion">
        <div class="sb-sidenav-menu">
            <div class="nav">
                <div class="sb-sidenav-menu-heading">MENU</div>
                <?php foreach ($shell['menu'] as $i => $item): ?>
                    <?php if (empty($item['children'])): ?>
                        <a class="nav-link <?= $current === $href($item['path']) ? 'active' : '' ?>" href="<?= $href($item['path']) ?>">
                            <div class="sb-nav-link-icon"><i class="<?= $item['icon'] ?>"></i></div>
                            <?= $item['label'] ?>
                        </a>
                    <?php else: ?>
                        <?php $open = $under($item['match']); ?>
                        <a class="nav-link <?= $open ? '' : 'collapsed' ?>" href="#" data-bs-toggle="collapse"
                            data-bs-target="#menu-<?= $i ?>" aria-expanded="<?= $open ? 'true' : 'false' ?>" aria-controls="menu-<?= $i ?>">
                            <div class="sb-nav-link-icon"><i class="<?= $item['icon'] ?>"></i></div>
                            <?= $item['label'] ?>
                            <div class="sb-sidenav-collapse-arrow"><i class="bi bi-chevron-down"></i></div>
                        </a>
                        <div class="collapse <?= $open ? 'show' : '' ?>" id="menu-<?= $i ?>" data-bs-parent="#sidenavAccordion">
                            <nav class="sb-sidenav-menu-nested nav">
                                <?php foreach ($item['children'] as $child): ?>
                                    <?php $exact = in_array($current, array_map(fn($c) => $href($c['path']), $item['children']), true); ?>
                                    <a class="nav-link <?= $current === $href($child['path']) || (!$exact && $open && $child === $item['children'][0]) ? 'active' : '' ?>"
                                        href="<?= $href($child['path']) ?>">
                                        <div class="sb-nav-link-icon"><i class="<?= $child['icon'] ?>"></i></div>
                                        <?= $child['label'] ?>
                                    </a>
                                <?php endforeach; ?>
                            </nav>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="sb-sidenav-footer">
            <div class="small">Logged in as:</div>
            <?= htmlspecialchars($shell['name']) ?>
        </div>
    </nav>
</div>
