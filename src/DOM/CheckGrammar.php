<?php
/*
 * CheckGrammar.php
 *
 * Copyright 2013 Sergio Saez <ssaez@disca.upv.es>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston,
 * MA 02110-1301, USA.
 *
 *
 */

namespace Ssaezba\GrammarGen\DOM;

use \DOMDocument;
use \DOMElement;
use Ssaezba\GrammarGen\Input\Type;

function linecmp($a, $b)
{
    list($file_a, $line_a, $col_a) = explode(":", $a);
    list($file_b, $line_b, $col_b) = explode(":", $b);

    if ($file_a < $file_b) return -1;
    elseif ($file_a > $file_b) return 1;
    elseif ($line_a < $line_b) return -1;
    elseif ($line_a > $line_b) return 1;
    elseif ($col_a < $col_b) return -1;
    elseif ($col_a > $col_b) return 1;
    else return 0;

}

/**
 * Converts a DOM EBNF grammar in a simpler DOM grammar (similar to BNF)
 */
class CheckGrammar
{

    private static array $predefinedTokens = ["IDENT", "STRING", "INTEGER", "DECIMAL"];
    private static array $internalTokens = ["SYMBOL", "LINE_COMMENT", "BLOCK_COMMENT", "WHITESPACE", "EOL", "EOF"];

    /** Original grammar */
    private $dom;
    private bool $error = false;

    /** Name of the root rule */
    private string $rootname = "first-rule";
    private array $rules = [];
    private array $tokendefs = [];
    private array $identifiers = [];
    private array $tokenids = [];
    private array $report = [];
    private array $used_identifiers = [];
    private array $used_tokenids = [];

    public function __construct(DOMDocument $dom)
    {
        global $VARS;

        $this->dom = $dom;
        $this->process = new DOMVisitor($this);

        if (isset($VARS["root-rule"])) {
            $this->rootname = $VARS["root-rule"];
        }

        if ($this->rootname == "first-rule") {
            /* It uses the first rule */
            $rules = $this->dom->getElementsByTagName(Type::RULE);
            $this->rootname = $rules->item(0)->getAttribute("name");
        }
    }

    public function hasError(): bool
    {
        return $this->error;
    }

    public static function checkInternalToken(string $tokenName): bool
    {
        return in_array($tokenName, self::$internalTokens);
    }

    public static function checkPredefinedToken(string $tokenName): bool
    {
        return in_array($tokenName, self::$predefinedTokens);
    }

    public function getReport(): array
    {

        $rules = $this->dom->getElementsByTagName(Type::RULE);
        foreach ($rules as $rule) {
            $this->process->visit($rule);
        } // endfor

        $tokendefs = $this->dom->getElementsByTagName(Type::TOKENDEF);
        foreach ($tokendefs as $tokendef) {
            $this->process->visit($tokendef);
        } // endfor

        $this->report["num-rules"] = count($this->rules);
        $this->report["num-tokendefs"] = count($this->tokendefs);
        $this->report["num-identifiers"] = count($this->identifiers);
        $this->report["num-tokenids"] = count($this->tokenids);

        foreach ($this->rules as $rulename => &$info) {
            if ($rulename != $this->rootname && !isset($this->identifiers[$rulename])) {
                $this->report["unused-rule"][$rulename] = $info["position"];
                $info["used"] = false;
            } else {
                $info["used"] = true;
            } // endif

            foreach ($info["identifiers"] as $identifier => $position) {
                if (isset($this->rules[$identifier])) {
                    $this->rules[$identifier]["used-by"][$rulename] = $info["position"];
                } else if (!isset($info["undefined-identifiers"][$identifier])) {
                    $info["undefined-identifiers"][$identifier]["position"] = $position;
                    $info["undefined-identifiers"][$identifier]["rule"] = $rulename;
                    $this->error = true;
                } // endif
            } // endfor

            foreach ($info["tokenids"] as $tokenid => $position) {
                if (isset($this->tokendefs[$tokenid])) {
                    $this->tokendefs[$tokenid]["used-by"][$rulename] = $info["position"];
                } else if (!isset($info["undefined-tokenids"][$tokenid])) {
                    $info["undefined-tokenids"][$tokenid]["position"] = $position;
                    $info["undefined-tokenids"][$tokenid]["rule"] = $rulename;
                } // endif
            } // endfor
        } // endfor

        foreach ($this->identifiers as $identifier => $info) {
            if (!isset($this->rules[$identifier])) {
                $this->report["undefined-identifier"][$identifier] = $info["position"];
            } // endif
        } // endfor

        foreach ($this->tokendefs as $tokendef => $info) {
            if (!isset($this->tokenids[$tokendef])) {
                $this->report["unused-tokendef"][$tokendef] = $info["position"];
            } // endif
        } // endfor

        foreach ($this->tokenids as $tokenid => $info) {
            // The predefined tokens are provided by the scanner (they can be redefined)
            if (!isset($this->tokendefs[$tokenid]) && !self::checkPredefinedToken($tokenid)) {
                $this->report["undefined-tokenid"][$tokenid] = $info["position"];
            } // endif
        } // endfor

        // Export rules and tokendefs information
        $this->report["rules"] = $this->rules;
        $this->report["tokendefs"] = $this->tokendefs;

        return $this->report;
    }

    public function buildTextReport(array $report): string
    {
        $lines = [];

        if (isset($this->report["unused-rule"])) {
            foreach ($this->report["unused-rule"] as $rule => $position) {
                $lines[$position][] = "Unused rule '$rule'";
            } //endfor
        }

        if (isset($this->report["unused-tokendef"])) {
            foreach ($this->report["unused-tokendef"] as $tokendef => $position) {
                $lines[$position][] = "Unused tokendef '$tokendef'";
            } //endfor
        }

        if (isset($this->report["undefined-identifier"])) {
            foreach ($this->report["undefined-identifier"] as $identifier => $position) {
                $lines[$position][] = "Undefined identifier '$identifier'";
                $error = true;
            } //endfor
        }

        if (isset($this->report["undefined-tokenid"])) {
            foreach ($this->report["undefined-tokenid"] as $tokenid => $position) {
                $lines[$position][] = "Undefined tokenid '$tokenid'";
            } //endfor
        }

        if (isset($this->report["redefined-rule"])) {
            foreach ($this->report["redefined-rule"] as $info) {
                $lines[$info[2]][] = "Already defined rule '$info[0]' in '$info[1]'";
            } //endfor
        }

        if (isset($this->report["redefined-tokendef"])) {
            foreach ($this->report["redefined-tokendef"] as $info) {
                $lines[$info[2]][] = "Already defined tokendef '$info[0]' in '$info[1]'";
            } //endfor
        }

        $text = "";
        if (count($lines) > 0) {
            // Print errors
            uksort($lines, __NAMESPACE__ . "\\linecmp"); // Sort by line numbers
            foreach ($lines as $fileline => $errors) {
                foreach ($errors as $error) {
                    $text .= "$fileline: {$error}.\n";
                }
            }
        } else {
            // Show statistics
            $text .= "Input grammar seems OK!\n";
            $text .= "Statistics:\n";
            $text .= "  Defined rules: " . $this->report["num-rules"] . "\n";
            $text .= "  Defined tokendefs: " . $this->report["num-tokendefs"] . "\n";
        }

        return $text . "\n";
    }

    public function buildHTMLReport(array $report)
    {

        return str_replace("\n", "<br>\n", $this->buildTextReport($report));
    }

    public function getUndefinedRulesGrammar(array $report)
    {
        global $VARS;

        $symbols = $VARS["out-symbols"];

        $text = "";

        foreach ($report["undefined-identifier"] as $identifier => $info) {
            $text .= "$identifier $symbols[ASSIGN]\n   <undefined> $symbols[EOR]\n\n";
        } // endfor

        return $text;
    }

    public function visitRule(DOMElement $node)
    {
        $nodename = $node->getAttribute("name");
        if (!isset($this->rules[$nodename])) {
            $info = [];
            $info["position"] = $node->getAttribute("position");
            $info["identifiers"] = $this->used_identifiers;
            $info["tokenids"] = $this->used_tokenids;
            $this->rules[$nodename] = $info;
        } else {
            $this->report["redefined-rule"][] = array($nodename, $this->rules[$nodename]["position"], $node->getAttribute("position"));
        } //endif

        $this->used_identifiers = [];
        $this->used_tokenids = [];
    }

    public function visitTokenDef(DOMElement $node)
    {
        $nodename = $node->getAttribute("name");
        if (!isset($this->tokendefs[$nodename])) {
            $info = [];
            $info["position"] = $node->getAttribute("position");
            $this->tokendefs[$nodename] = $info;
        } else {
            $this->report["redefined-tokendef"][] = array($nodename, $this->tokendefs[$nodename]["position"], $node->getAttribute("position"));
        } // endif
    }

    public function visitIdentifier(DOMElement $node)
    {
        $nodename = $node->getAttribute("value");
        if (!isset($this->used_identifiers[$nodename]))
            $this->used_identifiers[$nodename] = $node->getAttribute("position");

        if (!isset($this->identifiers[$nodename]))
            $this->identifiers[$nodename]["position"] = $node->getAttribute("position");
    }

    public function visitTokenId(DOMElement $node)
    {
        $nodename = $node->getAttribute("value");
        if (!isset($this->used_tokenids[$nodename]))
            $this->used_tokenids[$nodename] = $node->getAttribute("position");

        if (!isset($this->tokenids[$nodename]))
            $this->tokenids[$nodename]["position"] = $node->getAttribute("position");
    }


}
