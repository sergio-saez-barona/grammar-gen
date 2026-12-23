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
use Example\Model\InterfaceSpec;
use Example\Model\MemberSpec;
use Example\Model\ModelSpec;
use Example\Model\ReferenceSpec;
use Example\Model\Visibility;

class Parser extends \Ssaezba\ParserSupport\ParserBase
{
    use ParserCode;


    public function parseMainRule()
    {
        $stream = $this->getStream();

        $this->parseModelSpec();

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
     * model_spec ::=
     *     { class=class_spec }+ .
     */
    protected function parseModelSpec()
    {
        $stream = $this->getStream();

        $this->model = new ModelSpec();

        $this->beginRule(Rules::MODEL_SPEC, $this->model, true);

        do {
            $class = $this->parseClassSpec();
            if (!is_null($this->model->findInClasses($class->getName()))) {
                $this->semanticError($class, "An entry '{$class->getName()}' already exists in the 'classes' list");
            }
            $this->model->addToClasses($class);

        } while ($stream->test(Token::IDENT, Keywords::K_CLASS));

        $this->endRule(Rules::MODEL_SPEC, $this->model, true);
    }

    /*
     * @rule:
     * class_spec ::=
     *     class_def '{' class_body '}' .
     */
    protected function parseClassSpec(): ClassSpec
    {
        $stream = $this->getStream();

        $classSpec = new ClassSpec();

        $this->beginRule(Rules::CLASS_SPEC, $classSpec, true);

        $this->parseClassDef($classSpec);

        $stream->expect(Token::SYMBOL, '{');

        $this->parseClassBody($classSpec);

        $stream->expect(Token::SYMBOL, '}');

        $this->endRule(Rules::CLASS_SPEC, $classSpec, true);

        return $classSpec;
    }

    /*
     * @rule:
     * class_def ::=
     *     "class" name=IDENT [ "extends" superclass=IDENT ] [ interfaces_list ] .
     */
    protected function parseClassDef(ClassSpec $classSpec)
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::CLASS_DEF, $classSpec, false);

        $stream->expect(Token::IDENT, Keywords::K_CLASS);

        $name = $stream->expect(Token::IDENT)->value;
        $classSpec->setName($name);

        if ($stream->test(Token::IDENT, Keywords::K_EXTENDS)) {
            $stream->expect(Token::IDENT, Keywords::K_EXTENDS);

            $superclass = $stream->expect(Token::IDENT)->value;
            $classSpec->setSuperclass($superclass);

        }

        if ($stream->test(Token::IDENT, Keywords::K_IMPLEMENTS)) {
            $this->parseInterfacesList($classSpec);

        }

        $this->endRule(Rules::CLASS_DEF, $classSpec, false);
    }

    /*
     * @rule:
     * interfaces_list ::=
     *     "implements" interface=interface_spec { ',' interface=interface_spec }* .
     */
    protected function parseInterfacesList(ClassSpec $classSpec)
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::INTERFACES_LIST, $classSpec, false);

        $stream->expect(Token::IDENT, Keywords::K_IMPLEMENTS);

        $interface = $this->parseInterfaceSpec();
        if (!is_null($classSpec->findInInterfaces($interface->getName()))) {
            $this->semanticError($interface, "An entry '{$interface->getName()}' already exists in the 'interfaces' list");
        }
        $classSpec->addToInterfaces($interface);

        while ($stream->test(Token::SYMBOL, ',')) {
            $stream->expect(Token::SYMBOL, ',');

            $interface = $this->parseInterfaceSpec();
            if (!is_null($classSpec->findInInterfaces($interface->getName()))) {
                $this->semanticError($interface, "An entry '{$interface->getName()}' already exists in the 'interfaces' list");
            }
            $classSpec->addToInterfaces($interface);

        }

        $this->endRule(Rules::INTERFACES_LIST, $classSpec, false);
    }

    /*
     * @rule:
     * interface_spec ::=
     *     visibility=interface_visibility name=IDENT .
     */
    protected function parseInterfaceSpec(): InterfaceSpec
    {
        $stream = $this->getStream();

        $interfaceSpec = new InterfaceSpec();

        $this->beginRule(Rules::INTERFACE_SPEC, $interfaceSpec, true);

        $visibility = $this->parseInterfaceVisibility();
        $interfaceSpec->setVisibility($visibility);

        $name = $stream->expect(Token::IDENT)->value;
        $interfaceSpec->addToNames($name);

        $this->endRule(Rules::INTERFACE_SPEC, $interfaceSpec, true);

        return $interfaceSpec;
    }

    /*
     * @rule:
     * interface_visibility ::=
     *     [ "public" | "protected" ] .
     */
    protected function parseInterfaceVisibility(): int
    {
        $stream = $this->getStream();

        $interfaceVisibility = Visibility::Public;

        $this->beginRule(Rules::INTERFACE_VISIBILITY, null, false);

        if ($stream->test(Token::IDENT, [Keywords::K_PUBLIC, Keywords::K_PROTECTED])) {
            switch ($stream->current()->value) {
                case Keywords::K_PUBLIC:
                    $stream->expect(Token::IDENT, Keywords::K_PUBLIC);
                    $interfaceVisibility = Visibility::Public;

                    break;
                case Keywords::K_PROTECTED:
                    $stream->expect(Token::IDENT, Keywords::K_PROTECTED);
                    $interfaceVisibility = Visibility::Protected;

                    break;
                default:
                    $stream->unexpectedToken($stream->look(0), "'public' | 'protected'");
            }

        }

        $this->endRule(Rules::INTERFACE_VISIBILITY, null, false);

        return $interfaceVisibility;
    }

    /*
     * @rule:
     * class_body ::=
     *     { member=member_spec }* .
     */
    protected function parseClassBody(ClassSpec $classSpec)
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::CLASS_BODY, $classSpec, false);

        while ($stream->test(Token::IDENT)) {
            $member = $this->parseMemberSpec();
            if (!is_null($classSpec->findInMembers($member->getName()))) {
                $this->semanticError($member, "An entry '{$member->getName()}' already exists in the 'members' list");
            }
            $classSpec->addToMembers($member);

        }

        $this->endRule(Rules::CLASS_BODY, $classSpec, false);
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

