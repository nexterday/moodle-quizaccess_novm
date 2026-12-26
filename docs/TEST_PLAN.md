# Test plan

Tester: ______  Date: ______  Version: ______  Moodle: ______  Computer and browser: ______

## Setup

- Moodle 4.5 to 5.3, one course with a teacher and a student
- Quiz "Room test" with **Block virtual machines** set to **Yes**, quiz "Homework" with **No**
- A real computer, and a virtual machine in VirtualBox, VMware, Parallels or Hyper-V with a current browser

What the browser reports can be read in its console:

```js
const gl = document.createElement('canvas').getContext('webgl');
gl.getParameter(gl.getExtension('WEBGL_debug_renderer_info').UNMASKED_RENDERER_WEBGL);
```

Software rendering can be forced without a virtual machine: `chromium --use-angle=swiftshader`.

## Automatic tests

| What | Command from the Moodle root |
| --- | --- |
| Unit tests | `vendor/bin/phpunit --testsuite quizaccess_novm_testsuite` |
| Browser tests | `vendor/bin/behat --config <behat.yml of the site> --tags @quizaccess_novm` |

The browser of the browser tests has no graphics card, so it counts as software rendering.

## Short round

- [ ] TP-01 Real computer, student, "Room test": the start page announces the check, and the attempt starts.
- [ ] TP-02 Virtual machine: "This quiz cannot be taken from a virtual machine", no attempt is created.
- [ ] TP-03 Virtual machine, "Homework": starts as usual.
- [ ] TP-04 The log of the course has the event **Virtual machine signals detected** with the student and the quiz.
- [ ] TP-05 Teacher, preview of "Room test" in the virtual machine: starts without a check.

## Details

- [ ] TP-10 Strict mode on, software rendering: refused.
- [ ] TP-11 Strict mode off, software rendering: starts, with an entry in the log.
- [ ] TP-12 JavaScript off: refused with the hint to turn it on.
- [ ] TP-13 Firefox with `webgl.disabled` set to `true` in `about:config` reports no name: starts, with an entry in the log.
- [ ] TP-14 Start on the real computer, continue the same attempt in the virtual machine after a new login: refused. Back on the real
  computer it goes on with all answers.
- [ ] TP-15 A student with extra time from an override is checked like all others.
- [ ] TP-16 A person with a role that may ignore time limits but not preview quizzes is checked, too.
- [ ] TP-17 A quiz with a password: both the check and the password are on one page, and a wrong password does not skip the check.
- [ ] TP-18 Copy the course and restore a backup. The setting is the same in the copy.

## Real test

Before the first exam, on the computers of the room:

1. One attempt on each model of computer and each browser that students may use.
2. Leave strict mode on if all of them pass. Otherwise look at the log: it names the part of the name that matched.
3. 30 students start at the same time, one of them in a virtual machine. Exactly this one is refused.
4. Nobody loses more than a minute.

## Figures

Version 0.2.1 with Chromium, Moodle 5.3:

| Reported graphics | Normal | Strict |
| --- | --- | --- |
| A usual graphics card | starts | starts |
| SwiftShader | starts, logged | refused |
| VirtualBox | refused | refused |
| No JavaScript | refused | refused |
| SwiftShader, teacher | starts | starts |

The names of graphics cards were given to the browser by a script. SwiftShader was real.

## Tracing a problem

- A real computer is refused: is hardware acceleration on in the browser? Remote desktops and some thin clients report software rendering.
- A virtual machine gets through: run the lines above in its console and report the name. A passed-through card cannot be recognised.
- Nobody is checked: is the setting on in this quiz, and is the person not a teacher?
