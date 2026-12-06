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

#[\PHPUnit\Framework\Attributes\CoversClass(content_sources::class)]
/**
 * Tests for where the activities keep the texts of their teachers, for the guide « Accessibility of the course ».
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_epurea11y\content_sources
 */
final class content_sources_test extends \advanced_testcase {
    /**
     * Every module of Moodle has a way to be read: its content, its description and files, or a point to confirm; the
     * modules of other plugins are found.
     */
    public function test_coverage(): void {
        foreach (content_sources::core_modules() as $modname) {
            $this->assertContains(content_sources::coverage($modname), ['content', 'external', 'description'], $modname);
        }
        $this->assertSame('content', content_sources::coverage('workshop'));
        $this->assertSame('external', content_sources::coverage('scorm'));
        $this->assertSame('description', content_sources::coverage('label'));
        $this->assertSame('unread', content_sources::coverage('notamodule'));
        foreach (content_sources::third_party() as $modname => $coverage) {
            $this->assertNotContains($modname, content_sources::core_modules());
            $this->assertContains($coverage, ['plugin', 'content', 'description', 'external', 'visual', 'unread']);
        }
        $this->assertNotSame('', content_sources::report());
        // The modules of other plugins Épure knows are not modules of Moodle, and each has a way to be read.
        foreach (content_sources::KNOWN as $modname => $coverage) {
            $this->assertNotContains($modname, content_sources::core_modules(), $modname);
            $this->assertContains($coverage, ['content', 'description', 'external', 'visual'], $modname);
        }
    }

    /**
     * The modules of other plugins Épure knows are read from their tables as published: here those of Unilabel and
     * Questionnaire, made for the test; a table missing gives no text.
     */
    public function test_known(): void {
        global $DB;
        $this->resetAfterTest();
        $dbman = $DB->get_manager();
        $tables = [
            'unilabeltype_imageboard' => ['unilabelid'],
            'unilabeltype_imageboard_img' => ['imageboardid', 'title', 'alt'],
            'unilabeltype_accordion' => ['unilabelid'],
            'unilabeltype_accordion_seg' => ['accordionid', 'sortorder', 'heading', 'content'],
            'questionnaire_survey' => ['info', 'thankbody'],
            'questionnaire_question' => ['surveyid', 'position', 'name', 'content', 'deleted'],
        ];
        foreach ($tables as $name => $fields) {
            $table = new \xmldb_table($name);
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            foreach ($fields as $field) {
                // The links and orders are numbers, the texts texts: a text cannot be in a condition.
                $number = in_array($field, ['unilabelid', 'imageboardid', 'accordionid', 'sortorder', 'surveyid', 'position',
                    'deleted'], true);
                $table->add_field($field, $number ? XMLDB_TYPE_INTEGER : XMLDB_TYPE_TEXT, $number ? '10' : null);
            }
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            if (!$dbman->table_exists($table)) {
                $dbman->create_table($table);
            }
        }
        try {
            $board = $DB->insert_record('unilabeltype_imageboard', ['unilabelid' => 7]);
            $DB->insert_record('unilabeltype_imageboard_img', ['imageboardid' => $board, 'title' => '', 'alt' => '']);
            $DB->insert_record('unilabeltype_imageboard_img', ['imageboardid' => $board, 'title' => '', 'alt' => 'Map']);
            $accordion = $DB->insert_record('unilabeltype_accordion', ['unilabelid' => 8]);
            $DB->insert_record('unilabeltype_accordion_seg', ['accordionid' => $accordion, 'sortorder' => 1,
                'heading' => '<p>Rules</p>', 'content' => '<p>Read them</p>']);
            $survey = $DB->insert_record('questionnaire_survey', ['info' => '<p>About</p>', 'thankbody' => '<p>Thank you</p>']);
            $DB->insert_record('questionnaire_question', ['surveyid' => $survey, 'position' => 1, 'name' => 'Age',
                'content' => '<p>Your age?</p>', 'deleted' => 0]);
            $DB->insert_record('questionnaire_question', ['surveyid' => $survey, 'position' => 2, 'name' => 'Old',
                'content' => '<p>Gone</p>', 'deleted' => 1]);

            $texts = function (string $modname, \stdClass $record): array {
                $texts = [];
                $add = function ($text, $format, $kind, $name) use (&$texts): void {
                    if (trim((string) $text) !== '') {
                        $texts[] = ['text' => $text, 'kind' => $kind, 'name' => $name];
                    }
                };
                $method = new \ReflectionMethod(content_sources::class, 'known_texts');
                $method->invoke(null, $modname, 1, $record, $add);
                return $texts;
            };
            // The image without a text alternative nor a title, not the one with one.
            $this->assertSame(
                ['<img src="#">'],
                array_column($texts('unilabel', (object) ['id' => 7, 'unilabeltype' => 'imageboard']), 'text')
            );
            $accordion = $texts('unilabel', (object) ['id' => 8, 'unilabeltype' => 'accordion']);
            $this->assertSame(['Rules'], array_column($accordion, 'name'));
            // The questions not deleted, with the introduction and the end of the survey (column thankbody, as named by
            // Questionnaire today).
            $read = $texts('questionnaire', (object) ['id' => 1, 'sid' => $survey]);
            $this->assertSame(['content', 'item', 'question'], array_column($read, 'kind'));
            $this->assertSame('<p>Thank you</p>', $read[1]['text']);
            $this->assertSame('Age', $read[2]['name']);
            // A type of Unilabel whose table is missing: nothing.
            $this->assertSame([], $texts('unilabel', (object) ['id' => 9, 'unilabeltype' => 'grid']));
        } finally {
            foreach (array_keys($tables) as $name) {
                $dbman->drop_table(new \xmldb_table($name));
            }
        }
    }

    /**
     * The texts of the teachers are read where the modules keep them: the instructions of a workshop, the entries of the
     * teachers in a glossary (not those of the learners), the texts of a feedback, the templates of a database.
     */
    public function test_texts(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();

        $workshop = $generator->create_module('workshop', ['course' => $course->id]);
        $DB->set_field('workshop', 'instructauthors', '<p><img src="https://example.com/a.png"></p>', ['id' => $workshop->id]);
        $glossary = $generator->create_module('glossary', ['course' => $course->id]);
        $glossarygenerator = $generator->get_plugin_generator('mod_glossary');
        $glossarygenerator->create_content($glossary, ['concept' => 'Risk', 'definition' => '<p>Danger</p>']);
        $DB->set_field('glossary_entries', 'teacherentry', 1, ['concept' => 'Risk']);
        $learner = $generator->create_and_enrol($course, 'student');
        $glossarygenerator->create_content($glossary, ['concept' => 'Mine', 'definition' => '<p>Mine</p>',
            'userid' => $learner->id]);
        $DB->set_field('glossary_entries', 'teacherentry', 0, ['concept' => 'Mine']);
        $feedback = $generator->create_module('feedback', ['course' => $course->id]);
        $DB->insert_record('feedback_item', ['feedback' => $feedback->id, 'template' => 0, 'name' => '', 'label' => '',
            'presentation' => '<p>Welcome</p>', 'typ' => 'label', 'hasvalue' => 0, 'position' => 1, 'required' => 0,
            'dependitem' => 0, 'dependvalue' => '', 'options' => '']);
        $data = $generator->create_module('data', ['course' => $course->id]);
        $DB->set_field('data', 'singletemplate', '<table><tr><td>[[Name]]</td></tr></table>', ['id' => $data->id]);

        $modinfo = get_fast_modinfo($course);
        $texts = fn($module, $table) => content_sources::texts(
            $modinfo->get_cm($module->cmid),
            $DB->get_record($table, ['id' => $module->id])
        );

        $this->assertContains(
            get_string('courseaccessibility_workshop_instructauthors', 'local_epurea11y'),
            array_column($texts($workshop, 'workshop'), 'name')
        );
        $this->assertSame(['Risk'], array_column($texts($glossary, 'glossary'), 'name'));
        $this->assertSame(['item'], array_column($texts($feedback, 'feedback'), 'kind'));
        $this->assertSame(
            get_string('courseaccessibility_data_singletemplate', 'local_epurea11y'),
            $texts($data, 'data')[0]['name']
        );

        // In the guide: the image of the instructions of the workshop, without a text alternative.
        course_accessibility::forget((int) $course->id);
        $parts = array_column(course_accessibility::analyse($course), null, 'id');
        $this->assertSame(1, $parts[$workshop->cmid]['issues']['images'] ?? 0);
    }

    /**
     * A SCORM package and an IMS content package get a point to confirm, named after their authoring tool (here HTML
     * pages), with the key of a content from elsewhere: a point already confirmed stays so.
     */
    public function test_external(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $scorm = $this->getDataGenerator()->create_module('scorm', ['course' => $course->id, 'name' => 'Package']);
        course_accessibility::forget((int) $course->id);
        $parts = array_column(course_accessibility::analyse($course), null, 'id');
        $checks = array_column($parts[$scorm->cmid]['checks'], null, 'key');
        $this->assertSame('Package', $checks['external']['label'] ?? null);
        $this->assertSame('scorm_html', $checks['external']['kind'] ?? null);

        // An IMS content package is read the same way, from the item of its revision.
        $imscp = $this->getDataGenerator()->create_module('imscp', ['course' => $course->id, 'name' => 'Content']);
        course_accessibility::forget((int) $course->id);
        $parts = array_column(course_accessibility::analyse($course), null, 'id');
        $checks = array_column($parts[$imscp->cmid]['checks'], null, 'key');
        $this->assertSame('Content', $checks['external']['label'] ?? null);
        $this->assertSame('scorm_html', $checks['external']['kind'] ?? null);
    }

    /**
     * The images of the modules of other plugins read from their files: the background of a learning map without a
     * description in its SVG, the images of a lightbox gallery without a caption (keyed by their name, or by the hash
     * of their path in the older versions).
     */
    public function test_known_images(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        // A module of Moodle stands for the activity: its context holds the files.
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $context = \context_module::instance($page->cmid);
        $file = fn(string $component, string $area, string $name) => get_file_storage()->create_file_from_string(
            ['contextid' => $context->id, 'component' => $component, 'filearea' => $area, 'itemid' => 0, 'filepath' => '/',
                'filename' => $name],
            'image'
        );
        $texts = function (string $modname, \stdClass $record) use ($page): array {
            $texts = [];
            $add = function ($text, $format, $kind, $name) use (&$texts): void {
                $texts[] = $name;
            };
            (new \ReflectionMethod(content_sources::class, 'known_texts'))->invoke(
                null,
                $modname,
                (int) $page->cmid,
                $record,
                $add
            );
            return $texts;
        };

        // A learning map: without a background, nothing; with one, its description is needed.
        $svg = fn(string $desc) => '<svg><title id="title-1"><![CDATA[Map]]></title><desc id="desc-1">' . $desc . '</desc></svg>';
        $this->assertSame([], $texts('learningmap', (object) ['svgcode' => $svg('')]));
        $file('mod_learningmap', 'background', 'map.png');
        $this->assertSame(
            [get_string('courseaccessibility_learningmap_background', 'local_epurea11y')],
            $texts('learningmap', (object) ['svgcode' => $svg('<![CDATA[ ]]>')])
        );
        $this->assertSame([], $texts('learningmap', (object) ['svgcode' => $svg('<![CDATA[A river]]>')]));

        // A lightbox gallery: the captions in a table made for the test, or that of the plugin when it is installed.
        $dbman = $DB->get_manager();
        $table = new \xmldb_table('lightboxgallery_image_meta');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('gallery', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('image', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL);
        $table->add_field('metatype', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'caption');
        $table->add_field('description', XMLDB_TYPE_TEXT);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $made = !$dbman->table_exists($table);
        if ($made) {
            $dbman->create_table($table);
        }
        try {
            $file('mod_lightboxgallery', 'gallery_images', 'bus.jpg');
            $old = $file('mod_lightboxgallery', 'gallery_images', 'car.jpg');
            $file('mod_lightboxgallery', 'gallery_images', 'tree.jpg');
            $DB->insert_record('lightboxgallery_image_meta', ['gallery' => 5, 'image' => 'bus.jpg', 'metatype' => 'caption',
                'description' => 'The school bus']);
            $DB->insert_record('lightboxgallery_image_meta', ['gallery' => 5, 'image' => $old->get_pathnamehash(),
                'metatype' => 'caption', 'description' => 'A red car']);
            $DB->insert_record('lightboxgallery_image_meta', ['gallery' => 5, 'image' => 'tree.jpg', 'metatype' => 'tag',
                'description' => 'nature']);
            $this->assertSame(
                [get_string('courseaccessibility_lightboxgallery_image', 'local_epurea11y', 'tree.jpg')],
                $texts('lightboxgallery', (object) ['id' => 5])
            );
        } finally {
            if ($made) {
                $dbman->drop_table($table);
            }
        }
        // A mind map: drawn, to give as text too.
        $this->assertSame('visual', content_sources::coverage('mindmap'));
    }
}
