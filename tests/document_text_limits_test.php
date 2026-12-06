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
 * Tests of the text of the documents in their limits: the files it does not read, the long documents and sheets cut,
 * the XML that tries to read elsewhere, the text escaped, and the cache by content.
 *
 * @package    local_epurea11y
 * @category   test
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_epurea11y\document_text
 */
final class document_text_limits_test extends \advanced_testcase {
    /** @var string Namespace of Word. */
    protected const W = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"';

    /** @var string Namespace of Excel. */
    protected const S = 'xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"';

    /**
     * A file stored in the context of the system, from its parts.
     *
     * @param string $filename Name of the file.
     * @param array $parts Parts of the archive, by name: their content.
     * @return \stored_file
     */
    protected function package(string $filename, array $parts): \stored_file {
        $path = make_request_directory() . '/' . $filename;
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE);
        foreach ($parts as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();
        return get_file_storage()->create_file_from_pathname(
            ['contextid' => \context_system::instance()->id, 'component' => 'local_epurea11y', 'filearea' => 'test',
                'itemid' => 0, 'filepath' => '/', 'filename' => $filename],
            $path
        );
    }

    /**
     * A document of Word made of paragraphs.
     *
     * @param string $filename Name of the file.
     * @param string[] $paragraphs Their XML text (escaped already).
     * @param string $prolog What comes before the document (a DOCTYPE).
     * @return \stored_file
     */
    protected function word(string $filename, array $paragraphs, string $prolog = ''): \stored_file {
        $body = implode('', array_map(fn($text) => '<w:p><w:r><w:t>' . $text . '</w:t></w:r></w:p>', $paragraphs));
        return $this->package($filename, [
            '[Content_Types].xml' => '<Types/>',
            'word/document.xml' => $prolog . '<w:document ' . self::W . '><w:body>' . $body . '</w:body></w:document>',
        ]);
    }

    /**
     * The files it does not read: the other types, the old formats of an office suite, an archive that is not a
     * document; they stay to download.
     */
    public function test_files_not_read(): void {
        $this->resetAfterTest();
        $this->assertFalse(document_text::supported('application/msword'));
        $this->assertFalse(document_text::supported('image/png'));
        $this->assertFalse(document_text::supported('text/csv'));
        $this->assertTrue(document_text::supported('application/pdf'));

        $file = $this->package('empty.docx', ['[Content_Types].xml' => '<Types/>']);
        $this->assertNull(document_text::read($file));
        $file = $this->package('broken.docx', ['[Content_Types].xml' => '<Types/>', 'word/document.xml' => '<w:document']);
        $this->assertNull(document_text::read($file));
    }

    /**
     * A long document is cut at its maximum of blocks, and says so; the cut is in its text version.
     */
    public function test_long_document(): void {
        global $OUTPUT;
        $this->resetAfterTest();
        $paragraphs = array_map(fn($i) => 'Paragraph ' . $i, range(1, document_text::MAX_BLOCKS + 25));
        $text = document_text::read($this->word('long.docx', $paragraphs));
        $this->assertTrue($text['truncated']);
        $this->assertCount(document_text::MAX_BLOCKS, $text['blocks']);
        $this->assertSame('Paragraph 1', $text['blocks'][0]['text']);
        $html = $OUTPUT->render_from_template('local_epurea11y/document_text', document_text::export($text));
        $this->assertStringContainsString(get_string('preview_truncated', 'local_epurea11y'), $html);
    }

    /**
     * A long sheet is cut at its maximum of rows and of columns, and says so.
     */
    public function test_long_sheet(): void {
        global $OUTPUT;
        $this->resetAfterTest();
        $workbook = '<workbook ' . self::S . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Big" sheetId="1" r:id="rId1"/></sheets></workbook>';
        $rels = '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Target="worksheets/sheet1.xml"/></Relationships>';
        $rows = '';
        for ($r = 1; $r <= document_text::MAX_ROWS + 10; $r++) {
            $cells = '';
            for ($c = 0; $c < document_text::MAX_COLUMNS + 5; $c++) {
                $column = ($c >= 26 ? chr(64 + intdiv($c, 26)) : '') . chr(65 + $c % 26);
                $cells .= '<c r="' . $column . $r . '" t="inlineStr"><is><t>R' . $r . 'C' . $c . '</t></is></c>';
            }
            $rows .= '<row r="' . $r . '">' . $cells . '</row>';
        }
        $file = $this->package('big.xlsx', ['[Content_Types].xml' => '<Types/>', 'xl/workbook.xml' => $workbook,
            'xl/_rels/workbook.xml.rels' => $rels,
            'xl/worksheets/sheet1.xml' => '<worksheet ' . self::S . '><sheetData>' . $rows . '</sheetData></worksheet>']);
        $text = document_text::read($file);
        $tables = array_values(array_filter($text['blocks'], fn($block) => $block['type'] === 'table'));
        $this->assertCount(1, $tables);
        $this->assertTrue($tables[0]['truncated']);
        $this->assertLessThanOrEqual(document_text::MAX_ROWS, count($tables[0]['rows']) + 1);
        $this->assertCount(document_text::MAX_COLUMNS, $tables[0]['header']['cells']);
        $html = $OUTPUT->render_from_template('local_epurea11y/document_text', document_text::export($text));
        $this->assertStringContainsString(get_string('preview_tabletruncated', 'local_epurea11y'), $html);
    }

    /**
     * A document whose XML declares entities, to read a file of the server or to swell (« billion laughs »): it is not
     * read, nothing of the server comes into its text.
     */
    public function test_entities_not_read(): void {
        global $CFG;
        $this->resetAfterTest();
        $secret = make_request_directory() . '/secret.txt';
        file_put_contents($secret, 'TOP-SECRET-VALUE');
        $prolog = '<?xml version="1.0"?><!DOCTYPE w:document [<!ENTITY leak SYSTEM "file://' . $secret . '">'
            . '<!ENTITY big "aaaaaaaaaa"><!ENTITY bigger "&big;&big;&big;&big;&big;&big;&big;&big;&big;&big;">]>';
        $text = document_text::read($this->word('entities.docx', ['Before &leak; after', '&bigger;'], $prolog));
        $all = json_encode($text);
        $this->assertStringNotContainsString('TOP-SECRET-VALUE', $all);
        $this->assertStringNotContainsString(str_repeat('a', 100), $all);
        $this->assertStringNotContainsString($CFG->dataroot, $all);
        $this->assertSame([], $text['blocks'] ?? []);
    }

    /**
     * The text of a document is only text: what looks like HTML in it is written as such, escaped.
     */
    public function test_text_escaped(): void {
        global $OUTPUT;
        $this->resetAfterTest();
        $text = document_text::read($this->word('html.docx', ['&lt;script&gt;alert(1)&lt;/script&gt;&lt;b&gt;bold&lt;/b&gt;']));
        $this->assertSame('<script>alert(1)</script><b>bold</b>', $text['blocks'][0]['text']);
        $html = $OUTPUT->render_from_template('local_epurea11y/document_text', document_text::export($text));
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    /**
     * The text is kept by content of file: a file of the same content is not read again, and a file that could not be
     * read is not tried again.
     */
    public function test_cache_by_content(): void {
        $this->resetAfterTest();
        $file = $this->word('first.docx', ['Once']);
        $cache = \cache::make('local_epurea11y', 'documenttext');
        $this->assertFalse($cache->get($file->get_contenthash()));
        $this->assertSame('Once', document_text::read($file)['blocks'][0]['text']);
        $this->assertNotFalse($cache->get($file->get_contenthash()));

        // What the cache holds is given back, without reading the file.
        $cache->set($file->get_contenthash(), ['blocks' => [['type' => 'paragraph', 'text' => 'Cached']], 'truncated' => false,
            'pdf' => false]);
        $this->assertSame('Cached', document_text::read($file)['blocks'][0]['text']);
        $cache->set($file->get_contenthash(), 'unreadable');
        $this->assertNull(document_text::read($file));
    }
}
