<link rel="stylesheet" href="./CSS/partials.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.1/css/all.min.css">
<script src="./JS/partials.js" defer></script>
<header>
    <div class="main_header">
        <a href="index.php"><img src="./Images/Pharmacy X.png" alt="PharmacyX Logo"></a>
        <nav>
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="products.php">Products</a></li>
                <li><a href="aboutUs.php">About</a></li>
                <li><a href="contact.php">Contact</a></li>
            </ul>
        </nav>

        <?php
        if (!isset($_SESSION['username'])) {
            echo '<button type="button" onclick="window.location.href=\'signin.php\'">Sign in</button>';
        } else {
            $dbLink = '';
            $role = $_SESSION['user_type'] ?? '';
            if ($role === 'Admin') {
                $dbLink = '<a href="./admin_DB.php">Admin DB</a>';
            } elseif ($role === 'Manager') {
                $dbLink = '<a href="./manager_DB.php">Manager DB</a>';
            } elseif ($role === 'Customer') {
                $dbLink = '<a href="./my_orders.php">My Orders</a>';
            }

            $baseProfilePicUrl = './Images/Profile_Pics/';
            $storedPic = !empty($_SESSION['profilePic_url']) ? basename((string)$_SESSION['profilePic_url']) : '';
            $profilePicUrl = $storedPic !== ''
                ? $baseProfilePicUrl . rawurlencode($storedPic)
                : './Images/Profile_Pics/student-avatar-illustratio.jpg';
            $displayName = htmlspecialchars((string)($_SESSION['firstname'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        ?>
            <div class="user_profile" onclick="dropdownmenu()">
                <img src="<?php echo htmlspecialchars($profilePicUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" alt="User Profile">
                <h3 class="username no-select">Hello <?php echo $displayName; ?> <i class="fas fa-caret-down"></i></h3>
                <div class="Profile_dropdown" id="prof_dropdown">
                    <div class="dropdown_items">
                        <a href="my_account.php">My Profile</a>
                        <?php echo $dbLink; ?>
                        <a onclick="return confirm('Do you want to sign out now?')" href="logout.php">Sign Out</a>
                    </div>
                </div>
            </div>
        <?php
        }
        ?>
    </div>
</header>
