<?php
include "connect.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = str_replace("'", "''", $_POST['email']);
    $password = str_replace("'", "''", $_POST['password']);

    $sql = "SELECT u.User_ID, u.Email, u.Role, p.Full_Name
            FROM USERS u
            LEFT JOIN USER_PROFILES p ON u.User_ID = p.User_ID
            WHERE u.Email = '$email' AND u.Password = '$password'";
    $result = sqlsrv_query($conn, $sql);

    if ($result === false) {
        die(print_r(sqlsrv_errors(), true));
    }

    $row = sqlsrv_fetch_array($result);

    if ($row) {
        $_SESSION['user_id'] = $row['User_ID'];
        $_SESSION['email'] = $row['Email'];
        $_SESSION['role'] = $row['Role'];
        $_SESSION['full_name'] = $row['Full_Name'];

        if ($row['Role'] == 'Manager') {
            header("Location: manager_dashboard.php");
        } else {
            header("Location: player_dashboard.php");
        }
        exit;
    } else {
        $error = "Incorrect email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - CourtSide Pickleball</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "navbar.php"; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-6 col-lg-5">
            <div class="card shadow-sm border-0 p-4">
                <div class="card-body">
                    <h3 class="fw-bold text-center text-club mb-3">Account Login</h3>

                    <?php if (isset($_GET['registered'])) { ?>
                        <div class="alert alert-success">Registration complete! Please log in.</div>
                    <?php } ?>

                    <?php if ($error != "") { ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php } ?>

                    <div class="bg-sage rounded p-3 mb-4 small">
                        <strong>Sample Demo Accounts:</strong><br>
                        Player: <code>mirai@courtside.com</code> / <code>player123</code><br>
                        Manager: <code>manager@courtside.com</code> / <code>manager123</code>
                    </div>

                    <form action="login.php" method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Email Address</label>
                            <input type="email" name="email" class="form-control" value="mirai@courtside.com" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Password</label>
                            <input type="password" name="password" class="form-control" placeholder="player123" required>
                        </div>

                        <button type="submit" class="btn btn-club w-100">Login</button>
                    </form>

                    <hr class="my-4">
                    <div class="text-center small">
                        <p class="mb-1">Need an account?</p>
                        <a href="register_player.php" class="text-club fw-bold me-3">Register as Player</a>
                        <a href="register_manager.php" class="text-club fw-bold">Register as Venue Manager</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
