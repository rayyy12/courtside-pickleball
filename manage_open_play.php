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

// delete open play session
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $chk = sqlsrv_query($conn, "SELECT Session_ID FROM OPEN_PLAY_SESSIONS WHERE Session_ID = '$del_id' AND Venue_ID = '$venue_id'");
    if (sqlsrv_fetch_array($chk)) {
        sqlsrv_query($conn, "DELETE FROM OPEN_PLAY_REGISTRATIONS WHERE Session_ID = '$del_id'");
        sqlsrv_query($conn, "DELETE FROM OPEN_PLAY_SESSIONS WHERE Session_ID = '$del_id'");
        $msg = "Open Play session deleted.";
    }
}

// create or update open play session
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $edit_id = (int)$_POST['session_id'];
    $title = str_replace("'", "''", $_POST['session_title']);
    $court_id = (int)$_POST['court_id'];
    $s_date = str_replace("'", "''", $_POST['session_date']);
    $start_time = str_replace("'", "''", $_POST['start_time']);
    $end_time = str_replace("'", "''", $_POST['end_time']);
    $skill = str_replace("'", "''", $_POST['skill_level']);
    $price = $_POST['price_per_slot'];
    $max_slots = (int)$_POST['max_slots'];
    $status = str_replace("'", "''", $_POST['status']);

    if ($end_time <= $start_time) {
        $err = "End time must be later than start time.";
    } else {
        $photo_path = str_replace("'", "''", $_POST['existing_photo']);
        if ($photo_path == "" || !file_exists($photo_path)) {
            $photo_path = "images/openplay.jpg";
        }

        if ($_FILES["session_photo"]["name"] != "") {
            $destination = "uploads/";
            $filename = basename($_FILES["session_photo"]["name"]);
            $targetfilepath = $destination . $filename;
            $allowfile = array("jpg", "jpeg", "png", "gif");
            $filetype = pathinfo($targetfilepath, PATHINFO_EXTENSION);

            if (in_array(strtolower($filetype), $allowfile)) {
                $finalfolder = move_uploaded_file($_FILES["session_photo"]["tmp_name"], $targetfilepath);
                if ($finalfolder) {
                    $photo_path = $targetfilepath;
                }
            }
        }

        if ($edit_id > 0) {
            $sql_upd = "UPDATE OPEN_PLAY_SESSIONS
                        SET Court_ID = '$court_id',
                            Session_Title = '$title',
                            Session_Date = '$s_date',
                            Start_Time = '$start_time',
                            End_Time = '$end_time',
                            Skill_Level = '$skill',
                            Price_Per_Slot = '$price',
                            Max_Slots = '$max_slots',
                            Session_Photo = '$photo_path',
                            Status = '$status'
                        WHERE Session_ID = '$edit_id' AND Venue_ID = '$venue_id'";
            sqlsrv_query($conn, $sql_upd);
            $msg = "Open Play session updated!";
        } else {
            $sql_ins = "INSERT INTO OPEN_PLAY_SESSIONS (Venue_ID, Court_ID, Session_Title, Session_Date, Start_Time, End_Time, Skill_Level, Price_Per_Slot, Max_Slots, Session_Photo, Status)
                        VALUES ('$venue_id', '$court_id', '$title', '$s_date', '$start_time', '$end_time', '$skill', '$price', '$max_slots', '$photo_path', '$status')";
            sqlsrv_query($conn, $sql_ins);
            $msg = "New Open Play session created!";
        }
    }
}

$edit_row = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $eres = sqlsrv_query($conn, "SELECT * FROM OPEN_PLAY_SESSIONS WHERE Session_ID = '$eid' AND Venue_ID = '$venue_id'");
    $edit_row = sqlsrv_fetch_array($eres);
}

$courts_res = sqlsrv_query($conn, "SELECT Court_ID, Court_Name FROM COURTS WHERE Venue_ID = '$venue_id' ORDER BY Court_Name ASC");

$sessions_sql = "SELECT s.*, c.Court_Name,
                        ISNULL((SELECT SUM(r.Slots_Reserved) FROM OPEN_PLAY_REGISTRATIONS r WHERE r.Session_ID = s.Session_ID AND r.Reg_Status = 'Joined'), 0) AS Filled
                 FROM OPEN_PLAY_SESSIONS s
                 INNER JOIN COURTS c ON s.Court_ID = c.Court_ID
                 WHERE s.Venue_ID = '$venue_id'
                 ORDER BY s.Session_Date DESC, s.Start_Time ASC";
$sessions_res = sqlsrv_query($conn, $sessions_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Open Plays - <?php echo $venue['Venue_Name']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "navbar.php"; ?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-bold text-club mb-0">Manage Open Play Sessions</h3>
        <a href="manager_dashboard.php" class="btn btn-sm btn-outline-dark">&larr; Back to Dashboard</a>
    </div>

    <?php if ($msg != "") { ?>
        <div class="alert alert-success"><?php echo $msg; ?></div>
    <?php } ?>
    <?php if ($err != "") { ?>
        <div class="alert alert-danger"><?php echo $err; ?></div>
    <?php } ?>

    <!-- Create / Edit Open Play Form -->
    <div class="card shadow-sm border-0 p-4 mb-4">
        <h5 class="fw-bold text-club mb-3">
            <?php if ($edit_row) echo "Edit Open Play Session"; else echo "Create Open Play Session"; ?>
        </h5>

        <form action="manage_open_play.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="session_id" value="<?php if ($edit_row) echo $edit_row['Session_ID']; else echo '0'; ?>">
            <input type="hidden" name="existing_photo" value="<?php if ($edit_row) echo $edit_row['Session_Photo']; else echo 'images/openplay.jpg'; ?>">

            <div class="row g-3">
                <div class="col-12 col-md-5">
                    <label class="form-label fw-bold small">Session Title *</label>
                    <input type="text" name="session_title" class="form-control" value="<?php if ($edit_row) echo $edit_row['Session_Title']; ?>" required>
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label fw-bold small">Assigned Court *</label>
                    <select name="court_id" class="form-select" required>
                        <?php while ($ct = sqlsrv_fetch_array($courts_res)) { ?>
                            <option value="<?php echo $ct['Court_ID']; ?>" <?php if ($edit_row && $edit_row['Court_ID'] == $ct['Court_ID']) echo 'selected'; ?>>
                                <?php echo $ct['Court_Name']; ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="col-12 col-md-3">
                    <label class="form-label fw-bold small">Play Date *</label>
                    <input type="date" name="session_date" class="form-control" value="<?php if ($edit_row) echo $edit_row['Session_Date']; else echo date('Y-m-d'); ?>" required>
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label fw-bold small">Start Time *</label>
                    <input type="time" name="start_time" class="form-control" value="<?php if ($edit_row) echo substr($edit_row['Start_Time'], 0, 5); else echo '07:00'; ?>" required>
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label fw-bold small">End Time *</label>
                    <input type="time" name="end_time" class="form-control" value="<?php if ($edit_row) echo substr($edit_row['End_Time'], 0, 5); else echo '10:00'; ?>" required>
                </div>

                <div class="col-12 col-md-3">
                    <label class="form-label fw-bold small">Skill Level</label>
                    <select name="skill_level" class="form-select">
                        <?php if ($edit_row) { ?>
                            <option value="<?php echo $edit_row['Skill_Level']; ?>" selected><?php echo $edit_row['Skill_Level']; ?> (Current)</option>
                        <?php } ?>
                        <option value="All Levels">All Levels</option>
                        <option value="Beginner (2.0 - 2.5)">Beginner (2.0 - 2.5)</option>
                        <option value="Intermediate (3.0 - 3.5)">Intermediate (3.0 - 3.5)</option>
                        <option value="Advanced (4.0+)">Advanced (4.0+)</option>
                    </select>
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label fw-bold small">Status</label>
                    <select name="status" class="form-select">
                        <?php if ($edit_row) { ?>
                            <option value="<?php echo $edit_row['Status']; ?>" selected><?php echo $edit_row['Status']; ?> (Current)</option>
                        <?php } ?>
                        <option value="Open">Open</option>
                        <option value="Closed">Closed</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label fw-bold small">Fee per Slot (PHP) *</label>
                    <input type="number" step="0.01" name="price_per_slot" class="form-control" value="<?php if ($edit_row) echo $edit_row['Price_Per_Slot']; else echo '200'; ?>" required>
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label fw-bold small">Max Slots *</label>
                    <input type="number" min="2" name="max_slots" class="form-control" value="<?php if ($edit_row) echo $edit_row['Max_Slots']; else echo '16'; ?>" required>
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold small">Session Photo (Optional)</label>
                    <input type="file" name="session_photo" class="form-control" accept=".jpg,.jpeg,.png,.gif">
                </div>
            </div>

            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-club"><?php if ($edit_row) echo "Save Changes"; else echo "Create Session"; ?></button>
                <?php if ($edit_row) { ?>
                    <a href="manage_open_play.php" class="btn btn-outline-secondary">Cancel</a>
                <?php } ?>
            </div>
        </form>
    </div>

    <!-- Sessions List -->
    <div class="card shadow-sm border-0 p-4">
        <h5 class="fw-bold text-club mb-3">Scheduled Open Play Sessions</h5>
        <div class="table-responsive">
            <table class="table table-bordered table-club align-middle mb-0">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Court</th>
                        <th>Date &amp; Time</th>
                        <th>Fee</th>
                        <th>Slots</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $cnt = 0;
                    while ($s = sqlsrv_fetch_array($sessions_res)) {
                        $cnt = $cnt + 1;
                    ?>
                        <tr>
                            <td>
                                <strong><?php echo $s['Session_Title']; ?></strong><br>
                                <small class="text-muted"><?php echo $s['Skill_Level']; ?></small>
                            </td>
                            <td><?php echo $s['Court_Name']; ?></td>
                            <td>
                                <?php echo date("M d, Y", strtotime($s['Session_Date'])); ?><br>
                                <small><?php echo date("g:i A", strtotime($s['Start_Time'])); ?> - <?php echo date("g:i A", strtotime($s['End_Time'])); ?></small>
                            </td>
                            <td>PHP <?php echo number_format($s['Price_Per_Slot'], 2); ?></td>
                            <td class="fw-bold"><?php echo $s['Filled']; ?> / <?php echo $s['Max_Slots']; ?></td>
                            <td><?php echo $s['Status']; ?></td>
                            <td>
                                <a href="open_play_details.php?id=<?php echo $s['Session_ID']; ?>" class="btn btn-sm btn-outline-success">Roster</a>
                                <a href="manage_open_play.php?edit=<?php echo $s['Session_ID']; ?>" class="btn btn-sm btn-outline-dark">Edit</a>
                                <a href="manage_open_play.php?delete=<?php echo $s['Session_ID']; ?>" class="btn btn-sm btn-outline-danger">Delete</a>
                            </td>
                        </tr>
                    <?php } ?>
                    <?php if ($cnt == 0) { ?>
                        <tr><td colspan="7" class="text-center text-muted py-3">No Open Play sessions listed.</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
