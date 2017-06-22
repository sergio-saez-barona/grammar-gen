<?php

class Base {

    protected $ns;
    private $state;
    private $imported= array();
    protected $error= array();

    public function __construct($ns, array &$state) {
		$this->ns= str_replace("\\", "/", $ns);        
		$this->state= $state;
    } /* end __construct */
        
    /**
     * Renders a PHP template and sends it directly to the browser
     */
    private function _show($ns, $template, $context=array()) {
		global $VARS, $t;
	
		if (is_array($context) and count($context) > 0) {
			extract($context);
		} // endif
	
      $l_ns= $this->imported;
      
      do {
         $filename= "{$ns}/views/$template.tmpl.php";
         if (stream_resolve_include_path($filename)) {
            require $filename;
            break;
         } // endif
         
         $ns= array_pop($l_ns);
      } while($ns);

	  if (!$ns) {
		 trigger_error("Template '$template' not found!", E_USER_ERROR);  
	  } // endif

    } /* end show */

    /**
     * Renders a PHP template and sends it directly to the browser
     */
    public function show($template, $context=array()) {
		
		$this->_show($this->ns, $template, $context);

    } /* end show */

    /**
     * Renders a PHP template and returns the resulting string
     */
    public function render($template, $context=array()) {

		ob_start();
		
		$this->show($template, $context);
		
		return ob_get_clean();

    } /* end render */

    /**
     * Renders a PHP full-qualified template and sends it directly to the browser
     */
    public function import($templatepath, $context=array()) {

		list($ns, $template)= explode(":", $templatepath);
      
      array_push($this->imported, $ns);
      
		$this->_show($ns, $template, $context);

      array_pop($this->imported);

    } /* end import */

    protected function is_error_empty() {
       return (count($this->error) == 0);
    }
    
    public function push_error($message) {      
       $this->error[]= array("error" => $message);
    }

    public function push_info($message) {      
       $this->error[]= array("info" => $message);
    }

    public function __set($name, $value) {
        $this->state[$name]= $value;
    } /* end __set */

    public function __get($name) {
	if (array_key_exists($name, $this->state)) {
            return $this->state[$name];
        } /* endif */

        $trace = debug_backtrace();
        trigger_error(
            'Undefined property via __get(): ' . $name .
            ' in ' . $trace[0]['file'] .
            ' on line ' . $trace[0]['line'],
            E_USER_NOTICE);
        return null;
    } /* end __get */

    public function __isset($name) {
        return isset($this->state[$name]);
    } /* end __isset */

    public function __unset($name) {
        unset($this->state[$name]);
    } /* end __unset */

} /* end Base */

?>
