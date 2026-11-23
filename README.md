# SCORM time spent report (scormreport_timespent)

How long did each learner spend in a SCORM package? Moodle stores the time the package reports, but none of its SCORM reports shows it per learner. This report does: one row per learner, one column per SCO, the total, and the status of the last attempt.

## Use it

- From the course: **Reports > SCORM time spent**, then pick the activity.
- From a SCORM activity's reports: `/mod/scorm/report.php?id=<cmid>&mode=timespent`. Once there, the report menu lists every installed report (Moodle's own menu only lists its four core reports).

The table shows, for each learner:

- **Time per SCO**: the total time the package reported, all attempts added up.
- **Status** of the last attempt: passed, failed, completed, incomplete, browsed. SCORM 2004 passed or failed comes before completion.
- **Total** over all SCOs (packages with more than one SCO), and the average of learners who reported time.
- **Not started** for learners with no tracking data, so you see who never opened it.

Download as CSV, Excel, ODS or the other enabled formats: times come as seconds and as H:MM:SS, ready to add up in a spreadsheet.

## Good to know

- The time is what the package sends (`cmi.core.total_time` in SCORM 1.2, `cmi.total_time` in SCORM 2004). Some packages never send it; they show a dash, not zero. A session that ends abruptly (closed laptop, lost connection) may not report its time.
- Learners are users who can attempt the package, without staff who can see reports, so teachers' own test runs are left out. Groups are respected.
- Who can see it: `mod/scorm:viewreport` (teachers and managers by default). Nothing is stored by this plugin.

Moodle 4.5 to 5.3. Built by DevLMS: https://devlms.com
