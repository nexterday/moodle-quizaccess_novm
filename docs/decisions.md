# How the plugin decides

Before an attempt starts, the plugin asks the browser for the name of the graphics card. The name decides.

<picture><source media="(prefers-color-scheme: dark)" srcset="images/figure-1-dark.svg"><img src="images/figure-1-light.svg" width="100%" alt="Figure 1. What the browser reports, and the decision in normal and strict mode. A real graphics card starts the quiz in both; a virtual machine may get in. A virtual graphics card is refused in both. Drawing by software starts in normal mode, where a virtual machine may get in, and is refused in strict mode, where a real computer may be refused. No name starts in both; a virtual machine may get in. Nothing at all is refused in both; a real computer may be refused."></picture>

*Figure 1. No setting avoids both mistakes. Strict mode, the default, stops more virtual machines and also some real computers.*

The names of VMware, VirtualBox, Parallels, QEMU, Hyper-V, Xen and similar systems are refused. The other cases need a decision:

<picture><source media="(prefers-color-scheme: dark)" srcset="images/table-reports-dark.svg"><img src="images/table-reports-light.svg" width="100%" alt="Drawing by software: No graphics card in use. Common in virtual machines, but also on real computers where acceleration is off. No name: Some browsers hide it. The attempt starts, and the case is noted. Nothing at all: For example without JavaScript. The attempt is refused."></picture>

Teachers and previews are never checked. Each case that stands out is noted in the log of the course.

The check runs once for each login and quiz. After a new login it runs again, also in the middle of an attempt. When an attempt is finished,
the next one is checked again.

The [test plan](TEST_PLAN.md) says how to see what a browser reports, and how to try each case.
