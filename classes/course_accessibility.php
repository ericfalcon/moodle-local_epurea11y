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

/**
 * Accessibility of a whole course, for its teachers: each part of the course (its presentation, the summary of each
 * section, each activity and resource) is read for what can be checked without a person, and lists what only a person
 * can confirm.
 *
 * Read without a person: in the texts (descriptions, pages, chapters of books, pages of lessons, questions of quizzes),
 * the same mistakes as the check of the forms (local_epurea11y/content_check: images without a text alternative, tables
 * without headers, links that do not say where they go, levels of titles skipped), and frames without a title, videos
 * without subtitles; the PDF files without structure (not tagged); the images of the H5P contents without a text
 * alternative; the names of activities that say nothing (« Document 2 ») or that two activities share.
 *
 * To confirm by a teacher: the subtitles of the videos that cannot be read (YouTube, Vimeo, video files), the
 * transcript of the audios, the accessibility of the documents of an office suite, the extra time the timed quizzes and
 * the assignments with a deadline can give, and for the whole course, the instructions and the use of colours. Their
 * confirmations are shared by the teachers of the course, with who confirmed and when.
 *
 * What is read is kept in the cache, by course, until the course changes; what a PDF file is, by its content.
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_accessibility {
    /** @var string Table of the confirmations. */
    public const TABLE = 'local_epurea11y_check';

    /** @var string[] Mistakes found without a person, in their order on the page. */
    public const ISSUES = ['images', 'imagelinks', 'links', 'tables', 'contrast', 'headings', 'noheadings', 'frames', 'videos',
        'pdf', 'pdfscanned', 'pdflang', 'docimages', 'docnoheadings', 'docheadings', 'doctables', 'doccontrast', 'slidetitles',
        'sheetnames', 'doctitle', 'h5pimages', 'emptyheadings', 'moving', 'tabindex', 'duplicateids', 'name', 'duplicate',
        'noinstructions', 'scormimages', 'scormaudio', 'fakelists', 'urllinks', 'capitals', 'sectionname', 'h5pvideos',
        'h5ptexts'];

    /** @var string[] Severity of each mistake: blocking (some learners cannot use the content at all), serious (they
     * use it with difficulty) or minor (it is less clear, for all). */
    public const SEVERITIES = [
        'images' => 'blocking', 'imagelinks' => 'blocking', 'frames' => 'blocking', 'videos' => 'blocking',
        'pdfscanned' => 'blocking', 'moving' => 'blocking', 'docimages' => 'blocking', 'h5pimages' => 'blocking',
        'links' => 'serious', 'tables' => 'serious', 'contrast' => 'serious', 'headings' => 'serious',
        'noheadings' => 'serious', 'emptyheadings' => 'serious', 'tabindex' => 'serious', 'pdf' => 'serious',
        'pdflang' => 'serious', 'docnoheadings' => 'serious', 'docheadings' => 'serious', 'doctables' => 'serious',
        'doccontrast' => 'serious', 'slidetitles' => 'serious',
        'doctitle' => 'minor', 'sheetnames' => 'minor', 'duplicateids' => 'minor', 'name' => 'minor', 'duplicate' => 'minor',
        'noinstructions' => 'serious', 'scormimages' => 'blocking', 'scormaudio' => 'blocking', 'fakelists' => 'serious',
        'urllinks' => 'minor', 'capitals' => 'minor', 'sectionname' => 'minor', 'h5pvideos' => 'blocking',
        'h5ptexts' => 'serious',
    ];

    /** @var int[] What each severity takes off the score of a part (out of 100), once whatever the number of mistakes
     * of a kind. */
    public const WEIGHTS = ['blocking' => 40, 'serious' => 15, 'minor' => 5];

    /** @var array<string, string> The field of the instructions of the activities that must give some, by module. */
    public const INSTRUCTIONS_FIELDS = ['assign' => 'activity', 'workshop' => 'instructauthors'];

    /** @var string[] The activities where the learners act on instructions: their instructions are to confirm. */
    public const INSTRUCTED = ['assign', 'quiz', 'workshop', 'lesson', 'forum', 'data', 'glossary', 'feedback', 'choice',
        'h5pactivity', 'scorm', 'lti', 'questionnaire', 'hvp'];

    /** @var string|null Language of the course being read, for the passages in another language. */
    protected static ?string $language = null;

    /** @var int Words from which a text without any title is hard to go through with a screen reader. */
    protected const LONG_TEXT = 400;

    /** @var string[] Texts of links that do not say where they go (as local_epurea11y/content_check). */
    public const VAGUE_LINKS = ['ici', 'cliquez ici', 'cliquer ici', 'ce lien', 'lien', 'en savoir plus', 'plus', 'suite',
        'lire la suite', 'here', 'click here', 'this link', 'link', 'more', 'read more', 'learn more'];

    /** @var int Characters from which an address written as the text of its link is long to hear. */
    public const URL_TEXT = 35;

    /** @var string The mark of an item of a list written by hand, at the start of a line: a dash, a bullet, a number. */
    public const LIST_MARK = '/^[\s\x{00A0}]*(?:[-–—•·▪◦●■*+]|\d{1,2}[.)])[\s\x{00A0}]+\S/u';

    /** @var int Words in capitals one after the other from which a text is written in capitals. */
    public const CAPITAL_WORDS = 4;

    /** @var string Blocks that give a link its context: the sentence, the item of a list, the cell, the caption. */
    public const BLOCKS = 'self::p or self::li or self::td or self::th or self::dd or self::dt or self::figcaption'
        . ' or self::blockquote or self::caption or self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6';

    /** @var string Hosts of videos whose subtitles cannot be read from the course. */
    protected const VIDEO_HOSTS = '~^https?://([a-z0-9-]+\.)*(youtube\.com|youtu\.be|youtube-nocookie\.com|vimeo\.com'
        . '|dailymotion\.com|dai\.ly|peertube[a-z0-9.-]*|tube[a-z0-9.-]*)(/|$)~i';

    /** @var string Names of activities that say nothing of what they hold, in French and English, with a number or not. */
    protected const VAGUE_NAME = '~^(activit[ée]|activity|document|doc|fichier|file|ressource|resource|lien|link|page|url'
        . '|dossier|folder|test|quiz|devoir|assignment|forum|sans titre|untitled|nouveau|nouvelle|new|vid[ée]o|cours'
        . '|course|module|support|pdf)\s*(n°\s*)?[0-9]*$~iu';

    /** @var string Names of sections that say nothing: the name given by Moodle, a word and a number. */
    protected const VAGUE_SECTION = '~^(nouvelle section|new section|section|sujet|topic|th[èe]me|theme|partie|part|module'
        . '|chapitre|chapter|s[ée]quence|sequence|unit[ée]|unit|bloc|block|[ée]tape|step|le[çc]on|lesson|semaine|week)'
        . '\s*(n°\s*)?[0-9]*$~iu';

    /** @var int Size above which a PDF file is not read: its structure is then to confirm. */
    protected const PDF_MAX_SIZE = 31457280;

    /**
     * Whether a user is one of the teachers who can use the guide of a course, when it is on.
     *
     * @param \context_course $context Context of the course.
     * @return bool
     */
    public static function can_use(\context_course $context): bool {
        return self::enabled() && (int) $context->instanceid !== (int) SITEID
            && has_capability('local/epurea11y:useguide', $context);
    }

    /**
     * Whether the current user may confirm the points of the guide of a course: those who use the guide and have
     * local/epurea11y:confirm (by default, those who change the course).
     *
     * @param \context_course $context Context of the course.
     * @return bool
     */
    public static function can_confirm(\context_course $context): bool {
        return self::can_use($context) && has_capability('local/epurea11y:confirm', $context);
    }

    /**
     * Whether the guide is on: chosen in the settings of the plugin (on once installed), and not already given by the
     * theme Épure, whose own guide then answers ({@see self::theme_guide()}).
     *
     * @return bool
     */
    public static function enabled(): bool {
        return get_config('local_epurea11y', 'enabled') !== '0' && !self::theme_guide();
    }

    /**
     * Whether the theme Épure is installed with its own guide « Accessibility of the course » on (for the site or for an
     * IOMAD company): the plugin then stays silent, so that the teachers do not find two guides, two checks under the
     * editors and two figures in edit mode. The confirmations and the scores stay the same in both ({@see sync}).
     *
     * @return bool
     */
    public static function theme_guide(): bool {
        return \core_component::get_component_directory('theme_epure') !== null
            && get_config('theme_epure', 'version') !== false && sync::theme_config_on();
    }

    /**
     * Adds the guide to the menu of a course (« More »), for its teachers, whatever the theme.
     *
     * @param \navigation_node $navigation Node of the course.
     * @param \stdClass $course Course.
     * @param \context $context Context of the course.
     */
    public static function extend_navigation(\navigation_node $navigation, \stdClass $course, \context $context): void {
        if (!$context instanceof \context_course || during_initial_install() || !self::can_use($context)) {
            return;
        }
        $navigation->add(
            get_string('courseaccessibility', 'local_epurea11y'),
            self::url((int) $course->id),
            \navigation_node::TYPE_SETTING,
            null,
            'localepurea11y',
            new \pix_icon('e/accessibility_checker', '')
        );
    }

    /**
     * Context of the template local_epurea11y/checklist: the reminder, by theme, each point with whether the guide of a
     * course finds it without a person, and a link back: to the guide of the course it was opened from, for its
     * teachers, else to the dashboard, or to the home page for a visitor.
     *
     * @param int $courseid Course whose guide opened the reminder, 0 for none.
     * @return array
     */
    public static function checklist(int $courseid = 0): array {
        $themes = [
            'texts' => ['headings' => true, 'instructions' => false, 'plain' => false],
            'images' => ['alt' => true, 'colour' => false],
            'links' => ['links' => true, 'frames' => true],
            'tables' => ['headers' => true, 'layout' => false],
            'media' => ['captions' => true, 'transcript' => false, 'autoplay' => false],
            'documents' => ['pdf' => true, 'office' => true, 'names' => true, 'time' => false],
        ];
        global $DB;
        $data = ['themes' => []];
        $course = $courseid ? $DB->get_record('course', ['id' => $courseid]) : null;
        if ($course && (int) $course->id !== (int) SITEID && self::can_use(\context_course::instance($course->id))) {
            $data['back'] = ['url' => self::url((int) $course->id)->out(false), 'text' => get_string(
                'checklist_backguide',
                'local_epurea11y',
                format_string($course->fullname, true, ['context' => \context_course::instance($course->id)])
            )];
        } else if (isloggedin() && !isguestuser()) {
            $data['back'] = ['url' => (new \moodle_url('/my/'))->out(false), 'text' => get_string(
                'checklist_backdashboard',
                'local_epurea11y'
            )];
        } else {
            $data['back'] = ['url' => (new \moodle_url('/'))->out(false), 'text' => get_string(
                'checklist_backhome',
                'local_epurea11y'
            )];
        }
        foreach ($themes as $theme => $points) {
            $items = [];
            foreach ($points as $point => $auto) {
                $items[] = [
                    'id' => 'epure-checklist-' . $point,
                    'text' => get_string('checklist_' . $point, 'local_epurea11y'),
                    'auto' => $auto,
                ];
            }
            $data['themes'][] = ['title' => get_string('checklist_theme_' . $theme, 'local_epurea11y'), 'items' => $items];
        }
        return $data;
    }

    /**
     * Address of the guide of a course, at a part of it or not.
     *
     * @param int $courseid Course.
     * @param int|null $cmid Activity to go to.
     * @return \moodle_url
     */
    public static function url(int $courseid, ?int $cmid = null): \moodle_url {
        $url = new \moodle_url('/local/epurea11y/index.php', ['id' => $courseid]);
        if ($cmid) {
            $url->set_anchor('epure-a11y-cm-' . $cmid);
        }
        return $url;
    }

    /**
     * What is read of a course without a person, from the cache or read again: its parts, in the order of the course.
     *
     * Each part: type (course, section or cm), id (0, the id of the section or of the activity), section (number of
     * its section), issues (count by mistake of self::ISSUES), checks (what to confirm: key, kind, label).
     *
     * @param \stdClass $course Course.
     * @return array
     */
    public static function analyse(\stdClass $course): array {
        $cache = \cache::make('local_epurea11y', 'courseaccessibility');
        $parts = $cache->get((int) $course->id);
        if ($parts === false) {
            global $CFG;
            // The language of the course (forced in its settings), else of the site: the passages in another one.
            self::$language = !empty($course->lang) ? (string) $course->lang : (string) $CFG->lang;
            try {
                $parts = self::read($course);
            } finally {
                self::$language = null;
            }
            $cache->set((int) $course->id, $parts);
        }
        return $parts;
    }

    /**
     * Forgets what was read of a course, which changed; its score is computed again a moment later.
     *
     * @param int $courseid Course.
     */
    public static function forget(int $courseid): void {
        if ($courseid > 0) {
            \cache::make('local_epurea11y', 'courseaccessibility')->delete($courseid);
            // Its score on the page of the scores of the courses is computed again a moment later.
            accessibility_scores::queue($courseid);
        }
    }

    /**
     * Reads a course.
     *
     * @param \stdClass $course Course.
     * @return array Parts, as {@see analyse()}.
     */
    protected static function read(\stdClass $course): array {
        global $DB;
        $modinfo = get_fast_modinfo($course, -1);
        $coursecontext = \context_course::instance($course->id);

        // The course: its presentation. The colours and the instructions are confirmed where they are, in the texts that
        // use colours and in the activities that give instructions.
        $parts = ['course' => self::part('course', 0, 0)];
        self::add_html($parts['course'], (string) $course->summary, (int) ($course->summaryformat ?? FORMAT_HTML));

        // The sections, each followed by its activities.
        $cms = [];
        $sectionparts = [];
        foreach ($modinfo->get_section_info_all() as $section) {
            $key = 'section_' . $section->id;
            $parts[$key] = self::part('section', (int) $section->id, (int) $section->section);
            self::add_html($parts[$key], (string) $section->summary, (int) $section->summaryformat);
            $sectionparts[(int) $section->id] = $key;
            foreach ($modinfo->sections[$section->section] ?? [] as $cmid) {
                $cm = $modinfo->get_cm($cmid);
                // Deleted, or never shown on the course page (the question banks of Moodle 5, whose questions are read
                // with the quizzes that use them).
                $display = !defined('FEATURE_CAN_DISPLAY') || plugin_supports('mod', $cm->modname, FEATURE_CAN_DISPLAY, true);
                if ($cm->deletioninprogress || !$display) {
                    continue;
                }
                $parts['cm_' . $cm->id] = self::part('cm', (int) $cm->id, (int) $section->section);
                $cms[(int) $cm->id] = $cm;
            }
        }

        self::read_texts($parts, $cms);
        self::read_names($parts, $cms);
        self::read_section_names($parts, $course, $modinfo);
        self::read_files($parts, $cms, $coursecontext, $sectionparts);
        self::read_h5p($parts, $cms);
        self::read_scorm($parts, $cms);

        // Without what was only useful to read.
        foreach ($parts as &$part) {
            $part['checks'] = array_values(array_column($part['checks'], null, 'key'));
        }
        unset($part);
        return array_values($parts);
    }

    /**
     * A part of the course, before it is read.
     *
     * @param string $type course, section or cm.
     * @param int $id Id of the section or of the activity, 0 for the course.
     * @param int $section Number of its section.
     * @return array
     */
    protected static function part(string $type, int $id, int $section): array {
        return ['type' => $type, 'id' => $id, 'section' => $section, 'issues' => [], 'checks' => [], 'places' => []];
    }

    /**
     * Adds what a text of a part holds.
     *
     * @param array $part Part.
     * @param string $html Text.
     * @param int $format Format of the text: the plain texts are not read, Markdown is read once made HTML.
     * @param array|null $place Where the text is, in an activity of several texts: kind (chapter, page, question),
     *     name and address to change it.
     */
    protected static function add_html(array &$part, string $html, int $format = FORMAT_HTML, ?array $place = null): void {
        // Plain text has no structure to read; Markdown has (titles, links, images, tables): read once made HTML, as
        // Moodle shows it.
        if (trim($html) === '' || $format === (int) FORMAT_PLAIN) {
            return;
        }
        if ($format === (int) FORMAT_MARKDOWN) {
            // An image written ![](image.png) has an empty alternative, which Markdown cannot mean as decorative: an
            // image without a text alternative.
            $html = (string) preg_replace('~(<img\b[^>]*?)\s+alt=""~i', '$1', markdown_to_html($html));
        }
        $found = self::check_html($html);
        foreach ($found['issues'] as $issue => $count) {
            self::add_issue($part, $issue, $count);
        }
        // Each point once in a part, however many of its texts call for it.
        $keys = array_column($part['checks'], 'key');
        foreach ($found['checks'] as $check) {
            if (!in_array($check['key'], $keys, true)) {
                $part['checks'][] = $check;
                $keys[] = $check['key'];
            }
        }
        // Where the mistakes are, in an activity of several texts (a chapter, a page of a lesson, a question).
        $issues = array_filter($found['issues']);
        if ($place !== null && $issues) {
            $part['places'][] = $place + ['issues' => $issues];
        }
    }

    /**
     * Adds a mistake found in a part.
     *
     * @param array $part Part.
     * @param string $issue Mistake, of self::ISSUES.
     * @param int $count How many times.
     */
    protected static function add_issue(array &$part, string $issue, int $count = 1): void {
        if ($count > 0) {
            $part['issues'][$issue] = ($part['issues'][$issue] ?? 0) + $count;
        }
    }

    /**
     * What a text holds: the mistakes of local_epurea11y/content_check (with the same rules), frames without a title,
     * videos without subtitles; and the videos and audios whose subtitles or transcript a person has to confirm.
     *
     * @param string $html Text.
     * @param string|null $language Language of the course, for the passages in another language; that of the course
     *     being read, else of the site.
     * @return array issues (count by mistake), checks (key, kind and label of each).
     */
    public static function check_html(string $html, ?string $language = null): array {
        global $CFG;
        $found = ['images' => 0, 'imagelinks' => 0, 'links' => 0, 'tables' => 0, 'contrast' => 0, 'headings' => 0,
            'noheadings' => 0, 'frames' => 0, 'videos' => 0, 'emptyheadings' => 0, 'moving' => 0, 'tabindex' => 0,
            'duplicateids' => 0, 'fakelists' => 0, 'urllinks' => 0, 'capitals' => 0];
        $checks = [];
        if (trim($html) === '') {
            return ['issues' => $found, 'checks' => []];
        }
        $doc = new \DOMDocument();
        $errors = libxml_use_internal_errors(true);
        // LIBXML_NONET: nothing fetched from the network, as for the documents (document_check).
        $doc->loadHTML('<html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($errors);
        $xpath = new \DOMXPath($doc);
        $text = fn(\DOMNode $node): string => trim(preg_replace('/\s+/u', ' ', $node->textContent));

        // An image without alt; alt="" marks a decorative one (WCAG H67). The images of a link made only of images are
        // counted with their link (self::link_problem).
        foreach ($xpath->query('//img[not(@alt)]') as $img) {
            $link = $xpath->query('ancestor::a[@href][1]', $img)->item(0);
            if (!$link || self::link_problem($xpath, $link) !== 'imagelinks') {
                $found['images']++;
            }
        }
        // A table without any header, but a table of layout.
        foreach ($xpath->query('//table') as $table) {
            $role = strtolower(trim($table->getAttribute('role')));
            if (!in_array($role, ['presentation', 'none'], true) && !$xpath->query('.//th', $table)->length) {
                $found['tables']++;
            }
        }
        // A link made only of images, or without text, or whose short text is alone in its block.
        foreach ($xpath->query('//a[@href]') as $link) {
            $problem = self::link_problem($xpath, $link);
            if ($problem !== '') {
                $found[$problem]++;
            }
            // A video hosted elsewhere, which the media filter shows as a player.
            $href = trim($link->getAttribute('href'));
            if (preg_match(self::VIDEO_HOSTS, $href)) {
                $checks[] = self::media_check('captions', $href);
            }
        }
        // A text whose colour does not stand out enough from its background (WCAG 1.4.3, RGAA 3.2).
        $found['contrast'] = content_colours::low_contrast($xpath);
        // A text with colours: whether one carries a meaning that is not also said, only a person can tell (WCAG 1.4.1,
        // RGAA 3.1). Without colours, nothing to confirm.
        if (content_colours::uses_colour($xpath)) {
            $checks[] = ['key' => 'colour', 'kind' => 'colour', 'label' => ''];
        }
        // A passage in another language than the course, without its language marked (WCAG 3.1.2, RGAA 8.7): guessed,
        // so to confirm.
        $checks = array_merge($checks, content_language::passages($xpath, $language ?? self::$language ?? $CFG->lang));
        // A level of title skipped.
        $previous = 0;
        $headings = $xpath->query('//h1 | //h2 | //h3 | //h4 | //h5 | //h6');
        foreach ($headings as $heading) {
            $level = (int) substr($heading->nodeName, 1);
            if ($previous && $level > $previous + 1) {
                $found['headings']++;
            }
            $previous = $level;
        }
        // A title without text (WCAG 1.3.1, 2.4.6): a screen reader announces a title, and says nothing.
        foreach ($headings as $heading) {
            if ($text($heading) === '' && !$xpath->query('.//img[@alt and @alt != ""]', $heading)->length) {
                $found['emptyheadings']++;
            }
        }
        // A text that scrolls or blinks by itself, without a way to stop it (WCAG 2.2.2, RGAA 13.8).
        $found['moving'] = $xpath->query('//marquee | //blink')->length;
        // An order of the key Tab of its own (WCAG 2.4.3, RGAA 12.8): the page is no longer gone through in the order
        // it is read.
        $found['tabindex'] = $xpath->query('//*[@tabindex and number(@tabindex) > 0]')->length;
        // Two elements with the same id (WCAG 4.1.1): a label, a heading of a table or a link to a part of the page may
        // lead to the wrong one.
        $ids = array_count_values(array_map(fn($node) => $node->nodeValue, iterator_to_array($xpath->query('//@id'))));
        $found['duplicateids'] = count(array_filter($ids, fn($count) => $count > 1));
        // A list written by hand, lines that begin with a dash or a number (WCAG 1.3.1, RGAA 9.3): not said to be a list.
        $found['fakelists'] = self::fake_lists($xpath);
        // A text written in capitals: harder to read, the shape of the words lost, and spelt by some screen readers.
        $found['capitals'] = self::capitals($xpath);
        // A long text without any title (WCAG 1.3.1, RGAA 9.1): its sections cannot be reached one by one.
        $body = $xpath->query('//body')->item(0);
        if (!$headings->length && $body && count(preg_split('/\s+/u', $text($body), -1, PREG_SPLIT_NO_EMPTY)) >= self::LONG_TEXT) {
            $found['noheadings'] = 1;
        }
        // A frame without a title (WCAG 4.1.2, RGAA 2.1); a video hosted elsewhere in it.
        foreach ($xpath->query('//iframe') as $frame) {
            if (trim($frame->getAttribute('title')) === '') {
                $found['frames']++;
            }
            $src = trim($frame->getAttribute('src'));
            if (preg_match(self::VIDEO_HOSTS, $src)) {
                $checks[] = self::media_check('captions', $src);
            }
        }
        // A video without a track of subtitles (WCAG 1.2.2); an audio, whose transcript is to confirm.
        foreach ($xpath->query('//video') as $video) {
            if (!$xpath->query('.//track[@kind="captions" or @kind="subtitles"]', $video)->length) {
                $found['videos']++;
            }
        }
        foreach ($xpath->query('//audio') as $audio) {
            $source = $audio->getAttribute('src') ?: ($xpath->query('.//source/@src', $audio)->item(0)?->nodeValue ?? '');
            $checks[] = self::media_check('transcript', (string) $source);
        }
        return ['issues' => $found, 'checks' => $checks];
    }

    /**
     * The lists written by hand of a text (WCAG 1.3.1, RGAA 9.3): two lines or more, one after the other, that begin with
     * a dash, a bullet or a number, as paragraphs or as the lines of one paragraph apart by line breaks.
     *
     * @param \DOMXPath $xpath Document of the text.
     * @return int How many.
     */
    public static function fake_lists(\DOMXPath $xpath): int {
        $marked = fn(string $line): bool => (bool) preg_match(self::LIST_MARK, $line);
        $count = 0;
        // The lines of one paragraph.
        foreach ($xpath->query('//p[br]') as $paragraph) {
            $lines = [''];
            foreach ($paragraph->childNodes as $child) {
                if ($child->nodeName === 'br') {
                    $lines[] = '';
                } else {
                    $lines[count($lines) - 1] .= $child->textContent;
                }
            }
            $run = 0;
            foreach ($lines as $line) {
                $run = $marked($line) ? $run + 1 : 0;
                if ($run === 2) {
                    $count++;
                }
            }
        }
        // Paragraphs one after the other: counted at the first of two marked.
        $next = function (\DOMNode $node): ?\DOMNode {
            do {
                $node = $node->nextSibling;
            } while ($node && $node->nodeType === XML_TEXT_NODE && trim($node->textContent) === '');
            return $node;
        };
        $previous = null;
        foreach ($xpath->query('//p[not(br)]') as $paragraph) {
            $following = $next($paragraph);
            if (
                $marked($paragraph->textContent) && $following && $following->nodeName === 'p'
                    && $marked($following->textContent) && $previous !== $paragraph
            ) {
                $count++;
            }
            // The paragraphs of a list already counted.
            $previous = $marked($paragraph->textContent) ? $following : null;
        }
        return $count;
    }

    /**
     * The blocks of a text written in capitals, four words or more one after the other: harder to read, the shape of the
     * words lost, and some screen readers spell them. The acronyms, alone or two by two, are not.
     *
     * @param \DOMXPath $xpath Document of the text.
     * @return int How many blocks.
     */
    public static function capitals(\DOMXPath $xpath): int {
        $blocks = self::BLOCKS . ' or self::div';
        $count = 0;
        foreach ($xpath->query('//body//*[' . $blocks . '][not(.//*[' . $blocks . '])]') as $block) {
            if (self::shouts($block->textContent)) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Whether a text holds words in capitals, four or more one after the other (words of one letter, numbers and signs
     * between them do not count).
     *
     * @param string $text Text.
     * @return bool
     */
    public static function shouts(string $text): bool {
        $run = 0;
        foreach (preg_split('/[\s\x{00A0}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $letters = preg_replace('/\P{L}+/u', '', $word);
            if (\core_text::strlen($letters) < 2) {
                continue;
            }
            $upper = $letters === \core_text::strtoupper($letters) && $letters !== \core_text::strtolower($letters);
            $run = $upper ? $run + 1 : 0;
            if ($run >= self::CAPITAL_WORDS) {
                return true;
            }
        }
        return false;
    }

    /**
     * What is wrong with a link: « imagelinks » for a link made only of images without a text alternative (a screen
     * reader says « link », without where it leads; WCAG 2.4.4, RGAA 6.2), « links » for a link without text, or whose
     * short text is alone in its block (« click here »; WCAG 2.4.4, RGAA 6.1), « urllinks » for a long address as its
     * text, empty otherwise.
     *
     * @param \DOMXPath $xpath Document of the text.
     * @param \DOMElement $link Link.
     * @return string
     */
    public static function link_problem(\DOMXPath $xpath, \DOMElement $link): string {
        $text = fn(\DOMNode $node): string => trim(preg_replace('/\s+/u', ' ', $node->textContent));
        $described = $xpath->query('.//img[@alt and @alt != ""]', $link)->length;
        if (
            $xpath->query('.//img', $link)->length && $text($link) === '' && trim($link->getAttribute('aria-label')) === ''
                && !$described
        ) {
            return 'imagelinks';
        }
        $label = $link->getAttribute('aria-label') !== '' ? trim($link->getAttribute('aria-label')) : $text($link);
        $label = preg_replace('/[.…:!]+$/u', '', \core_text::strtolower($label));
        if ($label === '' && !$described) {
            return 'links';
        }
        $block = $xpath->query('ancestor::*[' . self::BLOCKS . '][1]', $link)->item(0);
        if (in_array($label, self::VAGUE_LINKS, true) && (!$block || $text($block) === $text($link))) {
            return 'links';
        }
        // A long address as the text of its link: right, but long to hear, sign by sign.
        $shown = $text($link);
        if (
            trim($link->getAttribute('aria-label')) === '' && \core_text::strlen($shown) > self::URL_TEXT
                && preg_match('~^(https?://|www\.)\S+$~i', $shown)
        ) {
            return 'urllinks';
        }
        return '';
    }

    /**
     * What to confirm of a video or an audio, with an address.
     *
     * @param string $kind captions or transcript.
     * @param string $address Address of the media.
     * @return array
     */
    protected static function media_check(string $kind, string $address): array {
        $label = rawurldecode((string) (parse_url($address, PHP_URL_HOST) ?: basename((string) parse_url($address, PHP_URL_PATH))));
        $label = preg_replace('/^www\./', '', $label);
        return ['key' => $kind . ':' . substr(sha1($address), 0, 16), 'kind' => $kind, 'label' => $label];
    }

    /**
     * Reads the texts of the activities: descriptions, contents of the pages, chapters of the books, pages of the
     * lessons, questions of the quizzes; and the quizzes and assignments with a time limit or a deadline.
     *
     * @param array $parts Parts.
     * @param \cm_info[] $cms Activities.
     */
    protected static function read_texts(array &$parts, array $cms): void {
        global $DB;
        $bymod = [];
        foreach ($cms as $cm) {
            $bymod[$cm->modname][(int) $cm->instance] = $cm;
        }
        foreach ($bymod as $modname => $instances) {
            // The module of another plugin may keep its activities in a table of another name: its record is then
            // missing, its description too, but its content is still asked of it.
            $records = $DB->get_manager()->table_exists($modname)
                ? $DB->get_records_list($modname, 'id', array_keys($instances)) : [];
            foreach ($instances as $instance => $cm) {
                $record = $records[$instance] ?? null;
                $part = &$parts['cm_' . $cm->id];
                if ($record && isset($record->intro)) {
                    self::add_html($part, (string) $record->intro, (int) ($record->introformat ?? FORMAT_HTML), [
                        'kind' => 'intro',
                        'name' => '',
                        'url' => (new \moodle_url('/course/modedit.php', ['update' => $cm->id]))->out(false),
                    ]);
                }
                // The texts the teachers write in the activity, where the module keeps them (content_sources).
                foreach (content_sources::texts($cm, $record) as $text) {
                    self::add_html($part, $text['text'], $text['format'], [
                        'kind' => $text['kind'],
                        'name' => $text['name'],
                        'url' => $text['url'],
                    ]);
                }
                // What Épure cannot read: the content of a package or an external tool, the content of a module of
                // another plugin that does not give it. A point to confirm by a person.
                $coverage = content_sources::coverage($modname);
                if (in_array($coverage, ['external', 'unread', 'visual'], true)) {
                    $part['checks'][] = ['key' => $coverage, 'kind' => $coverage, 'label' => (string) $cm->name];
                }
                if (!$record) {
                    unset($part);
                    continue;
                }
                switch ($modname) {
                    case 'assign':
                        if (!empty($record->duedate) || !empty($record->cutoffdate)) {
                            $part['checks'][] = ['key' => 'deadlines', 'kind' => 'deadlines', 'label' => ''];
                        }
                        break;
                    case 'quiz':
                        if (!empty($record->timelimit) || !empty($record->timeclose)) {
                            $part['checks'][] = ['key' => 'deadlines', 'kind' => 'deadlines', 'label' => ''];
                        }
                        foreach (self::quiz_questions($record, $cm) as $question) {
                            self::add_html($part, (string) $question->questiontext, (int) $question->questiontextformat, [
                                'kind' => 'question',
                                'name' => format_string((string) ($question->name ?? '')),
                                'url' => (new \moodle_url('/question/bank/editquestion/question.php', [
                                    'id' => $question->questionid ?? $question->id,
                                    'cmid' => $cm->id,
                                ]))->out(false),
                            ]);
                        }
                        break;
                    case 'book':
                        $chapters = $DB->get_records(
                            'book_chapters',
                            ['bookid' => $record->id],
                            'pagenum',
                            'id, title, content, contentformat'
                        );
                        foreach ($chapters as $chapter) {
                            self::add_html($part, (string) $chapter->content, (int) $chapter->contentformat, [
                                'kind' => 'chapter',
                                'name' => format_string($chapter->title),
                                'url' => (new \moodle_url('/mod/book/edit.php', ['cmid' => $cm->id,
                                    'id' => $chapter->id]))->out(false),
                            ]);
                        }
                        break;
                    case 'lesson':
                        $pages = $DB->get_records(
                            'lesson_pages',
                            ['lessonid' => $record->id],
                            '',
                            'id, title, contents, contentsformat'
                        );
                        foreach ($pages as $page) {
                            self::add_html($part, (string) $page->contents, (int) $page->contentsformat, [
                                'kind' => 'lessonpage',
                                'name' => format_string($page->title),
                                'url' => (new \moodle_url('/mod/lesson/editpage.php', ['id' => $cm->id, 'pageid' => $page->id,
                                    'edit' => 1]))->out(false),
                            ]);
                        }
                        break;
                }
                // The instructions of an activity where the learners act (hand in, answer, take part): whether they say
                // what to do, how and by when, only a person can tell. Asked where the activity gives some. An
                // assignment or a workshop without any (description, instructions of the activity or for the
                // submissions, files given with them) does not say what to hand in: a mistake.
                $field = self::INSTRUCTIONS_FIELDS[$modname] ?? null;
                $given = (string) ($record->intro ?? '') . ' ' . ($field ? (string) ($record->$field ?? '') : '');
                $instructions = trim(html_to_text($given, 0, false));
                if ($field && $instructions === '' && !self::instruction_files($cm)) {
                    self::add_issue($part, 'noinstructions');
                } else if (in_array($modname, self::INSTRUCTED, true) && ($instructions !== '' || $field)) {
                    $part['checks'][] = ['key' => 'instructions', 'kind' => 'instructions', 'label' => ''];
                }
                unset($part);
            }
        }
    }

    /**
     * The questions of a quiz, with their text.
     *
     * @param \stdClass $quiz Quiz.
     * @param \cm_info $cm Its activity.
     * @return \stdClass[]
     */
    protected static function quiz_questions(\stdClass $quiz, \cm_info $cm): array {
        if (!class_exists(\mod_quiz\question\bank\qbank_helper::class)) {
            return [];
        }
        try {
            $slots = \mod_quiz\question\bank\qbank_helper::get_question_structure($quiz->id, \context_module::instance($cm->id));
        } catch (\Throwable $e) {
            // Expected: a quiz whose questions are missing (a question bank deleted); its other parts are still read.
            debugging($e->getMessage(), DEBUG_DEVELOPER);
            return [];
        }
        return array_filter($slots, fn($slot) => isset($slot->questiontext));
    }

    /**
     * Reads the names of the activities: a name that says nothing, a name that two activities share.
     *
     * @param array $parts Parts.
     * @param \cm_info[] $cms Activities.
     */
    protected static function read_names(array &$parts, array $cms): void {
        $names = [];
        foreach ($cms as $cm) {
            // An activity shown in the page only (a text and media area) has no name of its own.
            if (!$cm->has_view() && plugin_supports('mod', $cm->modname, FEATURE_NO_VIEW_LINK, false)) {
                continue;
            }
            $name = trim(preg_replace('/[\s\p{P}]+/u', ' ', \core_text::strtolower(strip_tags($cm->name))));
            if (preg_match(self::VAGUE_NAME, $name)) {
                self::add_issue($parts['cm_' . $cm->id], 'name');
            }
            $names[$name][] = (int) $cm->id;
        }
        foreach ($names as $name => $ids) {
            if ($name !== '' && count($ids) > 1) {
                foreach ($ids as $id) {
                    self::add_issue($parts['cm_' . $id], 'duplicate');
                }
            }
        }
    }

    /**
     * Reads the names of the sections, titles of the course page, of its index and of the progress (WCAG 2.4.6, RGAA
     * 9.1): a section without a name of its own (« New section », « Topic 2 »), whose name says nothing (« Part 3 »),
     * or that another section shares. Not the first section, nor an empty section, nor the sections of the weekly formats
     * named by their dates, nor the subsections (activities, whose names are read with theirs).
     *
     * @param array $parts Parts.
     * @param \stdClass $course Course.
     * @param \course_modinfo $modinfo Activities and sections.
     */
    protected static function read_section_names(array &$parts, \stdClass $course, \course_modinfo $modinfo): void {
        $dates = in_array($course->format, ['weeks'], true);
        $names = [];
        foreach ($modinfo->get_section_info_all() as $section) {
            if ((int) $section->section === 0 || !empty($section->component) || !isset($parts['section_' . $section->id])) {
                continue;
            }
            // An empty section, which holds neither an activity nor a presentation, says nothing to read.
            if (empty($modinfo->sections[$section->section]) && trim(strip_tags((string) $section->summary)) === '') {
                continue;
            }
            $raw = trim((string) $section->name);
            if ($raw === '') {
                if (!$dates) {
                    self::add_issue($parts['section_' . $section->id], 'sectionname');
                }
                continue;
            }
            $name = trim(preg_replace('/[\s\p{P}]+/u', ' ', \core_text::strtolower(strip_tags($raw))));
            if (preg_match(self::VAGUE_SECTION, $name)) {
                self::add_issue($parts['section_' . $section->id], 'sectionname');
            }
            $names[$name][] = 'section_' . $section->id;
        }
        foreach ($names as $name => $keys) {
            if ($name !== '' && count($keys) > 1) {
                foreach ($keys as $key) {
                    if (empty($parts[$key]['issues']['sectionname'])) {
                        self::add_issue($parts[$key], 'sectionname');
                    }
                }
            }
        }
    }

    /**
     * Reads the files that the teachers give in the course: PDF files without structure; documents of an office suite,
     * videos without a file of subtitles beside them, audios, to confirm.
     *
     * @param array $parts Parts.
     * @param \cm_info[] $cms Activities.
     * @param \context_course $coursecontext Context of the course.
     * @param array $sectionparts Keys of the parts of the sections, by id.
     */
    protected static function read_files(array &$parts, array $cms, \context_course $coursecontext, array $sectionparts): void {
        global $DB;
        $bycontext = [(int) $coursecontext->id => null];
        foreach ($cms as $cm) {
            $bycontext[(int) $cm->context->id] = 'cm_' . $cm->id;
        }
        [$insql, $params] = $DB->get_in_or_equal(array_keys($bycontext), SQL_PARAMS_NAMED);
        // The files of the teachers only: never those of the learners (posts, submissions, entries), nor the files of
        // the packages unzipped (SCORM, IMS).
        $files = $DB->get_records_sql(
            "SELECT id, contextid, component, filearea, itemid, filepath, filename, mimetype, contenthash, filesize
               FROM {files}
              WHERE contextid $insql AND filename <> '.'
                    AND ((component = 'course' AND filearea IN ('summary', 'section'))
                         OR (component LIKE 'mod\\_%' AND filearea IN ('intro', 'introattachment'))
                         OR (component IN ('mod_page', 'mod_resource', 'mod_folder') AND filearea = 'content')
                         OR (component = 'mod_book' AND filearea = 'chapter')
                         OR (component = 'mod_lesson' AND filearea = 'page_contents'))
           ORDER BY filepath, filename",
            $params
        );
        // The files of subtitles, by place: a video beside one has them.
        $subtitles = [];
        foreach ($files as $file) {
            if (preg_match('/\.(vtt|srt)$/i', $file->filename)) {
                $subtitles[self::place($file)] = true;
            }
        }
        $fs = get_file_storage();
        foreach ($files as $file) {
            if ($file->component === 'course') {
                $key = $file->filearea === 'section' ? ($sectionparts[(int) $file->itemid] ?? null) : 'course';
            } else {
                $key = $bycontext[(int) $file->contextid] ?? null;
            }
            if ($key === null || !isset($parts[$key])) {
                continue;
            }
            $mimetype = (string) $file->mimetype;
            $check = ['key' => '', 'kind' => '', 'label' => $file->filename];
            // What the documents and the PDF files hold, given file by file, with a link to change where they are.
            $found = [];
            if ($mimetype === 'application/pdf') {
                $stored = $fs->get_file_by_id($file->id);
                $tagged = self::pdf_tagged($stored);
                if ($tagged === false) {
                    $found['pdf'] = 1;
                } else if ($tagged === null) {
                    $check['kind'] = 'pdf';
                }
                $found += $stored ? (document_check::check($stored) ?? []) : [];
            } else if (self::is_document($mimetype)) {
                $check['kind'] = 'document';
                $stored = document_check::kind($mimetype) ? $fs->get_file_by_id($file->id) : false;
                $found = $stored ? (document_check::check($stored) ?? []) : [];
            }
            // The passages of a document in another language than the one marked on them: guessed, so to confirm, by its
            // content (the file replaced by another is to confirm again).
            if (!empty($found['doclang'])) {
                $parts[$key]['checks'][] = ['key' => 'doclang:' . substr($file->contenthash, 0, 16), 'kind' => 'doclang',
                    'label' => $file->filename];
            }
            unset($found['doclang']);
            $found = array_filter($found);
            foreach ($found as $issue => $count) {
                self::add_issue($parts[$key], $issue, $count);
            }
            if ($found) {
                $parts[$key]['places'][] = ['kind' => 'file', 'name' => $file->filename, 'issues' => $found,
                    'url' => self::edit_url($parts[$key], $coursecontext)];
            } else if (str_starts_with($mimetype, 'video/') && empty($subtitles[self::place($file)])) {
                $check['kind'] = 'captions';
            } else if (str_starts_with($mimetype, 'audio/')) {
                $check['kind'] = 'transcript';
            }
            if ($check['kind'] !== '') {
                // By content: the file replaced by another is to confirm again.
                $check['key'] = $check['kind'] . ':' . substr($file->contenthash, 0, 16);
                $parts[$key]['checks'][] = $check;
            }
        }
    }

    /**
     * Address to change a part of the course: the settings of the course, of a section or of an activity.
     *
     * @param array $part Part.
     * @param \context_course $coursecontext Context of the course.
     * @return string
     */
    protected static function edit_url(array $part, \context_course $coursecontext): string {
        $url = match ($part['type']) {
            'cm' => new \moodle_url('/course/modedit.php', ['update' => $part['id']]),
            'section' => new \moodle_url('/course/editsection.php', ['id' => $part['id']]),
            default => new \moodle_url('/course/edit.php', ['id' => $coursecontext->instanceid]),
        };
        return $url->out(false);
    }

    /**
     * Place of a file: its area and its folder, with the files beside it.
     *
     * @param \stdClass $file Record of the file.
     * @return string
     */
    protected static function place(\stdClass $file): string {
        return implode('/', [$file->contextid, $file->component, $file->filearea, $file->itemid, $file->filepath]);
    }

    /**
     * Whether a type of file is a document of an office suite (Word, PowerPoint, Excel, LibreOffice…).
     *
     * @param string $mimetype Type.
     * @return bool
     */
    public static function is_document(string $mimetype): bool {
        return in_array($mimetype, ['application/msword', 'application/vnd.ms-powerpoint', 'application/vnd.ms-excel',
                'application/rtf', 'text/rtf'], true)
            || str_starts_with($mimetype, 'application/vnd.openxmlformats-officedocument.')
            || str_starts_with($mimetype, 'application/vnd.oasis.opendocument.')
            // With macros (.docm, .xlsm, .pptm) and their templates.
            || (bool) preg_match('~^application/vnd\.ms-(word|excel|powerpoint)\.~', $mimetype);
    }

    /**
     * Whether a PDF file has a structure (tagged), that a screen reader reads: kept by content.
     *
     * @param \stored_file|false $file File.
     * @return bool|null Null when it cannot be read: protected by a password, or too large.
     */
    public static function pdf_tagged($file): ?bool {
        if (!$file) {
            return null;
        }
        $cache = \cache::make('local_epurea11y', 'pdftagged');
        $known = $cache->get($file->get_contenthash());
        if ($known !== false) {
            return $known === 'unknown' ? null : $known === 'tagged';
        }
        $tagged = $file->get_filesize() > self::PDF_MAX_SIZE ? null : self::pdf_content_tagged($file->get_content());
        $cache->set($file->get_contenthash(), $tagged === null ? 'unknown' : ($tagged ? 'tagged' : 'untagged'));
        return $tagged;
    }

    /**
     * Whether the content of a PDF file has a structure: a root of the tree of its tags (StructTreeRoot), written
     * plainly or in a compressed stream of objects.
     *
     * @param string $pdf Content of the file.
     * @return bool|null Null when it cannot be read.
     */
    public static function pdf_content_tagged(string $pdf): ?bool {
        if (!str_starts_with(ltrim(substr($pdf, 0, 1024)), '%PDF-')) {
            return null;
        }
        if (str_contains($pdf, '/StructTreeRoot')) {
            return true;
        }
        // Encrypted: its streams cannot be read.
        if (preg_match('~/Encrypt[\s/<\d]~', $pdf)) {
            return null;
        }
        $budget = document_check::MAX_STREAM;
        $offset = 0;
        while (($position = strpos($pdf, '/ObjStm', $offset)) !== false) {
            $offset = $position + 7;
            if (!preg_match('~stream\r?\n~', $pdf, $match, PREG_OFFSET_CAPTURE, $offset)) {
                break;
            }
            $start = $match[0][1] + strlen($match[0][0]);
            $end = strpos($pdf, 'endstream', $start);
            if ($end === false) {
                break;
            }
            $offset = $end;
            // Uncompressed at most to what is left of the budget: a small stream can unfold into gigabytes.
            $objects = $budget > 0 ? @gzuncompress(substr($pdf, $start, $end - $start), $budget) : false;
            if ($objects !== false) {
                if (str_contains($objects, '/StructTreeRoot')) {
                    return true;
                }
                $budget -= strlen($objects);
            }
        }
        return false;
    }

    /**
     * Reads the H5P contents of the activities H5P of Moodle and of the plugin H5P (mod_hvp), as the SCORM packages:
     * from their package when Moodle has not deployed it yet (shown once), else from what Moodle deployed.
     *
     * @param array $parts Parts.
     * @param \cm_info[] $cms Activities.
     */
    protected static function read_h5p(array &$parts, array $cms): void {
        global $DB;
        $dbman = $DB->get_manager();
        $fs = get_file_storage();
        foreach ($cms as $cm) {
            $key = 'cm_' . $cm->id;
            if (!isset($parts[$key]) || !in_array($cm->modname, ['h5pactivity', 'hvp'], true)) {
                continue;
            }
            $content = null;
            $library = '';
            try {
                if ($cm->modname === 'h5pactivity') {
                    $files = $fs->get_area_files($cm->context->id, 'mod_h5pactivity', 'package', 0, 'id', false);
                    $file = reset($files);
                    if (!$file) {
                        continue;
                    }
                    $record = $dbman->table_exists('h5p') ? $DB->get_record_sql(
                        "SELECT h.jsoncontent, l.machinename
                           FROM {h5p} h
                      LEFT JOIN {h5p_libraries} l ON l.id = h.mainlibraryid
                          WHERE h.pathnamehash = ?",
                        [$file->get_pathnamehash()],
                        IGNORE_MULTIPLE
                    ) : null;
                    [$content, $library] = $record ? [json_decode((string) $record->jsoncontent, true),
                        (string) $record->machinename] : self::h5p_package($file);
                } else if ($dbman->table_exists('hvp')) {
                    $record = $DB->get_record_sql(
                        "SELECT h.json_content, l.machine_name
                           FROM {hvp} h
                      LEFT JOIN {hvp_libraries} l ON l.id = h.main_library_id
                          WHERE h.id = ?",
                        [$cm->instance]
                    );
                    if ($record) {
                        [$content, $library] = [json_decode((string) $record->json_content, true), (string) $record->machine_name];
                    }
                }
            } catch (\dml_exception $e) {
                // A version of the plugin H5P whose tables differ: nothing read.
                $content = null;
            }
            if (is_array($content)) {
                self::read_h5p_content($parts[$key], $content, $library, (string) $cm->name);
            }
        }
    }

    /**
     * The parameters and the main type of an H5P package, read in its file (content/content.json, h5p.json).
     *
     * @param \stored_file $file Package.
     * @return array Parameters (or null), machine name of the main library.
     */
    protected static function h5p_package(\stored_file $file): array {
        if ($file->get_filesize() > self::PDF_MAX_SIZE || !class_exists('ZipArchive')) {
            return [null, ''];
        }
        $path = $file->copy_content_to_temp('local_epurea11y', 'h5p_');
        $content = null;
        $library = '';
        $zip = new \ZipArchive();
        if ($path && $zip->open($path) === true) {
            $content = json_decode((string) $zip->getFromName('content/content.json'), true);
            $main = json_decode((string) $zip->getFromName('h5p.json'), true);
            $library = (string) ($main['mainLibrary'] ?? '');
            $zip->close();
        }
        if ($path) {
            @unlink($path);
        }
        return [is_array($content) ? $content : null, $library];
    }

    /**
     * Reads the packages of the activities SCORM and IMS content package ({@see scorm_check}): the mistakes found in
     * them, and the point to confirm named after their authoring tool, with the advice that goes with it (same key as
     * before: a point already confirmed stays so).
     *
     * @param array $parts Parts.
     * @param \cm_info[] $cms Activities.
     */
    protected static function read_scorm(array &$parts, array $cms): void {
        foreach ($cms as $cm) {
            if (!in_array($cm->modname, ['scorm', 'imscp'], true) || !isset($parts['cm_' . $cm->id])) {
                continue;
            }
            $files = scorm_check::files($cm->context, 'mod_' . $cm->modname);
            if (!$files) {
                continue;
            }
            $package = scorm_check::read($files);
            $part = &$parts['cm_' . $cm->id];
            foreach ($package['issues'] as $issue => $count) {
                self::add_issue($part, $issue, $count);
            }
            foreach ($package['checks'] as $check) {
                $part['checks'][] = $check;
            }
            if ($package['tool'] !== 'unknown') {
                $part['checks'][] = ['key' => 'external', 'kind' => 'scorm_' . $package['tool'], 'label' => (string) $cm->name];
            }
            unset($part);
        }
    }

    /** @var string[] Types of H5P contents that some learners cannot use, by their nature: to find a place on an image
     * with the pointer, to speak, a timeline drawn by a library that is not accessible. Their machine names. */
    public const H5P_HARD = ['H5P.ImageHotspotQuestion', 'H5P.ImageMultipleHotspotQuestion', 'H5P.SpeakTheWords',
        'H5P.SpeakTheWordsSet', 'H5P.Timeline'];

    /** @var string[] The videos of H5P hosted with the content, whose subtitles Épure can read. */
    protected const H5P_VIDEOS = ['video/mp4', 'video/webm', 'video/ogg'];

    /**
     * Reads the parameters of an H5P content, at all depths: the images without a text alternative (but the decorative
     * ones); the videos given with the content without subtitles (a mistake), those hosted elsewhere (to confirm); the
     * sounds, whose transcript is to confirm; its texts, read as the texts of the course (vague links, tables, texts
     * that move, colours, long addresses); a type of content that some learners cannot use, to confirm.
     *
     * @param array $part Part of the activity.
     * @param array $content Parameters.
     * @param string $library Machine name of its main type (H5P.InteractiveVideo…), empty when unknown.
     * @param string $name Name of the activity.
     */
    public static function read_h5p_content(array &$part, array $content, string $library = '', string $name = ''): void {
        $html = '';
        $walk = function (array $node) use (&$walk, &$part, &$html): void {
            $mime = (string) ($node['file']['mime'] ?? '');
            if (str_starts_with($mime, 'image/') && trim((string) ($node['alt'] ?? '')) === '' && empty($node['decorative'])) {
                self::add_issue($part, 'h5pimages');
            }
            $media = array_filter(array_merge((array) ($node['files'] ?? []), (array) ($node['sources'] ?? [])), 'is_array');
            foreach ($media as $file) {
                $mime = (string) ($file['mime'] ?? '');
                $path = (string) ($file['path'] ?? '');
                if (str_starts_with($mime, 'video/')) {
                    $tracks = array_filter((array) ($node['textTracks']['videoTrack'] ?? []), fn($track) => is_array($track)
                        && !empty($track['track']['path']));
                    if ($tracks) {
                        break;
                    }
                    if (in_array($mime, self::H5P_VIDEOS, true) && !preg_match('~^https?://~i', $path)) {
                        self::add_issue($part, 'h5pvideos');
                    } else {
                        $part['checks'][] = self::media_check('captions', $path) + ['h5p' => true];
                    }
                    break;
                }
                if (str_starts_with($mime, 'audio/')) {
                    $part['checks'][] = self::media_check('transcript', $path);
                    break;
                }
            }
            foreach ($node as $value) {
                if (is_array($value)) {
                    $walk($value);
                } else if (is_string($value) && $value !== strip_tags($value)) {
                    $html .= $value . "\n";
                }
            }
        };
        $walk($content);
        if ($html !== '') {
            $found = self::check_html($html)['issues'];
            $count = 0;
            foreach (['links', 'tables', 'moving', 'contrast', 'urllinks'] as $issue) {
                $count += (int) ($found[$issue] ?? 0);
            }
            self::add_issue($part, 'h5ptexts', $count);
        }
        if (in_array($library, self::H5P_HARD, true)) {
            $part['checks'][] = ['key' => 'h5ptype', 'kind' => 'h5p_hard', 'label' => $name];
        }
    }

    /**
     * The confirmations of a course, by part and key: who and when.
     *
     * @param int $courseid Course.
     * @return array By « cmid|key ».
     */
    public static function confirmations(int $courseid): array {
        global $DB;
        $confirmations = [];
        foreach ($DB->get_records(self::TABLE, ['courseid' => $courseid]) as $record) {
            $confirmations[$record->cmid . '|' . $record->checkkey] = $record;
        }
        return $confirmations;
    }

    /**
     * The id of the activity a confirmation of a part belongs to: 0 for the course and its sections.
     *
     * @param array $part Part.
     * @return int
     */
    protected static function cmid(array $part): int {
        return $part['type'] === 'cm' ? (int) $part['id'] : 0;
    }

    /**
     * Figures of a course: points to fix, points to confirm, parts with nothing left, parts; and the same for each
     * activity.
     *
     * @param array $parts Parts, as {@see analyse()}.
     * @param array $confirmations Confirmations, as {@see confirmations()}.
     * @return array issues, toconfirm, done, total, cms (by id: issues, toconfirm).
     */
    public static function figures(array $parts, array $confirmations): array {
        $figures = ['issues' => 0, 'toconfirm' => 0, 'done' => 0, 'total' => 0, 'cms' => [],
            'levels' => array_fill_keys(array_keys(self::WEIGHTS), 0), 'score' => 100];
        $scores = [];
        foreach ($parts as $part) {
            $issues = array_sum($part['issues']);
            $toconfirm = 0;
            foreach ($part['checks'] as $check) {
                if (!isset($confirmations[self::cmid($part) . '|' . $check['key']])) {
                    $toconfirm++;
                }
            }
            // A section without a summary has nothing to read: it is not counted.
            if ($part['type'] === 'section' && !$issues && !$part['checks']) {
                continue;
            }
            $figures['issues'] += $issues;
            $figures['toconfirm'] += $toconfirm;
            $figures['total']++;
            $figures['done'] += ($issues + $toconfirm) ? 0 : 1;
            foreach (array_filter($part['issues']) as $issue => $count) {
                $figures['levels'][self::severity($issue)] += $count;
            }
            $scores[] = self::score($part);
            if ($part['type'] === 'cm') {
                $figures['cms'][(int) $part['id']] = ['issues' => $issues, 'toconfirm' => $toconfirm,
                    'level' => self::level($part)];
            }
        }
        // The score of the course: the average of its parts, as each learner meets them one by one. Rounded down: 100 %
        // only when no part has a mistake left (44 parts at 100 and one at 85 make 99, not 100).
        $figures['score'] = $scores ? intdiv(array_sum($scores), count($scores)) : 100;
        return $figures;
    }

    /**
     * The severity of a mistake.
     *
     * @param string $issue Mistake, of self::ISSUES.
     * @return string blocking, serious or minor.
     */
    public static function severity(string $issue): string {
        return self::SEVERITIES[$issue] ?? 'serious';
    }

    /**
     * The worst severity of the mistakes of a part.
     *
     * @param array $part Part.
     * @return string blocking, serious, minor, or empty without mistakes.
     */
    public static function level(array $part): string {
        $levels = array_map([self::class, 'severity'], array_keys(array_filter($part['issues'])));
        foreach (array_keys(self::WEIGHTS) as $level) {
            if (in_array($level, $levels, true)) {
                return $level;
            }
        }
        return '';
    }

    /**
     * The score of a part, out of 100: each kind of mistake takes off the weight of its severity, once.
     *
     * @param array $part Part.
     * @return int
     */
    public static function score(array $part): int {
        $score = 100;
        foreach (array_keys(array_filter($part['issues'])) as $issue) {
            $score -= self::WEIGHTS[self::severity($issue)];
        }
        return max(0, $score);
    }

    /**
     * Saves the confirmations of a form of the guide: each box checked is confirmed by the user, each box shown
     * checked and now unchecked is no longer; the others, confirmed by another teacher meanwhile, stay.
     *
     * @param \stdClass $course Course.
     * @param int $userid User who confirms.
     * @param string[] $checked Boxes checked, as « cmid|key ».
     * @param string[] $shown Boxes that were checked when the form was shown.
     */
    public static function save(\stdClass $course, int $userid, array $checked, array $shown): void {
        global $DB;
        $valid = [];
        foreach (self::analyse($course) as $part) {
            foreach ($part['checks'] as $check) {
                $valid[self::cmid($part) . '|' . $check['key']] = [self::cmid($part), $check['key']];
            }
        }
        $confirmations = self::confirmations((int) $course->id);
        $checked = array_flip($checked);
        foreach ($valid as $id => [$cmid, $key]) {
            if (isset($checked[$id]) && !isset($confirmations[$id])) {
                $DB->insert_record(self::TABLE, ['courseid' => $course->id, 'cmid' => $cmid, 'checkkey' => $key,
                    'userid' => $userid, 'timecreated' => time()]);
            } else if (!isset($checked[$id]) && isset($confirmations[$id]) && in_array($id, $shown, true)) {
                $DB->delete_records(self::TABLE, ['id' => $confirmations[$id]->id]);
            }
        }
    }

    /**
     * Context of the template local_epurea11y/course_accessibility.
     *
     * @param \stdClass $course Course.
     * @param \renderer_base $output Renderer.
     * @return array
     */
    public static function export(\stdClass $course, \renderer_base $output): array {
        global $DB;
        $canconfirm = self::can_confirm(\context_course::instance($course->id));
        $parts = self::analyse($course);
        $confirmations = self::confirmations((int) $course->id);
        $figures = self::figures($parts, $confirmations);
        $modinfo = get_fast_modinfo($course, -1);
        $context = \context_course::instance($course->id);
        $format = course_get_format($course);
        $users = [];
        $userids = array_unique(array_map(fn($record) => (int) $record->userid, $confirmations));
        if ($userids) {
            $fields = 'id, ' . implode(', ', \core_user\fields::get_name_fields());
            $users = $DB->get_records_list('user', 'id', $userids, '', $fields);
        }

        $sections = [];
        $current = null;
        foreach ($parts as $part) {
            if ($part['type'] !== 'cm') {
                if ($part['type'] === 'section') {
                    $section = $modinfo->get_section_info_by_id($part['id']);
                    if (!$section) {
                        continue;
                    }
                    $current = count($sections);
                    $sections[$current] = [
                        'name' => $format->get_section_name($section),
                        'id' => 'epure-a11y-section-' . $section->id,
                        'parts' => [],
                    ];
                    if (!array_sum($part['issues']) && !$part['checks']) {
                        continue;
                    }
                    $name = get_string('courseaccessibility_sectionsummary', 'local_epurea11y');
                    $edit = new \moodle_url('/course/editsection.php', ['id' => $section->id]);
                } else {
                    $current = count($sections);
                    $sections[$current] = [
                        'name' => get_string('courseaccessibility_course', 'local_epurea11y'),
                        'id' => 'epure-a11y-course',
                        'parts' => [],
                    ];
                    $name = format_string($course->fullname, true, ['context' => $context]);
                    $edit = new \moodle_url('/course/edit.php', ['id' => $course->id]);
                }
                $exported = self::with_fixes(self::with_images(self::export_part(
                    $part,
                    $name,
                    '',
                    '',
                    [$edit],
                    $confirmations,
                    $users,
                    $output
                ), $part, $course), $part, $course);
                $sections[$current]['parts'][] = isset($section) && $part['type'] === 'section'
                    ? self::with_section_rename($exported, $part, $section, $sections[$current]['name'], $course)
                    : $exported + ['hasrename' => false];
                continue;
            }
            $cm = $modinfo->get_cm($part['id']);
            $links = [new \moodle_url('/course/modedit.php', ['update' => $cm->id])];
            $content = ['quiz' => '/mod/quiz/edit.php', 'book' => '/mod/book/view.php', 'lesson' => '/mod/lesson/edit.php'];
            if (isset($content[$cm->modname])) {
                $links[] = new \moodle_url($content[$cm->modname], [$cm->modname === 'quiz' ? 'cmid' : 'id' => $cm->id]);
            }
            $exported = self::export_part(
                $part,
                $cm->get_formatted_name(),
                $cm->get_icon_url()->out(false),
                get_string('modulename', $cm->modname),
                $links,
                $confirmations,
                $users,
                $output,
                $cm
            );
            $exported = self::with_fixes(self::with_images($exported, $part, $course), $part, $course);
            $exported = self::with_rename($exported, $part, $cm, $sections[$current]['name']);
            $sections[$current]['parts'][] = self::with_instructions($exported, $part, $cm);
        }
        $sections = array_values(array_filter($sections, fn($section) => $section['parts']));
        $hasimages = false;
        // To fix first: the parts with a mistake that blocks some learners, those corrected on this page before those
        // to change elsewhere.
        $first = [];
        foreach ($sections as $section) {
            foreach ($section['parts'] as $exported) {
                $here = $exported['hasaltimages'] || $exported['hasfixes'] || !empty($exported['hasrename'])
                    || !empty($exported['haswrite']);
                $hasimages = $hasimages || $here;
                if ($exported['level'] === 'blocking') {
                    $first[] = ['name' => $exported['name'], 'section' => $section['name'], 'url' => '#' . $exported['id'],
                        'here' => $here];
                }
            }
        }
        usort($first, fn($a, $b) => $b['here'] <=> $a['here']);
        // The filter of the page: all the parts, those with a mistake of a severity, or with points to confirm.
        $filters = [];
        foreach (['', 'blocking', 'serious', 'minor', 'toconfirm'] as $value) {
            $filters[] = ['value' => $value, 'checked' => $value === '',
                'label' => get_string('courseaccessibility_filter_' . ($value ?: 'all'), 'local_epurea11y')];
        }
        $levels = [];
        foreach ($figures['levels'] as $level => $count) {
            $levels[] = ['level' => $level, 'count' => $count,
                'text' => get_string('courseaccessibility_levelcount_' . $level, 'local_epurea11y', $count)];
        }

        return [
            'reporttitle' => get_string('courseaccessibility_report', 'local_epurea11y', (object) [
                'course' => format_string($course->fullname, true, ['context' => $context]),
                'date' => userdate(time(), get_string('strftimedatefullshort', 'core_langconfig')),
            ]),
            'action' => self::url((int) $course->id)->out(false),
            // The report as a file, in the formats of Moodle.
            'download' => $output->download_dataformat_selector(
                get_string('courseaccessibility_download', 'local_epurea11y'),
                self::url((int) $course->id)->out_omit_querystring(),
                'download',
                ['id' => $course->id]
            ),
            'sesskey' => sesskey(),
            'courseurl' => course_get_url($course)->out(false),
            'checklisturl' => (new \moodle_url('/local/epurea11y/checklist.php', ['course' => $course->id]))->out(false),
            'summary' => self::summary_text($figures),
            'done' => get_string('courseaccessibility_done', 'local_epurea11y', (object) ['done' => $figures['done'],
                'total' => $figures['total']]),
            'percent' => $figures['total'] ? (int) round(100 * $figures['done'] / $figures['total']) : 100,
            'score' => $figures['score'],
            'scoretext' => get_string('courseaccessibility_score', 'local_epurea11y', $figures['score']),
            'levels' => $levels,
            'first' => array_slice($first, 0, 10),
            'hasfirst' => (bool) $first,
            'morefirst' => count($first) > 10,
            'hasfilter' => (bool) $sections,
            'filters' => $filters,
            'filtershown' => get_string('courseaccessibility_filter_shown', 'local_epurea11y', '{$a}'),
            'hastoconfirm' => $figures['toconfirm'] > 0 || array_filter($confirmations),
            'sections' => $sections,
            // The button to save: points to confirm, images, frames, links or tables to correct, activities to rename here.
            'hasform' => ($canconfirm && ($figures['toconfirm'] > 0 || array_filter($confirmations))) || $hasimages,
            // Who may not confirm sees the points to confirm, and who confirmed them, without the boxes.
            'canconfirm' => $canconfirm,
            // The button says « Save changes » when the page corrects something, « Save the confirmations » else.
            'savelabel' => get_string('courseaccessibility_save' . ($hasimages ? '' : 'confirmations'), 'local_epurea11y'),
        ];
    }

    /**
     * The report of the course as a file (CSV, Excel, ODS, PDF, HTML: the formats of Moodle), one row by part of the
     * course: its section, its name, its type, its state, what to fix, where, what to confirm and what is confirmed.
     * For a file of an audit, or the dossier of a quality approach.
     *
     * @param \stdClass $course Course.
     * @param string $dataformat Format, a plugin dataformat_*.
     * @param \renderer_base $output Renderer.
     */
    public static function download(\stdClass $course, string $dataformat, \renderer_base $output): void {
        $report = self::export($course, $output);
        $columns = [];
        foreach (['section', 'part', 'type', 'state', 'tofix', 'places', 'toconfirm', 'confirmed'] as $column) {
            $columns[$column] = get_string('courseaccessibility_col_' . $column, 'local_epurea11y');
        }
        $rows = [];
        foreach ($report['sections'] as $section) {
            foreach ($section['parts'] as $part) {
                $places = array_map(fn($place) => $place['label'] . html_entity_decode(strip_tags($place['sep']), ENT_QUOTES)
                    . $place['issues'], $part['places']);
                $toconfirm = array_column(array_filter($part['checks'], fn($check) => !$check['checked']), 'label');
                $confirmed = array_map(
                    fn($check) => $check['label'] . ' (' . ($check['confirmed'] ?? '') . ')',
                    array_filter($part['checks'], fn($check) => $check['checked'])
                );
                $plain = fn(string $text) => html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $rows[] = array_map($plain, [
                    'section' => $section['name'],
                    'part' => $part['name'],
                    'type' => $part['type'],
                    'state' => $part['state']['text'],
                    'tofix' => implode("\n", array_map(
                        fn($issue) => '[' . $issue['levellabel'] . '] ' . $issue['text'],
                        $part['issues']
                    )),
                    'places' => implode("\n", $places),
                    'toconfirm' => implode("\n", $toconfirm),
                    'confirmed' => implode("\n", $confirmed),
                ]);
            }
        }
        $filename = clean_filename(get_string('courseaccessibility', 'local_epurea11y') . ' ' . $course->shortname . ' '
            . userdate(time(), '%Y-%m-%d', 99, false));
        // In the formats of HTML (PDF, HTML table), each point on a line of its own: their line breaks would be lost.
        $lines = function (array $row, bool $html): array {
            return $html ? array_map(fn(string $cell): string => nl2br(s($cell), false), $row) : $row;
        };
        \core\dataformat::download_data($filename, $dataformat, $columns, new \ArrayIterator($rows), $lines);
    }

    /**
     * A part with its images without a text alternative that the teacher can describe here (content_alt), each with a
     * field for its text alternative and a box « decorative ».
     *
     * @param array $data Context of the part.
     * @param array $part Part.
     * @param \stdClass $course Course.
     * @return array
     */
    protected static function with_images(array $data, array $part, \stdClass $course): array {
        if (empty($part['issues']['images'])) {
            return $data + ['hasaltimages' => false];
        }
        $images = [];
        foreach (content_alt::images($part, $course) as $i => $image) {
            $id = $data['id'] . '-alt-' . $i;
            $images[] = $image + [
                'id' => $id,
                'label' => get_string('courseaccessibility_alt_label', 'local_epurea11y', $image['filename'])
                    . ($image['place'] !== '' ? ' (' . $image['place'] . ')' : ''),
            ];
        }
        return $data + ['altimages' => $images, 'hasaltimages' => (bool) $images, 'altmax' => content_alt::MAX_LENGTH];
    }

    /**
     * The frames without a title, the links made only of images, the tables without a header, the links that do not say
     * where they lead, the titles whose levels skip one and the colours too little contrasted of a part, to correct here
     * (content_fix), saved with the button at the bottom of the page.
     *
     * @param array $data Context of the part.
     * @param array $part Part.
     * @param \stdClass $course Course.
     * @return array
     */
    protected static function with_fixes(array $data, array $part, \stdClass $course): array {
        $kinds = array_filter(content_fix::KINDS, fn($kind) => !empty($part['issues'][$kind]));
        $items = $kinds ? content_fix::items($part, $course) : array_fill_keys(content_fix::KINDS, []);
        $fixes = ['hasfixes' => false, 'altmax' => content_fix::MAX_LENGTH];
        foreach (content_fix::KINDS as $kind) {
            $list = [];
            foreach (in_array($kind, $kinds, true) ? $items[$kind] : [] as $i => $item) {
                $label = self::fix_label($kind, $item);
                $list[] = [
                    'id' => $data['id'] . '-' . $kind . '-' . $i,
                    'key' => $item['key'],
                    'image' => $item['image'],
                    'label' => $label . ($item['place'] !== '' ? ' (' . $item['place'] . ')' : ''),
                ];
            }
            // Prefixed: the part has its own « links » (to change it).
            $fixes['fix' . $kind] = $list;
            $fixes['hasfix' . $kind] = (bool) $list;
            $fixes['hasfixes'] = $fixes['hasfixes'] || $list;
        }
        return $data + $fixes;
    }

    /**
     * The label of the field of what the guide corrects: what tells it, as its kind tells it.
     *
     * @param string $kind Kind (content_fix::KINDS).
     * @param array $item What to correct (content_fix::items).
     * @return string
     */
    protected static function fix_label(string $kind, array $item): string {
        $string = 'courseaccessibility_fix_' . $kind . '_label';
        switch ($kind) {
            case 'tables':
                return get_string($string, 'local_epurea11y', $item['src']);
            case 'links':
                $a = (object) ['address' => self::address($item['src']), 'text' => $item['text']];
                return get_string($string . ($item['text'] === '' ? '_empty' : ''), 'local_epurea11y', $a);
            case 'headings':
                $a = (object) ['from' => implode(', ', $item['levels']), 'to' => implode(', ', $item['ordered'])];
                return get_string($string, 'local_epurea11y', $a);
            case 'contrast':
                $a = (object) ['text' => $item['text'], 'fg' => $item['fg'], 'bg' => $item['bg']];
                return get_string($string, 'local_epurea11y', $a);
            case 'emptyheadings':
            case 'moving':
            case 'tabindex':
            case 'fakelists':
                return get_string($string, 'local_epurea11y', $item['count']);
            default:
                return get_string($string, 'local_epurea11y', self::address($item['src']));
        }
    }

    /**
     * An address, short enough to be read in a label: a file of the course by its name, the rest without its scheme.
     *
     * @param string $src Address.
     * @return string
     */
    protected static function address(string $src): string {
        if (str_starts_with($src, '@@PLUGINFILE@@/')) {
            return rawurldecode(basename($src));
        }
        $src = preg_replace('~^(https?:)?//(www\.)?~i', '', trim($src));
        return \core_text::strlen($src) > 60 ? \core_text::substr($src, 0, 57) . '…' : $src;
    }

    /**
     * An activity whose name says nothing, or that another activity shares: its name in a field, to change here, saved
     * with the button at the bottom of the page, for those who may change the activity.
     *
     * @param array $data Context of the part.
     * @param array $part Part.
     * @param \cm_info $cm Activity.
     * @param string $section Name of its section, in the label: two activities of the same name are told apart.
     * @return array
     */
    protected static function with_rename(array $data, array $part, \cm_info $cm, string $section): array {
        if (
            (empty($part['issues']['duplicate']) && empty($part['issues']['name']))
                || !has_capability('moodle/course:manageactivities', $cm->context)
        ) {
            return $data + ['hasrename' => false];
        }
        return $data + ['hasrename' => true, 'rename' => [
            'id' => $data['id'] . '-rename',
            'field' => 'rename',
            'required' => true,
            'help' => get_string('courseaccessibility_rename_help', 'local_epurea11y'),
            'cmid' => $cm->id,
            'value' => $cm->name,
            // Escaped once, by the template.
            'label' => html_entity_decode(strip_tags(get_string('courseaccessibility_rename', 'local_epurea11y', (object) [
                'name' => $data['name'], 'section' => $section])), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        ]];
    }

    /**
     * A section whose name says nothing, or that another section shares: its name in a field, to change here, saved with
     * the button at the bottom of the page, for those who may change the course.
     *
     * @param array $data Context of the part.
     * @param array $part Part.
     * @param \section_info $section Section.
     * @param string $name Its name as the course shows it.
     * @param \stdClass $course Course.
     * @return array
     */
    protected static function with_section_rename(
        array $data,
        array $part,
        \section_info $section,
        string $name,
        \stdClass $course
    ): array {
        $context = \context_course::instance($course->id);
        if (empty($part['issues']['sectionname']) || !has_capability('moodle/course:update', $context)) {
            return $data + ['hasrename' => false];
        }
        return $data + ['hasrename' => true, 'rename' => [
            'id' => $data['id'] . '-rename',
            'field' => 'sectionrename',
            'cmid' => $section->id,
            'value' => (string) $section->name,
            // Not required: a section without a name of its own keeps it while the rest of the guide is saved.
            'required' => false,
            'placeholder' => $name,
            'label' => html_entity_decode(
                strip_tags(get_string('courseaccessibility_sectionrename', 'local_epurea11y', $name)),
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            ),
            'help' => get_string('courseaccessibility_sectionrename_help', 'local_epurea11y'),
        ]];
    }

    /**
     * Renames the sections whose name was changed in the guide, as the course page renames them.
     *
     * @param \stdClass $course Course.
     * @param array $names New names, by id of section.
     * @return int Sections renamed.
     */
    public static function rename_sections(\stdClass $course, array $names): int {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        if (!$names || !has_capability('moodle/course:update', \context_course::instance($course->id))) {
            return 0;
        }
        $modinfo = get_fast_modinfo($course);
        $done = 0;
        foreach ($names as $sectionid => $name) {
            $section = $modinfo->get_section_info_by_id((int) $sectionid);
            $name = trim(\core_text::substr(clean_param((string) $name, PARAM_TEXT), 0, 255));
            if (!$section || $name === '' || $name === (string) $section->name) {
                continue;
            }
            course_update_section($course, $section, ['name' => $name]);
            $done++;
        }
        if ($done) {
            self::forget((int) $course->id);
        }
        return $done;
    }

    /**
     * Whether files are given with the instructions of an activity (the files of the instructions of an assignment).
     *
     * @param \cm_info $cm Activity.
     * @return bool
     */
    protected static function instruction_files(\cm_info $cm): bool {
        if ($cm->modname !== 'assign') {
            return false;
        }
        return !get_file_storage()->is_area_empty($cm->context->id, 'mod_assign', 'introattachment', 0, false);
    }

    /**
     * An assignment or a workshop without instructions: a field to write them here, saved with the button at the
     * bottom of the page into the instructions of the activity (of the assignment) or for the submissions (of the
     * workshop), for those who may change the activity.
     *
     * @param array $data Context of the part.
     * @param array $part Part.
     * @param \cm_info $cm Activity.
     * @return array
     */
    protected static function with_instructions(array $data, array $part, \cm_info $cm): array {
        if (empty($part['issues']['noinstructions']) || !has_capability('moodle/course:manageactivities', $cm->context)) {
            return $data + ['haswrite' => false];
        }
        $label = get_string('courseaccessibility_write_' . $cm->modname, 'local_epurea11y', $data['name']);
        return $data + ['haswrite' => true, 'write' => [
            'id' => $data['id'] . '-instructions',
            'cmid' => $cm->id,
            // Escaped once, by the template.
            'label' => html_entity_decode(strip_tags($label), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        ]];
    }

    /**
     * Writes the instructions written in the guide into the activities that had none: each paragraph (lines apart by
     * an empty line) a paragraph, each line kept. Never over instructions written meanwhile.
     *
     * @param \stdClass $course Course.
     * @param array $texts Instructions, by id of activity, as plain text.
     * @return int Activities given instructions.
     */
    public static function write_instructions(\stdClass $course, array $texts): int {
        global $DB;
        $modinfo = get_fast_modinfo($course);
        $done = 0;
        foreach ($texts as $cmid => $text) {
            $cm = $modinfo->get_cms()[(int) $cmid] ?? null;
            $text = trim(str_replace("\r", '', clean_param((string) $text, PARAM_TEXT)));
            $field = $cm ? (self::INSTRUCTIONS_FIELDS[$cm->modname] ?? null) : null;
            if (!$field || $text === '' || !has_capability('moodle/course:manageactivities', $cm->context)) {
                continue;
            }
            $record = $DB->get_record($cm->modname, ['id' => $cm->instance], 'id, intro, ' . $field);
            if (!$record || trim(html_to_text($record->intro . ' ' . $record->$field, 0, false)) !== '') {
                continue;
            }
            $paragraphs = array_filter(array_map('trim', preg_split('/\n\s*\n/', $text)));
            $html = implode('', array_map(
                fn($paragraph) => '<p>' . implode('<br>', array_map('s', array_map('trim', explode("\n", $paragraph)))) . '</p>',
                $paragraphs
            ));
            $DB->update_record($cm->modname, ['id' => $record->id, $field => $html, $field . 'format' => FORMAT_HTML,
                'timemodified' => time()]);
            \core\event\course_module_updated::create_from_cm($cm)->trigger();
            $done++;
        }
        if ($done) {
            rebuild_course_cache((int) $course->id, true);
            self::forget((int) $course->id);
        }
        return $done;
    }

    /**
     * Renames the activities whose name was changed in the guide, as the course page renames them (the name of a
     * subsection with its section, the events, the gradebook).
     *
     * @param \stdClass $course Course.
     * @param array $names New names, by id of activity.
     * @return int Activities renamed.
     */
    public static function rename(\stdClass $course, array $names): int {
        $modinfo = get_fast_modinfo($course);
        $actions = \core_courseformat\formatactions::cm($course);
        $done = 0;
        foreach ($names as $cmid => $name) {
            $cm = $modinfo->get_cms()[(int) $cmid] ?? null;
            $name = trim(\core_text::substr(clean_param((string) $name, PARAM_TEXT), 0, 255));
            if (!$cm || $name === '' || $name === $cm->name || !has_capability('moodle/course:manageactivities', $cm->context)) {
                continue;
            }
            if ($actions->rename($cm->id, $name)) {
                $done++;
            }
        }
        if ($done) {
            self::forget((int) $course->id);
        }
        return $done;
    }

    /**
     * Context of a part of the course.
     *
     * @param array $part Part.
     * @param string $name Its name.
     * @param string $icon Address of its icon, for an activity.
     * @param string $type Type of activity.
     * @param \moodle_url[] $links Links to change it.
     * @param array $confirmations Confirmations.
     * @param array $users Users who confirmed.
     * @param \renderer_base $output Renderer.
     * @param \cm_info|null $cm Activity.
     * @return array
     */
    protected static function export_part(
        array $part,
        string $name,
        string $icon,
        string $type,
        array $links,
        array $confirmations,
        array $users,
        \renderer_base $output,
        ?\cm_info $cm = null
    ): array {
        $cmid = self::cmid($part);
        $issues = [];
        foreach (self::ISSUES as $issue) {
            if (!empty($part['issues'][$issue])) {
                $text = get_string('courseaccessibility_issue_' . $issue, 'local_epurea11y', $part['issues'][$issue]);
                // The first sentence says what is wrong, the rest how to fix it: the cause stands out.
                $sentences = preg_split('/(?<=[^.]\.)\s+/u', $text, 2);
                $level = self::severity($issue);
                $issues[] = ['text' => $text, 'cause' => $sentences[0], 'advice' => $sentences[1] ?? '', 'level' => $level,
                    'levellabel' => get_string('courseaccessibility_level_' . $level, 'local_epurea11y')];
            }
        }
        // Where they are, in an activity of several texts: each chapter, page or question with its mistakes, and a link
        // to change it.
        $places = [];
        foreach ($part['places'] ?? [] as $place) {
            $found = [];
            foreach (self::ISSUES as $issue) {
                if (!empty($place['issues'][$issue])) {
                    $found[] = get_string('courseaccessibility_short_' . $issue, 'local_epurea11y', $place['issues'][$issue]);
                }
            }
            $label = get_string('courseaccessibility_place_' . $place['kind'], 'local_epurea11y', $place['name']);
            $places[] = [
                'label' => $label,
                'sep' => get_string('labelsep', 'langconfig'),
                'issues' => implode(' · ', $found),
                'url' => $place['url'],
                'linktext' => get_string('courseaccessibility_editplace', 'local_epurea11y', $label),
            ];
        }
        $checks = [];
        $toconfirm = 0;
        foreach ($part['checks'] as $index => $check) {
            $id = $cmid . '|' . $check['key'];
            $confirmation = $confirmations[$id] ?? null;
            $toconfirm += $confirmation ? 0 : 1;
            $data = [
                'name' => $id,
                'id' => 'epure-a11y-check-' . $part['type'] . '-' . $part['id'] . '-' . $index,
                'label' => get_string('courseaccessibility_check_' . $check['kind'], 'local_epurea11y', s($check['label'])),
                'help' => get_string('courseaccessibility_check_' . $check['kind'] . '_help', 'local_epurea11y'),
                'checked' => (bool) $confirmation,
            ];
            if ($confirmation) {
                $user = $users[$confirmation->userid] ?? null;
                $data['confirmed'] = get_string('courseaccessibility_confirmedby', 'local_epurea11y', (object) [
                    'name' => $user ? fullname($user) : get_string('unknownuser'),
                    'date' => userdate($confirmation->timecreated, get_string('strftimedatefullshort', 'core_langconfig')),
                ]);
            }
            if ($check['kind'] === 'deadlines' && $cm && in_array($cm->modname, ['quiz', 'assign'], true)) {
                $data['link'] = (new \moodle_url('/mod/' . $cm->modname . '/overrides.php', ['cmid' => $cm->id,
                    'mode' => 'user']))->out(false);
                $data['linktext'] = get_string('courseaccessibility_overrides', 'local_epurea11y');
            }
            $checks[] = $data;
        }
        $count = array_sum($part['issues']);
        if (!$count && !$toconfirm) {
            $state = [
                'class' => 'ok', 'icon' => 'fa-check',
                'text' => get_string('courseaccessibility_state_ok', 'local_epurea11y'),
            ];
        } else {
            $state = [
                'class' => $count ? 'issues' : 'toconfirm',
                'icon' => $count ? 'fa-triangle-exclamation' : 'fa-circle-question',
                'text' => self::state_text($count, $toconfirm),
            ];
        }
        // The links to change the activity, only for what its places do not already lead to: the mistakes found
        // in a chapter, a page or a question each have their own link, the settings have nothing to change.
        $covered = [];
        foreach ($part['places'] as $place) {
            foreach ($place['issues'] as $issue => $found) {
                $covered[$issue] = ($covered[$issue] ?? 0) + $found;
            }
        }
        $elsewhere = array_filter($part['issues'], fn($found, $issue) => $found > ($covered[$issue] ?? 0), ARRAY_FILTER_USE_BOTH);
        if ($part['places'] && !$elsewhere && !$toconfirm) {
            $links = [];
        }
        $editlinks = [];
        foreach ($links as $i => $link) {
            $editlinks[] = ['url' => $link->out(false), 'text' => get_string($i ? 'courseaccessibility_editcontent'
                : 'courseaccessibility_edit', 'local_epurea11y', $name)];
        }
        return [
            'id' => $part['type'] === 'cm' ? 'epure-a11y-cm-' . $part['id'] : 'epure-a11y-' . $part['type'] . '-' . $part['id'],
            // For the filter of the page: the severities of its mistakes, and whether points are to confirm.
            'levels' => implode(' ', array_merge(
                array_unique(array_map([self::class, 'severity'], array_keys(array_filter($part['issues'])))),
                $toconfirm ? ['toconfirm'] : []
            )),
            'level' => self::level($part),
            'name' => $name,
            'icon' => $icon,
            'type' => $type,
            'state' => $state,
            'issues' => $issues,
            'hasissues' => (bool) $issues,
            'places' => $places,
            'hasplaces' => (bool) $places,
            'checks' => $checks,
            'haschecks' => (bool) $checks,
            'links' => $editlinks,
            // Nothing left, or each mistake with its own link: no link to change the whole activity.
            'ok' => $state['class'] === 'ok' || !$editlinks,
        ];
    }

    /**
     * What is left of a part, in words: « 2 points to fix, 1 to confirm ».
     *
     * @param int $issues Points to fix.
     * @param int $toconfirm Points to confirm.
     * @return string
     */
    public static function state_text(int $issues, int $toconfirm): string {
        $texts = [];
        if ($issues) {
            $texts[] = get_string('courseaccessibility_issues' . ($issues > 1 ? 'n' : '1'), 'local_epurea11y', $issues);
        }
        if ($toconfirm) {
            $texts[] = get_string('courseaccessibility_toconfirm' . ($toconfirm > 1 ? 'n' : '1'), 'local_epurea11y', $toconfirm);
        }
        return implode(', ', $texts);
    }

    /**
     * The figures of a course in a sentence.
     *
     * @param array $figures Figures, as {@see figures()}.
     * @return string
     */
    public static function summary_text(array $figures): string {
        if (!$figures['issues'] && !$figures['toconfirm']) {
            return get_string('courseaccessibility_nothing', 'local_epurea11y');
        }
        return self::state_text($figures['issues'], $figures['toconfirm']);
    }

    /**
     * What the course page in edit mode shows of the guide: the figures under the bar of the edit mode, and the points
     * of each activity beside its name.
     *
     * @param \stdClass $course Course.
     * @return array|null text, url, label, cms (cmid, text, url); null for who cannot use the guide.
     */
    public static function edit_mode(\stdClass $course): ?array {
        $context = \context_course::instance($course->id);
        if (!self::can_use($context)) {
            return null;
        }
        $figures = self::figures(self::analyse($course), self::confirmations((int) $course->id));
        $cms = [];
        foreach ($figures['cms'] as $cmid => $cm) {
            $count = $cm['issues'] + $cm['toconfirm'];
            if ($count) {
                $cms[] = [
                    'cmid' => $cmid,
                    // The worst severity of its mistakes, its colour; points to confirm only, none.
                    'level' => $cm['level'],
                    'text' => get_string('courseaccessibility_points' . ($count > 1 ? 'n' : '1'), 'local_epurea11y', $count),
                    'url' => self::url((int) $course->id, $cmid)->out(false),
                ];
            }
        }
        return [
            // What is left, with the score of the course, as on the guide.
            'text' => get_string('courseaccessibility_editbar_score', 'local_epurea11y', (object) [
                'text' => self::summary_text($figures),
                'score' => $figures['score'],
            ]),
            'clean' => !$figures['issues'] && !$figures['toconfirm'],
            'url' => self::url((int) $course->id)->out(false),
            'cms' => $cms,
        ];
    }
}
