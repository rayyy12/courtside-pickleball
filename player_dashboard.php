<?php
include "connect.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['role'] == 'Manager') {
    header("Location: manager_dashboard.php");
    exit;
}

$player_id = $_SESSION['user_id'];
$msg = "";

// cancel upcoming court booking if requested
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['cancel_booking_id'])) {
    $cancel_id = (int)$_POST['cancel_booking_id'];
    sqlsrv_query($conn, "UPDATE COURT_BOOKINGS SET Booking_Status = 'Cancelled' WHERE Booking_ID = '$cancel_id' AND Player_ID = '$player_id'");
    $msg = "Court reservation cancelled.";
}

// player profile
$p_res = sqlsrv_query($conn, "SELECT * FROM USER_PROFILES WHERE User_ID = '$player_id'");
$profile = sqlsrv_fetch_array($p_res);

// 1. upcoming reserved courts
$sql_up_courts = "SELECT b.*, c.Court_Name, v.Venue_Name
                  FROM COURT_BOOKINGS b
                  INNER JOIN COURTS c ON b.Court_ID = c.Court_ID
                  INNER JOIN VENUES v ON c.Venue_ID = v.Venue_ID
                  WHERE b.Player_ID = '$player_id'
                    AND b.Booking_Status = 'Confirmed'
                    AND b.Booking_Date >= CAST(GETDATE() AS DATE)
                  ORDER BY b.Booking_Date ASC, b.Start_Time ASC";
$res_up_courts = sqlsrv_query($conn, $sql_up_courts);

// 2. upcoming joined open plays
$sql_up_open = "SELECT r.*, s.Session_Title, s.Session_Date, s.Start_Time, s.End_Time, v.Venue_Name
                FROM OPEN_PLAY_REGISTRATIONS r
                INNER JOIN OPEN_PLAY_SESSIONS s ON r.Session_ID = s.Session_ID
                INNER JOIN VENUES v ON s.Venue_ID = v.Venue_ID
                WHERE r.Player_ID = '$player_id'
                  AND r.Reg_Status = 'Joined'
                  AND s.Status = 'Open'
                  AND s.Session_Date >= CAST(GETDATE() AS DATE)
                ORDER BY s.Session_Date ASC, s.Start_Time ASC";
$res_up_open = sqlsrv_query($conn, $sql_up_open);

// 3. past activity (past or cancelled bookings and open plays)
$sql_past_courts = "SELECT b.*, c.Court_Name, v.Venue_Name
                    FROM COURT_BOOKINGS b
                    INNER JOIN COURTS c ON b.Court_ID = c.Court_ID
                    INNER JOIN VENUES v ON c.Venue_ID = v.Venue_ID
                    WHERE b.Player_ID = '$player_id'
                      AND (b.Booking_Date < CAST(GETDATE() AS DATE) OR b.Booking_Status != 'Confirmed')
                    ORDER BY b.Booking_Date DESC";
$res_past_courts = sqlsrv_query($conn, $sql_past_courts);

$sql_past_open = "SELECT r.*, s.Session_Title, s.Session_Date, v.Venue_Name
                  FROM OPEN_PLAY_REGISTRATIONS r
                  INNER JOIN OPEN_PLAY_SESSIONS s ON r.Session_ID = s.Session_ID
                  INNER JOIN VENUES v ON s.Venue_ID = v.Venue_ID
                  WHERE r.Player_ID = '$player_id'
                    AND (s.Session_Date < CAST(GETDATE() AS DATE) OR r.Reg_Status != 'Joined' OR s.Status != 'Open')
                  ORDER BY s.Session_Date DESC";
$res_past_open = sqlsrv_query($conn, $sql_past_open);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Player Dashboard - CourtSide Pickleball</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "navbar.php"; ?>

<!-- Player Summary Header -->
<section class="bg-sage py-4 border-bottom">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <img src="<?php if (file_exists($profile['Avatar_Path'])) echo $profile['Avatar_Path']; else echo 'images/avatar.svg'; ?>" alt="Avatar" class="avatar-img">
                <div>
                    <h3 class="fw-bold text-club mb-1"><?php echo $profile['Full_Name']; ?></h3>
                    <div class="small text-secondary">
                        <?php echo $profile['Skill_Level']; ?> &bull; <?php echo $profile['Preferred_Sports']; ?> &bull; <?php echo $profile['City']; ?>
                    </div>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="profile.php" class="btn btn-outline-dark btn-sm">Edit Profile</a>
                <a href="courts.php" class="btn btn-club btn-sm">Book a Court</a>
                <a href="open_play.php" class="btn btn-terracotta btn-sm">Join Open Play</a>
            </div>
        </div>
    </div>
</section>

<div class="container py-4">
    <?php if ($msg != "") { ?>
        <div class="alert alert-info"><?php echo $msg; ?></div>
    <?php } ?>

    <!-- Distinct View 1: Upcoming Reserved Courts -->
    <div class="card shadow-sm border-0 p-4 mb-4">
        <h5 class="fw-bold text-club mb-3">1. Upcoming Reserved Courts</h5>
        <div class="table-responsive">
            <table class="table table-bordered table-club align-middle mb-0">
                <thead>
                    <tr>
                        <th>Ref No.</th>
                        <th>Court &amp; Venue</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Amount</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $c1 = 0;
                    while ($b = sqlsrv_fetch_array($res_up_courts)) {
                        $c1 = $c1 + 1;
                    ?>
                        <tr>
                            <td><?php echo $b['Reference_No']; ?></td>
                            <td>
                                <strong><?php echo $b['Court_Name']; ?></strong><br>
                                <small class="text-muted"><?php echo $b['Venue_Name']; ?></small>
                            </td>
                            <td><?php echo date("M d, Y", strtotime($b['Booking_Date'])); ?></td>
                            <td><?php echo date("g:i A", strtotime($b['Start_Time'])); ?> - <?php echo date("g:i A", strtotime($b['End_Time'])); ?></td>
                            <td class="fw-bold">PHP <?php echo number_format($b['Total_Amount'], 2); ?></td>
                            <td>
                                <div class="d-flex gap-2">
                                    <a href="receipt.php?type=court&id=<?php echo $b['Booking_ID']; ?>" class="btn btn-sm btn-outline-dark">Receipt</a>
                                    <form action="player_dashboard.php" method="POST">
                                        <input type="hidden" name="cancel_booking_id" value="<?php echo $b['Booking_ID']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Cancel</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                    <?php if ($c1 == 0) { ?>
                        <tr><td colspan="6" class="text-center text-muted py-3">No upcoming court rentals.</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Distinct View 2: Upcoming Joined Open Play Games -->
    <div class="card shadow-sm border-0 p-4 mb-4">
        <h5 class="fw-bold text-club mb-3">2. Upcoming Joined Open Play Games</h5>
        <div class="table-responsive">
            <table class="table table-bordered table-club align-middle mb-0">
                <thead>
                    <tr>
                        <th>Ref No.</th>
                        <th>Open Play Session</th>
                        <th>Date &amp; Time</th>
                        <th class="text-center">Slots</th>
                        <th>Total Fee</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $c2 = 0;
                    while ($op = sqlsrv_fetch_array($res_up_open)) {
                        $c2 = $c2 + 1;
                    ?>
                        <tr>
                            <td><?php echo $op['Reference_No']; ?></td>
                            <td>
                                <strong><?php echo $op['Session_Title']; ?></strong><br>
                                <small class="text-muted"><?php echo $op['Venue_Name']; ?></small>
                            </td>
                            <td>
                                <?php echo date("M d, Y", strtotime($op['Session_Date'])); ?><br>
                                <small><?php echo date("g:i A", strtotime($op['Start_Time'])); ?> - <?php echo date("g:i A", strtotime($op['End_Time'])); ?></small>
                            </td>
                            <td class="text-center fw-bold"><?php echo $op['Slots_Reserved']; ?></td>
                            <td class="fw-bold">PHP <?php echo number_format($op['Total_Fee'], 2); ?></td>
                            <td>
                                <a href="open_play_details.php?id=<?php echo $op['Session_ID']; ?>" class="btn btn-sm btn-club me-1">Roster / Leave</a>
                                <a href="receipt.php?type=openplay&id=<?php echo $op['Registration_ID']; ?>" class="btn btn-sm btn-outline-dark">Receipt</a>
                            </td>
                        </tr>
                    <?php } ?>
                    <?php if ($c2 == 0) { ?>
                        <tr><td colspan="6" class="text-center text-muted py-3">No upcoming Open Play sessions joined.</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Past Activity & Receipts -->
    <div class="card shadow-sm border-0 p-4">
        <h5 class="fw-bold text-club mb-3">3. Past Activity &amp; Receipt History</h5>
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Type</th>
                        <th>Ref No.</th>
                        <th>Booking / Session</th>
                        <th>Play Date</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Receipt</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $c3 = 0;
                    while ($pc = sqlsrv_fetch_array($res_past_courts)) {
                        $c3 = $c3 + 1;
                    ?>
                        <tr>
                            <td><span class="badge bg-dark">Court Rental</span></td>
                            <td><?php echo $pc['Reference_No']; ?></td>
                            <td><?php echo $pc['Court_Name']; ?> (<?php echo $pc['Venue_Name']; ?>)</td>
                            <td><?php echo date("M d, Y", strtotime($pc['Booking_Date'])); ?></td>
                            <td>PHP <?php echo number_format($pc['Total_Amount'], 2); ?></td>
                            <td><?php echo $pc['Booking_Status']; ?></td>
                            <td><a href="receipt.php?type=court&id=<?php echo $pc['Booking_ID']; ?>" class="btn btn-sm btn-outline-dark">View Receipt</a></td>
                        </tr>
                    <?php } ?>

                    <?php while ($po = sqlsrv_fetch_array($res_past_open)) {
                        $c3 = $c3 + 1;
                    ?>
                        <tr>
                            <td><span class="badge badge-terracotta">Open Play</span></td>
                            <td><?php echo $po['Reference_No']; ?></td>
                            <td><?php echo $po['Session_Title']; ?> (<?php echo $po['Slots_Reserved']; ?> slot)</td>
                            <td><?php echo date("M d, Y", strtotime($po['Session_Date'])); ?></td>
                            <td>PHP <?php echo number_format($po['Total_Fee'], 2); ?></td>
                            <td><?php if ($po['Reg_Status'] == 'Joined') echo 'Completed'; else echo $po['Reg_Status']; ?></td>
                            <td><a href="receipt.php?type=openplay&id=<?php echo $po['Registration_ID']; ?>" class="btn btn-sm btn-outline-dark">View Receipt</a></td>
                        </tr>
                    <?php } ?>

                    <?php if ($c3 == 0) { ?>
                        <tr><td colspan="7" class="text-center text-muted py-3">No past activity recorded yet.</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
