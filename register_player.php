<?php
include "connect.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = str_replace("'", "''", $_POST['email']);
    $password = str_replace("'", "''", $_POST['password']);
    $fullname = str_replace("'", "''", $_POST['fullname']);
    $mobile = str_replace("'", "''", $_POST['mobile']);
    $city = str_replace("'", "''", $_POST['city']);
    $preferred_sports = str_replace("'", "''", $_POST['preferred_sports']);
    $skill_level = str_replace("'", "''", $_POST['skill_level']);
    $bio = str_replace("'", "''", $_POST['bio']);

    // check if email is already used
    $check_sql = "SELECT User_ID FROM USERS WHERE Email = '$email'";
    $check_res = sqlsrv_query($conn, $check_sql);

    if (sqlsrv_fetch_array($check_res)) {
        $error = "Email is already registered.";
    } else {
        // insert account info
        $sql1 = "INSERT INTO USERS (Email, Password, Role) VALUES ('$email', '$password', 'Player')";
        $result1 = sqlsrv_query($conn, $sql1);

        if ($result1 === false) {
            die(print_r(sqlsrv_errors(), true));
        }

        // get new user id
        $sql2 = "SELECT MAX(User_ID) AS NEWID FROM USERS";
        $result2 = sqlsrv_query($conn, $sql2);
        $userarray = sqlsrv_fetch_array($result2);
        $userid = $userarray['NEWID'];

        // upload avatar if selected
        $avatar_path = "images/avatar.svg";
        if ($_FILES["avatar"]["name"] != "") {
            $destination = "uploads/";
            $filename = basename($_FILES["avatar"]["name"]);
            $targetfilepath = $destination . $filename;
            $allowfile = array("jpg", "jpeg", "png", "gif");
            $filetype = pathinfo($targetfilepath, PATHINFO_EXTENSION);

            if (in_array(strtolower($filetype), $allowfile)) {
                $finalfolder = move_uploaded_file($_FILES["avatar"]["tmp_name"], $targetfilepath);
                if ($finalfolder) {
                    $avatar_path = $targetfilepath;
                }
            }
        }

        // insert personal details
        $sql3 = "INSERT INTO USER_PROFILES (User_ID, Full_Name, Mobile_Number, City, Preferred_Sports, Skill_Level, Avatar_Path, Bio)
                 VALUES ('$userid', '$fullname', '$mobile', '$city', '$preferred_sports', '$skill_level', '$avatar_path', '$bio')";
        $result3 = sqlsrv_query($conn, $sql3);

        if ($result3) {
            header("Location: login.php?registered=1");
            exit;
        } else {
            die(print_r(sqlsrv_errors(), true));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Player Registration - CourtSide Pickleball</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "navbar.php"; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-7">
            <div class="card shadow-sm border-0 p-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="fw-bold text-club mb-0">Player Registration</h3>
                        <a href="register_manager.php" class="small text-club fw-bold">Registering a Venue instead?</a>
                    </div>

                    <?php if ($error != "") { ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php } ?>

                    <form action="register_player.php" method="POST" enctype="multipart/form-data">
                        <h6 class="fw-bold text-club border-bottom pb-2 mb-3">1) Account Information</h6>
                        <div class="row g-3 mb-4">
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold">Email *</label>
                                <input type="email" name="email" maxlength="100" class="form-control" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold">Password *</label>
                                <input type="password" name="password" maxlength="100" class="form-control" required>
                            </div>
                        </div>

                        <h6 class="fw-bold text-club border-bottom pb-2 mb-3">2) Player Profile</h6>
                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold">Full Name *</label>
                                <input type="text" name="fullname" maxlength="100" class="form-control" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold">Mobile Number</label>
                                <input type="tel" name="mobile" maxlength="20" class="form-control" placeholder="0917 123 4567">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold">City</label>
                                <input type="text" name="city" maxlength="50" class="form-control" placeholder="Dasmarinas, Cavite">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold">Preferred Format</label>
                                <select name="preferred_sports" class="form-select">
                                    <option value="Pickleball (Doubles)">Pickleball (Doubles)</option>
                                    <option value="Pickleball (Singles)">Pickleball (Singles)</option>
                                    <option value="Pickleball (Mixed Doubles)">Pickleball (Mixed Doubles)</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold">Skill Level</label>
                                <select name="skill_level" class="form-select">
                                    <option value="Beginner (2.0 - 2.5)">Beginner (2.0 - 2.5)</option>
                                    <option value="Intermediate (3.0 - 3.5)">Intermediate (3.0 - 3.5)</option>
                                    <option value="Advanced (4.0+)">Advanced (4.0+)</option>
                                    <option value="All Levels">All Levels</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold">Avatar Picture</label>
                                <input type="file" name="avatar" class="form-control" accept=".jpg,.jpeg,.png,.gif">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-bold">Short Bio</label>
                                <textarea name="bio" maxlength="280" rows="2" class="form-control"></textarea>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-club w-100 mt-2">Create Player Account</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
