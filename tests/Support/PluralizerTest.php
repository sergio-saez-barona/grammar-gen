<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Tests\Support;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ssaezba\GrammarGen\Support\Pluralizer;

final class PluralizerTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function plurals(): array
    {
        $words = [
            // regular
            'item' => 'items', 'key' => 'keys', 'day' => 'days', 'boy' => 'boys', 'file' => 'files', 'type' => 'types',
            'list' => 'lists', 'section' => 'sections', 'declaration' => 'declarations', 'rule' => 'rules',
            // y
            'entry' => 'entries', 'category' => 'categories', 'query' => 'queries', 'property' => 'properties',
            // x, ch, ss, sh
            'box' => 'boxes', 'prefix' => 'prefixes', 'branch' => 'branches', 'match' => 'matches', 'class' => 'classes',
            'address' => 'addresses', 'process' => 'processes', 'access' => 'accesses', 'dish' => 'dishes',
            'hash' => 'hashes', 'quiz' => 'quizzes',
            // x after e: regular, only the words of the table take -ices
            'regex' => 'regexes', 'complex' => 'complexes', 'hex' => 'hexes', 'annex' => 'annexes', 'latex' => 'latexes',
            'index' => 'indices', 'vertex' => 'vertices', 'matrix' => 'matrices', 'appendix' => 'appendices',
            'apex' => 'apices', 'codex' => 'codices',
            // us, is, s
            'status' => 'statuses', 'bus' => 'buses', 'bonus' => 'bonuses', 'campus' => 'campuses', 'virus' => 'viruses',
            'alias' => 'aliases', 'analysis' => 'analyses', 'thesis' => 'theses', 'crisis' => 'crises',
            'basis' => 'bases', 'axis' => 'axes', 'gas' => 'gases', 'atlas' => 'atlases', 'canvas' => 'canvases',
            'lens' => 'lenses', 'bias' => 'biases', 'octopus' => 'octopi',
            // f and fe: only the words of the table take -ves
            'leaf' => 'leaves', 'life' => 'lives', 'wolf' => 'wolves', 'half' => 'halves', 'knife' => 'knives',
            'shelf' => 'shelves', 'self' => 'selves', 'wife' => 'wives', 'scarf' => 'scarves',
            'safe' => 'safes', 'cafe' => 'cafes', 'golf' => 'golfs', 'surf' => 'surfs', 'proof' => 'proofs',
            'belief' => 'beliefs', 'chief' => 'chiefs', 'cliff' => 'cliffs', 'staff' => 'staffs', 'giraffe' => 'giraffes',
            'pdf' => 'pdfs', 'ref' => 'refs',
            // o
            'hero' => 'heroes', 'potato' => 'potatoes', 'tomato' => 'tomatoes', 'echo' => 'echoes', 'veto' => 'vetoes',
            'photo' => 'photos', 'piano' => 'pianos', 'video' => 'videos', 'logo' => 'logos', 'memo' => 'memos',
            'todo' => 'todos', 'repo' => 'repos', 'demo' => 'demos', 'zero' => 'zeros',
            // um and on
            'datum' => 'data', 'medium' => 'media', 'criterion' => 'criteria', 'phenomenon' => 'phenomena',
            'curriculum' => 'curricula', 'bacterium' => 'bacteria', 'stratum' => 'strata',
            'album' => 'albums', 'forum' => 'forums', 'museum' => 'museums', 'stadium' => 'stadiums',
            'premium' => 'premiums', 'column' => 'columns', 'volume' => 'volumes', 'sum' => 'sums',
            // irregular
            'person' => 'people', 'child' => 'children', 'man' => 'men', 'woman' => 'women', 'foot' => 'feet',
            'tooth' => 'teeth', 'goose' => 'geese', 'mouse' => 'mice', 'louse' => 'lice', 'ox' => 'oxen',
            // uncountable
            'sheep' => 'sheep', 'fish' => 'fish', 'deer' => 'deer', 'series' => 'series', 'species' => 'species',
            'news' => 'news', 'data' => 'data', 'metadata' => 'metadata', 'information' => 'information',
            'equipment' => 'equipment', 'firmware' => 'firmware', 'software' => 'software', 'hardware' => 'hardware',
            // a name that is already a plural is used as it is
            'items' => 'items', 'entries' => 'entries', 'indices' => 'indices', 'children' => 'children',
            'people' => 'people', 'media' => 'media', 'gases' => 'gases',
            // the plural is built from the last word of the name
            'sectionEntry' => 'sectionEntries', 'section_entry' => 'section_entries', 'taskList' => 'taskLists',
            'childNode' => 'childNodes', 'indexEntry' => 'indexEntries', 'matchBox' => 'matchBoxes',
            'mouseButton' => 'mouseButtons', 'taskPerson' => 'taskPeople', 'task_person' => 'task_people',
            'dataItem' => 'dataItems', 'attribute_index' => 'attribute_indices', 'firstChild' => 'firstChildren',
            'attributeInit' => 'attributeInits', 'requiredUrl' => 'requiredUrls', 'URL' => 'URLs', 'x509' => 'x509s',
            // capital letter
            'Item' => 'Items', 'Entry' => 'Entries', 'Index' => 'Indices', 'Person' => 'People', 'Child' => 'Children',
        ];
        $cases = [];
        foreach ($words as $word => $plural) {
            $cases[$word] = [$word, $plural];
        }
        return $cases;
    }

    #[DataProvider('plurals')]
    public function testPlural(string $name, string $expected): void
    {
        self::assertSame($expected, Pluralizer::plural($name));
    }
}
