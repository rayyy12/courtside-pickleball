<?php
include "connect.php";

$search = "";
if (isset($_GET['search'])) {
    $search = str_replace("'", "''", $_GET['search']);
}

$location = "";
if (isset($_GET['location'])) {
    $location = str_replace("'", "''", $_GET['location']);
}

$selected_date = date("Y-m-d");
if (isset($_GET['date']) && $_GET['date'] != "") {
    $selected_date = str_replace("'", "''", $_GET['date']);
}

$sql = "SELECT c.Court_ID, c.Court_Name, c.Court_Type, c.Hourly_Rate,
               v.Venue_Name, v.Location, v.Opening_Hour, v.Closing_Hour, v.Venue_Photo
        FROM COURTS c
        INNER JOIN VENUES v ON c.Venue_ID = v.Venue_ID
        WHERE c.Status = 'Active'";

if ($search != "") {
    $sql = $sql . " AND (c.Court_Name LIKE '%$search%' OR v.Venue_Name LIKE '%$search%')";
}
if ($location != "") {
    $sql = $sql . " AND v.Location LIKE '%$location%'";
}

$sql = $sql . " ORDER BY v.Venue_Name ASC, c.Court_Name ASC";
$result = sqlsrv_query($conn, $sql);
if ($result === false) {
    die(print_r(sqlsrv_errors(), true));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pickleball Courts - CourtSide</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "navbar.php"; ?>

<section class="bg-sage py-4 border-bottom">
    <div class="container">
        <h2 class="fw-bold text-club mb-1">Venue &amp; Court Catalog</h2>
        <p class="text-secondary mb-0">Search Pickleball courts by name or location and check available slots for your preferred date.</p>
    </div>
</section>

<div class="container py-4">
    <!-- Search and Date Filter -->
    <div class="card shadow-sm border-0 p-3 mb-4">
        <form action="courts.php" method="GET" class="row g-3 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label fw-bold small">Court or Venue Name</label>
                <input type="text" name="search" class="form-control" placeholder="e.g. Greenfield, Court 1" value="<?php echo $search; ?>">
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label fw-bold small">Location</label>
                <input type="text" name="location" class="form-control" placeholder="e.g. Cavite, Laguna" value="<?php echo $location; ?>">
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label fw-bold small">Check Date</label>
                <input type="date" name="date" min="<?php echo date('Y-m-d'); ?>" class="form-control" value="<?php echo $selected_date; ?>">
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-club w-100">Search</button>
                <a href="courts.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <p class="fw-bold text-club mb-3">Available Courts for <?php echo date("F j, Y", strtotime($selected_date)); ?>:</p>

    <div class="row g-4">
        <?php
        $found = 0;
        while ($row = sqlsrv_fetch_array($result)) {
            $found = $found + 1;
            $cid = $row['Court_ID'];

            // count open 1-hour slots on selected date
            $open_slots = 0;
            for ($h = $row['Opening_Hour']; $h < $row['Closing_Hour']; $h++) {
                $start_t = ($h < 10 ? "0" . $h : $h) . ":00:00";
                $next_h = $h + 1;
                $end_t = ($next_h < 10 ? "0" . $next_h : $next_h) . ":00:00";

                $r1 = sqlsrv_query($conn, "SELECT Booking_ID FROM COURT_BOOKINGS WHERE Court_ID = '$cid' AND Booking_Date = '$selected_date' AND Booking_Status != 'Cancelled' AND Start_Time < '$end_t' AND End_Time > '$start_t'");
                $r2 = sqlsrv_query($conn, "SELECT Block_ID FROM COURT_BLOCKS WHERE Court_ID = '$cid' AND Block_Date = '$selected_date' AND Start_Time < '$end_t' AND End_Time > '$start_t'");
                $r3 = sqlsrv_query($conn, "SELECT Session_ID FROM OPEN_PLAY_SESSIONS WHERE Court_ID = '$cid' AND Session_Date = '$selected_date' AND Status = 'Open' AND Start_Time < '$end_t' AND End_Time > '$start_t'");

                if (!sqlsrv_fetch_array($r1) && !sqlsrv_fetch_array($r2) && !sqlsrv_fetch_array($r3)) {
                    $open_slots = $open_slots + 1;
                }
            }
        ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0 card-hover">
                    <img src="<?php if (file_exists($row['Venue_Photo'])) echo $row['Venue_Photo']; else echo 'images/venue_1.jpg'; ?>" class="card-img-fixed card-img-top" alt="Court">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge badge-sage"><?php echo $row['Court_Type']; ?></span>
                            <span class="fw-bold text-club">PHP <?php echo number_format($row['Hourly_Rate'], 2); ?>/hr</span>
                        </div>

                        <h5 class="card-title fw-bold text-club mb-1"><?php echo $row['Court_Name']; ?></h5>
                        <p class="text-secondary small mb-2">
                            <strong><?php echo $row['Venue_Name']; ?></strong><br>
                            <?php echo $row['Location']; ?>
                        </p>

                        <?php if ($open_slots > 0) { ?>
                            <span class="badge bg-success"><?php echo $open_slots; ?> open slot(s)</span>
                        <?php } else { ?>
                            <span class="badge bg-danger">No open slots on this date</span>
                        <?php } ?>
                    </div>
                    <div class="card-footer bg-transparent border-0 pb-3">
                        <a href="book_court.php?court_id=<?php echo $cid; ?>&date=<?php echo $selected_date; ?>" class="btn btn-club w-100">View Schedule &amp; Book</a>
                    </div>
                </div>
            </div>
        <?php } ?>

        <?php if ($found == 0) { ?>
            <div class="col-12">
                <div class="alert alert-warning text-center">No courts matched your search.</div>
            </div>
        <?php } ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
