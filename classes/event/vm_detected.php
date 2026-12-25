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

namespace quizaccess_novm\event;

/**
 * Logged when the check before an attempt finds signs of a virtual machine, or gets no report.
 *
 * @package   quizaccess_novm
 * @copyright 2026 Nexterday {@link https://github.com/Nexterday}
 * @author    Nexterday
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class vm_detected extends \core\event\base {
    #[\Override]
    protected function init() {
        $this->data['crud'] = 'r';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = 'quiz';
    }

    #[\Override]
    public static function get_name() {
        return get_string('event_vm_detected', 'quizaccess_novm');
    }

    #[\Override]
    public function get_description() {
        $signals = implode(', ', $this->other['signals'] ?? []);
        $outcome = !empty($this->other['blocked']) ? 'was blocked' : 'was allowed';
        return "The user with id '{$this->userid}' {$outcome} when starting the quiz with id "
            . "'{$this->objectid}'. Signals: {$signals}.";
    }

    #[\Override]
    public function get_url() {
        return new \moodle_url('/mod/quiz/view.php', ['id' => $this->contextinstanceid]);
    }

    /**
     * Tells the restore of logs which table the object id belongs to.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'quiz', 'restore' => 'quiz'];
    }

    /**
     * The extra data holds no ids, so nothing is mapped.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }
}
