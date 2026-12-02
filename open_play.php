<?php
include "connect.php";

$group_by = "date";
if (isset($_GET['group']) && $_GET['group'] == "venue") {
    $group_by = "venue";
}

$sql = "SELECT s.*, v.Venue_Name, v.Location, c.Court_Name,
               ISNULL((SELECT SUM(r.Slots_Reserved)
                       FROM OPEN_PLAY_REGISTRATIONS r
                       WHERE r.Session_ID = s.Session_ID AND r.Reg_Status = 'Joined'), 0) AS Reserved_Slots
        FROM OPEN_PLAY_SESSIONS s
        INNER JOIN VENUES v ON s.Venue_ID = v.Venue_ID
        INNER JOIN COURTS c ON s.Court_ID = c.Court_ID
        WHERE s.Status = 'Open' AND s.Session_Date >= CAST(GETDATE() AS DATE)";

if ($group_by == "venue") {
    $sql = $sql . " ORDER BY v.Venue_Name ASC, s.Session_Date ASC, s.Start_Time ASC";
} else {
    $sql = $sql . " ORDER BY s.Session_Date ASC, s.Start_Time ASC";
}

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
    <title>Open Play Listings - CourtSide Pickleball</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "navbar.php"; ?>

<section class="bg-sage py-4 border-bottom">
    <div class="container">
        <h2 class="fw-bold text-club mb-1">Pickleball Open Play Sessions</h2>
        <p class="text-secondary mb-0">Browse upcoming drop-in sessions categorized by play date or venue.</p>
    </div>
</section>

<div class="container py-4">
    <!-- Category Toggle -->
    <div class="mb-4 d-flex align-items-center gap-2">
        <span class="fw-bold small">Categorize By:</span>
        <a href="open_play.php?group=date" class="btn btn-sm <?php if ($group_by == 'date') echo 'btn-club'; else echo 'btn-outline-dark'; ?>">By Date</a>
        <a href="open_play.php?group=venue" class="btn btn-sm <?php if ($group_by == 'venue') echo 'btn-club'; else echo 'btn-outline-dark'; ?>">By Venue</a>
    </div>

    <?php
    $last_heading = "";
    $count = 0;

    while ($row = sqlsrv_fetch_array($result)) {
        if ($group_by == "venue") {
            $heading = $row['Venue_Name'] . " (" . $row['Location'] . ")";
        } else {
            $heading = date("l, F j, Y", strtotime($row['Session_Date']));
        }

        if ($heading != $last_heading) {
            if ($count > 0) {
                echo "</div>";
            }
            echo '<h4 class="fw-bold text-club border-bottom pb-2 mt-4 mb-3">' . $heading . '</h4>';
            echo '<div class="row g-4">';
            $last_heading = $heading;
        }

        $count = $count + 1;
        $slots_left = $row['Max_Slots'] - $row['Reserved_Slots'];
    ?>
        <div class="col-12 col-md-6 col-lg-4">
            <div class="card h-100 shadow-sm border-0 card-hover">
                <img src="<?php if (file_exists($row['Session_Photo'])) echo $row['Session_Photo']; else echo 'images/openplay.jpg'; ?>" class="card-img-fixed card-img-top" alt="Open Play">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge badge-sage"><?php echo $row['Skill_Level']; ?></span>
                        <?php if ($slots_left > 0) { ?>
                            <span class="badge bg-success"><?php echo $slots_left; ?> / <?php echo $row['Max_Slots']; ?> slots open</span>
                        <?php } else { ?>
                            <span class="badge bg-danger">Full</span>
                        <?php } ?>
                    </div>

                    <h5 class="card-title fw-bold text-club"><?php echo $row['Session_Title']; ?></h5>
                    <p class="small text-secondary mb-2">
                        <strong><?php echo $row['Venue_Name']; ?></strong> &bull; <?php echo $row['Court_Name']; ?>
                    </p>
                    <p class="small mb-0">
                        <strong>Date:</strong> <?php echo date("M d, Y", strtotime($row['Session_Date'])); ?><br>
                        <strong>Time:</strong> <?php echo date("g:i A", strtotime($row['Start_Time'])); ?> - <?php echo date("g:i A", strtotime($row['End_Time'])); ?><br>
                        <strong>Fee:</strong> PHP <?php echo number_format($row['Price_Per_Slot'], 2); ?> per slot
                    </p>
                </div>
                <div class="card-footer bg-transparent border-0 pb-3">
                    <a href="open_play_details.php?id=<?php echo $row['Session_ID']; ?>" class="btn btn-club w-100">View Roster &amp; Join</a>
                </div>
            </div>
        </div>
    <?php
    }
    if ($count > 0) {
        echo "</div>";
    } else {
        echo '<div class="alert alert-light border text-center">No upcoming Open Play sessions found.</div>';
    }
    ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
