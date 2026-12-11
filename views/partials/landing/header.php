<header id="header" class="fixed-top">
    <div class="container d-flex align-items-center">
        <a href="/welcome" class="logo me-auto"><img src="/assets/frontend/images/leave2-logo.webp" alt="leave-logo"
                class="img-fluid"></a>

        <nav id="navbar" class="navbar">
            <ul>
                <li><a class="nav-link scrollto active" href="#hero">Home</a></li>
                <li><a class="nav-link scrollto" href="#about">About</a></li>
                <li><a class="nav-link bg-red-500" href="/login">Login</a></li>
                <li><a class="getstarted scrollto" href="/register">Get Started</a></li>
                <li class="ms-4"><?php $themeToggleClass = 'text-white'; require __DIR__ . '/../theme-toggle.php'; ?></li>
            </ul>
            <i class="bi bi-list mobile-nav-toggle"></i>
        </nav>
    </div>
</header>
