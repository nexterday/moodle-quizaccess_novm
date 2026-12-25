<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * English strings.
 *
 * @package   quizaccess_novm
 * @copyright 2026 Nexterday {@link https://github.com/Nexterday}
 * @author    Nexterday
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['event_vm_detected'] = 'Virtual machine signals detected';
$string['novm_enabled'] = 'Block virtual machines';
$string['novm_enabled_help'] = 'If enabled, students are checked before starting or resuming an attempt. Browsers that report a virtual or emulated GPU are refused. This is a heuristic and can be bypassed by a determined user; for stronger control use Safe Exam Browser.';
$string['novmdescription'] = 'This quiz cannot be attempted from a virtual machine.';
$string['novmheader'] = 'Device check';
$string['novmmessage'] = 'Your device will be checked before the attempt starts. This quiz cannot be taken from a virtual machine.';
$string['pluginname'] = 'No virtual machine quiz access rule';
$string['privacy:metadata'] = 'The plugin only stores a per-quiz on/off setting. Detection results are written to the standard Moodle log.';
$string['strictmode'] = 'Strict mode';
$string['strictmode_desc'] = 'Also refuse browsers using software rendering (llvmpipe, SwiftShader, Microsoft Basic Render). Catches more VMs, but may block real computers whose GPU acceleration is disabled.';
$string['unverified'] = 'Your device could not be checked. Make sure JavaScript is enabled and reload the page.';
$string['vmblocked'] = 'This quiz cannot be taken from a virtual machine. Please use a physical computer.';
