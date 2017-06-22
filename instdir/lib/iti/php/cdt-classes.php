<?php

namespace CDT;

/**
 * Representación orientado a objetos de un diccionario jerárquico.
 */
class Data {

    private $vars= array();

    public function __construct(array $vars) {
        $this->vars= $vars;
    }

    public function __get($varname) {
        if (!isset($this->vars[$varname]))
            return null;

        if (is_array($this->vars[$varname])) {
            return new Data($this->vars[$varname]);
        }

        return $this->vars[$varname];
    }

    public function __set($varname, $value) {
        $this->vars[$varname]= $value;
    }
    
    public function __isset($name) {
        return isset($this->vars[$name]);
    }

    public function getData() {
        return $this->vars;
    }

} // end Data
