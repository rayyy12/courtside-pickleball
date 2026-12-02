# CourtSide Pickleball

A web-based court reservation and open-play management system for pickleball facilities.
Players can browse venues, book courts by the hour, and join open-play sessions; facility
managers can manage their venue, courts, unavailable hours, open plays, and rentals.

## Tech Stack
- PHP 8 (XAMPP / Apache)
- Microsoft SQL Server Express (`sqlsrv` extension)
- Bootstrap 5.2 + custom CSS (`style.css`)

## Setup
1. Copy this folder into `C:\xampp\htdocs\final_output`.
2. Enable the Microsoft `sqlsrv` PHP driver in `php.ini`.
3. Run `database/pickleball_db.sql` in SQL Server Management Studio (creates `PICKLEBALL_DB` with demo data).
4. Edit the server name in `connect.php` to match your SQL Server instance.
5. Open http://localhost/final_output/

## Demo Accounts
| Role    | Email                  | Password   |
|---------|------------------------|------------|
| Player  | mirai@courtside.com    | player123  |
| Manager | manager@courtside.com  | manager123 |

## Pages
| Page | Purpose |
|------|---------|
| `index.php` | Landing page, how it works, upcoming open plays, FAQ |
| `courts.php` | Venue & court catalog with search, location and date filters |
| `book_court.php` | Hourly availability grid and court booking |
| `open_play.php` / `open_play_details.php` | Open play listings, details, slot reservation, roster |
| `receipt.php` | Booking / registration receipt with reference number |
| `login.php`, `register_player.php`, `register_manager.php` | Authentication and sign-up |
| `player_dashboard.php`, `profile.php` | Player bookings, cancellations and profile |
| `manager_dashboard.php` | Venue overview and venue details |
| `manage_courts.php`, `manage_open_play.php`, `manage_blocks.php` | Court, rental, open play and blocked-hour management |
