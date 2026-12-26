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

namespace quizaccess_novm;

use mod_quiz\quiz_settings;
use quizaccess_novm\event\vm_detected;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/lib.php');
require_once($CFG->dirroot . '/mod/quiz/accessrule/novm/rule.php');
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_novm::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(vm_detected::class)]
/**
 * Tests of the rule, its setting and its backup.
 *
 * @package   quizaccess_novm
 * @copyright 2026 Nexterday {@link https://github.com/Nexterday}
 * @author    Nexterday
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \quizaccess_novm
 * @covers    \quizaccess_novm\event\vm_detected
 */
final class rule_test extends \advanced_testcase {
    /**
     * What browsers report.
     *
     * @return array[] report, blocked in strict mode, blocked otherwise, signals
     */
    public static function report_provider(): array {
        $gpu = fn(string $renderer, string $vendor = '') => ['renderer' => $renderer, 'vendor' => $vendor];
        return [
            'real card' => [$gpu('ANGLE (Intel, Intel(R) Iris(R) Xe Graphics)', 'Google Inc. (Intel)'), false, false, []],
            'Apple' => [$gpu('Apple M3', 'Apple Inc.'), false, false, []],
            'VMware' => [$gpu('SVGA3D; build: RELEASE;', 'VMware, Inc.'), true, true, ['gpu:svga3d']],
            'VirtualBox' => [$gpu('VirtualBox Graphics Adapter'), true, true, ['gpu:virtualbox']],
            'Parallels' => [$gpu('Parallels Display Adapter (WDDM)'), true, true, ['gpu:parallels']],
            'virgl' => [$gpu('virgl (AMD Radeon)', 'Red Hat'), true, true, ['gpu:virgl']],
            'SwiftShader' => [$gpu('ANGLE (Google, Vulkan (SwiftShader Device))'), true, false, ['software:swiftshader']],
            // Mesa names VMware as the maker of its software renderer on every computer.
            'Mesa' => [$gpu('llvmpipe (LLVM 15.0.7, 256 bits)', 'VMware, Inc.'), true, false, ['software:llvmpipe']],
            'Mesa in ANGLE' => [$gpu('ANGLE (VMware, Inc., llvmpipe (LLVM 15))'), true, false, ['software:llvmpipe']],
            'software in VirtualBox' => [$gpu('llvmpipe', 'VirtualBox'), true, true, ['software:llvmpipe', 'gpu:virtualbox']],
            'hidden' => [$gpu(''), false, false, ['unverifiable']],
            'lists instead of texts' => [['renderer' => ['vmware'], 'vendor' => ['a' => []]], false, false, ['unverifiable']],
            'no report' => [null, true, true, ['noreport']],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('report_provider')]
    /**
     * Judges reports with and without the strict mode.
     *
     * @dataProvider report_provider
     * @param array|null $report data from the browser
     * @param bool $strict whether it is blocked in strict mode
     * @param bool $normal whether it is blocked otherwise
     * @param string[] $signals what is written to the log
     */
    public function test_evaluate(?array $report, bool $strict, bool $normal, array $signals): void {
        $result = \quizaccess_novm::evaluate($report, true);
        $this->assertSame($strict, $result['blocked']);
        $this->assertSame($signals, $result['signals']);
        $this->assertSame($normal, \quizaccess_novm::evaluate($report, false)['blocked']);
    }

    /**
     * A course with a quiz that has the rule.
     *
     * @return \stdClass the quiz
     */
    private function create_quiz(): \stdClass {
        $course = $this->getDataGenerator()->create_course();
        return $this->getDataGenerator()->create_module('quiz', ['course' => $course->id, 'novm_enabled' => 1]);
    }

    /**
     * Only people who take the quiz are checked, and only where the rule is on.
     */
    public function test_make(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $quiz = $this->create_quiz();
        $context = \context_course::instance($quiz->course);
        foreach (['student' => true, 'teacher' => false, 'editingteacher' => false] as $role => $ischecked) {
            $this->setUser($this->getDataGenerator()->create_and_enrol(get_course($quiz->course), $role));
            // The settings object remembers whether its first user may preview.
            $rule = \quizaccess_novm::make(quiz_settings::create($quiz->id), time(), false);
            $this->assertSame($ischecked, $rule->is_preflight_check_required(null), $role);
        }
        // More time is no reason to skip the check.
        $student = $this->getDataGenerator()->create_and_enrol(get_course($quiz->course), 'student');
        $extra = $this->getDataGenerator()->create_role();
        assign_capability('mod/quiz:ignoretimelimits', CAP_ALLOW, $extra, $context->id);
        role_assign($extra, $student->id, $context->id);
        $this->setUser($student);
        $settings = quiz_settings::create($quiz->id);
        $this->assertTrue(\quizaccess_novm::make($settings, time(), true)->is_preflight_check_required(null));
        $this->setAdminUser();

        $quiz->novm_enabled = 0;
        \quizaccess_novm::save_settings($quiz);
        $this->assertNull(\quizaccess_novm::make(quiz_settings::create($quiz->id), time(), false));
    }

    /**
     * The check asks once per attempt, refuses with a message and writes to the log.
     */
    public function test_preflight(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $quiz = $this->create_quiz();
        $this->setUser($this->getDataGenerator()->create_and_enrol(get_course($quiz->course), 'student'));
        $rule = \quizaccess_novm::make(quiz_settings::create($quiz->id), time(), false);
        $this->assertTrue($rule->is_preflight_check_required(null));

        $sink = $this->redirectEvents();
        $bad = ['novmreport' => json_encode(['renderer' => 'VirtualBox Graphics Adapter'])];
        $errors = $rule->validate_preflight_check($bad, [], [], null);
        $this->assertSame(get_string('vmblocked', 'quizaccess_novm'), $errors['novmmessage']);
        $events = $sink->get_events();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(vm_detected::class, $events[0]);
        $this->assertStringContainsString('gpu:virtualbox', $events[0]->get_description());
        $this->assertStringContainsString('/mod/quiz/view.php', $events[0]->get_url()->out(false));

        foreach (['', '"text"', '{broken'] as $report) {
            $errors = $rule->validate_preflight_check(['novmreport' => $report], [], [], null);
            $this->assertSame(get_string('unverified', 'quizaccess_novm'), $errors['novmmessage']);
        }
        $sink->clear();
        $good = ['novmreport' => json_encode(['renderer' => 'Apple M3', 'vendor' => 'Apple Inc.'])];
        $this->assertSame([], $rule->validate_preflight_check($good, [], [], null));
        $this->assertCount(0, $sink->get_events());

        $rule->notify_preflight_check_passed(null);
        $this->assertFalse($rule->is_preflight_check_required(null));
        $rule->current_attempt_finished();
        $this->assertTrue($rule->is_preflight_check_required(null));
    }

    /**
     * A copied quiz keeps the rule, and a quiz without it stays without it.
     */
    public function test_backup_and_restore(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $quiz = $this->create_quiz();
        $this->getDataGenerator()->create_module('quiz', ['course' => $quiz->course, 'name' => 'Free']);
        $newcourse = $this->copy_course($quiz->course);

        $quizzes = $DB->get_records('quiz', ['course' => $newcourse], '', 'name, id');
        $this->assertCount(2, $quizzes);
        $this->assertEquals(1, quiz_settings::create($quizzes[$quiz->name]->id)->get_quiz()->novm_enabled);
        $this->assertEmpty(quiz_settings::create($quizzes['Free']->id)->get_quiz()->novm_enabled);
        $this->assertSame(2, $DB->count_records('quizaccess_novm'));
    }

    /**
     * Deleting the quiz deletes the setting.
     */
    public function test_delete(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $quiz = $this->create_quiz();
        $this->assertSame(1, $DB->count_records('quizaccess_novm'));
        quiz_delete_instance($quiz->id);
        $this->assertSame(0, $DB->count_records('quizaccess_novm'));
    }

    /**
     * Backs a course up and restores it as a new one.
     *
     * @param int $courseid the course to copy
     * @return int id of the copy
     */
    private function copy_course(int $courseid): int {
        global $USER;
        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $courseid,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();
        $newcourse = \restore_dbops::create_new_course('Copy', 'copy', 1);
        $rc = new \restore_controller(
            $backupid,
            $newcourse,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();
        return $newcourse;
    }
}
