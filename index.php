<?php
include "connect.php";

// get 3 upcoming open play sessions
$sql_open = "SELECT TOP 3 s.Session_ID, s.Session_Title, s.Session_Date, s.Start_Time, s.End_Time,
                    s.Skill_Level, s.Price_Per_Slot, s.Session_Photo, v.Venue_Name, v.Location
             FROM OPEN_PLAY_SESSIONS s
             INNER JOIN VENUES v ON s.Venue_ID = v.Venue_ID
             WHERE s.Status = 'Open' AND s.Session_Date >= CAST(GETDATE() AS DATE)
             ORDER BY s.Session_Date ASC, s.Start_Time ASC";
$res_open = sqlsrv_query($conn, $sql_open);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CourtSide Pickleball - Book Courts & Open Play</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "navbar.php"; ?>

<!-- Hero Section -->
<header class="bg-sage py-5 border-bottom">
    <div class="container py-3">
        <div class="row align-items-center gy-4">
            <div class="col-12 col-lg-7">
                <span class="badge badge-terracotta mb-2">Pickleball Reservation Platform</span>
                <h1 class="display-5 fw-bold text-club">Reserve Pickleball Courts &amp; Join Local Open Plays</h1>
                <p class="lead text-secondary my-3">
                    Find nearby indoor and covered Pickleball venues, book hourly private courts for your group, or grab a slot in upcoming community Open Play sessions.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="courts.php" class="btn btn-club btn-lg">Browse Courts</a>
                    <a href="open_play.php" class="btn btn-terracotta btn-lg">View Open Plays</a>
                </div>
                <?php if (!isset($_SESSION['user_id'])) { ?>
                    <div class="mt-3 small text-secondary">
                        Demo Login &mdash; <strong>Player:</strong> <code>mirai@courtside.com</code> / <code>player123</code> &bull;
                        <strong>Manager:</strong> <code>manager@courtside.com</code> / <code>manager123</code>
                        (<a href="login.php" class="text-club fw-bold">Login Now</a>)
                    </div>
                <?php } ?>
            </div>
            <div class="col-12 col-lg-5 text-center">
                <img src="images/hero_court.jpg" alt="Pickleball court net and paddle" class="hero-banner-img rounded shadow">
            </div>
        </div>
    </div>
</header>

<!-- Features Section -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold text-club">How CourtSide Works</h2>
            <p class="text-muted">Simple court reservations and drop-in sessions for players and venue managers.</p>
        </div>

        <div class="row g-4">
            <div class="col-12 col-md-4">
                <div class="card h-100 shadow-sm border-0 card-hover">
                    <div class="card-body">
                        <span class="badge badge-sage mb-2">For Players</span>
                        <h5 class="card-title fw-bold text-club">1. Discover Venues</h5>
                        <p class="card-text text-secondary">
                            Search Pickleball facilities by court name or city and check real-time hourly availability on any date.
                        </p>
                    </div>
                    <div class="card-footer bg-transparent border-0">
                        <a href="courts.php" class="btn btn-sm btn-outline-success w-100">Search Courts</a>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="card h-100 shadow-sm border-0 card-hover">
                    <div class="card-body">
                        <span class="badge badge-sage mb-2">Drop-In Games</span>
                        <h5 class="card-title fw-bold text-club">2. Join Open Play</h5>
                        <p class="card-text text-secondary">
                            View open slots, see the registered player roster, and reserve one or multiple spots for your doubles group.
                        </p>
                    </div>
                    <div class="card-footer bg-transparent border-0">
                        <a href="open_play.php" class="btn btn-sm btn-outline-success w-100">Explore Sessions</a>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="card h-100 shadow-sm border-0 card-hover">
                    <div class="card-body">
                        <span class="badge badge-terracotta mb-2">For Court Owners</span>
                        <h5 class="card-title fw-bold text-club">3. Manage Your Club</h5>
                        <p class="card-text text-secondary">
                            List your Pickleball courts, schedule Open Play games, block maintenance hours, and track daily bookings.
                        </p>
                    </div>
                    <div class="card-footer bg-transparent border-0">
                        <a href="register_manager.php" class="btn btn-sm btn-outline-dark w-100">Register a Venue</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Upcoming Open Play Preview -->
<section class="py-5 bg-sage border-top border-bottom">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold text-club mb-0">Upcoming Open Play Sessions</h2>
            <a href="open_play.php" class="btn btn-club btn-sm">See All</a>
        </div>

        <div class="row g-4">
            <?php
            $count = 0;
            while ($row = sqlsrv_fetch_array($res_open)) {
                $count = $count + 1;
            ?>
                <div class="col-12 col-md-4">
                    <div class="card h-100 shadow-sm border-0 card-hover">
                        <img src="<?php if (file_exists($row['Session_Photo'])) echo $row['Session_Photo']; else echo 'images/openplay.jpg'; ?>" class="card-img-fixed card-img-top" alt="Open Play">
                        <div class="card-body">
                            <span class="badge badge-sage mb-2"><?php echo $row['Skill_Level']; ?></span>
                            <h5 class="card-title fw-bold text-club"><?php echo $row['Session_Title']; ?></h5>
                            <p class="text-secondary small mb-2">
                                <strong><?php echo $row['Venue_Name']; ?></strong><br>
                                <?php echo $row['Location']; ?>
                            </p>
                            <p class="small mb-0">
                                <strong>Date:</strong> <?php echo date("M d, Y", strtotime($row['Session_Date'])); ?><br>
                                <strong>Time:</strong> <?php echo date("g:i A", strtotime($row['Start_Time'])); ?> - <?php echo date("g:i A", strtotime($row['End_Time'])); ?><br>
                                <strong>Fee:</strong> PHP <?php echo number_format($row['Price_Per_Slot'], 2); ?> / slot
                            </p>
                        </div>
                        <div class="card-footer bg-transparent border-0 pb-3">
                            <a href="open_play_details.php?id=<?php echo $row['Session_ID']; ?>" class="btn btn-club w-100">View Roster &amp; Join</a>
                        </div>
                    </div>
                </div>
            <?php } ?>

            <?php if ($count == 0) { ?>
                <div class="col-12">
                    <div class="alert alert-light text-center">No upcoming Open Play sessions scheduled yet.</div>
                </div>
            <?php } ?>
        </div>
    </div>
</section>

<!-- FAQ Accordion (Bootstrap Component from Lab 8) -->
<section id="faq" class="py-5">
    <div class="container">
        <div class="text-center mb-4">
            <h2 class="fw-bold text-club">Frequently Asked Questions</h2>
        </div>

        <div class="row justify-content-center">
            <div class="col-12 col-lg-8">
                <div class="accordion" id="faqAccordion">
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingOne">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">
                                What is the difference between Court Rental and Open Play?
                            </button>
                        </h2>
                        <div id="collapseOne" class="accordion-collapse collapse show" aria-labelledby="headingOne" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                <strong>Court Rental</strong> reserves the entire Pickleball court privately by the hour for your own group. <strong>Open Play</strong> is a public session hosted by the venue where individual players reserve slots and rotate games together.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingTwo">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
                                Can I reserve multiple slots in an Open Play session?
                            </button>
                        </h2>
                        <div id="collapseTwo" class="accordion-collapse collapse" aria-labelledby="headingTwo" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Yes. When joining an Open Play game, you can reserve a single slot for yourself or multiple slots if you are bringing friends, as long as slots are still available.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingThree">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                                How do Venue Managers list courts and block maintenance hours?
                            </button>
                        </h2>
                        <div id="collapseThree" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Facility owners can sign up through the Venue Registration page to add courts, publish Open Play sessions, and block unavailable hours for court maintenance or holidays.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<footer class="bg-club text-center py-4 mt-4">
    <div class="container">
        <p class="mb-0 small">CourtSide Pickleball &copy; 2026</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
