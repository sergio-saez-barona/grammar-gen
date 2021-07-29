/* AADL lexical scanner 
 Author: Ismael Ripoll (Jun 2013)

*/

%option case-insensitive yylineno nodefault

%s SYMBOL

 
%{ /* ============================================================*/
#define DEBUG 1

#ifdef DEBUG
#define SCAN_EMIT(token) do {printf(" [lex:%s] ", #token ); return token;}while(0)
#define P_DEBUG printf
#else
#define SCAN_EMIT(token) return(token)
#define P_DEBUG(...) do{}while(0)
#endif
#include "Aadl-parser.tab.h"

int linenumber=1;

%} /* ============================================================*/




%%
<INITIAL,SYMBOL>{
[ \t]+              { ; }   /* Ignore white spaces*/
\n                  { BEGIN(INITIAL); linenumber++;}
"--".*/\n           { BEGIN(INITIAL); P_DEBUG("Comment: [%s]\n",yytext); }



[0-9]+"#"[0-9a-fAF][_0-9a-fAF]*"#"             {   SCAN_EMIT(AT_BASED_INTEGER_LITERAL);}
[0-9][_0-9]*                                   {   SCAN_EMIT(AT_NUMERAL);}
[0-9][_0-9]*"E"+?[0-9][_0-9]*                 { BEGIN SYMBOL;  yylval.strval=yytext;  SCAN_EMIT(AT_DECIMAL_INTEGER_LITERAL);}    

-?[0-9]+"."[0-9]* |
-?"."[0-9]+ |
-?[0-9]+E[-+]?[0-9]+ |
-?[0-9]+"."[0-9]*E[-+]?[0-9]+ |
-?"."[0-9]+E[-+]?[0-9]+ { BEGIN SYMBOL;  yylval.strval=yytext;  SCAN_EMIT(AT_DECIMAL_REAL_LITERAL); }



\"[^\"]*\"          { BEGIN SYMBOL;
                      P_DEBUG("[%s]",yytext); 
                      yylval.strval=yytext ;
                      SCAN_EMIT(AT_STRING); 
                    }

"#"                 { BEGIN INITIAL; SCAN_EMIT( AT_SHARP_SIGN ); }
","                 { BEGIN INITIAL; SCAN_EMIT( AT_COMMA );  }
"+"                 { BEGIN INITIAL; SCAN_EMIT( AT_PLUS );  }
"-"                 { BEGIN INITIAL; SCAN_EMIT( AT_MINUS );  }
"*"                 { BEGIN INITIAL; SCAN_EMIT( AT_MULTIPLY );  }
"/"                 { BEGIN INITIAL; SCAN_EMIT( AT_DIVIDE );  }
"."                 { BEGIN INITIAL; SCAN_EMIT( AT_DOT );  }
";"                 { BEGIN INITIAL; SCAN_EMIT( AT_SEMICOLON );  }
"<"                 { BEGIN INITIAL; SCAN_EMIT( AT_LESS_THAN_SIGN );  }
"="                 { BEGIN INITIAL; SCAN_EMIT( AT_EQUALS_SIGN );  }
">"                 { BEGIN INITIAL; SCAN_EMIT( AT_GREATER_THAN_SIGN );  }
"=>"                { BEGIN INITIAL; SCAN_EMIT( AT_ASSOCIATION );  }
"+=>"               { BEGIN INITIAL; SCAN_EMIT( AT_ADDITIVE_ASSOCIATION );  }
"->"                { BEGIN INITIAL; SCAN_EMIT( AT_CONNECTION );  }
                  /* "->>"               { BEGIN INITIAL; SCAN_EMIT( AT_DELAYED_CONNECTION );  }*/
"<->"               { BEGIN INITIAL; SCAN_EMIT( AT_BIDIRECTION_CONNECTION );  }
".."                { BEGIN INITIAL; SCAN_EMIT( AT_INTERVAL );  }
"::"                { BEGIN INITIAL; SCAN_EMIT( AT_COLON_COLON );  }
":"                 { BEGIN INITIAL; SCAN_EMIT( AT_COLON );  }
"("                 { BEGIN INITIAL; SCAN_EMIT( AT_LEFT_PARENTHESIS );  }
")"                 { BEGIN INITIAL; SCAN_EMIT( AT_RIGHT_PARENTHESIS );  }
"["                 { BEGIN INITIAL; SCAN_EMIT( AT_LEFT_SQUARE_BRACKET );  }
"]"                 { BEGIN INITIAL; SCAN_EMIT( AT_RIGHT_SQUARE_BRACKET );  }
"{"                 { BEGIN INITIAL; SCAN_EMIT( AT_LEFT_CURLY_BRACKET );  }
"}"                 { BEGIN INITIAL; SCAN_EMIT( AT_RIGHT_CURLY_BRACKET );  }
"-["                { BEGIN INITIAL; SCAN_EMIT( AT_LEFT_STEP_BRACKET );  }
"]->"               { BEGIN INITIAL; SCAN_EMIT( AT_RIGHT_STEP_BRACKET );  }
"{**"               { BEGIN INITIAL; SCAN_EMIT( AT_BEGIN_ANNEX );  }
"**}"               { BEGIN INITIAL; SCAN_EMIT( AT_END_ANNEX );  }

}  /* ****************************  END SYMBOL STATE */		      
       
		      
<INITIAL>{
"aadlboolean"       { SCAN_EMIT( AT_AADLBOOLEAN ); }
"aadlinteger"       { SCAN_EMIT( AT_AADLINTEGER ); }
"aadlreal"          { SCAN_EMIT( AT_AADLREAL ); }
"aadlstring"        { SCAN_EMIT( AT_AADLSTRING ); }
"abstract"          { SCAN_EMIT( AT_ABSTRACT ); }
"access"            { SCAN_EMIT( AT_ACCESS ); }
"all"               { SCAN_EMIT( AT_ALL ); }
"and"               { SCAN_EMIT( AT_AND ); }
"annex"             { SCAN_EMIT( AT_ANNEX ); }
"applies"           { SCAN_EMIT( AT_APPLIES ); }
"binding"           { SCAN_EMIT( AT_BINDING ); }
"bus"               { SCAN_EMIT( AT_BUS ); }
"calls"             { SCAN_EMIT( AT_CALLS ); }
"classifier"        { SCAN_EMIT( AT_CLASSIFIER ); }
"connections"       { SCAN_EMIT( AT_CONNECTIONS ); }
"constant"          { SCAN_EMIT( AT_CONSTANT ); }
"compute"           { SCAN_EMIT( AT_COMMPUTE);}
"data"              { SCAN_EMIT( AT_DATA ); }
"delta"             { SCAN_EMIT( AT_DELTA ); }
"device"            { SCAN_EMIT( AT_DEVICE ); }
"end"               { SCAN_EMIT( AT_END ); }
"enumeration"       { SCAN_EMIT( AT_ENUMERATION ); }
"event"             { SCAN_EMIT( AT_EVENT ); }
"extends"           { SCAN_EMIT( AT_EXTENDS ); }
"false"             { SCAN_EMIT( AT_FALSE ); }
"true"              { SCAN_EMIT( AT_TRUE ); }
"feature"           { SCAN_EMIT( AT_FEATURE ); }
"features"          { SCAN_EMIT( AT_FEATURES ); }
"flow"              { SCAN_EMIT( AT_FLOW ); }
"flows"             { SCAN_EMIT( AT_FLOWS ); }
"group"             { SCAN_EMIT( AT_GROUP ); }
"implementation"    { SCAN_EMIT( AT_IMPLEMENTATION ); }
"in"                { SCAN_EMIT( AT_IN ); }
"inherit"           { SCAN_EMIT( AT_INHERIT ); }
"initial"           { SCAN_EMIT( AT_INITIAL ); }
"inverse"           { SCAN_EMIT( AT_INVERSE ); }
"is"                { SCAN_EMIT( AT_IS ); }
"list"              { SCAN_EMIT( AT_LIST ); }
"memory"            { SCAN_EMIT( AT_MEMORY ); }
"mode"              { SCAN_EMIT( AT_MODE ); }
"modes"             { SCAN_EMIT( AT_MODES ); }
"none"              { SCAN_EMIT( AT_NONE ); }
"not"               { SCAN_EMIT( AT_NOT ); }
"of"                { SCAN_EMIT( AT_OF ); }
"or"                { SCAN_EMIT( AT_OR ); }
"out"               { SCAN_EMIT( AT_OUT ); }
"package"           { SCAN_EMIT( AT_PACKAGE ); }
"parameter"         { SCAN_EMIT( AT_PARAMETER ); }
"path"              { SCAN_EMIT( AT_PATH ); }
"port"              { SCAN_EMIT( AT_PORT ); }
"private"           { SCAN_EMIT( AT_PRIVATE ); }
"process"           { SCAN_EMIT( AT_PROCESS ); }
"processor"         { SCAN_EMIT( AT_PROCESSOR ); }
"properties"        { SCAN_EMIT( AT_PROPERTIES ); }
"property"          { SCAN_EMIT( AT_PROPERTY ); }
"prototype"         { SCAN_EMIT( AT_PROTOTYPE); }
"prototypes"        { SCAN_EMIT( AT_PROTOTYPES); }
"provides"          { SCAN_EMIT( AT_PROVIDES ); }
"public"            { SCAN_EMIT( AT_PUBLIC ); }
"range"             { SCAN_EMIT( AT_RANGE ); }
"reference"         { SCAN_EMIT( AT_REFERENCE ); }
"refined"           { SCAN_EMIT( AT_REFINED ); }
"refines"           { SCAN_EMIT( AT_REFINES ); }
"requires"          { SCAN_EMIT( AT_REQUIRES ); }
"record"          { SCAN_EMIT( AT_RECORD ); }
"renames"          { SCAN_EMIT( AT_RENAMES ); }
"set"               { SCAN_EMIT( AT_SET ); }
"sink"              { SCAN_EMIT( AT_SINK ); }
"source"            { SCAN_EMIT( AT_SOURCE ); }
"subcomponents"     { SCAN_EMIT( AT_SUBCOMPONENTS ); }
"subprogram"        { SCAN_EMIT( AT_SUBPROGRAM ); }
"system"            { SCAN_EMIT( AT_SYSTEM ); }
"thread"            { SCAN_EMIT( AT_THREAD ); }
"to"                { SCAN_EMIT( AT_TO ); }
"type"              { SCAN_EMIT( AT_TYPE ); }
"units"             { SCAN_EMIT( AT_UNITS ); }
  /*"value"             { SCAN_EMIT( AT_VALUE ); }*/
"virtual"           { SCAN_EMIT( AT_VIRTUAL ); }
"with"              { SCAN_EMIT(AT_WITH);}
[a-zA-Z_][a-zA-Z0-9_]* { P_DEBUG(" %s->",yytext);
                         yylval.strval=yytext;
                         SCAN_EMIT(AT_IDENTIFIER);
                        }
} /*****************************  END INITIAL STATE */

[a-zA-Z_][a-zA-Z0-9_]* { SCAN_EMIT( AT_SCAN_ERROR ); }


.                  {printf("Something is not recognized\n");}

%%
/* ============================================================*/
