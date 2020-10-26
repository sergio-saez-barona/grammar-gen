<?php

namespace IGrammar\Lang\php;

$lexer = new LexerGrammar($dom);
$lexer->process();

$parser = new ParserGrammar($dom);
$parser->process();

$text = "";

/* LEXER info */
$text .= $lexer->getLexer();

/* PARSER info */
$text .= $parser->getParser();

/* OUTPUT */
file_put_contents($cdt_output, $text);
