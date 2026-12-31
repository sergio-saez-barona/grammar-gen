# cdt-grammar-gen

`cdt-grammar-gen` generates parsers and documentation from grammars written in an extended EBNF notation:

* **Parser generation**: a recursive descent LL(k) parser and its scanner in PHP. The parser builds a tree of
  model objects while parsing, as specified by annotations of the grammar. The model classes are normally defined in
  CDML and generated with [`cdt-datamodel-tool`](https://github.com/sergio-saez-barona/datamodel-tool).
* **Documentation**: HTML and Markdown with railroad (syntax) diagrams, and an XML (DOM) export of the grammar.
* **Checks**: undefined and unused rules and tokens, and LL(k) conflicts (when generating).

```shell
composer install
bin/cdt-grammar-gen check grammar.ebnf
bin/cdt-grammar-gen generate --lang php --ns 'My\Parser' --model 'My\Model' -o src/Parser grammar.ebnf
bin/cdt-grammar-gen markdown -o grammar.md grammar.ebnf
```

## Documentation

* [doc/GRAMMAR.md](doc/GRAMMAR.md): the grammar language (EBNF, tokens, rule types and item names that fill the
  model).
* [doc/USAGE.md](doc/USAGE.md): commands, generated code, hand-written parser and scanner subclasses, rule hooks,
  model factory, and the mapping between the grammar and a CDML model.
* [doc/examples/config](doc/examples/config): a complete, working example (grammar + CDML model + parser).

## Related packages

| Package | Role |
|---------|------|
| [`ssaezba/parser-support`](https://github.com/sergio-saez-barona/parser-support) | Runtime of the generated parsers (`ParserBase`, `ScannerBase`, `Stream`, `ParserNode`, `ModelCheckTrait`). Required by the projects that use a generated parser. |
| [`cdt-datamodel-tool`](https://github.com/sergio-saez-barona/datamodel-tool) | Generates the model classes from CDML (`doc/CDML.md` there describes the language). |
| [`ssaezba/datamodel-core`](https://github.com/sergio-saez-barona/datamodel-core) | Root classes of the generated models (`EClass`, JSON serialization). |
| [`ssaezba/app-support`](https://github.com/sergio-saez-barona/app-support) | Command line application support (used by the tool and by the parser runtime). |

The models of `cdt-grammar-gen` itself are written in CDML (`spec/model/model.cdml`, `spec/model/syntax-tree.cdml`)
and regenerated with `composer generate` (see `spec/Makefile`); the EBNF language is described by
`spec/grammar/grammar.ebnf`. The parser of `cdt-datamodel-tool` is generated with this tool.

## License

MIT. See [LICENSE](LICENSE).
