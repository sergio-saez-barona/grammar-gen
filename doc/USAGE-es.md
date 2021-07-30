# Utilización de la herramienta

[[_TOC_]]

## Introducción

En este documento se va a describir la utilización de la herramienta `iti-grammar-tool` para la generación de analizadores y cómo completar el código de los mismos con lso comportamientos específicos de cada DSL.

## Invocación de la herramienta

La herramienta `iti-grammar-tool` dispone de varias opciones para comprobar la corrección de una gramática, para generar documentación en varios formatos, etc. Sin embargo, este documento se centrará únicamente en la generación de código. 

La ayuda actual de la herramienta para la orden de generación de código es la siguiente:

```
    ______________   ______                                             ______            __
   /  _/_  __/  _/  / ____/________ _____ ___  ____ ___  ____ ______   /_  __/___  ____  / /
   / /  / /  / /   / / __/ ___/ __ `/ __ `__ \/ __ `__ \/ __ `/ ___/    / / / __ \/ __ \/ / 
 _/ /  / / _/ /   / /_/ / /  / /_/ / / / / / / / / / / / /_/ / /       / / / /_/ / /_/ / /  
/___/ /_/ /___/   \____/_/   \__,_/_/ /_/ /_/_/ /_/ /_/\__,_/_/       /_/  \____/\____/_/   
iti-grammar-tool version 0.4 2021-07-15

Generates parser and scanner code in the selected high level language

Usage:
  code [options] <input-grammar>

Arguments:
  input-grammar [required]                  The EBNF grammar file

Options:
    -f, --filter <value>                    Apply a specific filter to the input grammar
                                               Values: expand, inline
    -L, --lang <lang> [required]            Language for the generated code
                                               Values: php
        --ns <namespace> [required]         Parser namespace
        --model <namespace> [required]      Model namespace
        --[no-]rule-process                 Add code to call the beginRule/endRule method before/after each rule
                                               Status: true
        --[no-]model-factory                Use a factory method to create model objects
                                               Status: false
    -k, --max-k <number>                    Maximum allowed lookahead value for a valid LL(k) grammar
                                               Default: '2' 
    -o, --outputdir <path> [required]       Output directory

```

Como se puede ver la orden de invocación será:

```bash
$ iti-grammar-tool code [options] <input-grammar>
```

Donde `input-grammar` será un fichero en formato EBNF extendido y las opciones mínimas requeridas son:

* `--lang` para especificar el lenguaje de generación de código. Actualmente el único con soporte completo es php. 
* `--ns` para indicar el espacio de nombres que se debe utilizar para el código generado. 
* `--model` para indicar el espacio de nombres que se debe utilizar para los objetos del modelo de datos que utilizará el analizador para almacenar el AST.
* `--outputdir` para indicar el directorio de salida donde se alojará el código generado.

Existen algunas opciones que se pueden habilitar/deshabilitar con respecto al código generado. Estás son las siguientes:

* `--scanner-code` indica que se debe incluir código para poder extender el comportamiento del *scanner* generado.

  La opción se encuentra habilita por omisión. Se desactiva con `--no-scanner-code`.

* `--parser-code` indica que se debe incluir código para poder extender el comportamiento del analizador generado.

  La opción se encuentra habilita por omisión. Se desactiva con `--no-parser-code`.

* `--model-factory` indica que se debe usar una función factoría para crear los objetos del modelo en vez de crearlos directamente. Esto permite tener diferentes modelos de datos con la misma interfaz que den soporte a diferentes funcionalidades. El uso de esta opción se detalla más adelante. 

  La opción se encuentra deshabilitada por omisión y requiere que la opción `--parser-code` esté habilitada.

## Código generado para el analizador

A continuación se detalla qué ficheros genera la herramienta, el contenido de los mismos y su uso. De momento todos los detalles se basan en la implementación para el lenguaje PHP. Podría cambiar ligeramente cuando se añada el soporte para otros lenguajes. 

En este momento los ficheros generados por la herramienta son los siguientes. Se omiten las extensiones que dependen directamente del lenguaje de implementación. En la actualidad `.php`.

* `Keywords` contiene la clase `Keywords` con las constantes de las cadenas utilizadas como palabras clave en la gramática de entrada.  
* `Rules` contiene la clase `Rules` con las constantes de las cadenas utilizadas como identificadores de las reglas. Se define para su uso en las funciones definidas por el usuario `beginRule`/`endRule`.
* `Objects` contiene la clase `Objects` con las constantes de las cadenas utilizadas como identificadores de los tipos de objetos del modelo. Se define para su uso en la función definida por el usuario `createObject`. Este fichero solo se crea si la opción `model-factory` está activa. 
* `Token` extiende la clase `TokenBase` para añadir los *tokens* específicos de la gramática de entrada. 
* `Scanner` contiene la extensión de la clase `ScannerBase` especificando los símbolos utilizados por la gramática así como la definición de los *tokens* específicos definidos en `Token`, si los hubiera.
* `Parser` es el fichero principal y contiene la implementación de todas las reglas de la gramática, así como las funciones `parseMainRule()`, punto de entrada del analizador, y `getScanner()`, que permite crear el *scanner* específico para la gramática de entrada.  

## Configuración del proyecto

Para utilizar el código generado se deben incluir las siguientes líneas en el fichero `composer.json`:

```json 
{
  "require": {
    "iticps/appsupport": "dev-master",
    "iticps/parsersupport": "dev-master"
  },
  "repositories": [
    {
      "type": "git",
      "url": "git@gitlab.iti.upv.es:cps/repositories/app-support.git"
    },
    {
      "type": "git",
      "url": "git@gitlab.iti.upv.es:cps/repositories/parser-support.git"
    }
  ]
}
```

## Añadir código adicional al analizador

Para añadir código específico que complete el comportamiento del analizador y el *scanner* generados se utilizan los *traits* incluidos desde los ficheros generados: `ParserCode` y `ScannerCode`. Estos *traits* solo se incluyen si están habilitadas las opciones correspondientes `parser-code` y `scanner-code` respectivamente.

### `ScannerCode`

En este fichero se debe incluir la función `init()` que se ejecutará justo después de crear un objeto *scanner* e inicializarlo. El código incluido ahí permite cambiar el comportamiento del *scanner* ligeramente. 

Por ejemplo, se pueden cambiar los símbolos utilizados para los comentarios de línea y de bloque que están establecidos por omisión al estilo "C". Para ello se utilizarán los métodos de la clase `ScannerBase` `setLineComment($string)` y `setBlockComment($begin, $end)`. 

También se puede cambiar la prioridad de procesamiento de alguno de los *tokens* predefinidos o de los definidos en la gramática. Esta acción se debe llevar a cabo con **sumo** cuidado, dado que puede cambiar el comportamiento completo del *scanner*.

Si dos *tokens* se consideran equivalentes en la gramática, aquí se puede definir un alias para simplificar el uso de los mismos en dicha gramática. 

Veamos un ejemplo de esto último. Supongamos que se ha definido un nuevo *token* `LONG_STRING` que permite introducir cadenas que incluyan saltos de línea. Este *token* comienza y termina con unas triples comillas dobles ("""). Para que su detección sea correcta, este token deberá tener más prioridad que el token `STRING` que utiliza solo un par de comillas dobles. Además queremos utilizar tanto las cadenas normales como las cadenas largas en los mismos sitios dentro de la gramática. 

El código necesario para realizar ambos cambios sería el mostrado a continuación:

```php 
trait ScannerCode
{
    public function init()
    {
        // Normal strings have priority 20
        $this->getToken(Token::LONG_STRING)->setPriority(10);
        $this->setTokenAlias(Token::LONG_STRING, Token::STRING);
    }
}
```

A partir de ese momento en la gramática solo será necesario usar los *tokens* de tipo `STRING`, pues cuando el *scanner* detecte un `LONG_STRING` lo convertirá en un `STRING`.

### `ParserCode`

En este fichero se deben implementar las funciones `beginRule`, `endRule` y `createObject` siempre y cuando se hayan definido las opciones oportunas.  

Las funciones `beginRule` y `endRule` tienen la siguiente interfaz:

```php 
   protected function beginRule(string $ruleId, ?object $node, bool $isNew);
   protected function endRule(string $ruleid, ?object $node, bool $isNew);
```

Ambas funciones reciben:

* `$rule` es el identificador de la regla, tal como se define en el fichero `Rules`, 
  
* `$node` es el objeto utilizado en la regla si existe o `null` en caso contrario,

* `$isNew` indicará con `true` que el objeto se ha creado en esa regla o `false` si lo ha recibido por referencia o desde alguno de sus descendientes.  

Por otr lado, la función `createObject` tiene la siguiente interfaz:

```php 
   protected function createObject(string $classId): object;
```

Recibe un único parámetro:

* `$classId` es el identificador del objeto que se debe crear tal como se define en el fichero `Objects`. 

Deberá devolver un objeto del tipo oportuno.  
