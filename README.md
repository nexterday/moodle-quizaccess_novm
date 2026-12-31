# No virtual machine quiz access rule

Checks before a Moodle quiz starts whether the computer looks like a virtual machine.

A virtual machine is a computer that runs as a program inside another one. In a computer-based exam, a student could use it to keep other
programs open unseen. This plugin asks the browser for the name of the graphics card before an attempt starts. If the name belongs to
a virtual machine, the quiz does not open.

**Experimental, and subject to false positives. Use at your own risk.** The check is a hurdle, not proctoring. The answer comes from the
student's own browser, so somebody with technical knowledge can forge it.

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/figure-1-dark.svg"><img src="docs/images/figure-1-light.svg" width="100%" alt="Figure 1. What the browser reports, and the decision in normal and strict mode. A real graphics card starts the quiz in both; a virtual machine may get in. A virtual graphics card is refused in both. Drawing by software starts in normal mode, where a virtual machine may get in, and is refused in strict mode, where a real computer may be refused. No name starts in both; a virtual machine may get in. Nothing at all is refused in both; a real computer may be refused."></picture>

*Figure 1. No setting avoids both mistakes. Strict mode, the default, stops more virtual machines and also some real computers.*

## Method

The names of VMware, VirtualBox, Parallels, QEMU, Hyper-V, Xen and similar systems are refused. The other cases need a decision:

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/table-reports-dark.svg"><img src="docs/images/table-reports-light.svg" width="100%" alt="Drawing by software: No graphics card in use. Common in virtual machines, but also on real computers where acceleration is off. No name: Some browsers hide it. The attempt starts, and the case is noted. Nothing at all: For example without JavaScript. The attempt is refused."></picture>

Teachers and previews are never checked. Each case that stands out is noted in the log of the course.

## Limits

- A virtual machine that uses the real graphics card directly is not found.
- Strict mode refuses real computers whose graphics acceleration is switched off. Try the computers of your rooms before the first exam.
- For stronger control, use Safe Exam Browser.

## Evidence

Version 0.2.1 passes 17 unit tests and 2 browser scenarios on Moodle 4.5, 5.0 and 5.3. Five kinds of graphics and a teacher were tried
in the browser, each with the expected result.

The names of virtual graphics cards were simulated. **Not tested: real virtual machines, phones and tablets.** The
[test plan](docs/TEST_PLAN.md) describes a trial for your own rooms.

## Operation

1. Copy a [release](https://github.com/nexterday/moodle-quizaccess_novm/releases) to `mod/quiz/accessrule/novm`
   (from Moodle 5.1: `public/mod/quiz/accessrule/novm`).
2. Open *Site administration > Notifications*.
3. In a quiz, set *Extra restrictions on attempts > Block virtual machines* to **Yes**.

Strict mode is set for the whole site, under *Site administration > Plugins > Activity modules > Quiz > No virtual machine quiz access
rule*.

The plugin stores one setting per quiz and no personal data. The Moodle log receives the user, the quiz and the part of the name
that matched, not the full report.

Further reading: [changes](CHANGELOG.md), [support](SUPPORT.md), [contributing](CONTRIBUTING.md), [security policy](SECURITY.md).

## Colophon

| Checks on `main` | Current release | Moodle | Licence |
|:--|:--|:--|:--|
| [![Result of the latest checks](https://img.shields.io/github/actions/workflow/status/nexterday/moodle-quizaccess_novm/ci.yml?branch=main&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-quizaccess_novm/actions/workflows/ci.yml) | [![Latest release](https://img.shields.io/github/v/release/nexterday/moodle-quizaccess_novm?include_prereleases&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-quizaccess_novm/releases) | 4.5 to 5.3 | [GNU GPL v3 or later](LICENSE) |

Copyright 2026 [Nexterday](https://github.com/nexterday). Provided without warranty. Use at your own risk.
