<?php /** @var array $shell role, name and the role's menu items from the controller */ ?>
<div id="layoutSidenav_nav">
    <nav class="sb-sidenav accordion sb-sidenav-dark" id="sidenavAccordion">
        <div class="sb-sidenav-menu">
            <div class="nav">
                <div class="sb-sidenav-menu-heading">MENU</div>
                <?php foreach ($shell['menu'] as $item): ?>
                    <a class="nav-link" href="/<?= $shell['role'] ?>/<?= $item['path'] ?>">
                        <div class="sb-nav-link-icon"><i class="<?= $item['icon'] ?>"></i></div>
                        <?= $item['label'] ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="sb-sidenav-footer">
                <div class="small">Logged in as:</div>
                <?= $shell['name'] ?>
            </div>
        </div>
    </nav>
</div>
