<?php
include "connect.php";

$court_id = 1;
if (isset($_GET['court_id'])) {
    $court_id = (int)$_GET['court_id'];
}

$selected_date = date("Y-m-d");
if (isset($_GET['date']) && $_GET['date'] != "") {
    $selected_date = str_replace("'", "''", $_GET['date']);
}

$selected_hour = -1;
if (isset($_GET['hour'])) {
    $selected_hour = (int)$_GET['hour'];
}

// get court and venue details
$sql_court = "SELECT c.*, v.Venue_Name, v.Location, v.Description, v.Opening_Hour, v.Closing_Hour, v.Venue_Photo
              FROM COURTS c
              INNER JOIN VENUES v ON c.Venue_ID = v.Venue_ID
              WHERE c.Court_ID = '$court_id'";
$res_court = sqlsrv_query($conn, $sql_court);
$court = sqlsrv_fetch_array($res_court);

if (!$court) {
    header("Location: courts.php");
    exit;
}

$error = "";

// handle booking submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }

    $player_id = $_SESSION['user_id'];
    $book_date = str_replace("'", "''", $_POST['booking_date']);
    $start_hr = (int)$_POST['start_hour'];
    $duration = (int)$_POST['duration'];
    $notes = str_replace("'", "''", $_POST['notes']);

    $end_hr = $start_hr + $duration;

    if ($start_hr < $court['Opening_Hour'] || $end_hr > $court['Closing_Hour']) {
        $error = "Selected hours go past venue operating hours.";
    } else {
        $start_str = ($start_hr < 10 ? "0" . $start_hr : $start_hr) . ":00:00";
        $end_str = ($end_hr < 10 ? "0" . $end_hr : $end_hr) . ":00:00";

        // check conflicts
        $chk1 = sqlsrv_query($conn, "SELECT Booking_ID FROM COURT_BOOKINGS WHERE Court_ID = '$court_id' AND Booking_Date = '$book_date' AND Booking_Status != 'Cancelled' AND Start_Time < '$end_str' AND End_Time > '$start_str'");
        $chk2 = sqlsrv_query($conn, "SELECT Block_ID FROM COURT_BLOCKS WHERE Court_ID = '$court_id' AND Block_Date = '$book_date' AND Start_Time < '$end_str' AND End_Time > '$start_str'");
        $chk3 = sqlsrv_query($conn, "SELECT Session_ID FROM OPEN_PLAY_SESSIONS WHERE Court_ID = '$court_id' AND Session_Date = '$book_date' AND Status = 'Open' AND Start_Time < '$end_str' AND End_Time > '$start_str'");

        if (sqlsrv_fetch_array($chk1) || sqlsrv_fetch_array($chk2) || sqlsrv_fetch_array($chk3)) {
            $error = "Sorry, part of your chosen time range is already booked or blocked.";
        } else {
            $total_amount = $duration * $court['Hourly_Rate'];
            $ref_no = "CS-RNT-" . rand(100, 999);

            $ins_sql = "INSERT INTO COURT_BOOKINGS (Court_ID, Player_ID, Booking_Date, Start_Time, End_Time, Total_Amount, Booking_Status, Reference_No, Notes)
                        VALUES ('$court_id', '$player_id', '$book_date', '$start_str', '$end_str', '$total_amount', 'Confirmed', '$ref_no', '$notes')";
            $ins_res = sqlsrv_query($conn, $ins_sql);

            if ($ins_res === false) {
                die(print_r(sqlsrv_errors(), true));
            }

            $id_res = sqlsrv_query($conn, "SELECT MAX(Booking_ID) AS BID FROM COURT_BOOKINGS");
            $id_row = sqlsrv_fetch_array($id_res);
            $new_bid = $id_row['BID'];

            header("Location: receipt.php?type=court&id=$new_bid&confirmed=1");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Court - <?php echo $court['Court_Name']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "navbar.php"; ?>

<div class="container py-4">
    <a href="courts.php?date=<?php echo $selected_date; ?>" class="text-club fw-bold text-decoration-none small">&larr; Back to Court Catalog</a>

    <!-- Court Summary Banner -->
    <div class="card shadow-sm border-0 p-3 mt-2 mb-4">
        <div class="row align-items-center g-3">
            <div class="col-12 col-md-4">
                <img src="<?php if (file_exists($court['Venue_Photo'])) echo $court['Venue_Photo']; else echo 'images/venue_1.jpg'; ?>" alt="Court" class="img-fluid rounded" style="height: 170px; width: 100%; object-fit: cover;">
            </div>
            <div class="col-12 col-md-8">
                <span class="badge badge-sage mb-1"><?php echo $court['Court_Type']; ?></span>
                <h3 class="fw-bold text-club mb-1"><?php echo $court['Court_Name']; ?></h3>
                <p class="text-secondary mb-2">
                    <strong><?php echo $court['Venue_Name']; ?></strong> &bull; <?php echo $court['Location']; ?>
                </p>
                <p class="small text-muted mb-2"><?php echo $court['Description']; ?></p>
                <span class="fw-bold text-club">Rate: PHP <?php echo number_format($court['Hourly_Rate'], 2); ?> per hour</span>
            </div>
        </div>
    </div>

    <?php if ($error != "") { ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php } ?>

    <div class="row g-4">
        <!-- Left Column: Date Picker & Time Slot Table -->
        <div class="col-12 col-lg-7">
            <div class="card shadow-sm border-0 p-4">
                <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-3">
                    <div>
                        <h5 class="fw-bold text-club mb-0">Time Slot Availability</h5>
                        <small class="text-muted">Date: <?php echo date("F j, Y", strtotime($selected_date)); ?></small>
                    </div>

                    <form action="book_court.php" method="GET" class="d-flex gap-2">
                        <input type="hidden" name="court_id" value="<?php echo $court_id; ?>">
                        <input type="date" name="date" min="<?php echo date('Y-m-d'); ?>" value="<?php echo $selected_date; ?>" class="form-control form-control-sm">
                        <button type="submit" class="btn btn-sm btn-club">Load</button>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-club align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Time Slot</th>
                                <th>Status</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            for ($h = $court['Opening_Hour']; $h < $court['Closing_Hour']; $h++) {
                                $start_t = ($h < 10 ? "0" . $h : $h) . ":00:00";
                                $next_h = $h + 1;
                                $end_t = ($next_h < 10 ? "0" . $next_h : $next_h) . ":00:00";
                                $slot_label = date("g:i A", strtotime($start_t)) . " - " . date("g:i A", strtotime($end_t));

                                $b_res = sqlsrv_query($conn, "SELECT Reason FROM COURT_BLOCKS WHERE Court_ID = '$court_id' AND Block_Date = '$selected_date' AND Start_Time < '$end_t' AND End_Time > '$start_t'");
                                $block_row = sqlsrv_fetch_array($b_res);

                                $r_res = sqlsrv_query($conn, "SELECT Booking_ID FROM COURT_BOOKINGS WHERE Court_ID = '$court_id' AND Booking_Date = '$selected_date' AND Booking_Status != 'Cancelled' AND Start_Time < '$end_t' AND End_Time > '$start_t'");
                                $book_row = sqlsrv_fetch_array($r_res);

                                $op_res = sqlsrv_query($conn, "SELECT Session_ID FROM OPEN_PLAY_SESSIONS WHERE Court_ID = '$court_id' AND Session_Date = '$selected_date' AND Status = 'Open' AND Start_Time < '$end_t' AND End_Time > '$start_t'");
                                $op_row = sqlsrv_fetch_array($op_res);
                            ?>
                                <tr>
                                    <td class="fw-bold"><?php echo $slot_label; ?></td>
                                    <td>
                                        <?php if ($block_row) { ?>
                                            <span class="badge bg-danger">Unavailable (<?php echo $block_row['Reason']; ?>)</span>
                                        <?php } elseif ($book_row) { ?>
                                            <span class="badge bg-secondary">Booked</span>
                                        <?php } elseif ($op_row) { ?>
                                            <span class="badge badge-terracotta">Open Play Scheduled</span>
                                        <?php } else { ?>
                                            <span class="badge bg-success">Available</span>
                                        <?php } ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if (!$block_row && !$book_row && !$op_row) { ?>
                                            <a href="book_court.php?court_id=<?php echo $court_id; ?>&date=<?php echo $selected_date; ?>&hour=<?php echo $h; ?>#reserveForm" class="btn btn-sm btn-club">Select</a>
                                        <?php } else { ?>
                                            <span class="text-muted small">-</span>
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right Column: Booking Form & Modal -->
        <div class="col-12 col-lg-5" id="reserveForm">
            <div class="card shadow-sm border-0 p-4">
                <h5 class="fw-bold text-club mb-3">Reservation Details</h5>

                <?php if (!isset($_SESSION['user_id'])) { ?>
                    <div class="alert alert-warning mb-0">
                        Please <a href="login.php" class="fw-bold">log in</a> to book this court.
                    </div>
                <?php } else { ?>
                    <form action="book_court.php?court_id=<?php echo $court_id; ?>&date=<?php echo $selected_date; ?>" method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Play Date</label>
                            <input type="date" name="booking_date" class="form-control bg-light" value="<?php echo $selected_date; ?>" readonly>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Start Time</label>
                            <select name="start_hour" class="form-select" required>
                                <?php
                                for ($h = $court['Opening_Hour']; $h < $court['Closing_Hour']; $h++) {
                                    $t_str = ($h < 10 ? "0" . $h : $h) . ":00:00";
                                    $sel = ($selected_hour == $h) ? "selected" : "";
                                ?>
                                    <option value="<?php echo $h; ?>" <?php echo $sel; ?>><?php echo date("g:i A", strtotime($t_str)); ?></option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Duration</label>
                            <select name="duration" class="form-select">
                                <option value="1">1 Hour (PHP <?php echo number_format($court['Hourly_Rate'], 2); ?>)</option>
                                <option value="2">2 Hours (PHP <?php echo number_format($court['Hourly_Rate'] * 2, 2); ?>)</option>
                                <option value="3">3 Hours (PHP <?php echo number_format($court['Hourly_Rate'] * 3, 2); ?>)</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Notes (Optional)</label>
                            <input type="text" name="notes" maxlength="200" class="form-control" placeholder="e.g. Need rental paddles">
                        </div>

                        <!-- Button triggering Bootstrap Modal (from Lab 8) -->
                        <button type="button" class="btn btn-terracotta w-100" data-bs-toggle="modal" data-bs-target="#confirmModal">
                            Book Court
                        </button>

                        <!-- Confirmation Modal -->
                        <div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title fw-bold" id="confirmModalLabel">Confirm Court Booking</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        Are you ready to confirm your private Pickleball court reservation at <strong><?php echo $court['Court_Name']; ?></strong> on <strong><?php echo date("M d, Y", strtotime($selected_date)); ?></strong>?
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-club">Yes, Confirm Booking</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                <?php } ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
