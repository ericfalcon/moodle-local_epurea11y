<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_epurea11y;

#[\PHPUnit\Framework\Attributes\CoversClass(content_alt::class)]
/**
 * Tests for the text alternatives written from the guide « Accessibility of the course ».
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_epurea11y\content_alt
 */
final class content_alt_test extends \advanced_testcase {
    /**
     * The images without a text alternative of a page are found, described or marked decorative from the guide, and
     * nothing else of the text changes; an image already described is left alone.
     */
    public function test_apply(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $html = '<p class="x">Plan <img src="@@PLUGINFILE@@/plan.png" width="20"> et <img src="https://example.org/b.png" alt="B">'
            . ' puis <img src="@@PLUGINFILE@@/deco.png" /></p>';
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'content' => $html,
            'contentformat' => FORMAT_HTML]);
        $parts = course_accessibility::analyse($course);
        $part = array_values(array_filter($parts, fn($part) => $part['type'] === 'cm' && $part['id'] == $page->cmid))[0];
        $this->assertSame(2, $part['issues']['images']);

        $images = content_alt::images($part, $course);
        $this->assertSame(['plan.png', 'deco.png'], array_column($images, 'filename'));
        $this->assertStringContainsString('/mod_page/content/', $images[0]['url']);

        $revision = (int) $DB->get_field('page', 'revision', ['id' => $page->id]);
        $DB->set_field('page', 'timemodified', 1000, ['id' => $page->id]);
        $sink = $this->redirectEvents();
        $done = content_alt::apply($course, $parts, [$images[0]['key'] => 'Plan du site « nord »'], [$images[1]['key'] => true]);
        $events = $sink->get_events();
        $sink->close();
        $this->assertSame(2, $done);
        // Written as by hand: the time of the change, a new revision, the event of the activity (the logs, the app).
        $record = $DB->get_record('page', ['id' => $page->id]);
        $this->assertGreaterThan(1000, (int) $record->timemodified);
        $this->assertSame($revision + 1, (int) $record->revision);
        $updated = array_values(array_filter($events, fn($event) => $event instanceof \core\event\course_module_updated));
        $this->assertCount(1, $updated);
        $this->assertEquals($page->cmid, $updated[0]->objectid);
        $content = $DB->get_field('page', 'content', ['id' => $page->id]);
        $this->assertSame('<p class="x">Plan <img src="@@PLUGINFILE@@/plan.png" width="20" alt="Plan du site « nord »"> et '
            . '<img src="https://example.org/b.png" alt="B"> puis <img src="@@PLUGINFILE@@/deco.png" alt="" /></p>', $content);
        // The guide reads the course again: nothing left to describe.
        $parts = course_accessibility::analyse($course);
        $part = array_values(array_filter($parts, fn($part) => $part['type'] === 'cm' && $part['id'] == $page->cmid))[0];
        $this->assertSame(0, $part['issues']['images'] ?? 0);
    }

    /**
     * A key of an image whose text changed meanwhile, an empty text alternative, a teacher without the right to change
     * the activity: nothing written.
     */
    public function test_apply_refused(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id,
            'content' => '<p><img src="@@PLUGINFILE@@/a.png"></p>', 'contentformat' => FORMAT_HTML]);
        $parts = course_accessibility::analyse($course);
        $part = array_values(array_filter($parts, fn($part) => $part['type'] === 'cm' && $part['id'] == $page->cmid))[0];
        $key = content_alt::images($part, $course)[0]['key'];

        $this->assertSame(0, content_alt::apply($course, $parts, [$key => '   '], []));
        // Another image now in its place.
        $DB->set_field('page', 'content', '<p><img src="@@PLUGINFILE@@/other.png"></p>', ['id' => $page->id]);
        $this->assertSame(0, content_alt::apply($course, $parts, [$key => 'A'], []));
        $DB->set_field('page', 'content', '<p><img src="@@PLUGINFILE@@/a.png"></p>', ['id' => $page->id]);
        // A learner of the course.
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));
        $this->assertSame(0, content_alt::apply($course, $parts, [$key => 'A'], []));
        $this->assertSame('<p><img src="@@PLUGINFILE@@/a.png"></p>', $DB->get_field('page', 'content', ['id' => $page->id]));
    }

    /**
     * The summary of the course, the summary of a section and a chapter of a book are written as by hand too: the time
     * of the change and the event of each place (the course, the section, the chapter and its book).
     */
    public function test_apply_events(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $img = '<p><img src="@@PLUGINFILE@@/a.png"></p>';
        $course = $this->getDataGenerator()->create_course(['summary' => $img, 'summaryformat' => FORMAT_HTML]);
        $section = $DB->get_record('course_sections', ['course' => $course->id, 'section' => 1], '*', MUST_EXIST);
        $DB->update_record('course_sections', ['id' => $section->id, 'summary' => $img, 'summaryformat' => FORMAT_HTML,
            'timemodified' => 1000]);
        $DB->set_field('course', 'timemodified', 1000, ['id' => $course->id]);
        $book = $this->getDataGenerator()->create_module('book', ['course' => $course->id]);
        $chapter = $this->getDataGenerator()->get_plugin_generator('mod_book')->create_chapter(['bookid' => $book->id,
            'content' => $img, 'contentformat' => FORMAT_HTML]);
        $DB->set_field('book_chapters', 'timemodified', 1000, ['id' => $chapter->id]);
        $revision = (int) $DB->get_field('book', 'revision', ['id' => $book->id]);
        rebuild_course_cache($course->id, true);
        $course = get_course($course->id);

        $parts = course_accessibility::analyse($course);
        $keys = [];
        foreach ($parts as $part) {
            foreach (content_alt::images($part, $course) as $image) {
                $keys[$image['key']] = true;
            }
        }
        $this->assertCount(3, $keys);
        $sink = $this->redirectEvents();
        $this->assertSame(3, content_alt::apply($course, $parts, [], $keys));
        $events = $sink->get_events();
        $sink->close();

        $this->assertGreaterThan(1000, (int) $DB->get_field('course', 'timemodified', ['id' => $course->id]));
        $this->assertGreaterThan(1000, (int) $DB->get_field('course_sections', 'timemodified', ['id' => $section->id]));
        $this->assertGreaterThan(1000, (int) $DB->get_field('book_chapters', 'timemodified', ['id' => $chapter->id]));
        $this->assertSame($revision + 1, (int) $DB->get_field('book', 'revision', ['id' => $book->id]));
        $classes = array_map(fn($event) => get_class($event), $events);
        $expected = [
            \core\event\course_updated::class,
            \core\event\course_section_updated::class,
            \mod_book\event\chapter_updated::class,
            \core\event\course_module_updated::class,
        ];
        foreach ($expected as $class) {
            $this->assertContains($class, $classes);
        }
    }
}
