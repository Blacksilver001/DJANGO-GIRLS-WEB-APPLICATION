# DCOMP207 WEB PROGRAMMING — FINAL PROJECT DOCUMENTATION

**Module:** DCOMP207 Web Programming (Final Project — 35% / 100 Marks)  
**Examiner:** Oluwatosin Babarinde Ayorinde (`ayorinde.oluwatosin@limkokwing.edu.sl`)  
**Organisation:** Django Girls Sierra Leone  
**Formatting Note for Word/PDF Export:** Set body font to **Tahoma, size 12**, single/1.15 spacing, target length **4 to 5 pages** as specified in Section 4 of the Project Brief.

---

## 1. Introduction & Continuation from Assignment 1

This Final Project directly continues and expands Assignment 1 (`django_girls_auth`), transforming the initial authentication prototype for **Django Girls Sierra Leone** into a complete, multi-role web-based Community and Organisation Management Platform built with **PHP 8**, **MySQL (PDO)**, **HTML5**, **CSS3**, and **JavaScript**.

While Assignment 1 focused on user registration, login, session-protected dashboard access, and logout, this platform retains the exact white-and-blue liquid glass visual identity and shared architecture (`config/`, `includes/`, `assets/`, `database/`) while delivering full member profiles with image uploads, workshop RSVP and participation tracking, a trackable learning library, a community discussion forum, mentor-mentee pairing, and a role-protected administrative analytics panel.

---

## 2. Problem, Objectives & Target Users

Before this system, community operations for Django Girls Sierra Leone relied on disconnected chat groups and manual spreadsheets for workshop sign-ups, tutorial links, and mentor matching. Learners lacked a unified way to track their training progress or receive guidance tailored to their technical interests.

The platform serves four primary user groups:
1. **New & Active Members:** Register, personalize learning interests, follow tutorials, RSVP to workshops, post questions, and request mentorship.
2. **Mentors / Coaches:** Offer mentorship availability, review mentee goals, accept pairings, and answer technical forum threads.
3. **Administrators:** Manage member roles and statuses, publish workshops, verify event attendance, curate learning materials, moderate forum topics, and export CSV/printable engagement analytics.

---

## 3. System Architecture & Database Design

The application follows a clean three-tier architecture running on Apache + PHP + MySQL (XAMPP):
- **Presentation Layer:** Responsive liquid-glass UI (`assets/css/style.css`, `includes/header.php`, `includes/footer.php`) reusing translucent glass cards, pill navigation, and accessible contrast.
- **Application & Security Layer:** Centralised helpers (`includes/functions.php`, `includes/auth.php`) enforcing CSRF tokens on all POST forms, `password_hash()` / `password_verify()` authentication, `session_regenerate_id(true)` on login, `htmlspecialchars()` output escaping via `e()`, and strict role checks (`require_login()`, `require_admin()`).
- **Data Layer (`database/database.sql`):** Eight normalised InnoDB tables connected via foreign keys:
  1. `users` (accounts, roles, status, skill level, comma-separated interests, bio, avatar path, mentor flag)
  2. `events` (workshops, training sessions, meetups, hackathons, capacity, track)
  3. `event_registrations` (many-to-many member RSVPs with `registered`, `attended`, `completed`, `cancelled` states)
  4. `resources` (tutorials, guides, videos, starter kits by track and difficulty)
  5. `resource_progress` (per-user `in_progress` and `completed` status feeding the Dashboard)
  6. `forum_topics` (categorised community discussion threads with pinning support)
  7. `forum_replies` (threaded replies with helpfulness upvotes)
  8. `mentorship_requests` (mentor-mentee pairings with focus area, goals, and workflow states)

---

## 4. Implemented Features (Aligned to Assessment Criteria)

1. **User Registration (`signup.php` — 10 Marks):** Validates full name, email uniqueness, password strength and confirmation, experience level, and learning interest checkboxes; hashes passwords with `PASSWORD_DEFAULT`.
2. **Login Functionality (`login.php` — 10 Marks):** Authenticates active accounts with `password_verify()`, regenerates the PHP session ID, and sets session state.
3. **Member Profiles (`profile.php`, `members.php` — 10 Marks):** Allows viewing team/member directory cards, editing personal bio/tracks/GitHub URL/mentor availability, and securely uploading profile pictures (validated by `getimagesize()`, MIME check, and 2 MB limit into `assets/uploads/avatars/`).
4. **Logout Functionality (`logout.php` — 5 Marks):** Clears `$_SESSION`, expires the session cookie, destroys the session, and redirects to `login.php`.
5. **Interactive Personalized Dashboard (`dashboard.php` — 15 Marks):** Displays a dynamic training completion progress bar, learning materials matched to the member's chosen interests, upcoming/registered workshops, and recent community threads.
6. **Events & Workshops (`events.php` — 10 Marks):** Lists categorized events with remaining seat counts, one-click RSVP registration/cancellation, self check-in (`Attended`), and a full personal participation history table.
7. **Resources & Learning Materials (`resources.php` — 10 Marks):** Provides a searchable, track-filterable library of tutorials and study notes where members mark guides `In Progress` or `Completed`.
8. **Community Interaction (`community.php`, `mentorship.php` — 10 Marks):** Includes a multi-category forum with topic creation, replies, and helpful votes, plus a dedicated mentorship workflow to browse coaches, send requests, and accept or complete pairings.
9. **Administrative Panel (`admin.php` — 10 Marks):** Role-restricted dashboard with five management tabs: Engagement Analytics (track distribution & participation metrics + CSV export + print view), User Management, Events & Attendance Verification, Resource Library CRUD, and Forum Moderation.

---

## 5. Testing & Conclusion

The platform was structured around an end-to-end user journey: public visitor discovery (`index.php`), registration (`signup.php`), authentication (`login.php`), personalized progress and profile updates (`dashboard.php`, `profile.php`), event participation (`events.php`), resource completion (`resources.php`), peer collaboration (`community.php`, `mentorship.php`), administrative reporting (`admin.php`), and secure session termination (`logout.php`).

By extending Assignment 1 rather than replacing it, the final system preserves code clarity and visual consistency while delivering a complete community management platform tailored to the mission of Django Girls Sierra Leone.
