# Example: a configuration file parser

A complete example of a parser generated with `cdt-grammar-gen` that builds a model generated with
`cdt-datamodel-tool`. It parses files like [example.conf](example.conf):

```
# Example configuration
section server priority high {
    host! = "localhost";
    port = 8080;
}
section client {
    retries = 3;
}
```

| File | Content |
|------|---------|
| [grammar/config.ebnf](grammar/config.ebnf) | Grammar, with the annotations that fill the model. |
| [model/config.cdml](model/config.cdml) | CDML model of the parsed tree (`Demo\Model`). |
| [src/App/ConfigParser.php](src/App/ConfigParser.php) | Subclass of the generated parser: scanner, rule hooks (`ModelCheckTrait`) and a semantic check. |
| [src/App/ConfigScanner.php](src/App/ConfigScanner.php) | Subclass of the generated scanner: `#` line comments. |
| [run.php](run.php) | Parses a file and prints it. |
| [composer.json](composer.json), [config/](config) | Dependencies, autoload, and the minimal configuration of the application container. |

Generate the code and run it (the tools can be given with their path):

```shell
make GRAMMAR_GEN=../../../bin/cdt-grammar-gen CDMT=../../../../datamodel-tool/bin/cdt-datamodel-tool
composer install
php run.php example.conf
php run.php empty-required.conf      # semantic error (checkEntry)
php run.php duplicated-section.conf  # semantic error (unique section names)
```

`make doc` writes the railroad documentation of the grammar in `doc/`, and `make clean` removes everything
generated. See [../../USAGE.md](../../USAGE.md) for the explanation of each part.
