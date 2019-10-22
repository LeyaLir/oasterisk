<?php
/**
 * Piwik - free/libre analytics platform
 *
 * @link http://piwik.org
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Ini;

/**
 * Reads INI configuration.
 */
class ExtenReader
{
    /**
     * @var bool
     */

    public function __construct()
    {

    }

    /**
     * Reads a INI configuration file and returns it as an array.
     *
     * The array returned is multidimensional, indexed by section names:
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
     * @param string $filename The file to read.
     * @throws IniReadingException
     * @return array
     */
    public function readFile($filename)
    {
        $ini = $this->getContentOfIniFile($filename);

        return $this->readString($ini);
    }

    /**
     * Reads a INI configuration string and returns it as an array.
     *
     * The array returned is multidimensional, indexed by section names:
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
     * @param string $ini String containing INI configuration.
     * @throws IniReadingException
     * @return array
     */
    public function readString($ini)
    {
        // On PHP 5.3.3 an empty line return is needed at the end
        // See http://3v4l.org/jD1Lh
        $ini .= "\n";

        $array = $this->readWithAlternativeImplementation($ini);

        return $array;
    }

    private function getContentOfIniFile($filename)
    {
        if (!file_exists($filename) || !is_readable($filename)) {
            throw new IniReadingException(sprintf("The file %s doesn't exist or is not readable", $filename));
        }

        $content = $this->getFileContent($filename);

        if ($content === false) {
            throw new IniReadingException(sprintf('Impossible to read the file %s', $filename));
        }

        return $content;
    }

    /**
     * Reads ini comments for each key.
     *
     * The array returned is multidimensional, indexed by section names:
     *
     * ```
     * array(
     *     'Section 1' => array(
     *         'key1' => 'comment 1',
     *         'key2' => 'comment 2',
     *     ),
     *     'Section 2' => array(
     *         'key3' => 'comment 3',
     *     )
     * );
     * ```
     *
     * @param string $filename The path to a file.
     * @throws IniReadingException
     * @return array
     */
    public function readComments($filename)
    {
        $ini = $this->getContentOfIniFile($filename);
        $ini = $this->splitIniContentIntoLines($ini);

        $descriptions = array();

        $section = '';
        $lastComment = '';

        foreach ($ini as $line) {
            $line = trim($line);

            if (strpos($line, '[') === 0) {
                $tmp = explode(']', $line);
                $section = trim(substr($tmp[0], 1));
                $descriptions[$section] = array();
                $descriptions[$section][';section']=$lastComment;
                if(isset($tmp[1])&&(strpos($tmp[1], ';')!==false)) {
                    $line = trim(substr($tmp[1], strpos($tmp[1], ';')+1));
                    $descriptions[$section][';title']=$line;
                }
                $lastComment = '';
                continue;
            }

            if (!preg_match('/^[a-zA-Z0-9[]/', $line)) {
                if (strpos($line, ';') === 0) {
                    $line = trim(substr($line, 1));
                }
                // comment
                $lastComment .= $line . "\n";
                continue;
            }

            // Key-value pair
            if(strpos($line,'=>')) {
                $isext=true;
                list($key, $value) = explode('=>', $line, 2);
            } else {
                $isext=false;
                list($key, $value) = explode('=', $line, 2);
            }
            $key = trim($key);
            $value = trim($value);
            if (strstr($value, ";")) {
                $tmp = explode(';', $value);
                $tmp = explode(';', $value);
                if (count($tmp) == 2) {
                    if ((($value{0} != '"') && ($value{0} != "'")) ||
                        preg_match('/^".*"\s*;/', $value) || preg_match('/^".*;[^"]*$/', $value) ||
                        preg_match("/^'.*'\s*;/", $value) || preg_match("/^'.*;[^']*$/", $value)
                    ) {
                        $value = $tmp[0];
                    }
                } else {
                    if ($value{0} == '"') {
                        $value = preg_replace('/^"(.*)".*/', '$1', $value);
                    } elseif ($value{0} == "'") {
                        $value = preg_replace("/^'(.*)'.*/", '$1', $value);
                    } else {
                        $value = $tmp[0];
                    }
                }
            }

            $value = trim($value);

            if (is_string($value)) {
                $value = trim($value, "'\"");
            }

            if($isext) {
	        $lastexten='s';
                if(($key == 'include')||($key == 'ignorepat')||($key == 'switch')) {
                    $key = '~'.$key;
	  	} elseif ($key == 'same') {
		    $value = $this->parseValue($value,$lastexten);
                    $key = $value->exten;
                } else {
		    $value = $this->parseValue($value);
		    $lastexten = $value->exten;
                    $key = $value->exten;
                }
            } else { //else ini entry
		$key=';'.$key;
            }

            if (empty($descriptions[$section][$key])) {
                $descriptions[$section][$key] = $lastComment;
            }

            $lastComment = '';
        }

        return $descriptions;
    }

    private function splitIniContentIntoLines($ini)
    {
        if (is_string($ini)) {
            $ini = explode("\n", str_replace("\r", "\n", $ini));
        }

        return $ini;
    }

    private function parseValue($valuestr, $exten = NULL) {
        $value = (object)array();
        $value->synonym = NULL;
        if($exten) {
            $vparts=explode(',',$valuestr,2);
            $value->exten=$exten;
            $value->priority=$vparts[0];
            $value->value=$vparts[1];
        } else {
            $vparts=explode(',',$valuestr,3);
            $value->exten=$vparts[0];
            $value->priority=$vparts[1];
            $value->value=$vparts[2];
        }
        if(preg_match('/^([0-9n]*)\((.*)\)/', $value->priority, $matches)) {
            $value->priority=$matches[1];
            $value->synonym=$matches[2];
        }
        if($value->priority=='n') $value->priority='';
        return $value;
    }

    private function nextPrio($prio, &$array) {
        if($prio=='') {
            if(!is_array($array)) return 1;
            end($array);
            return key($array)+1;
        }
        return $prio;
    }

    /**
     * Reimplementation in case `parse_ini_file()` is disabled.
     *
     * @author Andrew Sohn <asohn (at) aircanopy (dot) net>
     * @author anthon (dot) pang (at) gmail (dot) com
     *
     * @param string $ini
     * @return array
     */
    private function readWithAlternativeImplementation($ini)
    {
        $ini = $this->splitIniContentIntoLines($ini);

        if (count($ini) == 0) {
            return array();
        }

        $sections = array();
        $templates = array();
        $values = array();
        $result = array();
        $globals = array();
        $i = 0;
        foreach ($ini as $line) {
            $line = trim($line);
            $line = str_replace("\t", " ", $line);

            // Comments
            if (!preg_match('/^[a-zA-Z0-9[]/', $line)) {
                continue;
            }

            // Sections
            if ($line{0} == '[') {
                $tmp = explode(']', $line);
                $sections[] = trim(substr($tmp[0], 1));
                $lastexten='s';
                $tpldata = array();
                if(isset($tmp[1])&&preg_match('/^\((.*)\)/',$tmp[1],$match)) {
                    if(isset($match[1])) {
                        $tpls=explode(',',$match[1]);
                        foreach($tpls as $template) {
                            if($template=='!') $tpldata[trim(substr($tmp[0], 1))]='template';
                            else $tpldata[$template]='inherited';
                        }
                    }
                }
                $templates[] = $tpldata;
                $i++;
                continue;
            }

            // Key-value pair
            if(strpos($line,'=>')) {
                $isext=true;
                list($key, $value) = explode('=>', $line, 2);
            } else {
                $isext=false;
                list($key, $value) = explode('=', $line, 2);
            }
            $key = trim($key);
            $value = trim($value);
            if (strstr($value, ";")) {
                $tmp = explode(';', $value);
                if (count($tmp) == 2) {
                    if (($value{0} != "'") ||
                        preg_match("/^'.*'\s*;/", $value) || preg_match("/^'.*;[^']*$/", $value)
                    ) {
                        $value = $tmp[0];
                    }
                } else {
                    if ($value{0} == "'") {
                        $value = preg_replace("/^'(.*)'.*/", '$1', $value);
                    } else {
                        $value = $tmp[0];
                    }
                }
            }

            $value = trim($value);

            if (is_string($value)) {
                $value = trim($value, "'");
            }

            if($isext) {
                if ($i == 0) {
                    if ($key == 'include') {
                        if(!isset($globals['~include'])) $globals['#include']=array();
                        $globals['~include'][] = $value;
                    } elseif ($key == 'ignorepat') {
                        $globals['~ignorepat'] = $value;
                    } elseif ($key == 'switch') {
                        $globals['~switch'] = $value;
    	    	    } elseif ($key == 'same') {
		        $value = $this->parseValue($value,$lastexten);
		        $objval=(object)array();
		        $objval->value=$value->value;
		        $objval->synonym=$value->synonym;
                        $globals[$value->exten][$this->nextPrio($value->priority,$globals[$value->exten])] = $objval;
                    } else {
		        $value = $this->parseValue($value);
		        $lastexten = $value->exten;
   		        $objval=(object)array();
		        $objval->value=$value->value;
		        $objval->synonym=$value->synonym;
                        $globals[$value->exten][$this->nextPrio($value->priority,$globals[$value->exten])] = $objval;
                    }
                } else {
                    if ($key == 'include') {
                        if(!isset($values[$i - 1]['~include'])) $values[$i - 1]['~include']=array();
                        $values[$i - 1]['~include'][] = $value;
                    } elseif ($key == 'ignorepat') {
                        $values[$i - 1]['~ignorepat'] = $value;
                    } elseif ($key == 'switch') {
                        $values[$i - 1]['~switch'] = $value;
		    } elseif ($key == 'same') {
		        $value = $this->parseValue($value,$lastexten);
		        $objval=(object)array();
		        $objval->value=$value->value;
		        $objval->synonym=$value->synonym;
                        $values[$i - 1][$value->exten][$this->nextPrio($value->priority,$values[$i - 1][$value->exten])] = $objval;
                    } else {
		        $value = $this->parseValue($value);
		        $lastexten = $value->exten;
		        $objval=(object)array();
		        $objval->value=$value->value;
		        $objval->synonym=$value->synonym;
                        $values[$i - 1][$value->exten][$this->nextPrio($value->priority,$values[$i - 1][$value->exten])] = $objval;
                    }
                }
            } else { //else ini entry
                if ($i == 0) {
                    if(isset($globals[';'.$key])) {
                        if(is_array($globals[';'.$key])) {
                            $globals[';'.$key][] = $value;
                        } else {
                            $globals[';'.$key] = array($globals[';'.$key], $value);
                        }
                    } else {
                        $globals[';'.$key] = $value;
                    }
                } else {
                    if(isset($values[$i - 1][';'.$key])) {
                        if(is_array($values[$i - 1][';'.$key])) {
                            $values[$i - 1][';'.$key][] = $value;
                        } else {
                            $values[$i - 1][';'.$key] = array($values[$i - 1][';'.$key], $value);
                        }
                    } else {
                        $values[$i - 1][';'.$key] = $value;
                    }
                }
            }
        }

        for ($j = 0; $j < $i; $j++) {
            if (isset($values[$j])) {
                $result[$sections[$j]] = $values[$j];
            } else {
                $result[$sections[$j]] = array();
            }
            $result[$sections[$j]]['@templates'] = $templates[$j];
        }

        $finalResult = $result + $globals;

        return $this->decode($finalResult, $finalResult);
    }

    /**
     * @param string $filename
     * @return bool|string Returns false if failure.
     */
    private function getFileContent($filename)
    {
        if (function_exists('file_get_contents')) {
            return file_get_contents($filename);
        } elseif (function_exists('file')) {
            $ini = file($filename);
            if ($ini !== false) {
                return implode("\n", $ini);
            }
        } elseif (function_exists('fopen') && function_exists('fread')) {
            $handle = fopen($filename, 'r');
            if (!$handle) {
                return false;
            }
            $ini = fread($handle, filesize($filename));
            fclose($handle);
            return $ini;
        }

        return false;
    }

    /**
     * We have to decode values manually because parse_ini_file() has a poor implementation.
     *
     * @param mixed $value    The array decoded by `parse_ini_file`
     * @param mixed $rawValue The same array but with raw strings, so that we can re-decode manually
     *                        and override the poor job of `parse_ini_file`
     * @return mixed
     */
    private function decode($value, $rawValue)
    {
        if (is_array($value)) {
            foreach ($value as $i => &$subValue) {
                $subValue = $this->decode($subValue, $rawValue[$i]);
            }
            return $value;
        }

        if (! is_numeric($value)) {
            return $value;
        }

        $value = $this->decodeBoolean($value, $rawValue);
        $value = $this->decodeNull($value, $rawValue);

        if (is_numeric($value) && $this->noLossWhenCastToInt($value)) {
            return $value + 0;
        }

        return $value;
    }

    private function decodeBoolean($value, $rawValue)
    {
        if ($value === '1' && ($rawValue === 'true' || $rawValue === 'yes' || $rawValue === 'on')) {
            return true;
        }
        if ($value === '' && ($rawValue === 'false' || $rawValue === 'no' || $rawValue === 'off')) {
            return false;
        }
        return $value;
    }

    private function decodeNull($value, $rawValue)
    {
        if ($value === '' && $rawValue === 'null') {
            return null;
        }
        return $value;
    }

    private function noLossWhenCastToInt($value)
    {
        return (string) ($value + 0) === $value;
    }
}
