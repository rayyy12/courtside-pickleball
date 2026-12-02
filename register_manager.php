<?php
include "connect.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = str_replace("'", "''", $_POST['email']);
    $password = str_replace("'", "''", $_POST['password']);
    $fullname = str_replace("'", "''", $_POST['fullname']);
    $mobile = str_replace("'", "''", $_POST['mobile']);

    $venue_name = str_replace("'", "''", $_POST['venue_name']);
    $location = str_replace("'", "''", $_POST['location']);
    $description = str_replace("'", "''", $_POST['description']);
    $opening_hour = $_POST['opening_hour'];
    $closing_hour = $_POST['closing_hour'];

    $court_name = str_replace("'", "''", $_POST['court_name']);
    $court_type = str_replace("'", "''", $_POST['court_type']);
    $hourly_rate = $_POST['hourly_rate'];

    $check_sql = "SELECT User_ID FROM USERS WHERE Email = '$email'";
    $check_res = sqlsrv_query($conn, $check_sql);

    if (sqlsrv_fetch_array($check_res)) {
        $error = "Email is already registered.";
    } elseif ($closing_hour <= $opening_hour) {
        $error = "Closing hour must be later than opening hour.";
    } else {
        // insert manager account
        $sql1 = "INSERT INTO USERS (Email, Password, Role) VALUES ('$email', '$password', 'Manager')";
        $result1 = sqlsrv_query($conn, $sql1);
        if ($result1 === false) {
            die(print_r(sqlsrv_errors(), true));
        }

        // get manager id
        $sql2 = "SELECT MAX(User_ID) AS NEWID FROM USERS";
        $result2 = sqlsrv_query($conn, $sql2);
        $userarray = sqlsrv_fetch_array($result2);
        $manager_id = $userarray['NEWID'];

        // insert manager profile
        $sql3 = "INSERT INTO USER_PROFILES (User_ID, Full_Name, Mobile_Number, City, Preferred_Sports, Skill_Level, Avatar_Path, Bio)
                 VALUES ('$manager_id', '$fullname', '$mobile', '$location', 'Pickleball', 'Venue Manager', 'images/avatar.svg', 'Facility Manager')";
        sqlsrv_query($conn, $sql3);

        // upload venue photo if provided
        $venue_photo = "images/venue_1.jpg";
        if ($_FILES["venue_photo"]["name"] != "") {
            $destination = "uploads/";
            $filename = basename($_FILES["venue_photo"]["name"]);
            $targetfilepath = $destination . $filename;
            $allowfile = array("jpg", "jpeg", "png", "gif");
            $filetype = pathinfo($targetfilepath, PATHINFO_EXTENSION);

            if (in_array(strtolower($filetype), $allowfile)) {
                $finalfolder = move_uploaded_file($_FILES["venue_photo"]["tmp_name"], $targetfilepath);
                if ($finalfolder) {
                    $venue_photo = $targetfilepath;
                }
            }
        }

        // insert venue
        $sql4 = "INSERT INTO VENUES (Manager_ID, Venue_Name, Location, Description, Opening_Hour, Closing_Hour, Venue_Photo)
                 VALUES ('$manager_id', '$venue_name', '$location', '$description', '$opening_hour', '$closing_hour', '$venue_photo')";
        $result4 = sqlsrv_query($conn, $sql4);
        if ($result4 === false) {
            die(print_r(sqlsrv_errors(), true));
        }

        // get venue id and add initial court
        $sql5 = "SELECT MAX(Venue_ID) AS VID FROM VENUES";
        $res5 = sqlsrv_query($conn, $sql5);
        $varr = sqlsrv_fetch_array($res5);
        $venue_id = $varr['VID'];

        $sql6 = "INSERT INTO COURTS (Venue_ID, Court_Name, Court_Type, Hourly_Rate, Status)
                 VALUES ('$venue_id', '$court_name', '$court_type', '$hourly_rate', 'Active')";
        sqlsrv_query($conn, $sql6);

        header("Location: login.php?registered=1");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Venue Registration - CourtSide Pickleball</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "navbar.php"; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-9 col-lg-8">
            <div class="card shadow-sm border-0 p-4">
                <div class="card-body">
                    <h3 class="fw-bold text-club mb-3">Venue Manager Registration</h3>

                    <?php if ($error != "") { ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php } ?>

                    <form action="register_manager.php" method="POST" enctype="multipart/form-data">
                        <h6 class="fw-bold text-club border-bottom pb-2 mb-3">1) Manager Account</h6>
                        <div class="row g-3 mb-4">
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold">Manager Name *</label>
                                <input type="text" name="fullname" class="form-control" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold">Contact Number *</label>
                                <input type="tel" name="mobile" class="form-control" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold">Email *</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold">Password *</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                        </div>

                        <h6 class="fw-bold text-club border-bottom pb-2 mb-3">2) Facility Information</h6>
                        <div class="row g-3 mb-4">
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold">Venue Name *</label>
                                <input type="text" name="venue_name" class="form-control" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold">Location / City *</label>
                                <input type="text" name="location" class="form-control" required>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-bold">Opening Hour</label>
                                <select name="opening_hour" class="form-select">
                                    <option value="5">5:00 AM</option>
                                    <option value="6" selected>6:00 AM</option>
                                    <option value="7">7:00 AM</option>
                                    <option value="8">8:00 AM</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-bold">Closing Hour</label>
                                <select name="closing_hour" class="form-select">
                                    <option value="20">8:00 PM</option>
                                    <option value="21">9:00 PM</option>
                                    <option value="22" selected>10:00 PM</option>
                                    <option value="23">11:00 PM</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-bold">Venue Photo</label>
                                <input type="file" name="venue_photo" class="form-control" accept=".jpg,.jpeg,.png,.gif">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-bold">Description</label>
                                <textarea name="description" rows="2" class="form-control"></textarea>
                            </div>
                        </div>

                        <h6 class="fw-bold text-club border-bottom pb-2 mb-3">3) First Court Setup</h6>
                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-5">
                                <label class="form-label fw-bold">Court Name *</label>
                                <input type="text" name="court_name" class="form-control" value="Court 1" required>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-bold">Court Type</label>
                                <select name="court_type" class="form-select">
                                    <option value="Indoor Acrylic">Indoor Acrylic</option>
                                    <option value="Indoor Cushion">Indoor Cushion</option>
                                    <option value="Covered Acrylic">Covered Acrylic</option>
                                    <option value="Outdoor Hardcourt">Outdoor Hardcourt</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label fw-bold">Hourly Rate (PHP) *</label>
                                <input type="number" step="0.01" name="hourly_rate" class="form-control" value="350" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-club w-100 mt-2">Register Venue</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
