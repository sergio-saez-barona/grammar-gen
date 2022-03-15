# iti-grammar-tool

## Introducción

Esta es una herramienta para generar el código de analizadores y documentación de la sintaxis a partir de gramáticas expresadas en EBNF.

La herramienta es capaz de:

* Generar documentación en HTML y Markdown usando diagramas de sintaxis basados en la representación *vías de tren*. 

* Exportar la gramática en formato DOM/XML.

* Generar el código completo de un analizador recursivo descendente por la izquierda para el lenguaje PHP basado en gramáticas LL(k). El valor máximo permitido de `k` se puede especificar. 

* Es capaz de rellenar el modelo de datos del AST con una interfaz compatible con la generada por IDML. El analizador generado tiene los *hooks* necesarios para completar el código necesario para el análisis. 

La herramienta también tiene varios filtros y órdenes que permiten verificar la corrección de la gramática, simplificarla, eliminar las reglas sin usar, etc. 

Para ver las órdenes disponibles usar `iti-grammar-tool [list]`, donde la orden `list` es opcional.  

La documentación sobre la gramática de entrada se puede encontrar [aquí](doc/GRAMMAR-es.md).

La documentación sobre el uso del código generado se puede encontrar [aquí](doc/USAGE-es.md).
