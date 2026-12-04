<?php
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'No virtual machine quiz access rule';
$string['novm_enabled'] = 'Block virtual machines';
$string['novm_enabled_help'] = 'If enabled, students are checked before starting or resuming an attempt. Browsers that report a virtual or emulated GPU are refused. This is a heuristic and can be bypassed by a determined user; for stronger control use Safe Exam Browser.';
$string['novmdescription'] = 'This quiz cannot be attempted from a virtual machine.';
$string['novmheader'] = 'Device check';
$string['novmmessage'] = 'Your device will be checked before the attempt starts. This quiz cannot be taken from a virtual machine.';
$string['vmblocked'] = 'This quiz cannot be taken from a virtual machine. Please use a physical computer.';
$string['unverified'] = 'Your device could not be checked. Make sure JavaScript is enabled and reload the page.';
$string['strictmode'] = 'Strict mode';
$string['strictmode_desc'] = 'Also refuse browsers using software rendering (llvmpipe, SwiftShader, Microsoft Basic Render). Catches more VMs, but may block real computers whose GPU acceleration is disabled.';
$string['event_vm_detected'] = 'Virtual machine signals detected';
$string['privacy:metadata'] = 'The plugin only stores a per-quiz on/off setting. Detection results are written to the standard Moodle log.';
