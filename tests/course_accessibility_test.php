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

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_epurea11y\privacy\provider;

#[\PHPUnit\Framework\Attributes\CoversClass(course_accessibility::class)]
/**
 * Tests for the guide « Accessibility of the course ».
 *
 * @package    local_epurea11y
 * @category   test
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_epurea11y\course_accessibility
 * @covers     \local_epurea11y\privacy\provider
 */
final class course_accessibility_test extends \core_privacy\tests\provider_testcase {
    /**
     * The mistakes of a text, with the rules of the check of the forms, without false alerts on what is right.
     */
    public function test_check_html(): void {
        $found = course_accessibility::check_html(
            '<h2>A</h2><h4>B</h4><img src="a.png"><img src="b.png" alt="">'
            . '<table><tr><td>1</td></tr></table><table role="presentation"><tr><td>1</td></tr></table>'
            . '<table><tr><th>H</th></tr></table>'
            . '<p><a href="#">ici</a></p><p>Le règlement est <a href="#">ici</a>.</p><a href="#"></a>'
            . '<a href="#"><img src="c.png" alt="Accueil"></a>'
            . '<iframe src="https://www.youtube.com/embed/abc"></iframe><iframe src="https://example.org" title="Carte"></iframe>'
            . '<video src="v.mp4"></video><video src="w.mp4"><track kind="captions" src="w.vtt"></video>'
            . '<audio src="https://example.org/a.mp3"></audio><a href="https://vimeo.com/1">La vidéo de sécurité</a>'
        );
        $this->assertSame(
            ['images' => 1, 'imagelinks' => 0, 'links' => 2, 'tables' => 1, 'contrast' => 0, 'headings' => 1, 'noheadings' => 0,
                'frames' => 1, 'videos' => 1, 'emptyheadings' => 0, 'moving' => 0, 'tabindex' => 0, 'duplicateids' => 0,
                'fakelists' => 0, 'urllinks' => 0, 'capitals' => 0],
            $found['issues']
        );
        $this->assertEqualsCanonicalizing(['captions', 'captions', 'transcript'], array_column($found['checks'], 'kind'));
        $this->assertContains('youtube.com', array_column($found['checks'], 'label'));
        $this->assertContains('vimeo.com', array_column($found['checks'], 'label'));

        $clean = course_accessibility::check_html('<h2>Titre</h2><h3>Sous-titre</h3><p>Texte <a href="#">du règlement</a>.</p>');
        $this->assertSame(0, array_sum($clean['issues']));
        $this->assertSame([], $clean['checks']);
    }

    /**
     * Each mistake has a severity; a part loses the weight of each kind of mistake once; the score of the course is the
     * average of its parts; the parts with a blocking mistake are to fix first, those corrected on the page before.
     */
    public function test_severity_and_score(): void {
        global $PAGE;
        foreach (course_accessibility::ISSUES as $issue) {
            $this->assertArrayHasKey($issue, course_accessibility::SEVERITIES, $issue);
        }
        $part = ['issues' => ['images' => 3, 'frames' => 1, 'tables' => 2, 'name' => 1, 'links' => 0]];
        $this->assertSame(100 - 40 - 40 - 15 - 5, course_accessibility::score($part));
        $this->assertSame('blocking', course_accessibility::level($part));
        $this->assertSame('minor', course_accessibility::level(['issues' => ['name' => 1]]));
        $this->assertSame('', course_accessibility::level(['issues' => ['images' => 0]]));
        $this->assertSame(0, course_accessibility::score(['issues' => ['images' => 1, 'frames' => 1, 'videos' => 1]]));

        [$course, , $page] = $this->course();
        $export = course_accessibility::export($course, $PAGE->get_renderer('core'));
        $this->assertGreaterThan(0, $export['score']);
        $this->assertLessThan(100, $export['score']);
        $this->assertSame(['blocking', 'serious', 'minor'], array_column($export['levels'], 'level'));
        $this->assertSame('#epure-a11y-cm-' . $page->cmid, $export['first'][0]['url']);
        // Its image is described on the page.
        $this->assertTrue($export['first'][0]['here']);
        $this->assertSame(['', 'blocking', 'serious', 'minor', 'toconfirm'], array_column($export['filters'], 'value'));
    }

    /**
     * A title without text, a text that scrolls or blinks, an order of the key Tab of its own, an id used twice; not a
     * title with a described image, a tabindex of 0 or -1, ids each once.
     */
    public function test_check_html_structure(): void {
        $found = course_accessibility::check_html(
            '<h2>Plan</h2><h3> </h3><h3><img src="a.png" alt="Logo"></h3>'
            . '<marquee>Info</marquee><blink>!</blink>'
            . '<a href="#a" tabindex="2">A</a><button tabindex="0">B</button><span tabindex="-1">C</span>'
            . '<p id="x">1</p><p id="x">2</p><p id="y">3</p>'
        )['issues'];
        $this->assertSame(1, $found['emptyheadings']);
        $this->assertSame(2, $found['moving']);
        $this->assertSame(1, $found['tabindex']);
        $this->assertSame(1, $found['duplicateids']);
    }

    /**
     * The lists written by hand, as paragraphs or as lines of a paragraph; the long addresses as the text of their link;
     * the texts written in capitals. Not a real list, a line alone, a short address, an address with a name, acronyms.
     */
    public function test_check_html_writing(): void {
        $long = 'https://example.org/a/very/long/path/to/a/document.pdf';
        $found = course_accessibility::check_html(
            '<p>Matériel :</p><p>- un crayon</p><p>- une gomme</p><p>- une règle</p>'
            . '<p>Étapes :<br>1. Lire<br>2) Écrire</p>'
            . '<p>• seul</p><ul><li>vraie liste</li><li>bien faite</li></ul><p>-5 °C la nuit</p>'
            . '<p><a href="' . $long . '">' . $long . '</a></p>'
            . '<p><a href="https://example.org">https://example.org</a></p>'
            . '<p><a href="https://example.org/a/very/long/path/to/a/document.pdf" aria-label="Consignes">'
            . 'https://example.org/a/very/long/path/to/a/document.pdf</a></p>'
            . '<p>ATTENTION À BIEN RENDRE CE DEVOIR avant lundi.</p><h2>LE PLAN DU COURS COMPLET</h2>'
            . '<p>La CNIL et le RGPD, selon l’ANSSI et la DGFIP.</p>'
        )['issues'];
        $this->assertSame(2, $found['fakelists']);
        $this->assertSame(1, $found['urllinks']);
        $this->assertSame(2, $found['capitals']);
        $this->assertSame(0, $found['links']);
        $this->assertTrue(course_accessibility::shouts('NE PAS OUBLIER LE DEVOIR'));
        $this->assertFalse(course_accessibility::shouts('Le RGPD et la CNIL, la DGFIP'));
    }

    /**
     * A passage in another language than the course, without its language marked, is to confirm; the same passage
     * with its language, a short one, or one in the language of the course, are not.
     */
    public function test_check_html_language(): void {
        $english = 'The safety rules of the site are what you have to read first, and they are the same for all of us.';
        $french = 'Les règles de sécurité du chantier sont à lire en premier, et elles sont les mêmes pour tous les salariés.';
        $checks = course_accessibility::check_html('<p>' . $english . '</p><p>' . $french . '</p>', 'fr')['checks'];
        $this->assertSame(['lang'], array_column($checks, 'kind'));
        $this->assertStringStartsWith('The safety rules of the site', $checks[0]['label']);
        $this->assertSame([], course_accessibility::check_html('<p lang="en">' . $english . '</p>', 'fr')['checks']);
        $this->assertSame([], course_accessibility::check_html('<div lang="en"><p>' . $english . '</p></div>', 'fr')['checks']);
        $this->assertSame([], course_accessibility::check_html('<p>The rules of the site.</p>', 'fr')['checks']);
        $this->assertSame([], course_accessibility::check_html('<p>' . $english . '</p>', 'en_us')['checks']);
        // A language Épure does not know: nothing guessed.
        $this->assertSame([], course_accessibility::check_html('<p>' . $english . '</p>', 'nl')['checks']);
        $this->assertSame('fr', content_language::guess($french));
        $this->assertSame('en', content_language::guess($english));
    }

    /**
     * The colours written in a text: a text that does not stand out from its background, once by element that colours
     * it; a dark text on a light highlight, a white text on a dark background, a large title at 3:1 are right.
     */
    public function test_check_html_contrast(): void {
        $count = fn(string $html) => course_accessibility::check_html($html)['issues']['contrast'];
        // Yellow and light grey on white, a light text on a light highlight: three.
        $this->assertSame(3, $count('<p><span style="color: #ffff00;">Attention</span> et <span style="color: rgb(200, 200, 200)">'
            . 'détail</span>.</p><p><span style="background-color: #fbeeb8; color: #ffffff">Note</span></p>'));
        // The text inside the coloured element is counted once, by the element.
        $this->assertSame(1, $count('<p style="color: yellow">Un <strong>mot</strong> et <em>un autre</em></p>'));
        // A white text on a dark background set on its paragraph, a dark highlight, a font of colour: right.
        $this->assertSame(0, $count('<p style="background-color: #1e3a8a"><span style="color: #ffffff">Blanc sur bleu</span></p>'
            . '<p><span style="background-color: #fbeeb8">Surligné</span></p><p><font color="#2559a8">Bleu</font></p>'));
        // A dark background without a colour of text: the dark text of the theme on it.
        $this->assertSame(1, $count('<p style="background: #1e3a8a">Texte sombre sur bleu</p>'));
        // A large title at 3:1 (#949494 on white: 3.03), and the same colour in a paragraph.
        $this->assertSame(1, $count('<h2 style="color: #949494">Titre</h2><p style="color: #949494">Texte</p>'));
        // Transparent, a variable: not judged.
        $this->assertSame(0, $count('<p style="color: rgba(255,255,0,.5)">A</p><p style="color: var(--x)">B</p>'));
    }

    /**
     * An image used as a link without a text alternative is one mistake of its own, not an image and a link; a long
     * text without any title is one too, as copied from another site.
     */
    public function test_check_html_imagelinks_noheadings(): void {
        $html = '<p><strong><a href="https://docs.moodle.org/4x/fr/Fichier:a.png"><img src="a.png" alt=""></a></strong></p>'
            . '<p><a href="https://docs.moodle.org/4x/fr/Fichier:b.png"><img src="b.png"></a></p>'
            . '<p><a href="https://example.org/plan"><img src="c.png" alt="Plan du site"></a></p>'
            . '<p>' . str_repeat('mot ', 450) . '</p>';
        $found = course_accessibility::check_html($html)['issues'];
        $this->assertSame(2, $found['imagelinks']);
        $this->assertSame(0, $found['images']);
        $this->assertSame(0, $found['links']);
        $this->assertSame(1, $found['noheadings']);

        // With titles, or short: no long text without titles.
        $long = course_accessibility::check_html('<h3>Partie</h3><p>' . str_repeat('mot ', 450) . '</p>')['issues'];
        $this->assertSame(0, $long['noheadings']);
        $this->assertSame(0, course_accessibility::check_html('<p>Court.</p>')['issues']['noheadings']);
    }

    /**
     * A text in Markdown is read once made HTML, as Moodle shows it: its image without a description and its link
     * « here » are found; a plain text is not read.
     */
    public function test_markdown(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id,
            'content' => "## Rules\n\n![](https://example.com/a.png)\n\nThe [here](https://example.com) link.",
            'contentformat' => FORMAT_MARKDOWN]);
        $plain = $this->getDataGenerator()->create_module('page', ['course' => $course->id,
            'content' => '<img src="https://example.com/b.png">', 'contentformat' => FORMAT_PLAIN]);
        course_accessibility::forget((int) $course->id);
        $parts = array_column(course_accessibility::analyse($course), null, 'id');
        $this->assertSame(1, $parts[$page->cmid]['issues']['images'] ?? 0);
        $this->assertArrayNotHasKey('images', $parts[$plain->cmid]['issues']);
    }

    /**
     * The documents of an office suite, with macros or not, are to confirm; the other files are not documents.
     */
    public function test_is_document(): void {
        foreach (['doc', 'docx', 'docm', 'xls', 'xlsx', 'xlsm', 'ppt', 'pptx', 'pptm', 'odt', 'ods', 'odp', 'rtf'] as $extension) {
            $this->assertTrue(course_accessibility::is_document(mimeinfo('type', 'a.' . $extension)), $extension);
        }
        foreach (['pdf', 'png', 'mp4', 'zip', 'txt'] as $extension) {
            $this->assertFalse(course_accessibility::is_document(mimeinfo('type', 'a.' . $extension)), $extension);
        }
    }

    /**
     * A PDF file has a structure when its root of tags is written plainly or in a compressed stream of objects.
     */
    public function test_pdf_content_tagged(): void {
        $plain = "%PDF-1.7\n1 0 obj << /Type /Catalog /StructTreeRoot 2 0 R /MarkInfo << /Marked true >> >> endobj\n%%EOF";
        $this->assertTrue(course_accessibility::pdf_content_tagged($plain));

        $objects = gzcompress('1 0 << /Type /Catalog /StructTreeRoot 2 0 R >>');
        $compressed = "%PDF-1.5\n5 0 obj << /Type /ObjStm /N 1 /First 4 /Filter /FlateDecode /Length " . strlen($objects)
            . " >>\nstream\n" . $objects . "\nendstream\nendobj\n%%EOF";
        $this->assertTrue(course_accessibility::pdf_content_tagged($compressed));

        $untagged = "%PDF-1.4\n1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n%%EOF";
        $this->assertFalse(course_accessibility::pdf_content_tagged($untagged));
        $this->assertNull(course_accessibility::pdf_content_tagged("%PDF-1.4\ntrailer << /Encrypt 5 0 R >>\n%%EOF"));
        $this->assertNull(course_accessibility::pdf_content_tagged('not a PDF'));
    }

    /**
     * The images of an H5P content without a text alternative, but the decorative ones; its videos given with it without
     * subtitles (a mistake), with subtitles (nothing), hosted elsewhere (to confirm); its sounds (a transcript to
     * confirm); its texts read as those of the course; a type that some learners cannot use (to confirm).
     */
    public function test_read_h5p_content(): void {
        $part = ['type' => 'cm', 'id' => 1, 'section' => 0, 'issues' => [], 'checks' => []];
        course_accessibility::read_h5p_content($part, ['content' => [
            ['params' => ['file' => ['path' => 'a.png', 'mime' => 'image/png'], 'alt' => '']],
            ['params' => ['file' => ['path' => 'b.png', 'mime' => 'image/png'], 'alt' => 'Un casque']],
            ['params' => ['file' => ['path' => 'c.png', 'mime' => 'image/png'], 'decorative' => true]],
            ['params' => ['files' => [['path' => 'videos/v.mp4', 'mime' => 'video/mp4']]]],
            ['params' => ['sources' => [['path' => 'videos/w.mp4', 'mime' => 'video/mp4']],
                'textTracks' => ['videoTrack' => [['label' => 'Français', 'track' => ['path' => 'videos/w.vtt']]]]]],
            ['params' => ['files' => [['path' => 'https://www.youtube.com/watch?v=abc', 'mime' => 'video/YouTube']]]],
            ['params' => ['files' => [['path' => 'audios/s.mp3', 'mime' => 'audio/mpeg']]]],
            ['params' => ['text' => '<p><a href="https://example.org">ici</a></p>']],
        ]], 'H5P.ImageHotspotQuestion', 'Trouver le danger');
        $this->assertSame(['h5pimages' => 1, 'h5pvideos' => 1, 'h5ptexts' => 1], $part['issues']);
        $this->assertSame(['captions', 'transcript', 'h5p_hard'], array_column($part['checks'], 'kind'));
        $this->assertSame('Trouver le danger', $part['checks'][2]['label']);

        // A content of a type without difficulty, without mistakes: nothing.
        $clean = ['type' => 'cm', 'id' => 2, 'section' => 0, 'issues' => [], 'checks' => []];
        course_accessibility::read_h5p_content(
            $clean,
            ['text' => '<p>Le règlement est <a href="#">ici</a>.</p>'],
            'H5P.Accordion',
            'Règles'
        );
        $this->assertSame([], $clean['issues']);
        $this->assertSame([], $clean['checks']);
    }

    /**
     * A section without a name of its own, whose name says nothing, or that another shares: a mistake, to rename in the
     * guide; not the first section, nor a section with a clear name of its own.
     */
    public function test_section_names(): void {
        global $CFG, $DB, $PAGE;
        require_once($CFG->dirroot . '/course/lib.php');
        [$course] = $this->course();
        $byindex = array_column($DB->get_records('course_sections', ['course' => $course->id], 'section'), null, 'section');
        $DB->set_field('course_sections', 'name', 'Agir en cas d’urgence', ['id' => $byindex[1]->id]);
        $DB->set_field('course_sections', 'name', 'Partie 2', ['id' => $byindex[2]->id]);
        $DB->set_field('course_sections', 'name', 'Agir en cas d’urgence', ['id' => $byindex[3]->id]);
        $DB->set_field('course_sections', 'name', null, ['id' => $byindex[4]->id]);
        // Sections that hold something: an activity, or a presentation; the empty fifth section is not read.
        foreach ([1, 2, 3] as $index) {
            $this->getDataGenerator()->create_module('label', ['course' => $course->id, 'section' => $index]);
        }
        $DB->set_field('course_sections', 'summary', '<p>Les gestes qui sauvent.</p>', ['id' => $byindex[4]->id]);
        $DB->set_field('course_sections', 'name', null, ['id' => $byindex[5]->id]);
        rebuild_course_cache($course->id, true);
        course_accessibility::forget((int) $course->id);
        $issues = [];
        foreach (course_accessibility::analyse($course) as $part) {
            if ($part['type'] === 'section' && $part['section'] <= 5) {
                $issues[$part['section']] = $part['issues']['sectionname'] ?? 0;
            }
        }
        $this->assertSame([0 => 0, 1 => 1, 2 => 1, 3 => 1, 4 => 1, 5 => 0], $issues);

        // Renamed in the guide: the mistakes go.
        $this->assertSame(3, course_accessibility::rename_sections($course, [$byindex[1]->id => 'Les premiers gestes',
            $byindex[2]->id => 'Partie 2', $byindex[3]->id => 'Alerter les secours', $byindex[4]->id => 'Mettre en sécurité']));
        $this->assertSame(1, count(array_filter(
            course_accessibility::analyse($course),
            fn($part) => !empty($part['issues']['sectionname'])
        )));
        $export = course_accessibility::export($course, $PAGE->get_renderer('core'));
        $this->assertStringContainsString('sectionrename', json_encode($export));
    }

    /**
     * A course with Épure and the guide on.
     *
     * @return array Course, teacher and activities.
     */
    protected function course(): array {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('enabled', 1, 'local_epurea11y');
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['summary' => '<p>Bienvenue. <span style="color: #b42318">En rouge</span>, '
            . 'les parties obligatoires.</p>', 'summaryformat' => FORMAT_HTML]);
        // Sections with a clear name of their own: their names are read too (test_section_names).
        foreach ($DB->get_records_select('course_sections', 'course = ? AND section > 0', [$course->id]) as $section) {
            $DB->set_field('course_sections', 'name', 'Le thème ' . chr(64 + (int) $section->section), ['id' => $section->id]);
        }
        rebuild_course_cache($course->id, true);
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $page = $generator->create_module('page', ['course' => $course->id, 'name' => 'Document 2',
            'content' => '<img src="a.png"><iframe src="https://www.youtube.com/embed/abc"></iframe>']);
        for ($i = 0; $i < 2; $i++) {
            $generator->create_module('page', ['course' => $course->id, 'name' => 'Consignes de sécurité',
                'content' => '<p>Bien.</p>']);
        }
        $quiz = $generator->create_module('quiz', ['course' => $course->id, 'name' => 'Évaluation finale', 'timelimit' => 1800]);
        // Without instructions (the generator writes one).
        $DB->set_field('quiz', 'intro', '', ['id' => $quiz->id]);
        $resource = $generator->create_module('resource', ['course' => $course->id, 'name' => 'Fiche de sécurité']);
        $fs = get_file_storage();
        $context = \context_module::instance($resource->cmid);
        $fs->delete_area_files($context->id, 'mod_resource', 'content');
        $fs->create_file_from_string(['contextid' => $context->id, 'component' => 'mod_resource', 'filearea' => 'content',
            'itemid' => 0, 'filepath' => '/', 'filename' => 'fiche.pdf'], "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF");
        course_accessibility::forget((int) $course->id);
        return [get_course($course->id), $teacher, $page, $quiz, $resource];
    }

    /**
     * Each part of a course is read: the texts, the names, the files, the timed quizzes; and the figures of the course.
     */
    public function test_analyse(): void {
        [$course, , $page, $quiz, $resource] = $this->course();
        $parts = array_column(array_filter(
            course_accessibility::analyse($course),
            fn($part) => $part['type'] === 'cm'
        ), null, 'id');

        $this->assertSame(['images' => 1, 'frames' => 1, 'name' => 1], $parts[$page->cmid]['issues']);
        $this->assertSame(['captions'], array_column($parts[$page->cmid]['checks'], 'kind'));
        $this->assertSame(['deadlines'], array_column($parts[$quiz->cmid]['checks'], 'kind'));
        $this->assertSame(['pdf' => 1, 'pdflang' => 1], $parts[$resource->cmid]['issues']);
        $duplicates = array_filter($parts, fn($part) => isset($part['issues']['duplicate']));
        $this->assertCount(2, $duplicates);

        $figures = course_accessibility::figures(course_accessibility::analyse($course), []);
        // Images, frame, name, two duplicates, PDF untagged and without a language;
        // the video, the time of the quiz and the colours of the presentation (the quiz gives no instructions).
        $this->assertSame(7, $figures['issues']);
        $this->assertSame(3, $figures['toconfirm']);
        $this->assertSame(['issues' => 3, 'toconfirm' => 1, 'level' => 'blocking'], $figures['cms'][$page->cmid]);
        // Images and frame blocking, the name minor; the PDF serious; two duplicates, minor.
        $this->assertSame(['blocking' => 2, 'serious' => 2, 'minor' => 3], $figures['levels']);
    }

    /**
     * A document given in the course: its texts too little contrasted are a mistake, its passages in another language a
     * point to confirm, by its content.
     */
    public function test_document_colours_languages(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $resource = $this->getDataGenerator()->create_module('resource', ['course' => $course->id, 'name' => 'Consignes']);
        $w = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"';
        $english = 'The safety rules of the site are what you have to read first, and they are the same for all of us.';
        $path = make_request_directory() . '/consignes.docx';
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE);
        $zip->addFromString('[Content_Types].xml', '<Types/>');
        $zip->addFromString('word/document.xml', '<w:document ' . $w . '><w:body><w:p><w:r><w:rPr><w:color w:val="FFFF00"/>'
            . '</w:rPr><w:t>Attention</w:t></w:r></w:p><w:p><w:r><w:t>' . $english . '</w:t></w:r></w:p></w:body></w:document>');
        $zip->addFromString('word/styles.xml', '<w:styles ' . $w . '><w:docDefaults><w:rPrDefault><w:rPr><w:lang w:val="fr-FR"/>'
            . '</w:rPr></w:rPrDefault></w:docDefaults></w:styles>');
        $zip->addFromString('docProps/core.xml', '<cp:coreProperties '
            . 'xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" '
            . 'xmlns:dc="http://purl.org/dc/elements/1.1/"><dc:title>Consignes</dc:title></cp:coreProperties>');
        $zip->close();
        $context = \context_module::instance($resource->cmid);
        $fs = get_file_storage();
        $fs->delete_area_files($context->id, 'mod_resource', 'content');
        $file = $fs->create_file_from_pathname(['contextid' => $context->id, 'component' => 'mod_resource',
            'filearea' => 'content', 'itemid' => 0, 'filepath' => '/', 'filename' => 'consignes.docx'], $path);
        course_accessibility::forget((int) $course->id);

        $part = array_column(course_accessibility::analyse($course), null, 'id')[$resource->cmid];
        $this->assertSame(['doccontrast' => 1], $part['issues']);
        $this->assertSame(
            [['key' => 'doclang:' . substr($file->get_contenthash(), 0, 16), 'kind' => 'doclang', 'label' => 'consignes.docx']],
            array_values(array_filter($part['checks'], fn($check) => $check['kind'] === 'doclang'))
        );
    }

    /**
     * The mistakes of a book are given chapter by chapter, with a link to change each.
     */
    public function test_places(): void {
        [$course] = $this->course();
        $book = $this->getDataGenerator()->create_module('book', ['course' => $course->id, 'name' => 'Créer un devoir']);
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_book');
        $generator->create_chapter(['bookid' => $book->id, 'title' => 'Présentation', 'content' => '<p>Bien.</p>']);
        $chapter = $generator->create_chapter(['bookid' => $book->id, 'title' => 'Paramètres du devoir',
            'content' => '<p><a href="https://docs.moodle.org/x"><img src="a.png" alt=""></a></p>']);
        course_accessibility::forget((int) $course->id);

        $part = array_column(course_accessibility::analyse($course), null, 'id')[$book->cmid];
        $this->assertCount(1, $part['places']);
        $this->assertSame('chapter', $part['places'][0]['kind']);
        $this->assertSame('Paramètres du devoir', $part['places'][0]['name']);
        $this->assertSame(['imagelinks' => 1], $part['places'][0]['issues']);
        $this->assertStringContainsString('id=' . $chapter->id, $part['places'][0]['url']);

        $data = course_accessibility::export($course, $GLOBALS['PAGE']->get_renderer('core'));
        $parts = array_merge(...array_column($data['sections'], 'parts'));
        $exported = array_column($parts, null, 'id')['epure-a11y-cm-' . $book->cmid];
        $this->assertSame(
            get_string('courseaccessibility_place_chapter', 'local_epurea11y', 'Paramètres du devoir'),
            $exported['places'][0]['label']
        );
        // Each mistake has the link of its chapter: no link to the settings of the book.
        $this->assertSame([], $exported['links']);
        $this->assertTrue($exported['ok']);
    }

    /**
     * The confirmations are saved for all the teachers, unchecked only where they were shown; the guide is for the
     * teachers of the course, when it is on.
     */
    public function test_save_and_edit_mode(): void {
        global $DB;
        [$course, $teacher, $page, $quiz] = $this->course();
        $this->setUser($teacher);
        $context = \context_course::instance($course->id);
        $this->assertTrue(course_accessibility::can_use($context));

        course_accessibility::save($course, (int) $teacher->id, [$quiz->cmid . '|deadlines', '0|colour', '9|invented'], []);
        $this->assertSame(2, $DB->count_records(course_accessibility::TABLE, ['courseid' => $course->id]));

        // Unchecked, but not shown checked (another teacher confirmed it meanwhile): it stays.
        course_accessibility::save($course, (int) $teacher->id, [], ['0|colour']);
        $this->assertTrue($DB->record_exists(course_accessibility::TABLE, ['checkkey' => 'deadlines']));
        $this->assertFalse($DB->record_exists(course_accessibility::TABLE, ['checkkey' => 'colour']));

        // The bar of the edit mode: what is left, with the score of the course, as on the guide.
        $editmode = course_accessibility::edit_mode($course);
        $data = course_accessibility::export($course, $GLOBALS['PAGE']->get_renderer('core'));
        $summary = get_string('courseaccessibility_issuesn', 'local_epurea11y', 7) . ', '
            . get_string('courseaccessibility_toconfirmn', 'local_epurea11y', 2);
        $this->assertSame($summary, $data['summary']);
        $expected = get_string('courseaccessibility_editbar_score', 'local_epurea11y', (object) [
            'text' => $summary,
            'score' => $data['score'],
        ]);
        $this->assertSame($expected, $editmode['text']);
        $cms = array_column($editmode['cms'], null, 'cmid');
        $this->assertArrayNotHasKey($quiz->cmid, $cms);
        $this->assertSame(get_string('courseaccessibility_pointsn', 'local_epurea11y', 4), $cms[$page->cmid]['text']);

        $this->assertNotEmpty($data['sections']);

        // Off for the site: no guide.
        set_config('enabled', 0, 'local_epurea11y');
        $this->assertFalse(course_accessibility::can_use($context));
        $this->assertNull(course_accessibility::edit_mode($course));

        // A learner never.
        set_config('enabled', 1, 'local_epurea11y');
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));
        $this->assertFalse(course_accessibility::can_use($context));
    }

    /**
     * The colours and the instructions are to confirm where they are: a text that uses colours, an activity where the
     * learners act and that gives instructions; a course without them has nothing of the kind to confirm.
     */
    public function test_confirm_where_needed(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('enabled', 1, 'local_epurea11y');
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['summary' => '', 'summaryformat' => FORMAT_HTML]);
        $plain = $generator->create_module('page', ['course' => $course->id, 'name' => 'Règlement',
            'content' => '<p>Texte en <strong>gras</strong>, <span style="color: #000000">noir</span>.</p>']);
        $coloured = $generator->create_module('page', ['course' => $course->id, 'name' => 'Planning',
            'content' => '<p><mark>Cette semaine</mark> : le module 2.</p>']);
        $assign = $generator->create_module('assign', ['course' => $course->id, 'name' => 'Dossier final',
            'intro' => '<p>Déposez votre dossier avant vendredi.</p>']);
        $empty = $generator->create_module('assign', ['course' => $course->id, 'name' => 'Brouillon']);
        $DB->set_field('assign', 'intro', '', ['id' => $empty->id]);
        course_accessibility::forget((int) $course->id);
        $parts = array_column(course_accessibility::analyse($course), null, 'id');
        $kinds = fn($cm) => array_column($parts[$cm->cmid]['checks'], 'kind');

        $all = course_accessibility::analyse(get_course($course->id));
        $course = array_values(array_filter($all, fn($part) => $part['type'] === 'course'))[0];
        $this->assertSame([], $course['checks']);
        $this->assertNotContains('colour', $kinds($plain));
        $this->assertSame(['colour'], $kinds($coloured));
        $this->assertContains('instructions', $kinds($assign));
        $this->assertNotContains('instructions', $kinds($empty));
        $this->assertNotContains('instructions', $kinds($plain));
        // An assignment without instructions: a mistake, not a point to confirm.
        $this->assertSame(['noinstructions' => 1], $parts[$empty->cmid]['issues']);
        $this->assertSame('serious', course_accessibility::SEVERITIES['noinstructions']);
        $this->assertArrayNotHasKey('noinstructions', $parts[$assign->cmid]['issues']);
    }

    /**
     * The instructions written in the guide go into the instructions of the activity that had none (an assignment, a
     * workshop), as paragraphs; never over instructions written meanwhile, nor for whoever may not change it.
     */
    public function test_write_instructions(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('enabled', 1, 'local_epurea11y');
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $assign = $generator->create_module('assign', ['course' => $course->id, 'name' => 'Dossier']);
        $DB->set_field('assign', 'intro', '', ['id' => $assign->id]);
        $workshop = $generator->create_module('workshop', ['course' => $course->id, 'name' => 'Relecture']);
        $DB->set_field('workshop', 'intro', '', ['id' => $workshop->id]);
        $DB->set_field('workshop', 'instructauthors', '', ['id' => $workshop->id]);
        $written = $generator->create_module('assign', ['course' => $course->id, 'name' => 'Bilan',
            'intro' => '<p>Déjà écrite.</p>']);
        course_accessibility::forget((int) $course->id);
        $parts = array_column(course_accessibility::analyse(get_course($course->id)), null, 'id');
        $this->assertArrayHasKey('noinstructions', $parts[$workshop->cmid]['issues']);

        $done = course_accessibility::write_instructions(get_course($course->id), [
            $assign->cmid => "Déposez votre dossier <b>avant</b> vendredi.\nUn seul fichier PDF.\n\nIl est noté sur 20.",
            $workshop->cmid => 'Relisez deux travaux.',
            $written->cmid => 'Remplacée ?',
            '999999' => 'Inconnue',
        ]);
        $this->assertSame(2, $done);
        $expected = '<p>Déposez votre dossier avant vendredi.<br>Un seul fichier PDF.</p><p>Il est noté sur 20.</p>';
        $this->assertSame($expected, $DB->get_field('assign', 'activity', ['id' => $assign->id]));
        $this->assertSame('<p>Relisez deux travaux.</p>', $DB->get_field('workshop', 'instructauthors', ['id' => $workshop->id]));
        $this->assertSame('', (string) $DB->get_field('assign', 'activity', ['id' => $written->id]));
        $parts = array_column(course_accessibility::analyse(get_course($course->id)), null, 'id');
        $this->assertArrayNotHasKey('noinstructions', $parts[$assign->cmid]['issues']);
        $this->assertContains('instructions', array_column($parts[$assign->cmid]['checks'], 'kind'));

        // A learner writes nothing.
        $DB->set_field('assign', 'activity', '', ['id' => $assign->id]);
        $this->setUser($generator->create_and_enrol($course, 'student'));
        $this->assertSame(0, course_accessibility::write_instructions(get_course($course->id), [$assign->cmid => 'Non.']));
    }

    /**
     * The capabilities of the guide: by default for those who change the course; the confirmations can be kept to a
     * role, and the guide opened to a role that does not change the course.
     */
    public function test_capabilities(): void {
        global $DB;
        [$course, $teacher] = $this->course();
        $context = \context_course::instance($course->id);
        $this->setUser($teacher);
        $this->assertTrue(course_accessibility::can_use($context));
        $this->assertTrue(course_accessibility::can_confirm($context));
        $this->assertTrue(course_accessibility::export($course, $GLOBALS['PAGE']->get_renderer('core'))['canconfirm']);

        // The confirmations kept to another role: the teacher still reads the guide, without its boxes.
        $role = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        assign_capability('local/epurea11y:confirm', CAP_PROHIBIT, $role, $context->id, true);
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertTrue(course_accessibility::can_use($context));
        $this->assertFalse(course_accessibility::can_confirm($context));
        $this->assertFalse(course_accessibility::export($course, $GLOBALS['PAGE']->get_renderer('core'))['canconfirm']);

        // A non-editing teacher given the guide reads it.
        $reader = $this->getDataGenerator()->create_and_enrol($course, 'teacher');
        $this->setUser($reader);
        $this->assertFalse(course_accessibility::can_use($context));
        $teacherrole = $DB->get_field('role', 'id', ['shortname' => 'teacher']);
        assign_capability('local/epurea11y:useguide', CAP_ALLOW, $teacherrole, $context->id, true);
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertTrue(course_accessibility::can_use($context));
        $this->assertFalse(course_accessibility::can_confirm($context));
    }

    /**
     * What is read is kept until the course changes.
     */
    public function test_cache(): void {
        [$course] = $this->course();
        $before = course_accessibility::figures(course_accessibility::analyse($course), []);
        $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'name' => 'Plan du site',
            'content' => '<img src="plan.png">']);
        $after = course_accessibility::figures(course_accessibility::analyse($course), []);
        $this->assertSame($before['issues'] + 1, $after['issues']);
    }

    /**
     * The confirmations of a teacher are described, exported and deleted with the privacy API, and with the activity,
     * the course or the user.
     */
    public function test_privacy(): void {
        global $DB;
        [$course, $teacher, , $quiz] = $this->course();
        $other = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        course_accessibility::save($course, (int) $teacher->id, ['0|colour'], []);
        course_accessibility::save($course, (int) $other->id, [$quiz->cmid . '|deadlines'], []);
        $context = \context_course::instance($course->id);

        $contexts = array_map('intval', provider::get_contexts_for_userid((int) $teacher->id)->get_contextids());
        $this->assertContains((int) $context->id, $contexts);
        $userlist = new userlist($context, 'local_epurea11y');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing([$teacher->id, $other->id], $userlist->get_userids());

        provider::export_user_data(new approved_contextlist($teacher, 'local_epurea11y', [$context->id]));
        $exported = writer::with_context($context)->get_data([get_string('courseaccessibility', 'local_epurea11y')]);
        $this->assertSame('colour', $exported->confirmations[0]['point']);

        provider::delete_data_for_users(new approved_userlist($context, 'local_epurea11y', [$teacher->id]));
        $this->assertFalse($DB->record_exists(course_accessibility::TABLE, ['userid' => $teacher->id]));
        $this->assertTrue($DB->record_exists(course_accessibility::TABLE, ['userid' => $other->id]));

        // The activity deleted: its confirmations go with it.
        course_delete_module($quiz->cmid);
        $this->assertFalse($DB->record_exists(course_accessibility::TABLE, ['courseid' => $course->id]));
    }

    /**
     * The guide reads a course again as soon as an activity changes something, whatever its module: an event that
     * writes, from any module, forgets what the guide read; an event that only reads, or that is not of a module, does
     * not.
     */
    public function test_forget_on_change(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $data = $this->getDataGenerator()->create_module('data', ['course' => $course->id]);
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $cache = \cache::make('local_epurea11y', 'courseaccessibility');
        course_accessibility::analyse($course);
        $this->assertNotFalse($cache->get((int) $course->id));

        // A view of a page: kept.
        \mod_page\event\course_module_viewed::create([
            'objectid' => $page->id,
            'context' => \context_module::instance($page->cmid),
        ])->trigger();
        $this->assertNotFalse($cache->get((int) $course->id));

        // A template of a database changed: forgotten.
        \mod_data\event\template_updated::create([
            'context' => \context_module::instance($data->cmid),
            'courseid' => $course->id,
            'other' => ['dataid' => $data->id],
        ])->trigger();
        $this->assertFalse($cache->get((int) $course->id));
    }

    /**
     * The activities of the same name, or of a name that says nothing: their name in a field of the guide, for a
     * teacher who may change them; renamed from it, they have nothing left to fix; an empty or unchanged name is left.
     */
    public function test_rename(): void {
        global $PAGE;
        [$course, $teacher, $page] = $this->course();
        $this->setUser($teacher);
        $duplicates = array_values(array_filter(
            get_fast_modinfo($course)->get_cms(),
            fn($cm) => $cm->name === 'Consignes de sécurité'
        ));
        $this->assertCount(2, $duplicates);

        $export = course_accessibility::export($course, $PAGE->get_renderer('core'));
        $renames = [];
        foreach ($export['sections'] as $section) {
            foreach ($section['parts'] as $part) {
                if (!empty($part['hasrename'])) {
                    $renames[$part['rename']['cmid']] = $part['rename'];
                }
            }
        }
        $this->assertEqualsCanonicalizing([$page->cmid, $duplicates[0]->id, $duplicates[1]->id], array_keys($renames));
        $this->assertSame('Consignes de sécurité', $renames[$duplicates[0]->id]['value']);
        $this->assertStringContainsString('« Consignes de sécurité »', $renames[$duplicates[0]->id]['label']);
        $this->assertTrue($export['hasform']);

        $done = course_accessibility::rename($course, [
            $duplicates[0]->id => 'Consignes de sécurité sur le chantier',
            $duplicates[1]->id => 'Consignes de sécurité',
            $page->cmid => '  ',
        ]);
        $this->assertSame(1, $done);
        $names = array_map(fn($cm) => $cm->name, get_fast_modinfo($course->id)->get_cms());
        $this->assertSame('Consignes de sécurité sur le chantier', $names[$duplicates[0]->id]);
        $this->assertSame('Document 2', $names[$page->cmid]);
        $parts = array_column(array_filter(
            course_accessibility::analyse(get_course($course->id)),
            fn($part) => $part['type'] === 'cm'
        ), null, 'id');
        $this->assertArrayNotHasKey('duplicate', $parts[$duplicates[0]->id]['issues']);
        $this->assertArrayNotHasKey('duplicate', $parts[$duplicates[1]->id]['issues']);

        // A student may not rename.
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($student);
        $this->assertSame(0, course_accessibility::rename($course, [$page->cmid => 'Consignes du chantier']));
    }

    /**
     * The score of a course is rounded down: one serious mistake among 45 parts makes 99 %, never 100 %.
     */
    public function test_score_rounded_down(): void {
        $part = ['type' => 'cm', 'id' => 0, 'issues' => [], 'checks' => []];
        $parts = array_fill(0, 44, $part);
        $parts[] = ['issues' => ['links' => 1]] + $part;
        $figures = course_accessibility::figures($parts, []);
        $this->assertSame(99, $figures['score']);
        $this->assertSame(1, $figures['levels']['serious']);
        $this->assertSame(100, course_accessibility::figures(array_fill(0, 45, $part), [])['score']);
    }
}
