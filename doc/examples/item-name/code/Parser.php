<?php
/**
 * @file Parser.php
 * 
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 */

namespace Example\Parser;

use Ssaezba\ParserSupport\ScannerBase;

use Example\Model\AttributeSpec;
use Example\Model\ClassSpec;
use Example\Model\MemberSpec;
use Example\Model\ReferenceSpec;

class Parser extends \Ssaezba\ParserSupport\ParserBase
{
    use ParserCode;


    public function parseMainRule()
    {
        $stream = $this->getStream();

        $this->parseClassSpec();

        $stream->expect(Token::EOF);
    }

    protected function getScanner(): ScannerBase
    {
        if (!isset($this->scanner)) {
            $this->scanner = new Scanner();
        }

        return $this->scanner;
    }

    /**** PARSER RULES ************************/

    /*
     * @rule:
     * class_spec ::=
     *     "class" name=IDENT [ "extends" superclass=IDENT ] [ "implements" interface=IDENT { ',' interface=IDENT }* ]
     *         '{' { member=member_spec }* '}' .
     */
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

    /*
     * @rule:
     * member_spec ::=
     *     member_spec=attribute_spec
     *     | member_spec=reference_spec .
     */
    protected function parseMemberSpec(): MemberSpec
    {
        $stream = $this->getStream();

        $memberSpec = null;

        $this->beginRule(Rules::MEMBER_SPEC, null, false);

        if ($stream->test(Token::IDENT, null)) {
            if ($stream->look(1)->type == Token::SYMBOL) {
                switch ($stream->look(1)->value) {
                    case ':':
                        $memberSpec = $this->parseAttributeSpec();

                        break;
                    case '->':
                        $memberSpec = $this->parseReferenceSpec();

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

        return $memberSpec;
    }

    /*
     * @rule:
     * attribute_spec ::=
     *     name=IDENT ':' type=IDENT .
     */
    protected function parseAttributeSpec(): AttributeSpec
    {
        $stream = $this->getStream();

        $attributeSpec = new AttributeSpec();

        $this->beginRule(Rules::ATTRIBUTE_SPEC, $attributeSpec, true);

        $name = $stream->expect(Token::IDENT)->value;
        $attributeSpec->setName($name);

        $stream->expect(Token::SYMBOL, ':');

        $type = $stream->expect(Token::IDENT)->value;
        $attributeSpec->setType($type);

        $this->endRule(Rules::ATTRIBUTE_SPEC, $attributeSpec, true);

        return $attributeSpec;
    }

    /*
     * @rule:
     * reference_spec ::=
     *     name=IDENT '->' type=IDENT .
     */
    protected function parseReferenceSpec(): ReferenceSpec
    {
        $stream = $this->getStream();

        $referenceSpec = new ReferenceSpec();

        $this->beginRule(Rules::REFERENCE_SPEC, $referenceSpec, true);

        $name = $stream->expect(Token::IDENT)->value;
        $referenceSpec->setName($name);

        $stream->expect(Token::SYMBOL, '->');

        $type = $stream->expect(Token::IDENT)->value;
        $referenceSpec->setType($type);

        $this->endRule(Rules::REFERENCE_SPEC, $referenceSpec, true);

        return $referenceSpec;
    }

}

