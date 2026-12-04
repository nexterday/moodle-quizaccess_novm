<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Quiz access rule: refuse to start/continue an attempt from a suspected virtual machine.
 *
 * This is a heuristic check based on what the browser reports about its GPU.
 * It raises the bar for casual circumvention; it is not proctoring.
 *
 * @package   quizaccess_novm
 */
class quizaccess_novm extends \mod_quiz\local\access_rule_base {

    /** GPU strings that indicate a hypervisor or emulated GPU. */
    private const VM_PATTERN = '/vmware|virtualbox|vbox|parallels|qemu|virtio|virgl|hyper-?v|svga3d|bochs|\bkvm\b|\bxen\b|red hat|chromium bridge/i';

    /** GPU strings that indicate software rendering (common inside VMs, but not only). */
    private const SOFTWARE_PATTERN = '/llvmpipe|softpipe|swiftshader|microsoft basic render/i';

    public static function make(\mod_quiz\quiz_settings $quizobj, $timenow, $canignoretimelimits) {
        // Teachers and previewers are never blocked.
        if (empty($quizobj->get_quiz()->novm_enabled) || $canignoretimelimits) {
            return null;
        }
        return new self($quizobj, $timenow);
    }

    public function description() {
        return get_string('novmdescription', 'quizaccess_novm');
    }

    /* ---------------- Preflight check ---------------- */

    public function is_preflight_check_required($attemptid) {
        global $SESSION;
        return empty($SESSION->novmcheckedquizzes[$this->quiz->id]);
    }

    public function add_preflight_check_form_fields($quizform, $mform, $attemptid) {
        global $PAGE;

        $mform->addElement('header', 'novmheader', get_string('novmheader', 'quizaccess_novm'));
        $mform->addElement('static', 'novmmessage', '', get_string('novmmessage', 'quizaccess_novm'));
        $mform->addElement('hidden', 'novmreport', '');
        $mform->setType('novmreport', PARAM_RAW);

        $PAGE->requires->js_call_amd('quizaccess_novm/detect', 'init');
    }

    public function validate_preflight_check($data, $files, $errors, $attemptid) {
        $report = json_decode((string) ($data['novmreport'] ?? ''), true);
        $strict = (bool) get_config('quizaccess_novm', 'strictmode');
        $result = self::evaluate(is_array($report) ? $report : null, $strict);

        if ($result['signals']) {
            \quizaccess_novm\event\vm_detected::create([
                'context'  => $this->quizobj->get_context(),
                'objectid' => $this->quiz->id,
                'other'    => ['signals' => $result['signals'], 'blocked' => $result['blocked']],
            ])->trigger();
        }

        if ($result['noreport']) {
            $errors['novmmessage'] = get_string('unverified', 'quizaccess_novm');
        } else if ($result['blocked']) {
            $errors['novmmessage'] = get_string('vmblocked', 'quizaccess_novm');
        }
        return $errors;
    }

    public function notify_preflight_check_passed($attemptid) {
        global $SESSION;
        $SESSION->novmcheckedquizzes[$this->quiz->id] = true;
    }

    public function current_attempt_finished() {
        global $SESSION;
        unset($SESSION->novmcheckedquizzes[$this->quiz->id]);
    }

    /**
     * Judge the browser-reported data.
     *
     * @param array|null $report Data from the browser, or null if missing/invalid.
     * @param bool $strict Also treat software-rendered GPUs as virtual machines.
     * @return array ['blocked' => bool, 'noreport' => bool, 'signals' => string[]]
     */
    public static function evaluate(?array $report, bool $strict): array {
        if ($report === null) {
            return ['blocked' => true, 'noreport' => true, 'signals' => ['noreport']];
        }

        $renderer = substr((string) ($report['renderer'] ?? ''), 0, 200);
        $vendor   = substr((string) ($report['vendor'] ?? ''), 0, 200);
        $text = $renderer . ' ' . $vendor;
        $signals = [];
        $blocked = false;

        if (preg_match(self::VM_PATTERN, $text, $m)) {
            $signals[] = 'gpu:' . strtolower($m[0]);
            $blocked = true;
        }
        if (preg_match(self::SOFTWARE_PATTERN, $text, $m)) {
            $signals[] = 'software:' . strtolower($m[0]);
            $blocked = $blocked || $strict;
        }
        if (trim($text) === '') {
            // Some browsers hide the GPU string. Cannot judge, so log but allow.
            $signals[] = 'unverifiable';
        }
        return ['blocked' => $blocked, 'noreport' => false, 'signals' => $signals];
    }

    /* ---------------- Quiz settings form ---------------- */

    public static function add_settings_form_fields($quizform, $mform) {
        $mform->addElement('selectyesno', 'novm_enabled', get_string('novm_enabled', 'quizaccess_novm'));
        $mform->addHelpButton('novm_enabled', 'novm_enabled', 'quizaccess_novm');
        $mform->setDefault('novm_enabled', 0);
    }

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

    public static function delete_settings($quiz) {
        global $DB;
        $DB->delete_records('quizaccess_novm', ['quizid' => $quiz->id]);
    }

    public static function get_settings_sql($quizid) {
        return [
            'novm.enabled AS novm_enabled',
            'LEFT JOIN {quizaccess_novm} novm ON novm.quizid = quiz.id',
            [],
        ];
    }
}
