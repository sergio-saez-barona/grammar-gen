# iti-grammar-tool

**Nota:** Esta es la documentación completa en español.

## Introducción

Esta es una herramienta para generar el código de analizadores y documentación de la sintáxis a partir de gramáticas expresadas en EBNF.

La herramienta es capaz de:

* Generar documentación en HTML y Markdown usando diagramas de sintáxis basados en la representación *vías de tren*. 

* Exportar la gramática en formato DOM/XML.

* Generar el códgio completo de un analizador recursivo descendente por la izquierda para el lenguaje PHP basado en gramáticas LL(k). El valor máximo permitido de `k` se puede especificar. 

* Es capaz de rellenar un modelo de datos con interfaz compatible con la generada por IDML. El analizador generado tiene los *hooks* necesarios para completar el código necesario para el análisis. 

La herramienta también tiene varios filtros y órdenes que permiten verificar la correción de la gramática, simplificarla, eliminar las reglas sin usar, etc. 

## Formato de la gramática EBNF de entrada

El formato de la grámatica que se utilzia como entrada es una versión enriquecida del formato EBNF. La extensiones se corresponden con la notación necesaria para crear y rellenar el modelo de datos durante el análisis. 

### Gramática EBNF

La gramática EBNF se compone de reglas y *tokens*. Los nombres de las reglas se especifican en minusculas y los de los *tokens* en mayusculas, ambos en formato *snake*. Por ejemplo `esto_es_una_regla` y `ESTO_UN_TOKEN`. 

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

donde `IDENT` sería el nombre de una regla y `TOKENID` sería el nombre de un *token*. Los literales son cadenas de comillas dobles (`STRING`) o simples (`RSTRING`) que se utilizan para especificar los terminales (palabras clave o símbolos). En general se recomienda usar las comilas dobles para las palabras clave y las comillas simples para los símbolos. `REGEXP` es una expresión regular compatible con Perl. 


#### Reglas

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

#### *Tokens*

Los *tokens* se especifican mediante expresiones regulares compatibles con Perl, siguiendo el formato 

```
NOMBRE = expresión_regular [modificador] .
```

donde `expresión_regular` es una expresión de tipo Perl expresado como una cadena de comillas dobles ("), simples ('), o con los delimitadores `/`, `#` o `%`. El modifcador es opcional y se corresponde con una secuencia de una más letras que modifiquen el comportamiento de la expresión regular. 

Ejemplo:
```
COMENTARIO = #\/\*(.*?)\*\/# s .
```


### Extensión para especificar el modelo de datos

Para poder especificar el modelo de datos que va se va a utiliz<ar se han modificado las reglas que definen `rule` y `item`de la siguiente forma:

```
rule ::= IDENT [ rule_type ] '::=' expression '.' .
...
item ::= [ item_name ] ( IDENT | STRING | TOKENID ) .

```

donde `rule_type` define el tipo del objeto devuelto o manipulado por la regla `rule` e `item_name` define el campo del objeto que alojará el valor del elemento `item`. 

Veamos la gramática de ambas reglas.

Comenzamos con la más sencilla, `item_name`, que permite especificar en qué campo de un objeto alojaremos el valor de `item`. 

```
item_name ::= name=IDENT '=' [ [ '?' check=IDENT ] multiple='+'] .
```

Hemos utilizados su propia notación para identificar los atributos relevantes dentro la regla. `name` nos indicará el nombre del campo del objeto donde se almacenará el valor. Después del símbolo '=' podemos especificar si el campo se corresponde con un atributo sencillo o se trata de una lista (*multiple* = true). En caso de que se trate de una lista, adicionalmente podremos especificar si se debe comprobar si el valor es único dentro de la lista, siendo *check* el valor por el que se está indexando.

Si el atributo es sencillo se usará el método del tipo `setAtributo(valor)` para asiganr el valor. Si el atributo representa una lista, se usará el método del tipo `addToAtributos(valor)`, constuyéndose el plural a partir del nombre del atributo, que se supone en inglés. Las reglas para el plural están bastante completas (sacadas de github), pero seguro que algún caso falla. Eran mucho más simples, pero me he picado al documentar esto y he buscado algo más potente por internet ;-)

Por otro lado, `rule_name` nos permite especificar el tipo del objeto manejado por una regla y como lo maneja. 

```
rule_type ::= '<' [ '$' varname=IDENT | reference='&' | implicit='!' ]
                  [ type=IDENT [ '|' [ alias=IDENT ] ] ['=' default=IDENT ] ] '>' .
```

Como se puede observar se ha utilizado la misma notación que utilizamos en `item_name` para identificar los nombres de los campos relevantes.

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

3. Si el tipo que se ha especificado y es básico (bool, int, float o string) se pueden establecer alias, es decir, se puede devolver el valor de una constante que defina el valor. Además con `default` se puede definir el valor por omisión. En caso de que se use con `alias` será el nombre de una constante. Las constantes, al igual que los tipos se transformarán de *snake case* a *camel case*. Si alias no se especifica, se supone que la constante está definida en el propio tipo de la regla. Dado que como `default` sólo se pueden usar identificadores, los únicos tipos que se pueden usar sin alias son `bool` (el valor será *true* o *false*) y `string` (el valor será "default" ).

     En este caso, los valores de `name` definidos en los `item_name` no especificarán el nombre del atributo, sino la constante o valor que se debe devolver. 

Vamos a poner algunos ejemplos de los casos anteriores y el código que se generaría. 

POR HACER.

