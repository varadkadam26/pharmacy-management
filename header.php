<?php
$pxCurrent = basename((string)($_SERVER['PHP_SELF'] ?? 'index.php'));
$pxIsLoggedIn = !empty($_SESSION['username']);
$pxRole = (string)($_SESSION['user_type'] ?? '');
$pxFirstName = htmlspecialchars((string)($_SESSION['firstname'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$pxStoredPic = !empty($_SESSION['profilePic_url']) ? basename((string)$_SESSION['profilePic_url']) : '';
$pxAvatarUrl = $pxStoredPic !== ''
    ? './Images/Profile_Pics/' . rawurlencode($pxStoredPic)
    : './Images/Profile_Pics/student-avatar-illustratio.jpg';

$pxDashUrl = './my_orders.php';
$pxDashLabel = 'My Orders';
if ($pxRole === 'Admin') {
    $pxDashUrl = './admin_DB.php';
    $pxDashLabel = 'Admin Console';
} elseif ($pxRole === 'Manager') {
    $pxDashUrl = './manager_DB.php';
    $pxDashLabel = 'Manager Console';
}
?>
<header class="px-header">
    <div class="px-container px-nav-inner">
        <a href="index.php" class="px-brand" aria-label="PharmacyX Home">
            <img src="./Images/Pharmacy X.png" alt="PharmacyX">
        </a>

        <nav aria-label="Primary">
            <ul class="px-nav-links">
                <li><a href="index.php" class="px-nav-link <?php echo $pxCurrent === 'index.php' ? 'is-active' : ''; ?>">Home</a></li>
                <li><a href="products.php" class="px-nav-link <?php echo $pxCurrent === 'products.php' ? 'is-active' : ''; ?>">Apothecary</a></li>
                <li><a href="aboutUs.php" class="px-nav-link <?php echo $pxCurrent === 'aboutUs.php' ? 'is-active' : ''; ?>">About</a></li>
                <li><a href="faq.php" class="px-nav-link <?php echo $pxCurrent === 'faq.php' ? 'is-active' : ''; ?>">FAQ</a></li>
                <li><a href="contact.php" class="px-nav-link <?php echo $pxCurrent === 'contact.php' ? 'is-active' : ''; ?>">Prescriptions</a></li>
            </ul>
        </nav>

        <div class="px-nav-actions">
            <a href="products.php" class="px-icon-btn px-hide-mobile" aria-label="Browse Products" title="Browse Products">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            </a>

            <?php if (!$pxIsLoggedIn): ?>
                <a href="signin.php" class="px-btn px-btn-primary px-btn-sm px-hide-mobile">Sign In</a>
            <?php else: ?>
                <div class="px-profile-wrap px-hide-mobile">
                    <button type="button" class="px-profile-trigger" data-dropdown-toggle="px-prof-menu" aria-expanded="false">
                        <img src="<?php echo htmlspecialchars($pxAvatarUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" alt="Profile" class="px-profile-avatar">
                        <span class="px-profile-name"><?php echo $pxFirstName; ?></span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="px-dropdown" id="px-prof-menu" role="menu">
                        <div class="px-dropdown-meta">
                            <span class="px-dropdown-role"><?php echo htmlspecialchars($pxRole, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></span>
                        </div>
                        <a href="my_account.php">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M20 21a8 8 0 0 0-16 0"/></svg>
                            My Profile
                        </a>
                        <a href="<?php echo $pxDashUrl; ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                            <?php echo $pxDashLabel; ?>
                        </a>
                        <a href="logout.php" class="is-danger" onclick="return confirm('Do you want to sign out now?')">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                            Sign Out
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <button type="button" class="px-burger" data-drawer-open aria-label="Open menu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><line x1="3" y1="7" x2="21" y2="7"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="17" x2="21" y2="17"/></svg>
            </button>
        </div>
    </div>
</header>

<div class="px-drawer-backdrop" id="px-drawer-backdrop"></div>
<aside class="px-drawer" id="px-mobile-drawer" aria-label="Mobile navigation">
    <div class="px-drawer-head">
        <a href="index.php" class="px-brand">
            <img src="./Images/Pharmacy X.png" alt="PharmacyX">
        </a>
        <button type="button" class="px-icon-btn" data-drawer-close aria-label="Close menu">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
    </div>

    <ul class="px-drawer-links">
        <li><a href="index.php">Home <span>&rarr;</span></a></li>
        <li><a href="products.php">Apothecary <span>&rarr;</span></a></li>
        <li><a href="aboutUs.php">About <span>&rarr;</span></a></li>
        <li><a href="faq.php">FAQ <span>&rarr;</span></a></li>
        <li><a href="contact.php">Prescriptions <span>&rarr;</span></a></li>
    </ul>

    <div style="margin-top:auto; display:flex; flex-direction:column; gap:10px;">
        <?php if (!$pxIsLoggedIn): ?>
            <a href="signin.php" class="px-btn px-btn-primary px-btn-block">Sign In</a>
            <a href="register.php" class="px-btn px-btn-outline px-btn-block">Create Account</a>
        <?php else: ?>
            <a href="my_account.php" class="px-btn px-btn-outline px-btn-block">My Profile (<?php echo $pxFirstName; ?>)</a>
            <a href="<?php echo $pxDashUrl; ?>" class="px-btn px-btn-primary px-btn-block"><?php echo $pxDashLabel; ?></a>
            <a href="logout.php" class="px-btn px-btn-danger px-btn-block" onclick="return confirm('Do you want to sign out now?')">Sign Out</a>
        <?php endif; ?>
    </div>
</aside>
