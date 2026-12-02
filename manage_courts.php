<?php
include "connect.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Manager') {
    header("Location: login.php");
    exit;
}

$manager_id = $_SESSION['user_id'];
$v_res = sqlsrv_query($conn, "SELECT * FROM VENUES WHERE Manager_ID = '$manager_id'");
$venue = sqlsrv_fetch_array($v_res);
$venue_id = $venue['Venue_ID'];

$msg = "";
$err = "";

// update booking status
if (isset($_GET['set_status']) && isset($_GET['booking_id'])) {
    $bid = (int)$_GET['booking_id'];
    $new_status = str_replace("'", "''", $_GET['set_status']);
    $chk = sqlsrv_query($conn, "SELECT b.Booking_ID FROM COURT_BOOKINGS b INNER JOIN COURTS c ON b.Court_ID = c.Court_ID WHERE b.Booking_ID = '$bid' AND c.Venue_ID = '$venue_id'");
    if (sqlsrv_fetch_array($chk)) {
        sqlsrv_query($conn, "UPDATE COURT_BOOKINGS SET Booking_Status = '$new_status' WHERE Booking_ID = '$bid'");
        $msg = "Booking status updated to $new_status.";
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $form_type = $_POST['form_type'];

    if ($form_type == "save_court") {
        $cid = (int)$_POST['court_id'];
        $c_name = str_replace("'", "''", $_POST['court_name']);
        $c_type = str_replace("'", "''", $_POST['court_type']);
        $c_rate = $_POST['hourly_rate'];
        $c_status = str_replace("'", "''", $_POST['status']);

        if ($cid > 0) {
            sqlsrv_query($conn, "UPDATE COURTS SET Court_Name = '$c_name', Court_Type = '$c_type', Hourly_Rate = '$c_rate', Status = '$c_status' WHERE Court_ID = '$cid' AND Venue_ID = '$venue_id'");
            $msg = "Court updated!";
        } else {
            sqlsrv_query($conn, "INSERT INTO COURTS (Venue_ID, Court_Name, Court_Type, Hourly_Rate, Status) VALUES ('$venue_id', '$c_name', '$c_type', '$c_rate', '$c_status')");
            $msg = "New court added!";
        }
    } elseif ($form_type == "create_rental") {
        $rent_court_id = (int)$_POST['court_id'];
        $rent_player_id = (int)$_POST['player_id'];
        $rent_date = str_replace("'", "''", $_POST['booking_date']);
        $start_hr = (int)$_POST['start_hour'];
        $duration = (int)$_POST['duration'];
        $notes = str_replace("'", "''", $_POST['notes']);

        $end_hr = $start_hr + $duration;
        $c_info_res = sqlsrv_query($conn, "SELECT Hourly_Rate FROM COURTS WHERE Court_ID = '$rent_court_id' AND Venue_ID = '$venue_id'");
        $c_info = sqlsrv_fetch_array($c_info_res);

        if ($end_hr > $venue['Closing_Hour']) {
            $err = "Duration exceeds venue closing hour.";
        } else {
            $start_str = ($start_hr < 10 ? "0" . $start_hr : $start_hr) . ":00:00";
            $end_str = ($end_hr < 10 ? "0" . $end_hr : $end_hr) . ":00:00";

            $chk1 = sqlsrv_query($conn, "SELECT Booking_ID FROM COURT_BOOKINGS WHERE Court_ID = '$rent_court_id' AND Booking_Date = '$rent_date' AND Booking_Status != 'Cancelled' AND Start_Time < '$end_str' AND End_Time > '$start_str'");
            $chk2 = sqlsrv_query($conn, "SELECT Block_ID FROM COURT_BLOCKS WHERE Court_ID = '$rent_court_id' AND Block_Date = '$rent_date' AND Start_Time < '$end_str' AND End_Time > '$start_str'");
            $chk3 = sqlsrv_query($conn, "SELECT Session_ID FROM OPEN_PLAY_SESSIONS WHERE Court_ID = '$rent_court_id' AND Session_Date = '$rent_date' AND Status = 'Open' AND Start_Time < '$end_str' AND End_Time > '$start_str'");

            if (sqlsrv_fetch_array($chk1) || sqlsrv_fetch_array($chk2) || sqlsrv_fetch_array($chk3)) {
                $err = "Selected court time is already booked or blocked.";
            } else {
                $total = $duration * $c_info['Hourly_Rate'];
                $ref_no = "CS-RNT-" . rand(100, 999);
                sqlsrv_query($conn, "INSERT INTO COURT_BOOKINGS (Court_ID, Player_ID, Booking_Date, Start_Time, End_Time, Total_Amount, Booking_Status, Reference_No, Notes)
                                     VALUES ('$rent_court_id', '$rent_player_id', '$rent_date', '$start_str', '$end_str', '$total', 'Confirmed', '$ref_no', '$notes')");
                $msg = "Court rental created ($ref_no)!";
            }
        }
    }
}

$edit_court = null;
if (isset($_GET['edit_court'])) {
    $ecid = (int)$_GET['edit_court'];
    $ec_res = sqlsrv_query($conn, "SELECT * FROM COURTS WHERE Court_ID = '$ecid' AND Venue_ID = '$venue_id'");
    $edit_court = sqlsrv_fetch_array($ec_res);
}

$courts_res_1 = sqlsrv_query($conn, "SELECT * FROM COURTS WHERE Venue_ID = '$venue_id' ORDER BY Court_Name ASC");
$courts_res_2 = sqlsrv_query($conn, "SELECT * FROM COURTS WHERE Venue_ID = '$venue_id' AND Status = 'Active' ORDER BY Court_Name ASC");
$players_res = sqlsrv_query($conn, "SELECT u.User_ID, p.Full_Name, u.Email FROM USERS u LEFT JOIN USER_PROFILES p ON u.User_ID = p.User_ID ORDER BY p.Full_Name ASC");

$bookings_sql = "SELECT b.*, c.Court_Name, p.Full_Name
                 FROM COURT_BOOKINGS b
                 INNER JOIN COURTS c ON b.Court_ID = c.Court_ID
                 LEFT JOIN USER_PROFILES p ON b.Player_ID = p.User_ID
                 WHERE c.Venue_ID = '$venue_id'
                 ORDER BY b.Booking_Date DESC, b.Start_Time DESC";
$bookings_res = sqlsrv_query($conn, $bookings_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Courts &amp; Rentals - <?php echo $venue['Venue_Name']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "navbar.php"; ?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-bold text-club mb-0">Manage Courts &amp; Court Rentals</h3>
        <a href="manager_dashboard.php" class="btn btn-sm btn-outline-dark">&larr; Back to Dashboard</a>
    </div>

    <?php if ($msg != "") { ?>
        <div class="alert alert-success"><?php echo $msg; ?></div>
    <?php } ?>
    <?php if ($err != "") { ?>
        <div class="alert alert-danger"><?php echo $err; ?></div>
    <?php } ?>

    <div class="row g-4 mb-4">
        <!-- Left: Add / Edit Court -->
        <div class="col-12 col-lg-5">
            <div class="card shadow-sm border-0 p-4 h-100">
                <h5 class="fw-bold text-club mb-3"><?php if ($edit_court) echo "Edit Court"; else echo "Add a Court"; ?></h5>
                <form action="manage_courts.php" method="POST">
                    <input type="hidden" name="form_type" value="save_court">
                    <input type="hidden" name="court_id" value="<?php if ($edit_court) echo $edit_court['Court_ID']; else echo '0'; ?>">

                    <div class="mb-2">
                        <label class="form-label fw-bold small">Court Name *</label>
                        <input type="text" name="court_name" class="form-control form-control-sm" value="<?php if ($edit_court) echo $edit_court['Court_Name']; ?>" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-bold small">Court Type</label>
                            <select name="court_type" class="form-select form-select-sm">
                                <?php if ($edit_court) { ?>
                                    <option value="<?php echo $edit_court['Court_Type']; ?>" selected><?php echo $edit_court['Court_Type']; ?> (Current)</option>
                                <?php } ?>
                                <option value="Indoor Acrylic">Indoor Acrylic</option>
                                <option value="Indoor Cushion">Indoor Cushion</option>
                                <option value="Covered Acrylic">Covered Acrylic</option>
                                <option value="Outdoor Hardcourt">Outdoor Hardcourt</option>
                            </select>
                        </div>
                        <div class="col-3">
                            <label class="form-label fw-bold small">Rate</label>
                            <input type="number" step="0.01" name="hourly_rate" class="form-control form-control-sm" value="<?php if ($edit_court) echo $edit_court['Hourly_Rate']; else echo '350'; ?>" required>
                        </div>
                        <div class="col-3">
                            <label class="form-label fw-bold small">Status</label>
                            <select name="status" class="form-select form-select-sm">
                                <option value="Active" <?php if ($edit_court && $edit_court['Status'] == 'Active') echo 'selected'; ?>>Active</option>
                                <option value="Inactive" <?php if ($edit_court && $edit_court['Status'] == 'Inactive') echo 'selected'; ?>>Inactive</option>
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-club btn-sm"><?php if ($edit_court) echo "Update Court"; else echo "Add Court"; ?></button>
                    <?php if ($edit_court) { ?>
                        <a href="manage_courts.php" class="btn btn-outline-secondary btn-sm">Cancel</a>
                    <?php } ?>
                </form>

                <hr>
                <h6 class="fw-bold small text-club mb-2">Venue Courts</h6>
                <table class="table table-sm table-bordered small mb-0">
                    <thead>
                        <tr>
                            <th>Court</th>
                            <th>Rate</th>
                            <th>Status</th>
                            <th>Edit</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($c = sqlsrv_fetch_array($courts_res_1)) { ?>
                            <tr>
                                <td><?php echo $c['Court_Name']; ?></td>
                                <td>PHP <?php echo number_format($c['Hourly_Rate'], 2); ?></td>
                                <td><?php echo $c['Status']; ?></td>
                                <td><a href="manage_courts.php?edit_court=<?php echo $c['Court_ID']; ?>" class="btn btn-sm btn-outline-dark py-0">Edit</a></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right: Create Court Rental -->
        <div class="col-12 col-lg-7">
            <div class="card shadow-sm border-0 p-4 h-100">
                <h5 class="fw-bold text-club mb-3">Create Court Rental</h5>
                <form action="manage_courts.php" method="POST">
                    <input type="hidden" name="form_type" value="create_rental">

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold small">Court *</label>
                            <select name="court_id" class="form-select" required>
                                <?php while ($c2 = sqlsrv_fetch_array($courts_res_2)) { ?>
                                    <option value="<?php echo $c2['Court_ID']; ?>"><?php echo $c2['Court_Name']; ?> (PHP <?php echo number_format($c2['Hourly_Rate'], 2); ?>/hr)</option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold small">Player / Walk-In</label>
                            <select name="player_id" class="form-select" required>
                                <option value="<?php echo $manager_id; ?>">Walk-In Guest (Front Desk)</option>
                                <?php while ($pl = sqlsrv_fetch_array($players_res)) { ?>
                                    <option value="<?php echo $pl['User_ID']; ?>"><?php echo $pl['Full_Name']; ?> (<?php echo $pl['Email']; ?>)</option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label fw-bold small">Play Date *</label>
                            <input type="date" name="booking_date" min="<?php echo date('Y-m-d'); ?>" value="<?php echo date('Y-m-d'); ?>" class="form-control" required>
                        </div>

                        <div class="col-6 col-md-4">
                            <label class="form-label fw-bold small">Start Hour</label>
                            <select name="start_hour" class="form-select">
                                <?php for ($h = $venue['Opening_Hour']; $h < $venue['Closing_Hour']; $h++) {
                                    $t_str = ($h < 10 ? "0" . $h : $h) . ":00:00";
                                ?>
                                    <option value="<?php echo $h; ?>"><?php echo date("g:i A", strtotime($t_str)); ?></option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="col-6 col-md-4">
                            <label class="form-label fw-bold small">Duration</label>
                            <select name="duration" class="form-select">
                                <option value="1">1 Hour</option>
                                <option value="2">2 Hours</option>
                                <option value="3">3 Hours</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold small">Notes</label>
                            <input type="text" name="notes" maxlength="200" class="form-control" placeholder="e.g. Walk-in guest name">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-terracotta mt-3">Save Court Rental</button>
                </form>
            </div>
        </div>
    </div>

    <!-- All Court Bookings Table -->
    <div class="card shadow-sm border-0 p-4">
        <h5 class="fw-bold text-club mb-3">All Court Rental Bookings</h5>
        <div class="table-responsive">
            <table class="table table-bordered table-club align-middle mb-0">
                <thead>
                    <tr>
                        <th>Ref No.</th>
                        <th>Court</th>
                        <th>Booked By / Notes</th>
                        <th>Date &amp; Time</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $cnt = 0;
                    while ($b = sqlsrv_fetch_array($bookings_res)) {
                        $cnt = $cnt + 1;
                    ?>
                        <tr>
                            <td><?php echo $b['Reference_No']; ?></td>
                            <td class="fw-bold"><?php echo $b['Court_Name']; ?></td>
                            <td>
                                <?php echo $b['Full_Name']; ?>
                                <?php if ($b['Notes'] != "") { ?>
                                    <br><small class="text-muted"><?php echo $b['Notes']; ?></small>
                                <?php } ?>
                            </td>
                            <td>
                                <?php echo date("M d, Y", strtotime($b['Booking_Date'])); ?><br>
                                <small><?php echo date("g:i A", strtotime($b['Start_Time'])); ?> - <?php echo date("g:i A", strtotime($b['End_Time'])); ?></small>
                            </td>
                            <td class="fw-bold">PHP <?php echo number_format($b['Total_Amount'], 2); ?></td>
                            <td><?php echo $b['Booking_Status']; ?></td>
                            <td>
                                <a href="receipt.php?type=court&id=<?php echo $b['Booking_ID']; ?>" class="btn btn-sm btn-outline-dark">Receipt</a>
                                <?php if ($b['Booking_Status'] == 'Confirmed') { ?>
                                    <a href="manage_courts.php?booking_id=<?php echo $b['Booking_ID']; ?>&set_status=Completed" class="btn btn-sm btn-outline-success">Complete</a>
                                    <a href="manage_courts.php?booking_id=<?php echo $b['Booking_ID']; ?>&set_status=Cancelled" class="btn btn-sm btn-outline-danger">Cancel</a>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                    <?php if ($cnt == 0) { ?>
                        <tr><td colspan="7" class="text-center text-muted py-3">No court rentals recorded.</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
