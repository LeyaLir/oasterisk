<?php
/**
 * Piwik - free/libre analytics platform
 *
 * @link http://piwik.org
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Ini;

/**
 * Writes INI configuration.
 */
class ExtenWriter
{
    public $comments = array();
    /**
     * Writes an array configuration to a INI file.
     *
     * The array provided must be multidimensional, indexed by section names:
     *
     * ```
     * array(
     *     'Section 1' => array(
     *         'value1' => 'hello',
     *         'value2' => 'world',
     *     ),
     *     'Section 2' => array(
     *         'value3' => 'foo',
     *     )
     * );
     * ```
     *
     * @param string $filename
     * @param array $config
     * @param string $header Optional header to insert at the top of the file.
     * @throws IniWritingException
     */
    public function writeToFile($filename, array $config, $header = '')
    {
        $ini = $this->writeToString($config, $header);

        if (!file_put_contents($filename, $ini)) {
            throw new IniWritingException(sprintf('Impossible to write to file %s', $filename));
        }
    }

    /**
     * Writes an array configuration to a INI string and returns it.
     *
     * The array provided must be multidimensional, indexed by section names:
     *
     * ```
     * array(
     *     'Section 1' => array(
     *         'value1' => 'hello',
     *         'value2' => 'world',
     *     ),
     *     'Section 2' => array(
     *         'value3' => 'foo',
     *     )
     * );
     * ```
     *
     * @param array $config
     * @param string $header Optional header to insert at the top of the file.
     * @return string
     * @throws IniWritingException
     */
    protected function compareSections($a, $b) {
      if($a=='general') return -1;
      if($b=='general') return 1;
      if(isset($this->config[$a]['@templates'])&&isset($this->config[$b]['@templates'])) {
        if(isset($this->config[$a]['@templates'][$b])) return 1;
        if(isset($this->config[$b]['@templates'][$a])) return -1;
        if(!isset($this->config[$b]['@templates'][$b])&&isset($this->config[$a]['@templates'][$a])) return -1;
        if(!isset($this->config[$a]['@templates'][$a])&&isset($this->config[$b]['@templates'][$b])) return 1;
        $res=count($this->config[$a]['@templates'])-count($this->config[$b]['@templates']);
        if($res==0) $res=strnatcmp($a, $b);
        return $res;
      }
      return strnatcmp($a, $b);
    }

    public function writeToString(array $config, $header = '')
    {
        $this->config = &$config;
        uksort($config, array($this, 'compareSections'));
        
        $ini = $header;

        $sectionNames = array_keys($config);

        foreach ($sectionNames as $sectionName) {
            $section = $config[$sectionName];

            // no point in writing empty sections
            if (empty($section)) {
                continue;
            }

            if (! is_array($section)) {
                throw new IniWritingException(sprintf("Section \"%s\" doesn't contain an array of values", $sectionName));
            }

            if(isset($this->comments[$sectionName][';section'])) $ini .= $this->addComments($this->comments, $sectionName, ';section');

            $ini .= "[$sectionName]";
            if(isset($section['@templates'])) {
                $tpls = array();
                foreach($section['@templates'] as $template => $kind) {
                    if(($sectionName==$template)&&($kind='template')) array_unshift($tpls,'!');
                    elseif($kind=='inherited') array_push($tpls, $template);
                }
                if(count($tpls)>0) {
                    $ini .= '('.implode(',',$tpls).')';
                }
            }
            if(isset($this->comments[$sectionName][';title'])) $ini .= " ;".$this->comments[$sectionName][';title'];
            $ini .= "\n";

            foreach ($section as $option => $value) {
                // adding comments
                $ini .= $this->addComments($this->comments, $sectionName, $option);

                if($option{0}==';') {
            	    if (is_array($value)) {
                	foreach ($value as $prio => $currentValue) {
			    $ini .= substr($option,1) . ' = ' . $this->encodeValue($currentValue) . "\n";
                	}
            	    } else {
			$ini .= substr($option,1) . ' = ' . $this->encodeValue($value) . "\n";
		    }
                } else {
            	    if($option{0}=='~') {
            	        if(is_array($value)) {
            	            foreach($value as $val) {
		    	              $ini .= substr($option,1) . ' => ' . $this->encodeValue($val) . "\n";
            	            }
            	        } else {
		    	            $ini .= substr($option,1) . ' => ' . $this->encodeValue($value) . "\n";
		    	        }
		    } else if (is_array($value)) {
			if($option{0}=='@') continue;
                	$lastprio=1;
			$first=true;
                	foreach ($value as $prio => $currentValue) {
                    	    if($first) {
                        	$ini .= 'exten => ' . $option . ',';
				$first = false;
                    	    } else {
                        	$ini .= 'same => ';
  			    }
                    	    if($lastprio==$prio-1) {
                        	$ini .=  'n';
                    	    } else {
                    	        $ini .=  $prio;
                    	    }
			    if($currentValue->synonym) $ini .= '('. $currentValue->synonym .')';
			    $ini .= ','.$currentValue->value . "\n";
                    	    $lastprio=$prio;
                	}
            	    } else {
		    	$ini .= $option . ' => ' . $this->encodeValue($value) . "\n";
		    }
		}
            }

//            $ini .= "\n";
        }

        return $ini;
    }

    private function addComments($comments, $sectionName, $option) {
        $result = "";

        if (isset($comments[$sectionName][$option])) {
            $comment = explode("\n", $comments[$sectionName][$option]);
            array_pop($comment);
            $next = array_shift($comment);
            while ($next !== null) {
                if ($next === "") {
                    $result .= "\n";
                } else {
                    $result .= "; " . $next . "\n";
                }
                $next = array_shift($comment);
            }
        }

        return $result;
    }

    private function encodeValue($value)
    {
        if (($value===true)||($value===false)) {
            return $value?'yes':'no';
        }
        if (is_string($value)) {
            return "$value";
        }
        return $value;
    }
}
