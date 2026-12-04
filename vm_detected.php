<?php
namespace quizaccess_novm\event;

/**
 * Logged when the pre-attempt check finds VM signals (or no report).
 */
class vm_detected extends \core\event\base {

    protected function init() {
        $this->data['crud'] = 'r';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = 'quiz';
    }

    public static function get_name() {
        return get_string('event_vm_detected', 'quizaccess_novm');
    }

    public function get_description() {
        $signals = implode(', ', $this->other['signals'] ?? []);
        $outcome = !empty($this->other['blocked']) ? 'was blocked' : 'was allowed';
        return "The user with id '{$this->userid}' {$outcome} when starting the quiz with id "
             . "'{$this->objectid}'. Signals: {$signals}.";
    }
}
