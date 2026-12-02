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

// unblock hours
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $chk = sqlsrv_query($conn, "SELECT bl.Block_ID FROM COURT_BLOCKS bl INNER JOIN COURTS c ON bl.Court_ID = c.Court_ID WHERE bl.Block_ID = '$del_id' AND c.Venue_ID = '$venue_id'");
    if (sqlsrv_fetch_array($chk)) {
        sqlsrv_query($conn, "DELETE FROM COURT_BLOCKS WHERE Block_ID = '$del_id'");
        $msg = "Blocked hours removed.";
    }
}

// add new block
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $cid = (int)$_POST['court_id'];
    $block_date = str_replace("'", "''", $_POST['block_date']);
    $start_time = str_replace("'", "''", $_POST['start_time']);
    $end_time = str_replace("'", "''", $_POST['end_time']);
    $reason = str_replace("'", "''", $_POST['reason']);

    if ($end_time <= $start_time) {
        $err = "End time must be after start time.";
    } else {
        sqlsrv_query($conn, "INSERT INTO COURT_BLOCKS (Court_ID, Block_Date, Start_Time, End_Time, Reason)
                             VALUES ('$cid', '$block_date', '$start_time', '$end_time', '$reason')");
        $msg = "Unavailable hours blocked!";
    }
}

$courts_res = sqlsrv_query($conn, "SELECT Court_ID, Court_Name FROM COURTS WHERE Venue_ID = '$venue_id' ORDER BY Court_Name ASC");

$blocks_sql = "SELECT bl.*, c.Court_Name
               FROM COURT_BLOCKS bl
               INNER JOIN COURTS c ON bl.Court_ID = c.Court_ID
               WHERE c.Venue_ID = '$venue_id'
               ORDER BY bl.Block_Date DESC, bl.Start_Time ASC";
$blocks_res = sqlsrv_query($conn, $blocks_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Block Unavailable Hours - <?php echo $venue['Venue_Name']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "navbar.php"; ?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-bold text-club mb-0">Block Out Unavailable Hours</h3>
        <a href="manager_dashboard.php" class="btn btn-sm btn-outline-dark">&larr; Back to Dashboard</a>
    </div>

    <?php if ($msg != "") { ?>
        <div class="alert alert-success"><?php echo $msg; ?></div>
    <?php } ?>
    <?php if ($err != "") { ?>
        <div class="alert alert-danger"><?php echo $err; ?></div>
    <?php } ?>

    <div class="row g-4">
        <div class="col-12 col-lg-5">
            <div class="card shadow-sm border-0 p-4">
                <h5 class="fw-bold text-club mb-3">Add Maintenance / Holiday Block</h5>
                <form action="manage_blocks.php" method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Select Court *</label>
                        <select name="court_id" class="form-select" required>
                            <?php while ($c = sqlsrv_fetch_array($courts_res)) { ?>
                                <option value="<?php echo $c['Court_ID']; ?>"><?php echo $c['Court_Name']; ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">Date *</label>
                        <input type="date" name="block_date" min="<?php echo date('Y-m-d'); ?>" value="<?php echo date('Y-m-d'); ?>" class="form-control" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-bold small">Start Time *</label>
                            <input type="time" name="start_time" value="08:00" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold small">End Time *</label>
                            <input type="time" name="end_time" value="12:00" class="form-control" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">Reason *</label>
                        <input type="text" name="reason" maxlength="150" class="form-control" placeholder="e.g. Net Repair or Holiday Closure" required>
                    </div>

                    <button type="submit" class="btn btn-terracotta w-100">Block Hours</button>
                </form>
            </div>
        </div>

        <div class="col-12 col-lg-7">
            <div class="card shadow-sm border-0 p-4">
                <h5 class="fw-bold text-club mb-3">Scheduled Blocked Hours</h5>
                <div class="table-responsive">
                    <table class="table table-bordered table-club align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Court</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Reason</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $cnt = 0;
                            while ($bl = sqlsrv_fetch_array($blocks_res)) {
                                $cnt = $cnt + 1;
                            ?>
                                <tr>
                                    <td class="fw-bold"><?php echo $bl['Court_Name']; ?></td>
                                    <td><?php echo date("M d, Y", strtotime($bl['Block_Date'])); ?></td>
                                    <td><?php echo date("g:i A", strtotime($bl['Start_Time'])); ?> - <?php echo date("g:i A", strtotime($bl['End_Time'])); ?></td>
                                    <td><?php echo $bl['Reason']; ?></td>
                                    <td>
                                        <a href="manage_blocks.php?delete=<?php echo $bl['Block_ID']; ?>" class="btn btn-sm btn-outline-danger">Remove</a>
                                    </td>
                                </tr>
                            <?php } ?>
                            <?php if ($cnt == 0) { ?>
                                <tr><td colspan="5" class="text-center text-muted py-3">No blocked hours scheduled.</td></tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
