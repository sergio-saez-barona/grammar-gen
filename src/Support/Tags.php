<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Support;

class Tags
{

    static private $_instance = null;

    const tab = 3;

    private $offset = 0;
    private $stack = array();

    /**
     * Tags constructor.
     */
    private function __construct()
    {
    }

    public static function getInstance()
    {
        if (is_null(self::$_instance)) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    private function add_attrib(&$l_attr, $name, $value)
    {
        if (!isset($l_attr[$name]))
            $l_attr[$name] = $value;
        else
            $l_attr[$name] = "$l_attr[$name] $value";
    }

    private function attrib_list($attrib, $extra)
    {

        if (isset($attrib)) {
            if (is_string($attrib)) {
                $l_attr = explode(" ", $attrib);
                $attrib = array();
                if (count($l_attr) > 0) {
                    foreach ($l_attr as $attr) {
                        if ($attr != "") {
                            switch ($attr[0]) {
                                case ".":    /* class */
                                    $this->add_attrib($attrib, "class", substr($attr, 1));
                                    break;
                                case "@":    /* style */
                                    $this->add_attrib($attrib, "style", substr($attr, 1));
                                    break;
                                case "#":    /* id cannot have multiple values */
                                    $attrib["id"] = substr($attr, 1);
                                    break;
                                default:    /* defaults to class */
                                    $this->add_attrib($attrib, "class", $attr);
                                    break;
                            } /* endswitch */
                        }
                    } /* endfor */
                }
            } /* endif */
        } /* endif */

        if (isset($extra)) {
            $attrib = array_merge($attrib, $extra);
        } /* endif */

        if (!isset($attrib)) return "";

        $text = "";
        foreach ($attrib as $key => $value) {
            $text .= " $key=\"$value\"";
        } /* endfor */

        return $text;
    } /* end attrib_list */

    public function comment($text)
    {
        echo str_repeat(" ", tags::tab * $this->offset) . "<!-- $text -->\n";
    }

    public function show($text = "")
    {
        echo str_repeat(" ", tags::tab * $this->offset) . "$text\n";
    }

    public function show_inline($text)
    {
        echo str_repeat(" ", tags::tab * $this->offset) . "$text";
    }

    public function open_tag($tag, $attrib = array(), $extra = array())
    {
        $ftag = "<$tag" . $this->attrib_list($attrib, $extra) . ">";
        $this->show($ftag);
        $this->offset++;
    } // end open_tag

    public function close_tag($tag)
    {
        $this->offset--;
        $this->show("</$tag>");
    } // end close_tag

    public function open_inline_tag($tag, $attrib = array(), $extra = array())
    {
        $ftag = "<$tag" . $this->attrib_list($attrib, $extra) . ">";
        $this->show_inline($ftag);
    } // end open_inline_tag

    public function close_inline_tag($tag)
    {
        echo "</$tag>";
    } // end open_inline_tag

    public function compact_tag($tag, $text, $attrib = array(), $extra = array())
    {
        $ftag = "<$tag" . $this->attrib_list($attrib, $extra) . ">";
        $this->show_inline($ftag);
        echo $text;
        echo "</$tag>\n";
    } // end compact_tag

    public function single_tag($tag, $attrib = array(), $extra = array())
    {
        $ftag = "<$tag" . $this->attrib_list($attrib, $extra) . " />";
        $this->show($ftag);
    } // end single_tag

    public function push_tag($tag)
    {
        array_push($this->stack, $tag);
    } /* end push_tag */

    public function close_stack()
    {
        while ($tag = array_pop($this->stack)) {
            $this->close_tag($tag);
        } /* end while */
    } /* end close_list */

    public function __call($name, $arguments)
    {
        @ list($action, $tag) = explode("_", $name, 2);
        switch ($action) {
            case "open":
                @ list($attrib, $extra) = $arguments;
                $this->open_tag($tag, $attrib, $extra);
                break;
            case "close":
                $this->close_tag($tag);
                break;
            case "single":
                @ list($attrib, $extra) = $arguments;
                $this->single_tag($tag, $attrib, $extra);
                break;
            case "compact":
                @ list($text, $attrib, $extra) = $arguments;
                $this->compact_tag($tag, $text, $attrib, $extra);
                break;
            default:
                if (!isset($tag)) {
                    @ list($attrib, $extra) = $arguments;
                    $this->single_tag($action, $attrib, $extra);
                } /* endif */

        } // endswitch

    } // Overloading

} // end class tags

?>
