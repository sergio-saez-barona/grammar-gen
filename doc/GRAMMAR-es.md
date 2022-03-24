# Formato de la gramática EBNF de entrada

[[_TOC_]]

## Introducción

El formato de la gramática que se utiliza como entrada es una versión enriquecida del formato EBNF. Las extensiones se corresponden con la notación necesaria para crear y rellenar el modelo de datos durante el análisis. 

## Gramática EBNF

La gramática EBNF se compone de reglas y *tokens*. Los nombres de las reglas se especifican en minúsculas y los de los *tokens* en mayúsculas, ambos en formato *snake*. Por ejemplo `esto_es_una_regla` y `ESTO_UN_TOKEN`. 

La sintaxis de las gramáticas EBNF expresada en su propio formato sería:

```
syntax      ::= { rule | token_def }+ .

rule        ::= IDENT '::=' expression '.' .

expression  ::= term { '|' term }* .

term        ::= { factor }+ .

factor      ::= item
                | '[' expression ']'
                | '(' expression ')'
                | '{' expression '}' ('+' | '*') .
                
item        ::= literal
                | TOKENID 
                | IDENT .

literal     ::= STRING | RSTRING .

token_def   ::= TOKENID '=' ( STRING | REGEXP ) [ MODIFIER ] .

IDENT       = /[a-z][a-z0-9_]*/ .
TOKENID     = /[A-Z][A-Z0-9_]*/ .
STRING      = /"(.*?)"/ .
RSTRING     = /'(.*?)'/ .
MODIFIER    = /[a-z]+/ .
```

donde `IDENT` sería el nombre de una regla y `TOKENID` sería el nombre de un *token*. Los literales son cadenas de comillas dobles (`STRING`) o simples (`RSTRING`) que se utilizan para especificar los terminales (palabras clave o símbolos). En general se recomienda usar las comillas dobles para las palabras clave y las comillas simples para los símbolos. `REGEXP` es una expresión regular compatible con Perl. 

La vista de *railroad* de la gramática puede encontrarse [aquí](examples/ebnf/ebnf-grammar.md).

### Reglas

Las reglas se representan de la forma:

```
nombre_regla ::= cuerpo_de_la_regla .
```

donde `nombre_regla` es el identificador de la regla, `::=` es el separador, `cuerpo_de_la_regla` indica el contenido de la regla y termina con un punto (.).

En la gramática EBNF mostrada arriba se puede ver que el `cuerpo_de_la_regla` está definido por la regla `expression`. 

Los detalles son los siguientes:

* `expression` permite construir una lista de **selección múltiple** de `term`s. 
* `term` permite construir una **secuencia** de `factor`s. 
* `factor` es uno de los siguientes:
    * un **elemento** sencillo, `item`, 
    * una expresión **opcional**, `[ expression ]`,
    * un **grupo**, `( expression )`, se usa, por ejemplo, para añadir opciones múltiples dentro de una secuencia, 
    * una **lista**, `{ expression }` de uno o más elementos (+) o de cero o más elementos (*). 
* `item` es uno de los siguientes elementos:
    * un **literal**, es decir, un terminal definido por una palabra clave o un símbolo mediante una cadena,
    * el identificador de un ***token***, es decir, un terminal definido por una expressión regular,
    * el **identificador** de una regla.

Siendo los dos primeros elementos *terminales*.  


En la propia gramática EBNF hay ejemplos de todos los casos excepto de un literal con una palabra clave. 

### *Tokens*

Los *tokens* se especifican mediante expresiones regulares compatibles con Perl, siguiendo el formato 

```
NOMBRE = expresión_regular [modificador] .
```

donde `expresión_regular` es una expresión de tipo Perl expresado como una cadena de comillas dobles ("), simples ('), o con los delimitadores `/`, `#` o `%`. El modifcador es opcional y se corresponde con una secuencia de una más letras que modifiquen el comportamiento de la expresión regular. 

Ejemplo:
```
COMENTARIO = #\/\*(.*?)\*\/# s .
```


## Extensión para especificar el modelo de datos

Para poder especificar el modelo de datos que va se va a utiliz<ar se han modificado las reglas que definen `rule` y `item`de la siguiente forma:

```
rule ::= IDENT [ rule_type ] '::=' expression '.' .
...
item ::= [ item_name ] ( IDENT | STRING | TOKENID ) .

```

donde `rule_type` define el tipo del objeto devuelto o manipulado por la regla `rule` e `item_name` define el campo del objeto que alojará el valor del elemento `item`. 

Veamos la gramática de ambas reglas.

### *item_name*

Comenzamos con la más sencilla, `item_name`, que permite especificar en qué campo de un objeto alojaremos el valor de `item`. 

```
item_name ::= name=IDENT '=' [ [ '?' check=IDENT ] multiple='+'] .
```

Por claridad vamos a incluir el *railroad* de esta regla:

![Rule rule_type](examples/e2bnf/images-e2bnf/item_name.svg "Rule item_name")

Hemos utilizados su propia notación para identificar los atributos relevantes dentro la regla. `name` nos indicará el nombre del campo del objeto donde se almacenará el valor. Después del símbolo '=' podemos especificar si el campo se corresponde con un atributo sencillo o se trata de una lista (*multiple* = true). En caso de que se trate de una lista, adicionalmente podremos especificar si se debe comprobar si el valor es único dentro de la lista, siendo *check* el valor por el que se está indexando.

Si el atributo es sencillo se usará el método del tipo `setAtributo(valor)` para asiganr el valor. Si el atributo representa una lista, se usará el método del tipo `addToAtributos(valor)`, constuyéndose el plural a partir del nombre del atributo, que se supone en inglés. Las reglas para el plural están bastante completas (sacadas de github), pero seguro que algún caso falla. Eran mucho más simples, pero me he picado al documentar esto y he buscado algo más potente por internet ;-)

Vamos a ver con un ejemplo las diferentes versiones del código generado según la expresión de `item_name` utilizada.

```
class_spec <> ::= "class" name=IDENT
               [ "extends" superclass=IDENT ]
               [ "implements" interface=+IDENT { "," interface=+IDENT }* ]
               "{" { member=?name+member_spec }* "}" .

```

La regla `class_spec` define de forma muy sencilla la especificación de una clase. Vemos que se usa la asignación de un atributo simple para *name* y para *superclass*, de un argumento múltiple para *interface* y de un argumento múltiple con comprobación de unicidad para el atributo *member*.

Vemaos el código que se generaría para está regla en PHP:

```php
    protected function parseClassSpec(): ClassSpec
    {
        $stream = $this->getStream();

        $classSpec = new ClassSpec();

        $this->beginRule(Rules::CLASS_SPEC, $classSpec, true);

        $stream->expect(Token::IDENT, Keywords::K_CLASS);

        $name = $stream->expect(Token::IDENT)->value;
        $classSpec->setName($name);

        if ($stream->test(Token::IDENT, Keywords::K_EXTENDS)) {
            $stream->expect(Token::IDENT, Keywords::K_EXTENDS);

            $superclass = $stream->expect(Token::IDENT)->value;
            $classSpec->setSuperclass($superclass);
        }

        if ($stream->test(Token::IDENT, Keywords::K_IMPLEMENTS)) {
            $stream->expect(Token::IDENT, Keywords::K_IMPLEMENTS);

            $interface = $stream->expect(Token::IDENT)->value;
            $classSpec->addToInterfaces($interface);

            while ($stream->test(Token::SYMBOL, ',')) {
                $stream->expect(Token::SYMBOL, ',');

                $interface = $stream->expect(Token::IDENT)->value;
                $classSpec->addToInterfaces($interface);
            }
        }
        
        $stream->expect(Token::SYMBOL, '{');

        while ($stream->test(Token::IDENT)) {
            $member = $this->parseMemberSpec();
            if (!is_null($classSpec->findInMembers($member->getName()))) {
                $this->semanticError($member, "An entry '{$member->getName()}' already exists in the 'members' list");
            }
            $classSpec->addToMembers($member);
        }

        $stream->expect(Token::SYMBOL, '}');

        $this->endRule(Rules::CLASS_SPEC, $classSpec, true);

        return $classSpec;
    }
```

Ignoramos por el momento los detalles sobre la creación del objeto ` $classSpec` y los *hooks* insertados para el posterior procesamiento del mismo. Estos se aordarán más adelante. 

Se puede observar como el nombre de la clase, que es un atributo sencillo, se establece a partir del valor del primer identificador en las líneas:

```php
        $name = $stream->expect(Token::IDENT)->value;
        $classSpec->setName($name);
```

De igual forma se establece, de manera opcional, el valor de la superclase en el código siguiente:

```php
        $superclass = $stream->expect(Token::IDENT)->value;
        $classSpec->setSuperclass($superclass);
```

Sin embargo, para los atributos de valor múltiple el código generado difiere ligeramente. Si no se debe comprobar la unicidad (o no se puede) el código es el siguiente:

```php
        $interface = $stream->expect(Token::IDENT)->value;
        $classSpec->addToInterfaces($interface);
```

Nos podemos fijar que para la generación del método `addToInterfaces()` la herramienta ha convertido el valor de atributo `interface` al plural. En este caso, dado que el valor insertado es una simple cadena, la unicidad no se podría comprobar, ya que la implementación del atributo `interfaces` es una lista de cadenas y no un mapa/diccionario. Este tipo de comprobaciones de unicidad todavía no está soportada. 

Sin embargo, al insertar la especificación de un nuevo miembro en la lista `members` la comprobación de unicidad sí que está disponible, dado que lo que se inserta en la lista son objetos. En este caso, se utiliza el atributo `name` de los objetos del tipo `MemberSpec` para indexar la lista y el método `findInMembers($name)` para averiguar si ya existe un objeto con el mismo nombre en la lista.  

A continuación se muestra el código resultante:

```php 
        $member = $this->parseMemberSpec();
        if (!is_null($classSpec->findInMembers($member->getName()))) {
            $this->semanticError($member, "An entry '{$member->getName()}' already exists in the 'members' list");
        }
        $classSpec->addToMembers($member);
```

### *rule_name*

Por otro lado, `rule_type` nos permite especificar el tipo del objeto manejado por una regla y como lo maneja. 

```
rule_type ::= '<' [ '$' varname=IDENT | reference='&' | implicit='!' ]
                  [ type=IDENT [ '|' [ alias=IDENT ] ] ['=' default=IDENT ] ] '>' .
```

Como se puede observar se ha utilizado la misma notación que utilizamos en `item_name` para identificar los nombres de los campos relevantes.

Por claridad vamos a incluir el *railroad* de esta regla:

![Rule rule_type](examples/e2bnf/images-e2bnf/rule_type.svg "Rule rule_type")

Veamos los casos posibles. 

1. Si no se especifica `type`, indica que el tipo se deriva del nombre de la regla, es decir, Se transforma el nombre de la regla de *snake case* a *camel case* siendo ese el tipo resultante. 

        nombre_regla <> ::= ... .

    da lugar a que el tipo sea `NombreRegla`. 

    En general, el objeto se creará nuevo y se devolvera como valor de la función que implementa la
    regla, salvo por los modificadores que se comentan a continuación.

2. El tipo se puede preceder de una de los siguientes modificadores: `$`, `&` o `!`. 

    * `$` indica que el objeto nuevo no se devuelve, sino que se le asigna al atributo del propio objeto analizador especificado por `varname`.
    * `&` (*reference*) indica que no se debe crear un objeto de dicho tipo sino que la regla invocante nos lo pasará por referencia. 
    * `!` (*implicit*) indica que no se debe crear un objeto nuevo, sino que se devolverá el objeto devuelto por alguno de los elementos utilizados dentro de la regla. Es decir, esta regla sólo hace de tunel del dato real. 

3. Si el tipo que se ha especificado y es básico (bool, int, float o string) se pueden establecer alias, es decir, se puede devolver el valor de una constante que defina el valor. Además con `default` se puede definir el valor por omisión. En caso de que se use con `alias` será el nombre de una constante. Las constantes, al igual que los tipos se transformarán de *snake case* a *camel case*. Si *alias* no se especifica, se supone que la constante está definida en un tipo derivado del nombre de la regla. Dado que como valor `default` sólo se pueden usar identificadores, los únicos tipos que se pueden usar sin alias son `bool` (el valor será *true* o *false*) y `string` (el valor será "default" ).

     En este caso, los valores de `name` definidos en los `item_name` no especificarán el nombre del atributo, sino la constante o valor que se debe devolver. 

Vamos a poner algunos ejemplos de los casos anteriores y el código que se generaría.  

Como ejemplo utilizaremos una versión más completa del ejemplo anterior.

```
model_spec <$model> ::= 
        { class=?name+class_spec }+ .

class_spec <> ::= 
        class_def "{" class_body "}" .

class_def <&class_spec> ::=
        "class" name=IDENT
        [ "extends" superclass=IDENT ]
        [ interfaces_list ] .

interfaces_list <&class_spec> ::=
        "implements" interface=?name+ interface_spec { ","  interface=?name+ interface_spec }* .

interface_spec <> ::= 
        visibility=interface_visibility name=+IDENT .

interface_visibility <int|visibility=public> ::=
        [ public="public" | protected="protected" ] .

class_body <&class_spec> ::=
        { member=?name+ member_spec }* .

member_spec <!member_element> ::= 
        member_element=attribute_spec | 
        member_element=reference_spec .

attribute_spec <> ::= 
        name=IDENT ":" type=IDENT .

reference_spec <> ::= 
        name=IDENT "->" type=IDENT .
```

#### Modificador de asignación a atributo `$`

Comencemos por el modificador de asignación a atributo `$` utilizado en la regla `model_spec`. 

```
model_spec <$model> ::= { class=?name+class_spec }+ .
```

La especificación del tipo indica que se debe asignar el resultado al atributo `model` en vez de devolverlo. El tipo de la regla se deriva en este caso del nombre de la propia reglas y sera `ModelSpec`. Sería equivalente a la definición: 

```
model_spec <$model model_spec> ::= { class=?name+class_spec }+ .
```

Veamos el código generado:

```php 
   protected function parseModelSpec()
    {
        $stream = $this->getStream();

        $this->model = new ModelSpec();

        $this->beginRule(Rules::MODEL_SPEC, $this->model, true);

        do {
            $class = $this->parseClassSpec();
            if (!is_null($this->model->findInClasses($class->getName()))) {
                $this->semanticError($class, "An entry '{$class->getName()}' already exists in the 'classes' list");
            }
            $this->model->addToClasses($class);

        } while ($stream->test(Token::IDENT, Keywords::K_CLASS));

        $this->endRule(Rules::MODEL_SPEC, $this->model, true);
    }
```

Vemos que se crea el objeto del tipo `ModelSpec` y se le asigna al atributo `model` del propio analizador. El objeto no es devuelto por la propia función. 
Este tipo de comportamiento parece únicamente adecuado para la regla raiz o primera regla de la gramática. 

#### Modificador de tipo por referencia `&`

Vamos a continuación con el modificador de tipo por referencia `&` que afecta a la regla `class_spec` y sus *descendientes*.

```
class_spec <> ::= class_def "{" class_body "}" .

class_def <&class_spec> ::=
        "class" name=IDENT
        [ "extends" superclass=IDENT ]
        [ interfaces_list ] .
...

class_body <&class_spec> ::=
        { member=?name+member_spec }* .
...
```

La regla `class_spec` tiene el tipo implícito, igual que tenía en el ejemplo original, pero las dos reglas *descendientes* usan un tipo pasado por referencia (`&class_spec`). Veamos qué consecuencias tiene esta definición.

La regla `class_spec` creará un objeto del tipo `ClassSpec` que devolverá al finalizar la función. Sin embargo, dado que sus descendientes esperan ese tipo por referencia la regla cliente se lo pasará a las funciones correspondientes como un parámetro. 

Veamos el código generado para la regla `class_spec`:

```php 
    protected function parseClassSpec(): ClassSpec
    {
        $stream = $this->getStream();

        $classSpec = new ClassSpec();

        $this->beginRule(Rules::CLASS_SPEC, $classSpec, true);

        $this->parseClassDef($classSpec);

        $stream->expect(Token::SYMBOL, '{');

        $this->parseClassBody($classSpec);

        $stream->expect(Token::SYMBOL, '}');

        $this->endRule(Rules::CLASS_SPEC, $classSpec, true);

        return $classSpec;
    }
```

El código de las reglas que esperan el tipo por referencia tienen el aspecto siguiente:

```php 
    protected function parseClassDef(ClassSpec $classSpec)
    {
        ...
    }
```

En este caso, las funciones que implementan las reglas oportunas reciben el objeto como un parámetro desde la regla cliente que modificarán de la forma oportuna.

#### Modificador de tipo implícito `!`

El último modificador que nos queda por ver es el modificador de tipo implícito `!`. En este caso, lo que indica es que la regla afectada no debe crear un objeto del tipo oportuno, sino que debe devolver el objeto devuelto por una las reglas descendientes. Se supone que las reglas descendientes crearán objetos de un clase derivada del tipo de la regla actual. 

Veamos este ejemplo con la regla `member_spec`. 

```
member_spec <!member_element> ::= 
        member_element=attribute_spec | 
        member_element=reference_spec .
                    
attribute_spec <> ::= name=IDENT ":" type=IDENT .

reference_spec <> ::= name=IDENT "->" type=IDENT .        
```

El tipo de la regla `member_spec` es `MemberElement`, sin embargo la función que implementa la regla no creará ningún objeto de este tipo (que podría ser abstracto) sino que devolverá el valor devuelto por la regla `attribute_spec` o  `reference_spec`. 

Nos fijamos que para que esto tenga lugar, el *item name* de ambas reglas debe coincidir con el nombre del tipo de la regla, en este caso, `member_element`.

A continuación se muestra la implementación de la regla `member_spec`:

```php
    protected function parseMemberSpec(): MemberElement
    {
        $stream = $this->getStream();

        $memberElement = null;

        $this->beginRule(Rules::MEMBER_SPEC, null, false);

        if ($stream->test(Token::IDENT, null)) {
            if ($stream->look(1)->type == Token::SYMBOL) {
                switch ($stream->look(1)->value) {
                    case ':':
                        $memberElement = $this->parseAttributeSpec();
                        break;
                    case '->':
                        $memberElement = $this->parseReferenceSpec();
                        break;
                    default:
                        $stream->unexpectedToken($stream->look(1), "':' | '->'");
                }
            } else {
                $stream->unexpectedToken($stream->look(1), "':' | '->'");
            }
        } else {
            $stream->unexpectedToken($stream->look(0), "<ident>");
        }

        $this->endRule(Rules::MEMBER_SPEC, null, false);

        return $memberElement;
    }
```

Se puede observar que la variable que contendrá el objeto `$memberElement` se inicializa a `null`, para posteriormente asignarle un objeto del tipo `AttributeSpec` o  `ReferenceSpec`, siempre y cuando no haya errores sintácticos en el texto que se está analizando. 

La implementación de las reglas `attribute_spec` o  `reference_spec` es la convencional con el tipo por defecto derivado del nombre de la regla.

#### Constantes y valores por omisión

Para las reglas que devuelven un tipo básico (bool, int, float o string) se puede establecer el valor por omisión que debe devolver la regla y si se debe usar algún tipo de constante predefinida.

El ejemplo se puede observar en la regla `interface_visibility`. 

```
interface_visibility <int|visibility=public> ::=
        [ public="public" | protected="protected" ] .
```

Enesta regla se está indicando que el tipo devuelto será de tipo entero (`int`), pero que para devolver los valores se utilizarán las constantes definidas en la clase `Visiblity`. En este caso las constantes serán `public` y `protected`, siendo  `public` el valor por omisión. 

Se muestra a continuación el código que implementa dicha regla:

```php 
    protected function parseInterfaceVisibility(): int
    {
        $stream = $this->getStream();

        $interfaceVisibility = Visibility::Public;

        $this->beginRule(Rules::INTERFACE_VISIBILITY, null, false);

        if ($stream->test(Token::IDENT, [Keywords::K_PUBLIC, Keywords::K_PROTECTED])) {
            switch ($stream->current()->value) {
                case Keywords::K_PUBLIC:
                    $stream->expect(Token::IDENT, Keywords::K_PUBLIC);
                    $interfaceVisibility = Visibility::Public;
                    break;
                case Keywords::K_PROTECTED:
                    $stream->expect(Token::IDENT, Keywords::K_PROTECTED);
                    $interfaceVisibility = Visibility::Protected;
                    break;
                default:
                    $stream->unexpectedToken($stream->look(0), "'public' | 'protected'");
            }
        }

        $this->endRule(Rules::INTERFACE_VISIBILITY, null, false);

        return $interfaceVisibility;
    }
```

Como se puede observar, el valor por omisión es necesario dado que la especificación de la visibilidad *public* o *protected* es opcional, en cuyo caso se utilizará la visibilidad *public*.

Si las constantes se hubieran definido en la clase `InterfaceVisibility`, la declaración de la regla seráin un poco más sencilla, como se muestra a continuación:

```
interface_visibility <int|=public> ::=
        [ public="public" | protected="protected" ] .
```

Se debe hacer notar que para el uso de constantes el símbolo `|` debe estar presente. 

Si la especificación de la visibilidad no fuera opcional, la definición de la regla no requeriría el valor por omisión y quedaría como sigue:

```
interface_visibility <int|> ::=
        public="public" | protected="protected" .
```

El uso de valores por omisión sin incluir el uso de constantes sólo es posible para las reglas de tipo `bool` o `string`, como ya se ha mencionado con anterioridad.


