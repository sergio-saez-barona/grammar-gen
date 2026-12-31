# Grammar language of `cdt-grammar-gen`

`cdt-grammar-gen` reads grammars written in an extended EBNF notation. Plain EBNF describes the syntax; the
extensions (*rule types* and *item names*) describe how the generated parser fills a data model while it parses.
The data model is defined in CDML and generated with `cdt-datamodel-tool` (see [USAGE.md](USAGE.md)).

## Contents

* [Lexical elements](#lexical-elements)
* [Rules and token definitions](#rules-and-token-definitions)
* [Expressions](#expressions)
* [Terminals](#terminals)
* [Token definitions](#token-definitions)
* [Data model extensions](#data-model-extensions)
  * [Rule types](#rule-types)
  * [Item names](#item-names)
  * [Rules of basic types](#rules-of-basic-types)
* [Naming conventions](#naming-conventions)
* [LL(k) and lookahead](#llk-and-lookahead)
* [Grammar of the grammar](#grammar-of-the-grammar)

## Lexical elements

| Element         | Syntax                                         | Example                    |
|-----------------|------------------------------------------------|----------------------------|
| Line comment    | `--` to the end of the line                    | `-- Main rule`             |
| Block comment   | `(*` ... `*)`                                  | `(* several lines *)`      |
| Rule name       | identifier in lower case `snake_case`          | `class_spec`               |
| Token name      | identifier in upper case                       | `IDENT`, `HEX_NUMBER`      |
| String          | `"..."` or `'...'` (no line breaks)            | `"class"`, `'{'`           |
| Regular expression | `/.../`, `#...#` or `%...%`                 | `/0x[0-9a-f]+/`            |

`//` and `/* */` are **not** comments in a grammar file (`/.../` is a regular expression).

## Rules and token definitions

A grammar is a list of rules and token definitions, each one ended by a dot. The first rule is the main rule: the
parser starts with it and expects the end of the file after it.

```
rule_name ::= expression .
rule_name<rule_type> ::= expression .
TOKEN_NAME = /regular expression/ [ modifiers ] .
```

## Expressions

| Syntax          | Meaning                                                      |
|-----------------|--------------------------------------------------------------|
| `a b c`         | Sequence.                                                    |
| `a \| b \| c`   | Choice (alternatives).                                       |
| `[ e ]`         | Optional `e`.                                                |
| `( e )`         | Group.                                                       |
| `{ e }*`        | Zero or more repetitions of `e`. The `*` is required.        |
| `{ e }+`        | One or more repetitions of `e`. The `+` is required.         |
| `rule_name`     | Call to another rule (non-terminal).                         |
| `"keyword"`, `'symbol'` | Terminal (see [Terminals](#terminals)).              |
| `TOKEN`         | Token: a predefined token or one of the [token definitions](#token-definitions). |

Example:

```
section_spec ::=
    "section" IDENT [ "priority" priority_value ] '{' { entry_spec }* '}' .
```

## Terminals

A string is a terminal. Both quote styles are equivalent; by convention double quotes are used for keywords and
single quotes for symbols.

* If the text of the string is made of letters (for example `"class"`), it is a **keyword**: in the parsed text it
  is an identifier with that exact value. The generated `Keywords` class has a constant `K_CLASS = 'class'`.
* Otherwise (for example `'{'`, `'->'`, `'::'`), it is a **symbol**. The generated scanner recognizes the symbols
  used by the grammar, longest first.

## Token definitions

The scanner of the generated parser always provides these tokens:

| Token     | Value                                                            |
|-----------|------------------------------------------------------------------|
| `IDENT`   | `[a-zA-Z_][a-zA-Z0-9_]*` (keywords are identifiers too), `string` |
| `INTEGER` | `-?\d+`, converted to `int`                                      |
| `DECIMAL` | `-?\d+\.\d+`, converted to `float`                               |
| `STRING`  | `"..."` without line breaks; the value has no quotes, `string`   |

The comments (ANSI C by default, `//` and `/* */`), white space and the end of file are handled by the scanner
and are not used in the grammar.

New tokens are defined with a regular expression, optionally followed by PCRE modifiers:

```
HEX_NUMBER = /0x[0-9a-f]+/ i .
```

The generated `Token` class gets a constant for each one (`Token::HEX_NUMBER`), and the generated `Scanner`
registers its regular expression with the default priority (after the predefined tokens). The names of the
internal tokens (`SYMBOL`, `LINE_COMMENT`, `BLOCK_COMMENT`, `WHITESPACE`, `EOL`, `EOF`) cannot be redefined.
Priorities, aliases and comments can be changed in the scanner subclass (see [USAGE.md](USAGE.md#the-scanner-subclass)).

## Data model extensions

Without extensions, the generated parser only checks the syntax. Two extensions tell it which objects to create and
how to fill them:

* the **rule type**, between `<` and `>` after the rule name, says which object the rule creates or receives;
* the **item name**, `name=` before an element, says where the value of the element is stored.

The objects are instances of the classes of the model namespace (`--model` option), normally generated from a CDML
model. The mapping between both is described in [USAGE.md](USAGE.md#mapping-between-the-grammar-and-the-cdml-model).

### Rule types

```
rule_type ::= '<' [ '$' varname=IDENT [ '?' ] | '&' | '!' ]
              [ type=IDENT ] [ '|' [ alias=IDENT ] ] [ '=' default=IDENT ] '>' .
```

| Rule type             | The parse method of the rule ...                                                    |
|-----------------------|-------------------------------------------------------------------------------------|
| *(none)*              | creates no object and returns nothing. Item names are ignored.                      |
| `<>`                  | creates an object of the class named after the rule (`entry_spec` creates `EntrySpec`) and returns it. |
| `<type>`              | creates an object of the class `Type` (`<entry>` creates `Entry`) and returns it.   |
| `<&type>`             | creates nothing: it receives the object of the calling rule as a parameter (*reference*) and fills it. The calling rule must have an object of that class (or a subclass). |
| `<!type>`             | creates nothing (*implicit*): it returns the object returned by one of its elements. The elements must be named like the type (`member_element=attribute_spec \| member_element=reference_spec` in `<!member_element>`). Used for abstract base classes. |
| `<$var type>`         | creates the object and also stores it in the parser member `$var` (the generated parser declares it, with a public getter `getVar()` and a protected setter). Used for the main rule, so the result can be retrieved after parsing. |
| `<$var? type>`        | as `$var`, but the member is set to `null` at the end of the rule (*volatile*): it is available during the parsing of the rule and its sub-rules only, as a context for hand-written code (e.g. the current package). |
| `<int\|...>`, `<bool...>`, ... | returns a value of a basic type (see [Rules of basic types](#rules-of-basic-types)). |

`type` defaults to the rule name, so `<$config>` is `<$config config_spec>` and `<&>` is not useful. Examples:

```
-- Creates a Config object, and stores it in the member 'config' of the parser
config_spec<$config config> ::= { section=?name+ section_spec }* .

-- Creates and returns a Section
section_spec<section> ::= "section" name= IDENT '{' { entry=?key+ entry_spec }* '}' .

-- Fills the Entry created by the calling rule
entry_value<&entry> ::= value= STRING | value= INTEGER .

-- Returns the object created by attribute_spec or reference_spec
member_spec<!member_element> ::= member_element= attribute_spec | member_element= reference_spec .
```

A `#` after `::=` (`rule ::= # ...`) is accepted by the parser to mark rules implemented by the user, but the code
generator ignores it.

### Item names

```
item_name ::= name=IDENT '=' [ [ '?' check=IDENT ] '+' ] .
```

An item name is written before a rule call, a token or a terminal. The space after `=` is optional
(`name=IDENT` and `name= IDENT` are equivalent).

| Item name        | Generated code (`$obj` is the object of the current rule)                                |
|------------------|-------------------------------------------------------------------------------------------|
| `x= element`     | `$obj->setX($value)`                                                                      |
| `x=+ element`    | `$obj->addToXs($value)`: the attribute is a list or map, its name is the English plural of `x`. |
| `x=?key+ element`| checks uniqueness and adds: if `$obj->findInXs($value->getKey())` is not `null`, a semantic error `An entry '...' already exists in the 'xs' list` stops the parsing; otherwise `$obj->addToXs($value)`. The element must be a rule that returns an object with the attribute `key`. |

The value is:

* for a rule call, the value returned by the parse method of the rule (an object, or a basic value);
* for a token, the value of the token (`string` for `IDENT` and `STRING`, `int` for `INTEGER`, `float` for
  `DECIMAL`, `string` for the defined tokens);
* for a keyword or a symbol, see [Rules of basic types](#rules-of-basic-types) (in a rule that creates an object, the
  name of a terminal is ignored).

Item names are only applied in rules that have an object (`<>`, `<type>`, `<&type>`, `<$var ...>`). In implicit rules
(`<!type>`) the name selects the returned object.

The plural is built with English rules from the last word of the name (`entry` → `entries`, `class` → `classes`,
`child` → `children`, `index` → `indices`, `sectionEntry` → `sectionEntries`): the attribute of the CDML model must use
the same plural. A name that is already a plural (it ends in `s`, or it is an irregular plural such as `children`) is
used as it is, so to get any other plural (`radius` → `radii`), write the plural as the item name: `radii=+ ...`.
Uncountable words (`data`, `series`, `firmware`...) do not change. The rules and the tables are in
`src/Support/Pluralizer.php`, and `tests/Support/PluralizerTest.php` lists what they give.

### Rules of basic types

A rule can return a value of the basic types `bool`, `int`, `float` or `string` instead of an object. The names of
the terminals inside the rule select the returned value:

```
<bool>               the value is the item name, which must be 'true' or 'false'
<bool=true>          default value true (returned when no named terminal is matched)
<int|alias>          the value is the constant Alias::Name, for the item name 'name'
<int|alias=low>      ... with Alias::Low as default value
<int|>               the alias is the rule name (a constant of the class named after the rule)
<string=text>        default value "text"
```

The constant names are the item names converted to `StudlyCase` (`low` → `Low`). With an alias, the class of the
constants is imported from the model namespace: it is normally a CDML enumeration, whose generated PHP class has a
constant per literal. A default value without an alias is only possible for `bool` (`true`/`false`) and `string`.
An `int` or `float` rule requires an alias to return named values.

```
-- Flag: returns true if the symbol is present (used as: [ required= is_required ])
is_required<bool=true> ::= '!' .

-- Returns Level::Low or Level::High (Level is a CDML enumeration of the model)
priority_value<int|level> ::= low="low" | high="high" .

-- Optional visibility, Visibility::Public by default
visibility<int|visibility=public> ::= [ public="public" | protected="protected" ] .
```

The calling rule stores the result like any other value: `priority= priority_value` calls
`$section->setPriority($priority)`.

## Naming conventions

| Grammar                     | Generated PHP                                                       |
|-----------------------------|---------------------------------------------------------------------|
| rule `entry_spec`           | method `parseEntrySpec()`, constant `Rules::ENTRY_SPEC = 'EntrySpec'` |
| type `entry_spec` / `entry` | class `EntrySpec` / `Entry` of the model namespace                  |
| item name `x`               | `setX()`, `addToXs()`, `findInXs()` (plural of `x`)                 |
| check index `key`           | `getKey()` of the added object                                      |
| keyword `"class"`           | `Keywords::K_CLASS`                                                 |
| token `HEX_NUMBER`          | `Token::HEX_NUMBER`                                                 |
| `$var`                      | member `$var`, `getVar()`, `setVar()` (`snake_case` becomes `camelCase`) |

## LL(k) and lookahead

The generated parser is a recursive descent LL(k) parser: in every choice, option and repetition it looks at the
next tokens to decide. `generate -k <n>` sets the maximum number of tokens it may look ahead (default 2). If the
grammar needs more, the generation stops with `Max recursion <n> exceeded!`: increase `-k` (the CDML grammar
of `cdt-datamodel-tool` uses `-k 10`) or rewrite the rules so that the alternatives can be told apart earlier.

## Grammar of the grammar

The grammar language described in its own notation (simplified):

```
syntax      ::= { rule | token_def }+ .
rule        ::= IDENT [ rule_type ] '::=' [ '#' ] expression '.' .
rule_type   ::= '<' [ '$' IDENT [ '?' ] | '&' | '!' ] [ IDENT ] [ '|' [ IDENT ] ] [ '=' IDENT ] '>' .
expression  ::= term { '|' term }* .
term        ::= { factor }+ .
factor      ::= item | '[' expression ']' | '(' expression ')' | '{' expression '}' ( '+' | '*' ) .
item        ::= [ IDENT '=' [ [ '?' IDENT ] '+' ] ] ( IDENT | STRING | TOKENID ) .
token_def   ::= TOKENID '=' ( STRING | REGEXP ) [ IDENT ] .
```

Railroad diagrams of these grammars: [plain EBNF](examples/ebnf/ebnf-grammar.md) and
[EBNF with extensions](examples/e2bnf/e2bnf-grammar.md).
