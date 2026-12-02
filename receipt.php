<?php
include "connect.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$type = "court";
if (isset($_GET['type'])) {
    $type = $_GET['type'];
}

$id = 0;
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
}

$current_uid = $_SESSION['user_id'];
$found = false;

if ($type == "openplay") {
    $sql = "SELECT r.Reference_No, r.Slots_Reserved, r.Total_Fee, r.Reg_Status, r.Date_Joined, r.Player_ID,
                   s.Session_Title, s.Session_Date, s.Start_Time, s.End_Time, s.Price_Per_Slot,
                   v.Venue_Name, v.Location, v.Manager_ID,
                   p.Full_Name, u.Email
            FROM OPEN_PLAY_REGISTRATIONS r
            INNER JOIN OPEN_PLAY_SESSIONS s ON r.Session_ID = s.Session_ID
            INNER JOIN VENUES v ON s.Venue_ID = v.Venue_ID
            INNER JOIN USERS u ON r.Player_ID = u.User_ID
            LEFT JOIN USER_PROFILES p ON u.User_ID = p.User_ID
            WHERE r.Registration_ID = '$id'";
    $res = sqlsrv_query($conn, $sql);
    $row = sqlsrv_fetch_array($res);

    if ($row && ($row['Player_ID'] == $current_uid || $row['Manager_ID'] == $current_uid)) {
        $found = true;
        $category = "Open Play Registration";
        $ref_no = $row['Reference_No'];
        $status = $row['Reg_Status'];
        $date_issued = date("M d, Y", strtotime($row['Date_Joined']));
        $player_name = $row['Full_Name'];
        $email = $row['Email'];
        $venue = $row['Venue_Name'] . " - " . $row['Location'];
        $item = $row['Session_Title'] . " (" . $row['Slots_Reserved'] . " slot)";
        $play_date = date("F j, Y", strtotime($row['Session_Date']));
        $time_range = date("g:i A", strtotime($row['Start_Time'])) . " - " . date("g:i A", strtotime($row['End_Time']));
        $total = $row['Total_Fee'];
        $notes = "";
    }
} else {
    $sql = "SELECT b.Reference_No, b.Booking_Date, b.Start_Time, b.End_Time, b.Total_Amount, b.Booking_Status,
                   b.Notes, b.Date_Booked, b.Player_ID,
                   c.Court_Name, c.Court_Type,
                   v.Venue_Name, v.Location, v.Manager_ID,
                   p.Full_Name, u.Email
            FROM COURT_BOOKINGS b
            INNER JOIN COURTS c ON b.Court_ID = c.Court_ID
            INNER JOIN VENUES v ON c.Venue_ID = v.Venue_ID
            INNER JOIN USERS u ON b.Player_ID = u.User_ID
            LEFT JOIN USER_PROFILES p ON u.User_ID = p.User_ID
            WHERE b.Booking_ID = '$id'";
    $res = sqlsrv_query($conn, $sql);
    $row = sqlsrv_fetch_array($res);

    if ($row && ($row['Player_ID'] == $current_uid || $row['Manager_ID'] == $current_uid)) {
        $found = true;
        $category = "Private Court Rental";
        $ref_no = $row['Reference_No'];
        $status = $row['Booking_Status'];
        $date_issued = date("M d, Y", strtotime($row['Date_Booked']));
        $player_name = $row['Full_Name'];
        $email = $row['Email'];
        $venue = $row['Venue_Name'] . " - " . $row['Location'];
        $item = $row['Court_Name'] . " (" . $row['Court_Type'] . ")";
        $play_date = date("F j, Y", strtotime($row['Booking_Date']));
        $time_range = date("g:i A", strtotime($row['Start_Time'])) . " - " . date("g:i A", strtotime($row['End_Time']));
        $total = $row['Total_Amount'];
        $notes = $row['Notes'];
    }
}

if (!$found) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt <?php echo $ref_no; ?> - CourtSide Pickleball</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "navbar.php"; ?>

<div class="container py-5">
    <?php if (isset($_GET['confirmed'])) { ?>
        <div class="alert alert-success text-center mx-auto mb-4" style="max-width: 560px;">
            <strong>Booking Confirmed!</strong> Your reservation details and receipt are shown below.
        </div>
    <?php } ?>

    <div class="receipt-card shadow-sm">
        <div class="text-center border-bottom pb-3 mb-3">
            <h4 class="fw-bold text-club mb-1">CourtSide Pickleball</h4>
            <div class="small text-muted"><?php echo $category; ?> Receipt</div>
            <span class="badge badge-sage mt-2">Ref: <?php echo $ref_no; ?></span>
        </div>

        <table class="table table-bordered small mb-3">
            <tr>
                <th>Date Booked</th>
                <td><?php echo $date_issued; ?></td>
            </tr>
            <tr>
                <th>Status</th>
                <td><strong><?php echo $status; ?></strong></td>
            </tr>
            <tr>
                <th>Player</th>
                <td><?php echo $player_name; ?> (<?php echo $email; ?>)</td>
            </tr>
            <tr>
                <th>Venue</th>
                <td><?php echo $venue; ?></td>
            </tr>
            <tr>
                <th>Court / Session</th>
                <td><?php echo $item; ?></td>
            </tr>
            <tr>
                <th>Play Date</th>
                <td><?php echo $play_date; ?></td>
            </tr>
            <tr>
                <th>Time Slot</th>
                <td><?php echo $time_range; ?></td>
            </tr>
            <?php if ($notes != "") { ?>
                <tr>
                    <th>Notes</th>
                    <td><?php echo $notes; ?></td>
                </tr>
            <?php } ?>
            <tr class="table-light">
                <th>Total Amount</th>
                <td class="fw-bold text-club fs-5">PHP <?php echo number_format($total, 2); ?></td>
            </tr>
        </table>

        <div class="text-center mt-3">
            <?php if ($_SESSION['role'] == 'Manager') { ?>
                <a href="manager_dashboard.php" class="btn btn-club">Back to Manager Dashboard</a>
            <?php } else { ?>
                <a href="player_dashboard.php" class="btn btn-club">Go to My Bookings</a>
            <?php } ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
