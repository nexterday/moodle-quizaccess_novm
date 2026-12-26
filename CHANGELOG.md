# Changelog

## 0.2.1
2026-12-26

- Teachers can preview a quiz from every computer, as the README says. Only people with the right to ignore time limits were
  left out before, and no role of Moodle has it by default. In strict mode, teachers in a virtual machine could not open their quiz.
- Learners with the right to ignore time limits are checked like all others.

## 0.2.0
2026-12-25

- Backup, restore, course copy and import keep the setting. Before, the copy of a protected quiz had no check.
- Without strict mode, computers that draw with the software renderer of Mesa are no longer refused. Mesa names VMware as
  its maker, also on real computers.
- Reports with lists instead of texts no longer cause PHP warnings.
- The log entry links to the quiz and is restored with it.
- Removed copies of PHP and JavaScript files that lay in the main folder and were never used. When you update by hand,
  delete the old folder first.
- Tests, continuous integration and project documents.

## 0.1.0
First version.
