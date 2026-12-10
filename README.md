# public-school-enrollment-scholarship-system
WEBSYS1 Final Project – Public School Enrollment, Student Records, and Community Scholarship Management System

## Database setup

In XAMPP's phpMyAdmin, create an empty `bcnchs_portal` database, select it, and import [bcnchs_portal.sql](database/bcnchs_portal.sql). This single import installs the schema and migrations, assigns account numbers to the sample accounts, and loads the demo data. No PHP command or Codex is needed for setup.


## Demo data

The SQL import creates the following local demo accounts. Their temporary password is `PortalDemo!2026`. Each account must change it on first sign-in.

| Role | Usernames |
|---|---|
| Teacher | `ramos_e` |
| Student | `demo_approved_scholar`, `demo_enrolled`, `demo_pending`, `demo_incomplete`, `demo_no_application`, `demo_sports`, `demo_foreign_language`, `demo_journalism` |

The demo includes enrollment and scholarship applications, two teacher section assignments, grades, and attendance. The original sample accounts retain their original passwords.
