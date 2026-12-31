# No virtual machine quiz access rule

Checks before a Moodle quiz starts whether the computer looks like a virtual machine.

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/overview-dark.svg"><img src="docs/images/overview-light.svg" width="100%" alt="A student runs a virtual machine, a second computer in a window, beside a chat. A usual quiz opens in this window, and the chat can stay open unseen. With this plugin the quiz does not open in known virtual machines."></picture>

A virtual machine is a computer that runs as a program inside another one. In a computer-based exam, a student could use it to keep other
programs open unseen. Teachers turn the check on in the settings of a quiz. Students see it on the page before the attempt starts.

**Experimental, and subject to false positives. Use at your own risk.** The check is a hurdle, not proctoring. The answer comes from the
student's own browser, so somebody with technical knowledge can forge it.

## What happens when ...

Three cases. A window with a bar on top is a program on the student's screen. The numbers are examples.

### ... a student opens the quiz in a virtual machine?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-1-dark.svg"><img src="docs/images/scene-1-light.svg" width="100%" alt="Three steps. A student opens the quiz inside of a virtual machine, and the page says that the computer will be checked. The browser names the graphics card VirtualBox, which only virtual machines have. The quiz does not start, and the case is in the log."></picture>

**Student:** changes to a real computer. **Teacher:** finds the case in the log of the course.

### ... a real computer is refused by mistake?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-2-dark.svg"><img src="docs/images/scene-2-light.svg" width="100%" alt="Three steps. A real computer draws by software, because graphics acceleration is off in its browser. Strict mode refuses it, because many virtual machines look the same. With acceleration switched on, the quiz starts."></picture>

**Student:** calls the staff. **Staff:** switch on graphics acceleration in the browser, or use another computer. **Administrator:** can turn strict
mode off. Then such computers get in, and more virtual machines too. [All cases in one picture](docs/decisions.md)

### ... a student changes the computer during the attempt?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-3-dark.svg"><img src="docs/images/scene-3-light.svg" width="100%" alt="Three steps. A student starts on a real computer and has three answers. The student logs in again inside of a virtual machine, where the check runs again and refuses. Back on the real computer, the attempt goes on with all three answers."></picture>

**Teacher:** nothing to do. The check runs again after each new login.

## Limits

- A virtual machine that uses the real graphics card directly is not found.
- A browser that hides the name of the graphics card gets in. The log notes it.
- Strict mode refuses real computers whose graphics acceleration is switched off. Try the computers of your rooms before the first exam.
- For stronger control, use Safe Exam Browser.

## Set it up

1. Copy a [release](https://github.com/nexterday/moodle-quizaccess_novm/releases) to `mod/quiz/accessrule/novm`
   (from Moodle 5.1: `public/mod/quiz/accessrule/novm`).
2. Open *Site administration > Notifications*.
3. In a quiz, set *Extra restrictions on attempts > Block virtual machines* to **Yes**.
4. Start the quiz as a student on one computer of each kind in the exam room. A preview by a teacher is never checked.

Strict mode is on at first. It is set for the whole site, under *Site administration > Plugins > Activity modules > Quiz > No virtual machine
quiz access rule*.

## Evidence

Version 0.2.1 passes 17 unit tests and 2 browser scenarios on Moodle 4.5, 5.0 and 5.3. Five kinds of graphics and a teacher were tried
in the browser, each with the expected result.

The names of virtual graphics cards were simulated. **Not tested: real virtual machines, phones and tablets.** The
[test plan](docs/TEST_PLAN.md) describes a trial for your own rooms.

## Read more

| You want to | Page |
|:--|:--|
| See how each case is decided | [How the plugin decides](docs/decisions.md) |
| Try it in your own rooms | [Test plan](docs/TEST_PLAN.md) |
| Get help, or report a problem | [Support](SUPPORT.md), [security policy](SECURITY.md) |
| Follow or join the work | [Changes](CHANGELOG.md), [contributing](CONTRIBUTING.md) |

The plugin stores one setting per quiz and no personal data. The Moodle log receives the user, the quiz and the part of the name
that matched, not the full report.

## Colophon

| Checks on `main` | Current release | Moodle | Licence |
|:--|:--|:--|:--|
| [![Result of the latest checks](https://img.shields.io/github/actions/workflow/status/nexterday/moodle-quizaccess_novm/ci.yml?branch=main&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-quizaccess_novm/actions/workflows/ci.yml) | [![Latest release](https://img.shields.io/github/v/release/nexterday/moodle-quizaccess_novm?include_prereleases&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-quizaccess_novm/releases) | 4.5 to 5.3 | [GNU GPL v3 or later](LICENSE) |

Copyright 2026 [Nexterday](https://github.com/nexterday). Provided without warranty. Use at your own risk.
