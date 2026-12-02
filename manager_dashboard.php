<?php
include "connect.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Manager') {
    header("Location: login.php");
    exit;
}

$manager_id = $_SESSION['user_id'];
$msg = "";
$err = "";

// get manager's venue
$v_res = sqlsrv_query($conn, "SELECT * FROM VENUES WHERE Manager_ID = '$manager_id'");
$venue = sqlsrv_fetch_array($v_res);

if (!$venue) {
    die("No venue assigned to this manager.");
}

$venue_id = $venue['Venue_ID'];

// update venue settings
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_venue'])) {
    $v_name = str_replace("'", "''", $_POST['venue_name']);
    $v_loc = str_replace("'", "''", $_POST['location']);
    $v_desc = str_replace("'", "''", $_POST['description']);
    $open_hr = (int)$_POST['opening_hour'];
    $close_hr = (int)$_POST['closing_hour'];
    $v_photo = $venue['Venue_Photo'];

    if ($close_hr <= $open_hr) {
        $err = "Closing hour must be later than opening hour.";
    } else {
        if ($_FILES["venue_photo"]["name"] != "") {
            $destination = "uploads/";
            $filename = basename($_FILES["venue_photo"]["name"]);
            $targetfilepath = $destination . $filename;
            $allowfile = array("jpg", "jpeg", "png", "gif");
            $filetype = pathinfo($targetfilepath, PATHINFO_EXTENSION);

            if (in_array(strtolower($filetype), $allowfile)) {
                $finalfolder = move_uploaded_file($_FILES["venue_photo"]["tmp_name"], $targetfilepath);
                if ($finalfolder) {
                    $v_photo = $targetfilepath;
                }
            }
        }

        $upd = "UPDATE VENUES
                SET Venue_Name = '$v_name',
                    Location = '$v_loc',
                    Description = '$v_desc',
                    Opening_Hour = '$open_hr',
                    Closing_Hour = '$close_hr',
                    Venue_Photo = '$v_photo'
                WHERE Venue_ID = '$venue_id'";
        sqlsrv_query($conn, $upd);
        $msg = "Venue information saved!";

        $v_res = sqlsrv_query($conn, "SELECT * FROM VENUES WHERE Venue_ID = '$venue_id'");
        $venue = sqlsrv_fetch_array($v_res);
    }
}

// upcoming bookings at this venue
$recent_sql = "SELECT TOP 8 b.*, c.Court_Name, p.Full_Name
               FROM COURT_BOOKINGS b
               INNER JOIN COURTS c ON b.Court_ID = c.Court_ID
               LEFT JOIN USER_PROFILES p ON b.Player_ID = p.User_ID
               WHERE c.Venue_ID = '$venue_id' AND b.Booking_Date >= CAST(GETDATE() AS DATE)
               ORDER BY b.Booking_Date ASC, b.Start_Time ASC";
$recent_res = sqlsrv_query($conn, $recent_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Dashboard - <?php echo $venue['Venue_Name']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "navbar.php"; ?>

<section class="bg-sage py-4 border-bottom">
    <div class="container">
        <h2 class="fw-bold text-club mb-1"><?php echo $venue['Venue_Name']; ?> — Manager Dashboard</h2>
        <p class="text-secondary mb-0"><?php echo $venue['Location']; ?></p>
    </div>
</section>

<div class="container py-4">
    <?php if ($msg != "") { ?>
        <div class="alert alert-success"><?php echo $msg; ?></div>
    <?php } ?>
    <?php if ($err != "") { ?>
        <div class="alert alert-danger"><?php echo $err; ?></div>
    <?php } ?>

    <!-- 3 Management Navigation Cards -->
    <div class="row g-4 mb-4">
        <div class="col-12 col-md-4">
            <div class="card h-100 shadow-sm border-0 card-hover">
                <div class="card-body">
                    <span class="badge badge-sage mb-2">Courts &amp; Rentals</span>
                    <h5 class="card-title fw-bold text-club">Manage Courts</h5>
                    <p class="card-text text-secondary small">Add or edit courts, create walk-in court rentals, and update booking statuses.</p>
                </div>
                <div class="card-footer bg-transparent border-0 pb-3">
                    <a href="manage_courts.php" class="btn btn-club w-100">Open Court Rentals</a>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="card h-100 shadow-sm border-0 card-hover">
                <div class="card-body">
                    <span class="badge badge-sage mb-2">Public Sessions</span>
                    <h5 class="card-title fw-bold text-club">Manage Open Plays</h5>
                    <p class="card-text text-secondary small">Create, edit, or delete Open Play sessions and check registered player rosters.</p>
                </div>
                <div class="card-footer bg-transparent border-0 pb-3">
                    <a href="manage_open_play.php" class="btn btn-club w-100">Open Play Manager</a>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="card h-100 shadow-sm border-0 card-hover">
                <div class="card-body">
                    <span class="badge badge-terracotta mb-2">Schedule Control</span>
                    <h5 class="card-title fw-bold text-club">Block Unavailable Hours</h5>
                    <p class="card-text text-secondary small">Block out court hours for maintenance, resurfacing, or holiday closures.</p>
                </div>
                <div class="card-footer bg-transparent border-0 pb-3">
                    <a href="manage_blocks.php" class="btn btn-terracotta w-100">Manage Blocked Hours</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Upcoming Bookings Monitor -->
        <div class="col-12 col-lg-7">
            <div class="card shadow-sm border-0 p-4 h-100">
                <h5 class="fw-bold text-club mb-3">Upcoming Court Bookings</h5>
                <div class="table-responsive">
                    <table class="table table-bordered table-club align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Ref No.</th>
                                <th>Court</th>
                                <th>Booked By</th>
                                <th>Date &amp; Time</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $cnt = 0;
                            while ($rb = sqlsrv_fetch_array($recent_res)) {
                                $cnt = $cnt + 1;
                            ?>
                                <tr>
                                    <td><a href="receipt.php?type=court&id=<?php echo $rb['Booking_ID']; ?>"><?php echo $rb['Reference_No']; ?></a></td>
                                    <td class="fw-bold"><?php echo $rb['Court_Name']; ?></td>
                                    <td><?php echo $rb['Full_Name']; ?></td>
                                    <td>
                                        <?php echo date("M d, Y", strtotime($rb['Booking_Date'])); ?><br>
                                        <small><?php echo date("g:i A", strtotime($rb['Start_Time'])); ?> - <?php echo date("g:i A", strtotime($rb['End_Time'])); ?></small>
                                    </td>
                                    <td><?php echo $rb['Booking_Status']; ?></td>
                                </tr>
                            <?php } ?>
                            <?php if ($cnt == 0) { ?>
                                <tr><td colspan="5" class="text-center text-muted py-3">No upcoming bookings yet.</td></tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Edit Venue Information & Photo -->
        <div class="col-12 col-lg-5">
            <div class="card shadow-sm border-0 p-4">
                <h5 class="fw-bold text-club mb-3">Venue Profile &amp; Photo</h5>
                <img src="<?php if (file_exists($venue['Venue_Photo'])) echo $venue['Venue_Photo']; else echo 'images/venue_1.jpg'; ?>" alt="Venue" class="img-fluid rounded mb-3" style="height: 170px; width: 100%; object-fit: cover;">

                <form action="manager_dashboard.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="update_venue" value="1">
                    <div class="mb-2">
                        <label class="form-label fw-bold small">Venue Name</label>
                        <input type="text" name="venue_name" class="form-control form-control-sm" value="<?php echo $venue['Venue_Name']; ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold small">Location</label>
                        <input type="text" name="location" class="form-control form-control-sm" value="<?php echo $venue['Location']; ?>" required>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label fw-bold small">Opening Hour (24h)</label>
                            <input type="number" min="4" max="12" name="opening_hour" class="form-control form-control-sm" value="<?php echo $venue['Opening_Hour']; ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold small">Closing Hour (24h)</label>
                            <input type="number" min="15" max="23" name="closing_hour" class="form-control form-control-sm" value="<?php echo $venue['Closing_Hour']; ?>" required>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold small">Update Photo</label>
                        <input type="file" name="venue_photo" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.gif">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Description</label>
                        <textarea name="description" rows="2" class="form-control form-control-sm"><?php echo $venue['Description']; ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-club btn-sm w-100">Save Venue Settings</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
