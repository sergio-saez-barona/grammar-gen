<?php


namespace IGrammar\Lang\php;


use ItiCps\Code\Facades\Code;

class PhpBuilder extends CodeBuilder
{

    public function run($dom) {

        Code::setCurrentLanguage("php");

        $lexer = new LexerGrammar($dom);
        $lexer->process();

        $parser = new ParserGrammar($dom);
        $parser->process();

        $text = "";

        /* LEXER info */
        $text .= $lexer->getLexer();

        /* PARSER info */
        $text .= $parser->getParser();

    }
}