<header id="main-header" data-responsive-nav>
    <a href="/" class="navbar-brand" aria-label="Display Manager - Hotel Ponte Sisto: Homepage">
        <img src="/assets/logo-ponte-sisto-hr.svg" width="143" height="30" alt="Display Manager - Hotel Ponte Sisto">
        <span class="sr-only">Display Manager</span>
    </a>
    <button class="navbar-toggler" type="button" aria-controls="main-navigation" aria-expanded="false" data-nav-toggle>
        <i class="stitch stitch--menu color-text x1.5" aria-hidden="true"></i>
        <span class="sr-only">Menu</span>
    </button>
    <nav class="navbar" id="main-navigation" aria-label="Main navigation" data-nav-panel>
        <ul id="navigation-menu" class="navbar-menu">
            <?php if(isset($user) && $is_authenticated === true): ?>
            <?php if($user->data[0]->role==='editor'): ?>
                <li><a href="/rooms">Gestione Sale</a></li>
            <?php else: ?>
            <li><a href="/display">Display</a></li>
            <li><a href="/rooms">Gestione Sale</a></li>
            <li><a href="/notice">Avviso Generale</a></li>
            <li><a href="/clocks">Orologi</a></li>
            <li><a href="/gallery">Galleria</a></li>
            <?php endif; ?>
            <?php endif; ?>
        </ul>
    </nav>
    <?php if(isset($user) && $is_authenticated === true): ?>
    <div class="user-info">
        hello, <span class="username"><?php echo $user->data[0]->username; ?></span>
        <div id="toolbar">
            <button class="button" popovertarget="settings-menu"><span class="sr-only">Settings</span> <i class="stitch stitch--cog"></i></button>
            <a class="button" href="/user/logout"><span class="sr-only">Logout</span> <i class="stitch stitch--logout"></i></a>
        </div>
    </div>
    <div id="settings-menu" class="popover-menu" popover="auto">
        <ul>
            <?php if( $user->data[0]->role === 'admin'):  ?>
            <li class="menu-item"><a href="/user/list">All Users</a></li>
            <li class="menu-item"><a href="/user/create">Add a new User</a></li>
            <?php endif; ?>
            <li class="menu-item"><a href="/user/profile">Edit your Profile</a></li>

            <?php if ($gauge_available ?? false): ?>
                <li class="menu-item">
                    <form method="post" action="<?php echo $gauge_opted_in ? '/gauge/opt-out' : '/gauge/opt-in'; ?>" class="menu-form-action">
                        <?php csrf(); ?>
                        <button type="submit">
                            <?php echo $gauge_opted_in
                                    ? 'Disable Gauge'
                                    : 'Enable Gauge'; ?>
                        </button>
                    </form>
                </li>
            <?php endif; ?>
        </ul>
    </div>
    <?php endif; ?>
</header>
