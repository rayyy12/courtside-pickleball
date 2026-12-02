<nav class="navbar navbar-expand-lg navbar-dark bg-club shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">CourtSide Pickleball</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarSupportedContent">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link" href="index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="courts.php">Courts</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="open_play.php">Open Play</a>
                </li>

                <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'Player') { ?>
                    <li class="nav-item">
                        <a class="nav-link" href="player_dashboard.php">My Bookings</a>
                    </li>
                <?php } ?>

                <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'Manager') { ?>
                    <li class="nav-item">
                        <a class="nav-link" href="manager_dashboard.php">Manager Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage_courts.php">Manage Courts</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage_open_play.php">Manage Open Play</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage_blocks.php">Block Hours</a>
                    </li>
                <?php } ?>
            </ul>

            <div class="d-flex gap-2">
                <?php if (isset($_SESSION['user_id'])) { ?>
                    <a href="profile.php" class="btn btn-sm btn-outline-light">Profile (<?php echo $_SESSION['full_name']; ?>)</a>
                    <a href="logout.php" class="btn btn-sm btn-terracotta">Logout</a>
                <?php } else { ?>
                    <a href="login.php" class="btn btn-sm btn-outline-light">Login</a>
                    <a href="register_player.php" class="btn btn-sm btn-terracotta">Sign Up</a>
                <?php } ?>
            </div>
        </div>
    </div>
</nav>
