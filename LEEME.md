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

La documentación sobre la gramática de entrada se puede encuentrar [aquí](doc/GRAMMAR-es.md).