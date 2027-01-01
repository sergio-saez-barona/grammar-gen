<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Support;

/**
 * English plural of the names of the items of a rule (`x=+`, `x=?key+`): the CDML list or map of the model must have
 * this name, and the generated parser calls `addTo<Plural>()` and `findIn<Plural>()`.
 *
 * The plural is built from the last word of the name (`sectionEntry` and `section_entry` give `sectionEntries` and
 * `section_entries`):
 *
 * 1. an uncountable word is not changed (`data`, `series`, `firmware`...);
 * 2. an irregular plural is taken from a table (`child` → `children`, `person` → `people`, `leaf` → `leaves`,
 *    `index` → `indices`...);
 * 3. a name that is already a plural is used as it is: one that ends in `s` (`entries`, `gases`) or one of the
 *    irregular plurals of the table (`children`, `people`). It is a way to choose the plural of any word;
 * 4. the endings `x`, `ch`, `ss`, `sh`, `us`, `sis`, a consonant followed by `y`, and a few words in `o` take
 *    `es`, `ies`, `ses`...;
 * 5. in any other case `s` is added.
 *
 * Words that are not in the tables (Latin plurals such as `radius` → `radii`, most words in `o`) get the regular
 * plural; to use another one, write the plural as the name of the item.
 */
final class Pluralizer
{
    /**
     * Words (in lower case) that do not change
     * @var string[]
     */
    private const Uncountable = [
        'sheep', 'fish', 'deer', 'series', 'species', 'news', 'money', 'rice', 'police',
        'data', 'metadata', 'information', 'equipment', 'feedback', 'advice', 'knowledge',
        'software', 'hardware', 'firmware', 'middleware',
    ];

    /**
     * Irregular plurals, by the last word of the name in lower case
     * @var array<string, string>
     */
    private const Irregular = [
        'child' => 'children', 'man' => 'men', 'woman' => 'women', 'person' => 'people',
        'foot' => 'feet', 'tooth' => 'teeth', 'goose' => 'geese', 'mouse' => 'mice', 'louse' => 'lice', 'ox' => 'oxen',
        // Words in -f and -fe that take -ves (the rest are regular: safe, cafe, golf, surf...)
        'knife' => 'knives', 'life' => 'lives', 'wife' => 'wives', 'leaf' => 'leaves', 'loaf' => 'loaves',
        'thief' => 'thieves', 'wolf' => 'wolves', 'half' => 'halves', 'calf' => 'calves', 'self' => 'selves',
        'shelf' => 'shelves', 'elf' => 'elves', 'scarf' => 'scarves', 'wharf' => 'wharves', 'sheaf' => 'sheaves',
        // Words in -ex and -ix that take -ices (the rest are regular: regex, complex, hex, annex...)
        'index' => 'indices', 'matrix' => 'matrices', 'vertex' => 'vertices', 'appendix' => 'appendices',
        'apex' => 'apices', 'codex' => 'codices',
        // Latin and Greek plurals
        'datum' => 'data', 'medium' => 'media', 'criterion' => 'criteria', 'phenomenon' => 'phenomena',
        'curriculum' => 'curricula', 'bacterium' => 'bacteria', 'stratum' => 'strata', 'addendum' => 'addenda',
        'memorandum' => 'memoranda', 'erratum' => 'errata',
        // Singular words that end in s
        'gas' => 'gases', 'bias' => 'biases', 'canvas' => 'canvases', 'atlas' => 'atlases', 'lens' => 'lenses',
        'iris' => 'irises', 'plus' => 'pluses',
    ];

    /**
     * Rules, applied in order to the last word (the first one that matches)
     * @var array<string, string>
     */
    private const Rules = [
        '/(quiz)$/i' => '$1zes',
        '/(x|ch|ss|sh)$/i' => '$1es',
        '/([^aeiouy]|qu)y$/i' => '$1ies',
        '/sis$/i' => 'ses',
        '/(ax)is$/i' => '$1es',
        '/(tomat|potat|ech|her|vet)o$/i' => '$1oes',
        '/(bu)s$/i' => '$1ses',
        '/(alias)$/i' => '$1es',
        '/(octop)us$/i' => '$1i',
        '/(us)$/i' => '$1es',
        // Already a plural (or a plural chosen by the author)
        '/s$/i' => 's',
        '/$/' => 's',
    ];

    private function __construct()
    {
    }

    public static function plural(string $name): string
    {
        [$head, $word] = self::lastWord($name);
        $lower = strtolower($word);
        if (in_array($lower, self::Uncountable, true)) {
            return $name;
        }
        if (isset(self::Irregular[$lower])) {
            return $head . self::matchCase($word, self::Irregular[$lower]);
        }
        // An irregular plural that does not end in s (children, people, media...) is already a plural
        if (in_array($lower, self::Irregular, true)) {
            return $name;
        }
        foreach (self::Rules as $pattern => $replacement) {
            if (preg_match($pattern, $word)) {
                return $head . preg_replace($pattern, $replacement, $word);
            }
        }
        return $name;
    }

    /**
     * Splits a name in its last word and what goes before it: `sectionEntry` is `section` and `Entry`,
     * `section_entry` is `section_` and `entry`
     *
     * @return array{string, string}
     */
    private static function lastWord(string $name): array
    {
        if (preg_match('/^(.*?)([A-Z]?[a-z0-9]+)$/', $name, $match)) {
            return [$match[1], $match[2]];
        }
        return ['', $name];
    }

    /**
     * The plurals of the table are in lower case: they get the case of the first letter of the word
     */
    private static function matchCase(string $word, string $plural): string
    {
        return ctype_upper($word[0]) ? ucfirst($plural) : $plural;
    }
}
