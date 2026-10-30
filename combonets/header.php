<?php

/**
 * Site header shared by all pages (except the login page).
 * Shows the logged-in user and the Log Out button.
 *
 * Usage:  renderHeader('collection');
 * @param string $active the current page: 'home', 'collection', 'coins' or 'identify'
 */
function renderHeader($active = '')
{
    $current = function ($page) use ($active) {
        return $page === $active ? ' class="active" aria-current="page"' : '';
    };
    $user = currentUser();
    ?>
    <header class="siteHeader">
        <div class="headerInner">
            <a class="brand" href="index.php">
                <span class="brandMark" aria-hidden="true">&euro;</span>
                <span class="brandName">Coin Vault</span>
            </a>

            <!-- Phone only: camera shortcut and menu button -->
            <a class="identifyQuick" href="identify.php" aria-label="Identify coin">
                <span class="navCameraIcon" aria-hidden="true"></span>
            </a>
            <button type="button" class="menuToggle" aria-label="Open menu" aria-expanded="false" aria-controls="mainNav">
                <span></span><span></span><span></span>
            </button>

            <nav class="mainNav" id="mainNav">
                <ul class="navLinks">
                    <li><a href="index.php"<?= $current('home') ?>>Home</a></li>
                    <li><a href="my-collection.php"<?= $current('collection') ?>>My Collection</a></li>
                    <li><a href="coins.php?type=2euro"<?= $current('coins') ?>>Global Coins</a></li>
                </ul>

                <div class="navActions">
                    <a class="navButton identify<?= $active === 'identify' ? ' active' : '' ?>" href="identify.php"<?= $active === 'identify' ? ' aria-current="page"' : '' ?>>
                        <span class="navCameraIcon" aria-hidden="true"></span>
                        Identify Coin
                    </a>

                    <?php if ($user): ?>
                        <!-- Log out with POST (see logout.php) -->
                        <form class="logoutForm" method="post" action="logout.php">
                            <span class="navUser" title="Logged in as <?= e($user['username']) ?>"><?= e($user['username']) ?></span>
                            <button type="submit" class="navButton ghost">Log Out</button>
                        </form>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>
    <?php
}
