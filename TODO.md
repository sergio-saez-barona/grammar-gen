
# Gramática

[X] Poder especificar que una regla la implementa el usuario final. 
    Interesante para cuando se quiera hacer algún truco que no se pueda definir con una gramática, v.g. las macros.

[ ] Comprobar si en los choices hay más de reglas repetidas.

[ ] Una regla que puede ser vacía (`pre ::= [ "y" ] .`) al principio de una secuencia no propaga el resto
    de la secuencia al lookahead (SyntaxItem de los identificadores se resuelve después de calcular el empty de la secuencia).
# Modelo de datos

# Generador de código

[X] Optimizar las múltiples opciones en un switch cuando múltiples generan el mismo código.  
    * Parece que funciona. 

[X] Revisar la generación de código para choices con un elemento con opción inicial.
    * Ahora SyntaxItem->mergeItem propaga empty. Parece que funciona, pero hay ir con cuidado. 
  
[ ] Eliminar los expected cuando los posibles valores ya se han comprobado.