Event Invites (XAMPP MVP)
=========================

What this is
------------
A minimal-but-complete MVP for digital invitations like Envaita:
- Create events, add guests, send SMS/WhatsApp (Twilio-ready), RSVP tracking
- QR / code check-in
- Admin panel (create an admin via seed_admin.php)
- Thank-you automation (cron)
- Multi-language (English/Swahili)
- Analytics dashboard (Chart.js)

Setup (XAMPP on Windows/Mac/Linux)
----------------------------------
1) Extract the ZIP to XAMPP's htdocs folder, e.g.:
   C:\xampp\htdocs\event_invites  (Windows)
   /Applications/XAMPP/htdocs/event_invites (macOS)
   /opt/lampp/htdocs/event_invites   (Linux)

2) Create a MySQL database named: event_invites
   - Open http://localhost/phpmyadmin
   - Create DB: event_invites
   - Import the file: schema.sql

3) Configure DB credentials in includes/db.php if your MySQL user/pass differ from XAMPP defaults.

4) (Optional) Create an admin user:
   - Visit: http://localhost/event_invites/seed_admin.php
   - Default admin:
       email: admin@example.com
       password: admin123

5) Visit the app:
   http://localhost/event_invites/

6) Twilio SMS/WhatsApp (optional):
   - In includes/sms.php, set TWILIO_SID, TWILIO_TOKEN, TWILIO_FROM
   - Without credentials, messages are logged to logs/sms.log

7) Cron (thank-you automation):
   - URL: http://localhost/event_invites/cron_thankyou.php
   - Set a system cron (Linux/Mac) or Windows Task Scheduler to call it daily.
   - It sends thank-you messages to all ACCEPTED guests for events that happened yesterday.

Notes
-----
- For QR generation we use a tiny JS library via CDN.
- For charts we use Chart.js via CDN.
- Security: This is an MVP. Before production, add CSRF tokens, input validation, prepared statements everywhere, etc.
- Language switching: use ?lang=en or ?lang=sw on any page, or the navbar selector.
- Admin can view all events, users, guest counts. Hosts can only view their own.

Enjoy!
