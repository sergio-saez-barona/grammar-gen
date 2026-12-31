# Using `cdt-grammar-gen`

This document explains the commands of the tool, the generated code, how to complete it with hand-written code and
how to combine it with a data model defined in CDML and generated with
[`cdt-datamodel-tool`](https://github.com/sergio-saez-barona/datamodel-tool). The grammar language is described in
[GRAMMAR.md](GRAMMAR.md), and [examples/config](examples/config) is a complete, working example.

## Contents

* [Overview: grammar + model = parser](#overview-grammar--model--parser)
* [Installation](#installation)
* [Commands](#commands)
* [Generated code](#generated-code)
* [Completing the parser](#completing-the-parser)
  * [The parser subclass](#the-parser-subclass)
  * [The scanner subclass](#the-scanner-subclass)
  * [Rule hooks and semantic checks](#rule-hooks-and-semantic-checks)
  * [Model factory](#model-factory)
  * [Running the parser](#running-the-parser)
* [Mapping between the grammar and the CDML model](#mapping-between-the-grammar-and-the-cdml-model)
* [Step by step](#step-by-step)
* [Real projects using the tool](#real-projects-using-the-tool)
* [Known limitations](#known-limitations)

## Overview: grammar + model = parser

A parser of a language is built from two sources:

```
grammar.ebnf ──cdt-grammar-gen generate──▶ Parser, Scanner, Token, Keywords, Rules  (namespace --ns)
model.cdml   ──cdt-datamodel-tool php────▶ model classes                          (namespace --model)
```

* The **grammar** (extended EBNF) describes the syntax, and which model objects are created and filled while
  parsing.
* The **model** (CDML) describes the classes of the parsed tree (the AST), with the attributes and references the
  grammar fills. Its classes extend `Ssaezba\ParserSupport\ParserNode`, so every node knows its location in the
  parsed file.
* Hand-written **subclasses** of the generated parser and scanner complete the behaviour: scanner options, actions at
  the beginning or end of rules, semantic checks.
* At run time the generated code needs the library
  [`ssaezba/parser-support`](https://github.com/sergio-saez-barona/parser-support) (base classes of the parser and
  scanner, and the CDML model of `ParserNode`), which brings `ssaezba/datamodel-core` and `ssaezba/app-support`.

`cdt-datamodel-tool` itself is built this way: its parser is generated from `spec/grammar/cdml.ebnf` and its model
from `spec/model/datamodel.cdml`.

## Installation

The tool is a PHP (>= 8.2) command line application published in Packagist. Install it as a development
dependency of the project that has the grammar:

```shell
composer require --dev ssaezba/grammar-gen
vendor/bin/cdt-grammar-gen list
```

To work on the tool itself, clone it instead:

```shell
git clone git@github.com:sergio-saez-barona/grammar-gen.git
cd grammar-gen && composer install
bin/cdt-grammar-gen list
```

## Commands

```
cdt-grammar-gen [list]                     list of commands
cdt-grammar-gen help <command>             help of a command
cdt-grammar-gen about | version            information about the tool
cdt-grammar-gen dump-config <command>      template of a TOML configuration file for a command
```

| Command    | Usage                                                          | Result                                                     |
|------------|----------------------------------------------------------------|------------------------------------------------------------|
| `check`    | `check <grammar>`                                              | Checks the grammar: undefined or unused rules and tokens. Prints `Input grammar seems OK!` and statistics. |
| `generate` | `generate -L php --ns <ns> [--model <ns>] -o <dir> [options] <grammar>` | Generates the parser (see [Generated code](#generated-code)). |
| `html`     | `html -o <file.html> [-f filter] <grammar>`                    | Documentation of the grammar with railroad diagrams.        |
| `markdown` | `markdown -o <file.md> [-f filter] <grammar>`                  | The same in Markdown, with the diagrams as SVG files in `images/`, next to the output file. |
| `dom`      | `dom -o <file.xml> [-f filter] <grammar>`                      | The grammar as XML (the internal DOM representation).       |

Options of `generate`:

| Option                     | Meaning                                                                        |
|----------------------------|--------------------------------------------------------------------------------|
| `-L`, `--lang <lang>`      | Language of the generated code. Only `php`.                                    |
| `--ns <namespace>`         | Namespace of the generated parser classes.                                     |
| `--model <namespace>`      | Namespace of the model classes created by the parser. Required if any rule has a type; a grammar with untyped rules only does not need it. |
| `-o`, `--outputdir <path>` | Output directory (created if needed; existing files are overwritten).          |
| `-k`, `--max-k <n>`        | Maximum lookahead for a valid LL(k) grammar (default 2).                       |
| `--[no-]parser-code`       | Calls `beginRule()`/`endRule()` in every rule (default on). Required by `--model-factory` and by the rule hooks. |
| `--[no-]model-factory`     | Creates the model objects through a factory (`ModelObject`, `ModelFactory`) instead of `Type::create()` (default off). |
| `--[no-]scanner-code`      | Accepted, currently without effect.                                            |
| `--composer <file>`        | `composer.json` with the data of the header of the generated files (default: the one of the current directory or of its parents). |
| `-f`, `--filter <filter>`  | Transforms the grammar before generating (`expand`: inlines every rule into a single one; `inline`: simplifies it, similar to BNF). Mainly for documentation. |

`html`, `markdown` and `dom` accept the same `-f` filters. The Markdown images are written in the `images/`
directory next to the output file (`-o doc/grammar.md` writes `doc/images/*.svg`), and the Markdown links to them
with relative paths.

## Generated code

`generate` writes these files (PHP, namespace `--ns`):

| File               | Content                                                                         |
|--------------------|---------------------------------------------------------------------------------|
| `Parser.php`       | Abstract class `Parser extends Ssaezba\ParserSupport\ParserBase`: one private method `parse<Rule>()` per rule, `parseMainRule()` (main rule + end of file), the members declared with `<$var ...>` with their accessors, and the abstract `beginRule()`/`endRule()`. |
| `Scanner.php`      | Abstract class `Scanner extends Ssaezba\ParserSupport\ScannerBase`: the symbols of the grammar and the defined tokens (`addExternalTokens()`). |
| `Token.php`        | `Token extends TokenBase`: a constant per defined token (`USERDEF + n`).        |
| `Keywords.php`     | A constant per keyword: `K_CLASS = 'class'`.                                    |
| `Rules.php`        | A constant per rule: `ENTRY_SPEC = 'EntrySpec'`, used by the rule hooks.        |
| `ModelObject.php`  | With `--model-factory`: a constant per model class used by the grammar.         |
| `ModelFactory.php` | With `--model-factory`: `ModelFactory extends ModelFactoryBase`, mapping `ModelObject` constants to classes. |

The generated files must not be edited: everything specific goes into subclasses.

Their header comment is built from the `composer.json` of the project (`name`, `authors`, `license` and
`extra.copyright-year`, see `php-file-header` of `ssaezba/app-support`), followed by the signature
`Code generated by cdt-grammar-gen. Do not edit.`. Without `composer.json`, or if it lacks some of those fields, the
header is only the signature and a warning is printed.

## Completing the parser

### The parser subclass

The generated `Parser` is abstract. A subclass implements:

* `init(): void`, called by `parseFile()` before parsing (after creating the token stream);
* `getScanner(): ScannerBase`, which returns (and stores in `$this->scanner`) the scanner of the language;
* `beginRule()`/`endRule()`, normally with the trait `Ssaezba\ParserSupport\ModelCheckTrait` (see below).

```php
namespace Demo;

use Demo\Model\Entry;
use Demo\Parser\Parser;
use Ssaezba\ParserSupport\ModelCheckTrait;
use Ssaezba\ParserSupport\ScannerBase;

class ConfigParser extends Parser
{
    use ModelCheckTrait;

    protected function init(): void
    {
        $this->initRuleStack();
    }

    protected function getScanner(): ScannerBase
    {
        if (is_null($this->scanner)) {
            $this->setScanner(new ConfigScanner());
        }
        return $this->scanner;
    }

    protected function checkEntry(Entry $entry): void
    {
        if ($entry->isRequired() && $entry->getValue() === "") {
            $entry->semanticError("Required entry '{$entry->getKey()}' cannot be empty");
        }
    }
}
```

Useful methods inherited from `ParserBase`: `getStream()` (the token stream: `current()`, `look(n)`, `test()`,
`expect()`, `setTokenHandler()`), `getFilename()`, `semanticError($node, $message, $stop = true)` and
`setStoreEverything()`. `ParserNode::semanticError()` reports an error at the location of the node
(`file:line:column: Semantic error. ...`) and throws a `ParseError` by default; with `$stop = false` the error is kept
and the parsing continues (see below).

### The scanner subclass

The generated `Scanner` is abstract: the subclass implements `init()`, called after building the scanner. It can
change the comments (ANSI C by default), the priority of tokens (a lower number is tried first), aliases and the
tokens kept in the stream:

```php
class ConfigScanner extends Scanner
{
    protected function init(): void
    {
        $this->setLineComment("#");                       // instead of //
        $this->setBlockComment("(*", "*)");               // instead of /* */
        $this->getToken(Token::LONG_STRING)->setPriority(10);    // before STRING (20)
        $this->setTokenAlias(Token::LONG_STRING, Token::STRING); // the grammar only uses STRING
        $this->setStoreToken(Token::LINE_COMMENT, true);  // keep comments (e.g. doc comments)
    }
}
```

A token defined in the grammar whose regex also matches identifiers (for example `NAME = /[A-Z][A-Za-z0-9_]*/`) is never
recognized with the default priorities: `IDENT` (10) is tried before the tokens of the grammar (500). The generator warns
about it; the usual fix is `$this->getToken(Token::NAME)->setPriority(5)` in `init()`. Then the names that start with an
upper-case letter are `NAME`, and the keywords written in lower case stay `IDENT`.

Stored comments reach the parser through token handlers: `$this->getStream()->setTokenHandler(Token::LINE_COMMENT,
[$this, "lineCommentHandler"])` and `setIgnoreNotStored(true)` in `init()` of the parser (see `CdmlParser` of
`cdt-datamodel-tool`, which uses them for doc comments).

### Rule hooks and semantic checks

With `--parser-code` (default), every rule calls `beginRule($rule, $object, $typeName, $isNew)` after creating its
object and `endRule(...)` before returning. `ModelCheckTrait` implements both and dispatches to optional methods of
the subclass:

| Method of the subclass             | Called                                                                     |
|------------------------------------|----------------------------------------------------------------------------|
| `beginRule<Rule>($object)`         | At the beginning of the rule `Rules::<RULE>` (e.g. `beginRuleEntrySpec`).  |
| `endRule<Rule>($object)`           | At the end of the rule.                                                    |
| `check<Type>($object)`             | At the end of the rule that **created** the object, for its class name (e.g. `checkEntry`). |

`ModelCheckTrait` also sets the location (file, line, column) of every new `ParserNode`, and keeps a stack of rules
(`currentRule()`, `parentRule()`; call `initRuleStack()` in `init()`). Members declared with `<$var? type>` are
the usual way to give context to these methods (e.g. the class being parsed).

### Model factory

With `--model-factory`, objects are created with `$this->createObject(ModelObject::Entry)` through the
`ModelFactory` returned by `getModelFactory()`. Its classes can be replaced before parsing, so the same parser builds
objects of subclasses (`cdt-datamodel-tool` uses it to create the classes of each code generator):

```php
$parser = new ConfigParser();
$parser->getModelFactory()->updateFactory([ModelObject::Entry => MyEntry::class]);
```

The replacing class must declare a **public constructor** (`public function __construct() { parent::__construct(); }`):
the factory uses it if it is visible, and otherwise calls `create()`, which always creates the original class.

### Running the parser

The parser libraries log and read configuration through the facades of `ssaezba/app-support`, so an application
container must exist. In a command line application built with `appsupport` it already exists. In a plain script:

```php
require __DIR__ . '/vendor/autoload.php';

// Reads config/console.php (['commands' => []]) and config/app.php ([]) from the base path
new \Ssaezba\AppSupport\Console\Console(__DIR__);
\Ssaezba\AppSupport\Support\Facades\Log::setLevel(\Psr\Log\LogLevel::INFO);   // the default level is debug

$parser = new \Demo\ConfigParser();
try {
    $parser->parseFile("example.conf");
} catch (\Ssaezba\ParserSupport\ParseError $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
$config = $parser->getConfig();     // member declared with <$config ...> in the main rule
```

`parseFile()` throws a `Ssaezba\ParserSupport\ParseError` (a `RuntimeException`) when the file has errors. Its message
has one line `file:line:column: Syntax error. Unexpected ...`, `file:line:column: Lexical error. ...` or
`file:line:column: Semantic error. ...` per error, and `getDiagnostics()` returns them as objects (`kind`,
`description`, `filename`, `line`, `column`). A syntax or lexical error stops the parsing. A semantic error also
stops it, unless it is reported with `semanticError($message, false)`: then the parsing goes on, and `parseFile()`
throws one `ParseError` with all the semantic errors when it ends.

## Mapping between the grammar and the CDML model

The grammar and the model must agree on names. For the CDML side see the CDML reference
(`doc/CDML.md` of `cdt-datamodel-tool`).

| Grammar                                   | CDML model (package of `--model`)                      | Generated call              |
|-------------------------------------------|--------------------------------------------------------|-----------------------------|
| `entry_spec<entry> ::= ...`               | `class Entry extends Input::ParserNode { ... }`        | `Entry::create()`           |
| `<>` in `entry_spec`                      | `class EntrySpec ...`                                  | `EntrySpec::create()`       |
| `<!member_element>`                       | `class MemberElement ... is abstract`, extended by the classes of the alternatives | — |
| `key= IDENT`, `value= STRING`             | `key : EString;`, `value : EString;`                   | `setKey($key)`              |
| `port= INTEGER` / `ratio= DECIMAL`        | `port : EInt;` / `ratio : EFloat;`                     | `setPort($port)`            |
| `required= is_required` (`<bool=true>`)   | `required : EBoolean = false with eData::get = "is";`  | `setRequired($required)`    |
| `priority= priority_value` (`<int\|level>`) | `enum Level { Low as "low", High as "high" }` and `priority : Level;` | `setPriority(Level::High)` |
| `section= section_spec`                   | `section => Section;` (single containment)             | `setSection($section)`      |
| `tag=+ IDENT`                             | `tags : EString [];`                                   | `addToTags($tag)`           |
| `entry=+ entry_spec`                      | `entries => Entry [];`                                 | `addToEntries($entry)`      |
| `entry=?key+ entry_spec`                  | `entries => Entry { key };` (map indexed by `key`)     | `findInEntries($entry->getKey())`, `addToEntries($entry)` |

Notes:

* The CDML model imports the model of `ParserNode` with `import "parser-support.cdml" as Input;`, and its classes
  extend `Input::ParserNode` (directly or through a base class). `cdt-datamodel-tool` finds `parser-support.cdml`
  automatically in the installed `ssaezba/parser-support` package.
* Boolean getters are `getX()` unless the attribute has `with eData::get = "is"` (`isX()`) or `"has"` (`hasX()`).
  The grammar only uses setters, so this only matters for the hand-written code.
* Plurals follow English rules (`entry` → `entries`, `index` → `indices`): the CDML list or map must use the plural of
  the item name. A name that is already a plural is kept, so writing the plural as the item name chooses it (see
  [GRAMMAR.md](GRAMMAR.md)).
* Attributes of basic types are initialized with their default value, not `null`, even with `?`: an optional
  `EString ?` attribute that was not parsed returns `""`.
* The classes of the model can be transient: a transient class does not extend `EClass`, and the parsed tree can
  then not be serialized. With serializable classes (the default) the parsed model can be written to JSON with the
  JSON writers generated by `cdt-datamodel-tool php -s json`.

## Step by step

The files of [examples/config](examples/config):

1. Write the grammar, `grammar/config.ebnf`:

   ```
   -- Main rule: the parsed configuration is also stored in the 'config' member of the parser
   config_spec<$config config> ::=
       { section=?name+ section_spec }* .

   section_spec<section> ::=
       "section" name= IDENT [ "priority" priority= priority_value ]
       '{' { entry=?key+ entry_spec }* '}' .

   entry_spec<entry> ::=
       key= IDENT [ required= is_required ] '=' entry_value ';' .

   -- The value is stored in the entry received by reference
   entry_value<&entry> ::=
       value= STRING | value= INTEGER .

   is_required<bool=true> ::= '!' .

   -- Returns the constants of the class Level of the model (a CDML enumeration)
   priority_value<int|level> ::=
       low="low" | high="high" .
   ```

2. Write the model, `model/config.cdml`:

   ```
   import "parser-support.cdml" as Input;

   package Demo.Model {
       class Config extends Input::ParserNode {
           sections => Section { name };
       }
       enum Level {
           Low as "low",
           High as "high"
       }
       class Section extends Input::ParserNode {
           name : EString;
           priority : Level = Low;
           entries => Entry { key };
       }
       class Entry extends Input::ParserNode {
           key : EString;
           required : EBoolean = false
               with eData::get = "is";
           value : EString;
       }
   }
   ```

3. Check both and generate the code:

   ```shell
   cdt-grammar-gen check grammar/config.ebnf
   cdt-grammar-gen generate --lang php --ns 'Demo\Parser' --model 'Demo\Model' -o src/Parser grammar/config.ebnf
   cdt-datamodel-tool check model/config.cdml
   cdt-datamodel-tool php -o auto model/config.cdml && cp auto/php/Demo/Model/*.php src/Model/
   ```

4. Write the subclasses (`src/App/ConfigParser.php`, `src/App/ConfigScanner.php`, see above) and a
   `composer.json` with `ssaezba/parser-support` (it brings `app-support` and `datamodel-core`; all are in
   Packagist) and the autoload of the three namespaces (`Demo\Parser\` → `src/Parser`, `Demo\Model\` →
   `src/Model`, `Demo\` → `src/App`).

5. Parse:

   ```
   $ php run.php example.conf
   [server] priority high
     host (required) = localhost
     port = 8080
   [client] priority low
     retries = 3
   ```

The example has a `Makefile` (`make` generates both parts, `make doc` the railroad documentation).

## Real projects using the tool

* `cdt-datamodel-tool` ([datamodel-tool](https://github.com/sergio-saez-barona/datamodel-tool)): grammar
  `spec/grammar/cdml.ebnf` (generated with `-k 10 --parser-code --scanner-code --model-factory`), model
  `spec/model/datamodel.cdml`, parser subclass `src/Input/CdmlParser.php` (imports of other files, doc comments,
  semantic checks, `$var?` context members) and scanner subclass `src/Input/CdmlScanner.php`.
* `cdt-grammar-gen` uses `cdt-datamodel-tool` for its own models (`spec/model/model.cdml`,
  `spec/model/syntax-tree.cdml`, regenerated with `composer generate`). Its own grammar parser (`src/Input`) is
  hand-written; `spec/grammar/grammar.ebnf` describes the language it reads (`make -C spec check grammar-doc`).

## Known limitations

* Only PHP code is generated.
* `--scanner-code` and the `#` marker of user-implemented rules have no effect.
* The grammar language has no way to express precedence: ambiguities are solved by the order of the alternatives
  and the lookahead (`-k`).
