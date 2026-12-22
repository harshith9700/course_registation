LEARNSPHERE - ONLINE COURSE REGISTRATION WEBSITE
(PHP + MySQL backend, HTML/CSS/JavaScript front end)

HOW TO RUN (XAMPP / WAMP / any Apache + PHP 7.4+ + MySQL/MariaDB)
1. Copy the whole online_course_registration folder into your web root
   (XAMPP: C:\xampp\htdocs\).
2. Start Apache and MySQL.
3. Create the database: open phpMyAdmin > Import > choose
   backend/database/online_course_db.sql > Go.
   (Already imported the OLD version? Run backend/database/upgrade_existing_db.sql instead.)
4. Check the connection: http://localhost/online_course_registration/backend/test.php
   (delete test.php before putting the site online).
5. Open the site THROUGH THE SERVER - not by double-clicking the file:
   http://localhost/online_course_registration/frontend/index.html

   Opening index.html straight from the disk (file://) will not work: the browser
   blocks sign-in cookies for file:// pages, so login and enrolment cannot work.

DATABASE SETTINGS
Defaults: host localhost, user root, empty password, database online_course_db.
Change them in backend/config/db.php, or set the DB_HOST / DB_USER / DB_PASS / DB_NAME
environment variables.

ACCOUNTS
- Admin (created by the SQL file):  admin@learnsphere.com  /  Admin@123
  CHANGE THIS PASSWORD before real use.
- Students: use "Sign in" > "Create an account" on the website.

HOW IT WORKS
- Courses are read from the database (backend/student/courses.php).
- A student signs in, picks a course and goes through the demo checkout. The enrolment
  is saved as "Pending". No card details are sent to or stored on the server.
- The admin opens "Admin panel", sees the enrolment and clicks Approve or Reject.
  Course materials unlock for the student once the status is Approved.
- The admin can also add, edit and delete courses.

FEATURES
- Responsive home page and course catalogue, search and category filter
- Student sign-up / sign-in with hashed passwords and server-side sessions
- Enrolment workflow with admin approval; "My learning" page with status
- Admin dashboard: statistics, enrolment approval, course add / edit / delete (CSRF-protected)

IMPORTANT DEMO LIMITATIONS
- Payment is simulated. No money is charged and no payment gateway is connected.
- Do not enter real card details.
- Course lessons are sample lesson titles, not hosted video/content.

FOR A REAL PRODUCTION WEBSITE
- Use HTTPS (and set the session cookie "secure" flag in backend/config/db.php).
- Use a dedicated MySQL user with a password instead of root.
- Integrate a payment provider such as Razorpay or Stripe with server-side verification
  and only then mark an enrolment Approved.
- Remove backend/test.php and change the default admin password.
