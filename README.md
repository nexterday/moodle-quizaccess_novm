# No virtual machine quiz access rule for Moodle

**Experimental, and subject to false positives. Use at your own risk.**

A quiz access rule (`quizaccess_novm`) that checks the browser before an attempt starts and refuses virtual machines.

## How it works

Before an attempt starts or continues, a script reads the name of the graphics card (WebGL) and sends it with the start form.
The server refuses names that belong to VMware, VirtualBox, Parallels, QEMU, Hyper-V, Xen and similar systems.

| Result | Normal | Strict mode (default) |
| --- | --- | --- |
| Virtual graphics card | refused | refused |
| Software rendering (llvmpipe, SwiftShader, Microsoft Basic Render) | allowed, logged | refused |
| The browser hides the name | allowed, logged | allowed, logged |
| No report, for example without JavaScript | refused | refused |

Teachers and previews are never checked. Each finding is an event in the log of the course.

## Limits

- The report comes from the browser of the learner, so somebody with technical knowledge can forge it. This is a hurdle, not
  proctoring. For stronger control use Safe Exam Browser.
- Virtual machines with a passed-through graphics card are not found.
- Strict mode also refuses real computers whose graphics acceleration is switched off. Try the computers of your rooms first.

## Quality

| What | How much (version 0.2.1) |
| --- | --- |
| Unit tests | 17 tests with 64 checks, on Moodle 4.5 with MariaDB, 5.0 and 5.3 with PostgreSQL |
| Browser tests | 2 scenarios with 35 steps in Chrome, on Moodle 4.5, 5.0 and 5.3 |
| Trial in the browser | five kinds of graphics and a teacher, each as described above |

The names of virtual graphics cards were simulated. Not tested: real virtual machines, phones and tablets. These numbers do not replace a trial on your own site. The [test plan](docs/TEST_PLAN.md) says how to repeat the tests.

## Requirements and installation

Moodle 4.5 to 5.3.

1. Copy the plugin to `mod/quiz/accessrule/novm` (from Moodle 5.1: `public/mod/quiz/accessrule/novm`).
2. Open **Site administration > Notifications**.
3. Choose the strict mode under **Site administration > Plugins > Activity modules > Quiz > No virtual machine quiz access rule**.
4. In a quiz, set **Extra restrictions on attempts > Block virtual machines** to **Yes**.

## Privacy

The plugin stores one setting per quiz and no personal data. Findings go to the standard log of Moodle: user, quiz and the
part of the name that matched. The full report is not stored.

## Support and licence

See [SUPPORT.md](SUPPORT.md), [CONTRIBUTING.md](CONTRIBUTING.md) and [SECURITY.md](SECURITY.md).
GNU GPL v3 or later, see [LICENSE](LICENSE).
