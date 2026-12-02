<?php
include "connect.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fullname = str_replace("'", "''", $_POST['fullname']);
    $mobile = str_replace("'", "''", $_POST['mobile']);
    $city = str_replace("'", "''", $_POST['city']);
    $preferred_sports = str_replace("'", "''", $_POST['preferred_sports']);
    $skill_level = str_replace("'", "''", $_POST['skill_level']);
    $bio = str_replace("'", "''", $_POST['bio']);

    // get current avatar
    $cur_res = sqlsrv_query($conn, "SELECT Avatar_Path FROM USER_PROFILES WHERE User_ID = '$user_id'");
    $cur_row = sqlsrv_fetch_array($cur_res);
    $avatar_path = $cur_row['Avatar_Path'];

    // upload new avatar if provided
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

    $upd_sql = "UPDATE USER_PROFILES
                SET Full_Name = '$fullname',
                    Mobile_Number = '$mobile',
                    City = '$city',
                    Preferred_Sports = '$preferred_sports',
                    Skill_Level = '$skill_level',
                    Avatar_Path = '$avatar_path',
                    Bio = '$bio'
                WHERE User_ID = '$user_id'";
    sqlsrv_query($conn, $upd_sql);

    $_SESSION['full_name'] = $fullname;
    $success = "Profile saved!";
}

$sql = "SELECT u.Email, u.Role, p.*
        FROM USERS u
        LEFT JOIN USER_PROFILES p ON u.User_ID = p.User_ID
        WHERE u.User_ID = '$user_id'";
$res = sqlsrv_query($conn, $sql);
$profile = sqlsrv_fetch_array($res);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - CourtSide Pickleball</title>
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
                    <h3 class="fw-bold text-club mb-3">User Profile</h3>

                    <?php if ($success != "") { ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php } ?>

                    <form action="profile.php" method="POST" enctype="multipart/form-data">
                        <div class="text-center mb-4">
                            <img src="<?php if (file_exists($profile['Avatar_Path'])) echo $profile['Avatar_Path']; else echo 'images/avatar.svg'; ?>" alt="Avatar" class="avatar-img mb-2">
                            <div class="small text-muted"><?php echo $profile['Email']; ?> (<?php echo $profile['Role']; ?>)</div>
                        </div>

                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold">Full Name *</label>
                                <input type="text" name="fullname" class="form-control" value="<?php echo $profile['Full_Name']; ?>" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold">Mobile Number</label>
                                <input type="text" name="mobile" class="form-control" value="<?php echo $profile['Mobile_Number']; ?>">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold">City</label>
                                <input type="text" name="city" class="form-control" value="<?php echo $profile['City']; ?>">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold">Preferred Sports</label>
                                <select name="preferred_sports" class="form-select">
                                    <option value="<?php echo $profile['Preferred_Sports']; ?>" selected><?php echo $profile['Preferred_Sports']; ?> (Current)</option>
                                    <option value="Pickleball (Doubles)">Pickleball (Doubles)</option>
                                    <option value="Pickleball (Singles)">Pickleball (Singles)</option>
                                    <option value="Pickleball (Mixed Doubles)">Pickleball (Mixed Doubles)</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold">Skill Level</label>
                                <select name="skill_level" class="form-select">
                                    <option value="<?php echo $profile['Skill_Level']; ?>" selected><?php echo $profile['Skill_Level']; ?> (Current)</option>
                                    <option value="Beginner (2.0 - 2.5)">Beginner (2.0 - 2.5)</option>
                                    <option value="Intermediate (3.0 - 3.5)">Intermediate (3.0 - 3.5)</option>
                                    <option value="Advanced (4.0+)">Advanced (4.0+)</option>
                                    <option value="All Levels">All Levels</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold">Update Avatar</label>
                                <input type="file" name="avatar" class="form-control" accept=".jpg,.jpeg,.png,.gif">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-bold">Short Bio</label>
                                <textarea name="bio" rows="2" maxlength="280" class="form-control"><?php echo $profile['Bio']; ?></textarea>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-club w-100 mt-4">Update Profile</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
