<?php
include "connect.php";

$session_id = 0;
if (isset($_GET['id'])) {
    $session_id = (int)$_GET['id'];
}

$sql_session = "SELECT s.*, v.Venue_Name, v.Location, c.Court_Name
                FROM OPEN_PLAY_SESSIONS s
                INNER JOIN VENUES v ON s.Venue_ID = v.Venue_ID
                INNER JOIN COURTS c ON s.Court_ID = c.Court_ID
                WHERE s.Session_ID = '$session_id'";
$res_session = sqlsrv_query($conn, $sql_session);
$session = sqlsrv_fetch_array($res_session);

if (!$session) {
    header("Location: open_play.php");
    exit;
}

$message = "";
$error = "";

// handle join or leave submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }

    $player_id = $_SESSION['user_id'];
    $action = $_POST['action'];

    // check remaining slots
    $sum_res = sqlsrv_query($conn, "SELECT ISNULL(SUM(Slots_Reserved), 0) AS TotalTaken FROM OPEN_PLAY_REGISTRATIONS WHERE Session_ID = '$session_id' AND Reg_Status = 'Joined'");
    $sum_row = sqlsrv_fetch_array($sum_res);
    $available = $session['Max_Slots'] - $sum_row['TotalTaken'];

    if ($action == "join") {
        $slots = (int)$_POST['slots'];
        if ($slots < 1) {
            $slots = 1;
        }

        if ($slots > $available) {
            $error = "Only $available slot(s) are left for this session.";
        } else {
            // check if player already joined
            $ex_res = sqlsrv_query($conn, "SELECT Registration_ID, Slots_Reserved FROM OPEN_PLAY_REGISTRATIONS WHERE Session_ID = '$session_id' AND Player_ID = '$player_id' AND Reg_Status = 'Joined'");
            $existing = sqlsrv_fetch_array($ex_res);

            if ($existing) {
                $new_slots = $existing['Slots_Reserved'] + $slots;
                $new_fee = $new_slots * $session['Price_Per_Slot'];
                $reg_id = $existing['Registration_ID'];

                sqlsrv_query($conn, "UPDATE OPEN_PLAY_REGISTRATIONS SET Slots_Reserved = '$new_slots', Total_Fee = '$new_fee' WHERE Registration_ID = '$reg_id'");
                header("Location: receipt.php?type=openplay&id=$reg_id&confirmed=1");
                exit;
            } else {
                $total_fee = $slots * $session['Price_Per_Slot'];
                $ref_no = "CS-OP-" . rand(100, 999);

                $ins = "INSERT INTO OPEN_PLAY_REGISTRATIONS (Session_ID, Player_ID, Slots_Reserved, Total_Fee, Reg_Status, Reference_No)
                        VALUES ('$session_id', '$player_id', '$slots', '$total_fee', 'Joined', '$ref_no')";
                sqlsrv_query($conn, $ins);

                $new_res = sqlsrv_query($conn, "SELECT MAX(Registration_ID) AS RID FROM OPEN_PLAY_REGISTRATIONS");
                $new_row = sqlsrv_fetch_array($new_res);
                $rid = $new_row['RID'];

                header("Location: receipt.php?type=openplay&id=$rid&confirmed=1");
                exit;
            }
        }
    } elseif ($action == "leave") {
        sqlsrv_query($conn, "UPDATE OPEN_PLAY_REGISTRATIONS SET Reg_Status = 'Cancelled' WHERE Session_ID = '$session_id' AND Player_ID = '$player_id' AND Reg_Status = 'Joined'");
        $message = "You have left this Open Play session.";
    }
}

// get updated slot count and roster
$sum_query = sqlsrv_query($conn, "SELECT ISNULL(SUM(Slots_Reserved), 0) AS TotalTaken FROM OPEN_PLAY_REGISTRATIONS WHERE Session_ID = '$session_id' AND Reg_Status = 'Joined'");
$sum_data = sqlsrv_fetch_array($sum_query);
$taken_slots = $sum_data['TotalTaken'];
$slots_left = $session['Max_Slots'] - $taken_slots;

$roster_sql = "SELECT r.Slots_Reserved, p.Full_Name, p.Skill_Level
               FROM OPEN_PLAY_REGISTRATIONS r
               INNER JOIN USER_PROFILES p ON r.Player_ID = p.User_ID
               WHERE r.Session_ID = '$session_id' AND r.Reg_Status = 'Joined'
               ORDER BY r.Date_Joined ASC";
$roster_res = sqlsrv_query($conn, $roster_sql);

$my_reg = null;
if (isset($_SESSION['user_id'])) {
    $uid = $_SESSION['user_id'];
    $my_res = sqlsrv_query($conn, "SELECT * FROM OPEN_PLAY_REGISTRATIONS WHERE Session_ID = '$session_id' AND Player_ID = '$uid' AND Reg_Status = 'Joined'");
    $my_reg = sqlsrv_fetch_array($my_res);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $session['Session_Title']; ?> - Open Play</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "navbar.php"; ?>

<div class="container py-4">
    <a href="open_play.php" class="text-club fw-bold text-decoration-none small">&larr; Back to Open Play Sessions</a>

    <?php if ($message != "") { ?>
        <div class="alert alert-info mt-3"><?php echo $message; ?></div>
    <?php } ?>
    <?php if ($error != "") { ?>
        <div class="alert alert-danger mt-3"><?php echo $error; ?></div>
    <?php } ?>

    <div class="row g-4 mt-1">
        <!-- Session Info & Join/Leave Form -->
        <div class="col-12 col-lg-5">
            <div class="card shadow-sm border-0">
                <img src="<?php if (file_exists($session['Session_Photo'])) echo $session['Session_Photo']; else echo 'images/openplay.jpg'; ?>" class="card-img-fixed card-img-top" alt="Open Play">
                <div class="card-body p-4">
                    <span class="badge badge-sage mb-2"><?php echo $session['Skill_Level']; ?></span>
                    <h4 class="fw-bold text-club mb-1"><?php echo $session['Session_Title']; ?></h4>
                    <p class="text-secondary small mb-3"><?php echo $session['Venue_Name']; ?> &bull; <?php echo $session['Location']; ?></p>

                    <p class="small mb-3">
                        <strong>Date:</strong> <?php echo date("F j, Y", strtotime($session['Session_Date'])); ?><br>
                        <strong>Time:</strong> <?php echo date("g:i A", strtotime($session['Start_Time'])); ?> - <?php echo date("g:i A", strtotime($session['End_Time'])); ?><br>
                        <strong>Court:</strong> <?php echo $session['Court_Name']; ?><br>
                        <strong>Fee:</strong> PHP <?php echo number_format($session['Price_Per_Slot'], 2); ?> per slot<br>
                        <strong>Available Slots:</strong> <span class="text-success fw-bold"><?php echo $slots_left; ?></span> of <?php echo $session['Max_Slots']; ?>
                    </p>

                    <?php if (!isset($_SESSION['user_id'])) { ?>
                        <div class="alert alert-warning small mb-0">
                            Please <a href="login.php" class="fw-bold">log in</a> to reserve slots in this session.
                        </div>
                    <?php } else { ?>
                        <?php if ($my_reg) { ?>
                            <div class="bg-sage rounded p-3 mb-3">
                                <div class="fw-bold text-club mb-1">You are registered!</div>
                                <div class="small mb-2">
                                    Slots Reserved: <strong><?php echo $my_reg['Slots_Reserved']; ?></strong> (PHP <?php echo number_format($my_reg['Total_Fee'], 2); ?>)
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="receipt.php?type=openplay&id=<?php echo $my_reg['Registration_ID']; ?>" class="btn btn-sm btn-outline-dark">Receipt</a>
                                    <form action="open_play_details.php?id=<?php echo $session_id; ?>" method="POST">
                                        <input type="hidden" name="action" value="leave">
                                        <button type="submit" class="btn btn-sm btn-danger">Leave Session</button>
                                    </form>
                                </div>
                            </div>
                        <?php } ?>

                        <?php if ($slots_left > 0 && $session['Status'] == 'Open') { ?>
                            <form action="open_play_details.php?id=<?php echo $session_id; ?>" method="POST" class="border-top pt-3">
                                <input type="hidden" name="action" value="join">
                                <label class="form-label fw-bold small">
                                    <?php if ($my_reg) echo "Add Extra Guest Slots:"; else echo "Number of Slots to Reserve:"; ?>
                                </label>
                                <input type="number" name="slots" min="1" max="<?php echo $slots_left; ?>" value="1" class="form-control mb-2" required>
                                <button type="submit" class="btn btn-terracotta w-100">
                                    <?php if ($my_reg) echo "Add Slot(s)"; else echo "Join Open Play"; ?>
                                </button>
                            </form>
                        <?php } ?>
                    <?php } ?>
                </div>
            </div>
        </div>

        <!-- Registered Roster Table -->
        <div class="col-12 col-lg-7">
            <div class="card shadow-sm border-0 p-4">
                <h5 class="fw-bold text-club mb-3">Registered Players Roster (<?php echo $taken_slots; ?> / <?php echo $session['Max_Slots']; ?>)</h5>

                <div class="table-responsive">
                    <table class="table table-bordered table-club align-middle mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Player Name</th>
                                <th>Skill Level</th>
                                <th class="text-center">Slots Reserved</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $n = 0;
                            while ($player = sqlsrv_fetch_array($roster_res)) {
                                $n = $n + 1;
                            ?>
                                <tr>
                                    <td><?php echo $n; ?></td>
                                    <td class="fw-bold"><?php echo $player['Full_Name']; ?></td>
                                    <td><?php echo $player['Skill_Level']; ?></td>
                                    <td class="text-center"><?php echo $player['Slots_Reserved']; ?></td>
                                </tr>
                            <?php } ?>

                            <?php if ($n == 0) { ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">No players registered yet.</td>
                                </tr>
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
