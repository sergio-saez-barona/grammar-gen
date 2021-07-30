# Utilización de la herramienta

[[_TOC_]]

## Introducción

En este documento se va a describir la utilización de la herramienta `iti-grammar-tool` para la generación de analizadores y cómo completar el código de los mismos con lso comportamientos específicos de cada DSL.

## Invocación de la herramienta

La herramienta `iti-grammar-tool` dispone de vartias opciones para comprobar la correción de una gramática, para generar documentación en varios formatos, etc. Sin embargo, este documento se centrará únicamente en la genración de código. 

La ayuda actual de la herramienta para la orden de generación de código es la siguiente:

```
    ______________   ______                                             ______            __
   /  _/_  __/  _/  / ____/________ _____ ___  ____ ___  ____ ______   /_  __/___  ____  / /
   / /  / /  / /   / / __/ ___/ __ `/ __ `__ \/ __ `__ \/ __ `/ ___/    / / / __ \/ __ \/ / 
 _/ /  / / _/ /   / /_/ / /  / /_/ / / / / / / / / / / / /_/ / /       / / / /_/ / /_/ / /  
/___/ /_/ /___/   \____/_/   \__,_/_/ /_/ /_/_/ /_/ /_/\__,_/_/       /_/  \____/\____/_/   
iti-grammar-tool version 0.4 2021-07-15

Generates parser template code in the selected high level language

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

* `--lang` para especificar el lenguaje de generaciónde código. Actualmente el único con soporte completo es php. 
* `--ns` para indicar el espacio de nombres que se debe utilizar para el código generado. 
* `--model` para indicar el espacio de nombres que se debe utilziar para los objetos del modelo de datos que utilizará el analizador para almacenar el AST.
* `--outputdir` para indicar el directorio de salida donde se alojará el código generado.

Existen algunos opciones que se pueden habilitar/deshabilitar con respecto al código generado. Estás son las siguientes:

* `--rule-process` indica que se debe insertar código para llamar a las funciones `beginRule`/`endRule` definidas por el usuario al comienzo y al final de cada regla. El uso de estas funciones se detallará más adelante. 
  
  La opción se encuentra habilita pòr omisión. Se desactiva con `--no-rule-process`.  

* `--model-factory` indica que se debe usar una función factoría para crear los objetos del modelo en vez de crearlos directamente. Esto permite tener diferentes modelos de datos con la misma interfaz pero que den soporte a diferentes funcionalidades. El uso de está opción se detalla más adelante. 

  La opción se encuentra deshabilitada por omisión.

## Código generado para el analizador

A continuación se detalla qué ficheros genera la herramienta, el contenido de los mismos y sus uso. De momento todos los detalles se basan en la implementación para el lenguaje PHP. Podría cambair ligeramente cuando se añada el soporte para otros lenguajes. 

En este momento los ficheros generados pro la herramienta soin los siguientes. Se omiten las extensiones que dependen directamente del lenguaje de implementación. En la actualidad `.php`.

* `Keywords` contiene la clase `Keywords` con las constantes de las cadenas utilizadas como palabras clave en la gramática de entrada.  
* `Rules` contiene la clase `Rules` con las constantes de las cadenas utilizadas como identificadores de las reglas. Para su uso en las funciones definidas por el usuario `beginRule`/`endRule`. 
* `Token` extiene la clase `TokenBase` para añadir los *tokens* específicos de la gramática de entrada. 
* `Scanner` contiene la extensión de la clase `ScannerBase` especificando los símbolos utilizados por la gramática así como la definición de los *tokens* específicos definidos en `Token`, si los hubiera.
* `Parser` es el fichero principal y contiene la implementación de todas las reglas de la gramática, así como las funciones `parseMainRule()`, punto de entrada del analizador, y `getScanner()`, que permite crear el *scanner* específico para la gramática de entrada.  


## Configuración del proyecto

## Añadir código adicional al analizador