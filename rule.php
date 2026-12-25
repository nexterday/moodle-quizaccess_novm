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

use mod_quiz\local\access_rule_base;
use mod_quiz\quiz_settings;
use quizaccess_novm\event\vm_detected;

/**
 * Refuses to start or continue an attempt from a suspected virtual machine.
 *
 * The check relies on what the browser reports about its graphics card.
 * It raises the bar for casual circumvention; it is not proctoring.
 *
 * @package   quizaccess_novm
 * @copyright 2026 Nexterday {@link https://github.com/Nexterday}
 * @author    Nexterday
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class quizaccess_novm extends access_rule_base {
    /** @var string Names of graphics cards that belong to a hypervisor or an emulator. */
    private const VM_PATTERN = '/vmware|virtualbox|vbox|parallels|qemu|virtio|virgl|hyper-?v|svga3d|bochs|\bkvm\b|\bxen\b|'
        . 'red hat|chromium bridge/i';

    /** @var string Names of software rendering: common in virtual machines, but not only there. */
    private const SOFTWARE_PATTERN = '/llvmpipe|softpipe|swiftshader|microsoft basic render/i';

    /** @var string The maker that the software renderers of Mesa name on real computers too. */
    private const MESA_VENDOR = '/vmware,? inc\.?/i';

    #[\Override]
    public static function make(quiz_settings $quizobj, $timenow, $canignoretimelimits) {
        // Teachers and previews are never blocked.
        if (empty($quizobj->get_quiz()->novm_enabled) || $canignoretimelimits) {
            return null;
        }
        return new self($quizobj, $timenow);
    }

    #[\Override]
    public function description() {
        return get_string('novmdescription', 'quizaccess_novm');
    }

    #[\Override]
    public function is_preflight_check_required($attemptid) {
        global $SESSION;
        return empty($SESSION->novmcheckedquizzes[$this->quiz->id]);
    }

    #[\Override]
    public function add_preflight_check_form_fields(
        \mod_quiz\form\preflight_check_form $quizform,
        MoodleQuickForm $mform,
        $attemptid
    ) {
        global $PAGE;

        $mform->addElement('header', 'novmheader', get_string('novmheader', 'quizaccess_novm'));
        $mform->addElement('static', 'novmmessage', '', get_string('novmmessage', 'quizaccess_novm'));
        $mform->addElement('hidden', 'novmreport', '');
        $mform->setType('novmreport', PARAM_RAW);

        $PAGE->requires->js_call_amd('quizaccess_novm/detect', 'init');
    }

    #[\Override]
    public function validate_preflight_check($data, $files, $errors, $attemptid) {
        $report = json_decode((string)($data['novmreport'] ?? ''), true);
        $strict = (bool)get_config('quizaccess_novm', 'strictmode');
        $result = self::evaluate(is_array($report) ? $report : null, $strict);

        if ($result['signals']) {
            vm_detected::create([
                'context' => $this->quizobj->get_context(),
                'objectid' => $this->quiz->id,
                'other' => ['signals' => $result['signals'], 'blocked' => $result['blocked']],
            ])->trigger();
        }

        if ($result['noreport']) {
            $errors['novmmessage'] = get_string('unverified', 'quizaccess_novm');
        } else if ($result['blocked']) {
            $errors['novmmessage'] = get_string('vmblocked', 'quizaccess_novm');
        }
        return $errors;
    }

    #[\Override]
    public function notify_preflight_check_passed($attemptid) {
        global $SESSION;
        $SESSION->novmcheckedquizzes[$this->quiz->id] = true;
    }

    #[\Override]
    public function current_attempt_finished() {
        global $SESSION;
        unset($SESSION->novmcheckedquizzes[$this->quiz->id]);
    }

    /**
     * Judges the data that the browser reported.
     *
     * @param array|null $report data from the browser, or null if missing or invalid
     * @param bool $strict whether software rendering counts as a virtual machine too
     * @return array ['blocked' => bool, 'noreport' => bool, 'signals' => string[]]
     */
    public static function evaluate(?array $report, bool $strict): array {
        if ($report === null) {
            return ['blocked' => true, 'noreport' => true, 'signals' => ['noreport']];
        }

        // The report comes from the browser and may hold anything, also lists.
        $read = fn(string $key) => is_string($report[$key] ?? null) ? substr($report[$key], 0, 200) : '';
        $text = $read('renderer') . ' ' . $read('vendor');
        $signals = [];
        $blocked = false;

        if (preg_match(self::SOFTWARE_PATTERN, $text, $m)) {
            $signals[] = 'software:' . strtolower($m[0]);
            $blocked = $strict;
            // Mesa names VMware as the maker of its software renderer, also on real computers.
            $text = preg_replace(self::MESA_VENDOR, '', $text);
        }
        if (preg_match(self::VM_PATTERN, $text, $m)) {
            $signals[] = 'gpu:' . strtolower($m[0]);
            $blocked = true;
        }
        if (!$signals && trim($text) === '') {
            // Some browsers hide the name of the graphics card. No judgement is possible, so log it and allow.
            $signals[] = 'unverifiable';
        }
        return ['blocked' => $blocked, 'noreport' => false, 'signals' => $signals];
    }

    #[\Override]
    public static function add_settings_form_fields(mod_quiz_mod_form $quizform, MoodleQuickForm $mform) {
        $mform->addElement('selectyesno', 'novm_enabled', get_string('novm_enabled', 'quizaccess_novm'));
        $mform->addHelpButton('novm_enabled', 'novm_enabled', 'quizaccess_novm');
        $mform->setDefault('novm_enabled', 0);
    }

    #[\Override]
    public static function save_settings($quiz) {
        global $DB;
        $existing = $DB->get_record('quizaccess_novm', ['quizid' => $quiz->id]);
        if (!empty($quiz->novm_enabled)) {
            if ($existing) {
                $existing->enabled = 1;
                $DB->update_record('quizaccess_novm', $existing);
            } else {
                $DB->insert_record('quizaccess_novm', ['quizid' => $quiz->id, 'enabled' => 1]);
            }
        } else if ($existing) {
            $DB->delete_records('quizaccess_novm', ['quizid' => $quiz->id]);
        }
    }

    #[\Override]
    public static function delete_settings($quiz) {
        global $DB;
        $DB->delete_records('quizaccess_novm', ['quizid' => $quiz->id]);
    }

    #[\Override]
    public static function get_settings_sql($quizid) {
        return [
            'novm.enabled AS novm_enabled',
            'LEFT JOIN {quizaccess_novm} novm ON novm.quizid = quiz.id',
            [],
        ];
    }
}
