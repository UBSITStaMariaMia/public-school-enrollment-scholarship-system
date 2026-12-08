# public-school-enrollment-scholarship-system
WEBSYS1 Final Project – Public School Enrollment, Student Records, and Community Scholarship Management System

## Database update

After importing the portal database or updating an existing installation, run these migrations against the portal database.

- [add_announcement_reads.sql](database/add_announcement_reads.sql) persists announcement read status per account.
- [add_attendance_updates.sql](database/add_attendance_updates.sql) adds attendance timestamps and student attendance notifications.
- [add_application_followup.sql](database/add_application_followup.sql) adds student document recheck flags and a student-visible scholarship message.
- [add_registered_enrollment_grades.sql](database/add_registered_enrollment_grades.sql) stores the grade recorded by the registrar for each student and school year.
- [add_student_dashboard_update_reads.sql](database/add_student_dashboard_update_reads.sql) saves which application updates each student has read or dismissed.
- [add_observed_values.sql](database/add_observed_values.sql) stores Observed Values ratings per student, school year, and grading period.
- [add_mapeh_component_grades.sql](database/add_mapeh_component_grades.sql) stores Music and Arts and Physical Education and Health grades.
- [add_dated_account_numbers.sql](database/add_dated_account_numbers.sql) enables dated account numbers. Then run php database/backfill_account_numbers.php to number existing accounts using their creation dates.
- [add_junior_high_subjects.sql](database/add_junior_high_subjects.sql) configures Grade 7–10 core subjects and fills missing core enrollments for students already assigned to active-year sections.
- [add_student_record_workflows.sql](database/add_student_record_workflows.sql) adds student account archives and profile correction requests.


## Demo data

After importing the database and running the migrations above, run `php database/seed_demo_applications.php` on a local demo installation. It creates eight fictional student scenarios, Elena Ramos’s demo teacher account and class assignments, and the saved sample grades and attendance. The command prints a generated temporary password only for each new account. Re-running it preserves existing demo accounts and their edited records.
