<?php

/**
 * Site header shared by the PHP pages.
 * (index.html and identify.html are static and keep their own copy of this markup.)
 *
 * Usage:  renderHeader('collection');
 * @param string $active the current page: 'home', 'collection', 'coins' or 'identify'
 */
function renderHeader($active = '')
{
    $current = function ($page) use ($active) {
        return $page === $active ? ' class="active" aria-current="page"' : '';
    };
    ?>
    <header class="siteHeader">
        <div class="headerInner">
            <a class="brand" href="index.html">
                <span class="brandMark" aria-hidden="true">&euro;</span>
                <span class="brandName">Coin Vault</span>
            </a>

            <!-- Phone only: camera shortcut and menu button -->
            <a class="identifyQuick" href="identify.html" aria-label="Identify coin">
                <span class="navCameraIcon" aria-hidden="true"></span>
            </a>
            <button type="button" class="menuToggle" aria-label="Open menu" aria-expanded="false" aria-controls="mainNav">
                <span></span><span></span><span></span>
            </button>

            <nav class="mainNav" id="mainNav">
                <ul class="navLinks">
                    <li><a href="index.html"<?= $current('home') ?>>Home</a></li>
                    <li><a href="my-collection.php"<?= $current('collection') ?>>My Collection</a></li>
                    <li><a href="coins.php?type=2euro"<?= $current('coins') ?>>Global Coins</a></li>
                </ul>

                <div class="navActions">
                    <a class="navButton identify" href="identify.html">
                        <span class="navCameraIcon" aria-hidden="true"></span>
                        Identify Coin
                    </a>
                    <a class="navButton ghost" href="#">Log In</a>
                    <a class="navButton solid" href="#">Register</a>
                </div>
            </nav>
        </div>
    </header>
    <?php
}
