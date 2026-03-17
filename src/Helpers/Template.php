<?php
/**
 * Template Engine - Django-like Template Rendering for PHP
 * Handles template inheritance, blocks, variables, and template tags
 */

class Template {
    private static $instance = null;
    private $templateDir;
    private $currentBlockContent = [];
    private $parentTemplate = null;
    private $variables = [];
    
    private function __construct() {
        $this->templateDir = __DIR__ . '/../../templates/templates/';
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Render a template with given variables
     */
    public function render($templateName, $data = []) {
        $this->variables = $data;
        $templatePath = $this->templateDir . $templateName . '.html';

        if (!file_exists($templatePath)) {
            throw new Exception("Template not found: $templateName");
        }

        // Get flash messages and add to data
        $messages = getFlashMessages();
        $data['messages'] = $messages;

        $content = file_get_contents($templatePath);
        $content = $this->processExtends($content, $data);
        $content = $this->processForLoops($content, $data);
        $content = $this->processIfStatements($content, $data);
        $content = $this->processWithStatements($content, $data);
        $content = $this->processVariables($content, $data);
        $content = $this->processFilters($content, $data);
        $content = $this->processCSRF($content);
        $content = $this->processURLs($content, $data);

        return $content;
    }
    
    /**
     * Process {% extends %} tag for template inheritance
     */
    private function processExtends($content, $data) {
        if (preg_match('/{%\s*extends\s+[\'"]([^\'"]+)[\'"]\s*%}/', $content, $matches)) {
            $parentTemplate = $matches[1];
            $parentPath = $this->templateDir . $parentTemplate;

            if (!file_exists($parentPath)) {
                // Try without adding .html again
                $parentPath = $this->templateDir . $parentTemplate;
            }

            $parentContent = file_get_contents($parentPath);

            // Extract blocks from child template
            preg_match_all('/{%\s*block\s+(\w+)\s*%}(.*?){%\s*endblock\s*%}/s', $content, $blockMatches, PREG_SET_ORDER);

            $blocks = [];
            foreach ($blockMatches as $block) {
                $blockName = $block[1];
                $blockContent = $block[2];
                // Recursively process the block content for nested extends
                $blockContent = $this->processExtends($blockContent, $data);
                // Process all template tags in the block content (order matters!)
                $blockContent = $this->processForLoops($blockContent, $data);
                $blockContent = $this->processIfStatements($blockContent, $data);
                $blockContent = $this->processWithStatements($blockContent, $data);
                $blockContent = $this->processVariables($blockContent, $data);
                $blockContent = $this->processFilters($blockContent, $data);
                $blocks[$blockName] = $blockContent;
            }

            // Replace blocks in parent template
            foreach ($blocks as $blockName => $blockContent) {
                $parentContent = preg_replace_callback(
                    '/{%\s*block\s+' . $blockName . '\s*%}(.*?){%\s*endblock\s*%}/s',
                    function($matches) use ($blockContent) {
                        return $blockContent;
                    },
                    $parentContent
                );
            }
            
            // Remove extends tag from result
            $parentContent = preg_replace('/{%\s*extends\s+[\'"][^\'"]+[\'"]\s*%}/', '', $parentContent);
            
            return $parentContent;
        }
        
        return $content;
    }
    
    /**
     * Process {{ variable }} tags
     */
    private function processVariables($content, $data) {
        return preg_replace_callback('/{{\s*([^}]+)\s*}}/', function($matches) use ($data) {
            $expression = trim($matches[1]);
            // Skip variables with filters (they will be processed by processFilters)
            if (strpos($expression, '|') !== false) {
                return $matches[0]; // Return unchanged
            }
            return $this->evaluateExpression($expression, $data);
        }, $content);
    }
    
    /**
     * Evaluate a variable expression
     */
    private function evaluateExpression($expression, $data) {
        // Handle user.is_staff, user.is_authenticated, etc.
        if (strpos($expression, '.') !== false) {
            $parts = explode('.', $expression);
            $value = $data;
            
            foreach ($parts as $part) {
                if (is_array($value) && isset($value[$part])) {
                    $value = $value[$part];
                } elseif (is_object($value) && isset($value->$part)) {
                    $value = $value->$part;
                } else {
                    return '';
                }
            }
            
            return $this->escape($value);
        }
        
        // Simple variable
        if (isset($data[$expression])) {
            return $this->escape($data[$expression]);
        }
        
        return '';
    }
    
    /**
     * Process {% if %} statements
     */
    private function processIfStatements($content, $data) {
        // Process nested if statements from innermost to outermost
        // Match if statements that don't contain other if statements (innermost first)
        $pattern = '/{%\s*if\s+([^%]+?)\s*%}((?:(?!{%\s*if\s).)*?){%\s*endif\s*%}/s';

        $maxIterations = 100;
        $iteration = 0;

        while (preg_match($pattern, $content) && $iteration < $maxIterations) {
            $content = preg_replace_callback($pattern, function($matches) use ($data) {
                $condition = $matches[1];
                $ifContent = $matches[2];

                // Split content by {% else %} and {% elif %}
                // First handle elif/else by splitting the content
                $parts = $this->splitIfElseContent($ifContent);

                if ($this->evaluateCondition($condition, $data)) {
                    // If main condition is true, return the if block content
                    return $parts['if'];
                } else {
                    // If main condition is false, check elif conditions or return else block
                    foreach ($parts['elif'] as $elif) {
                        if ($this->evaluateCondition($elif['condition'], $data)) {
                            return $elif['content'];
                        }
                    }
                    // If no elif matched, return else block if it exists
                    return $parts['else'] ?? '';
                }
            }, $content);

            $iteration++;
        }

        return $content;
    }

    /**
     * Split if content into if/elif/else parts
     */
    private function splitIfElseContent($content) {
        $result = [
            'if' => '',
            'elif' => [],
            'else' => null
        ];

        // Split by elif and else, keeping track of what type each part is
        $parts = preg_split('/({%\s*(?:elif|else)\s*(?:.*?)\s*%})/s', $content, -1, PREG_SPLIT_DELIM_CAPTURE);
        
        $currentSection = 'if';
        $currentContent = '';
        $currentCondition = null;

        foreach ($parts as $i => $part) {
            if (preg_match('/{%\s*elif\s+(.+?)\s*%}/s', $part, $matches)) {
                // Save previous section
                if ($currentSection === 'if') {
                    $result['if'] = $currentContent;
                } elseif ($currentSection === 'elif') {
                    $result['elif'][] = ['condition' => $currentCondition, 'content' => $currentContent];
                } elseif ($currentSection === 'else') {
                    $result['else'] = $currentContent;
                }
                
                // Start new elif section
                $currentSection = 'elif';
                $currentCondition = $matches[1];
                $currentContent = '';
            } elseif (preg_match('/{%\s*else\s*%}/s', $part)) {
                // Save previous section
                if ($currentSection === 'if') {
                    $result['if'] = $currentContent;
                } elseif ($currentSection === 'elif') {
                    $result['elif'][] = ['condition' => $currentCondition, 'content' => $currentContent];
                } elseif ($currentSection === 'else') {
                    $result['else'] = $currentContent;
                }
                
                // Start else section
                $currentSection = 'else';
                $currentContent = '';
            } else {
                $currentContent .= $part;
            }
        }

        // Save the last section
        if ($currentSection === 'if') {
            $result['if'] = $currentContent;
        } elseif ($currentSection === 'elif') {
            $result['elif'][] = ['condition' => $currentCondition, 'content' => $currentContent];
        } elseif ($currentSection === 'else') {
            $result['else'] = $currentContent;
        }

        return $result;
    }
    
    /**
     * Process {% for %} loops
     */
    private function processForLoops($content, $data) {
        // Pattern that captures for loop with optional empty block
        $pattern = '/{%\s*for\s+(\w+)\s+in\s+([\w.]+)\s*%}(.*?){%\s*empty\s*%}(.*?){%\s*endfor\s*%}/s';
        
        $maxIterations = 100;
        $iteration = 0;
        
        // First handle for loops with empty blocks
        while (preg_match($pattern, $content) && $iteration < $maxIterations) {
            $content = preg_replace_callback($pattern, function($matches) use ($data) {
                $loopVar = $matches[1];
                $iterableExpr = $matches[2];
                $loopContent = $matches[3];
                $emptyContent = $matches[4];
                
                $iterable = $this->getVariableValue($iterableExpr, $data);
                
                if (!is_array($iterable) && !($iterable instanceof Traversable)) {
                    return $emptyContent;
                }
                
                $iterableArray = is_array($iterable) ? $iterable : iterator_to_array($iterable);
                
                if (empty($iterableArray)) {
                    return $emptyContent;
                }
                
                $result = '';
                $counter = 0;
                $total = count($iterableArray);
                
                foreach ($iterableArray as $item) {
                    $loopData = array_merge($data, [$loopVar => $item]);
                    $loopData[$loopVar . 'counter'] = $counter + 1;
                    $loopData[$loopVar . 'counter0'] = $counter;
                    $loopData['forloop'] = [
                        'counter' => $counter + 1,
                        'counter0' => $counter,
                        'first' => $counter === 0,
                        'last' => $counter === $total - 1,
                    ];

                    $processedContent = $this->processVariables($loopContent, $loopData);
                    $processedContent = $this->processIfStatements($processedContent, $loopData);
                    $processedContent = $this->processFilters($processedContent, $loopData);
                    $processedContent = $this->processURLs($processedContent, $loopData);

                    $result .= $processedContent;
                    $counter++;
                }

                return $result;
            }, $content);

            $iteration++;
        }

        // Then handle for loops without empty blocks
        $pattern = '/{%\s*for\s+(\w+)\s+in\s+([\w.]+)\s*%}(.*?){%\s*endfor\s*%}/s';
        $iteration = 0;

        while (preg_match($pattern, $content) && $iteration < $maxIterations) {
            $content = preg_replace_callback($pattern, function($matches) use ($data) {
                $loopVar = $matches[1];
                $iterableExpr = $matches[2];
                $loopContent = $matches[3];

                $iterable = $this->getVariableValue($iterableExpr, $data);

                if (!is_array($iterable) && !($iterable instanceof Traversable)) {
                    return '';
                }

                $iterableArray = is_array($iterable) ? $iterable : iterator_to_array($iterable);

                if (empty($iterableArray)) {
                    return '';
                }

                $result = '';
                $counter = 0;
                $total = count($iterableArray);

                foreach ($iterableArray as $item) {
                    $loopData = array_merge($data, [$loopVar => $item]);
                    $loopData[$loopVar . 'counter'] = $counter + 1;
                    $loopData[$loopVar . 'counter0'] = $counter;
                    $loopData['forloop'] = [
                        'counter' => $counter + 1,
                        'counter0' => $counter,
                        'first' => $counter === 0,
                        'last' => $counter === $total - 1,
                    ];

                    $processedContent = $this->processVariables($loopContent, $loopData);
                    $processedContent = $this->processIfStatements($processedContent, $loopData);
                    $processedContent = $this->processFilters($processedContent, $loopData);
                    $processedContent = $this->processURLs($processedContent, $loopData);

                    $result .= $processedContent;
                    $counter++;
                }

                return $result;
            }, $content);
            
            $iteration++;
        }
        
        return $content;
    }
    
    /**
     * Process {% with %} statements
     */
    private function processWithStatements($content, $data) {
        // Handle nested with statements from innermost to outermost
        $pattern = '/{%\s*with\s+(\w+)\s*=\s*([\w.]+)\s*%}(.*?){%\s*endwith\s*%}/s';
        
        $maxIterations = 100;
        $iteration = 0;
        
        while (preg_match($pattern, $content) && $iteration < $maxIterations) {
            $content = preg_replace_callback($pattern, function($matches) use ($data) {
                $varName = $matches[1];
                $varExpr = $matches[2];
                $withContent = $matches[3];
                
                $varValue = $this->getVariableValue($varExpr, $data);
                $withData = array_merge($data, [$varName => $varValue]);
                
                $processedContent = $this->processVariables($withContent, $withData);
                $processedContent = $this->processIfStatements($processedContent, $withData);
                $processedContent = $this->processForLoops($processedContent, $withData);
                $processedContent = $this->processWithStatements($processedContent, $withData);
                
                return $processedContent;
            }, $content);
            
            $iteration++;
        }
        
        return $content;
    }
    
    /**
     * Process filters like |floatformat:2, |truncatechars:15, |truncatewords:15
     */
    private function processFilters($content, $data) {
        // Updated regex to handle quoted filter arguments like |date:"F d, Y"
        return preg_replace_callback('/{{\s*([\w.]+)\s*\|\s*(\w+)(?::([\'"][^\'"]*[\'"]|\w+))?\s*}}/', function($matches) use ($data) {
            $varExpr = $matches[1];
            $filterName = $matches[2];
            $filterArg = $matches[3] ?? null;

            $value = $this->getVariableValue($varExpr, $data);

            return $this->applyFilter($value, $filterName, $filterArg);
        }, $content);
    }
    
    /**
     * Apply a filter to a value
     */
    private function applyFilter($value, $filterName, $filterArg = null) {
        switch ($filterName) {
            case 'floatformat':
                $decimals = $filterArg ?? 2;
                return number_format((float)$value, (int)$decimals);

            case 'truncatechars':
                if ($value === null || $value === '') {
                    return '';
                }
                $length = (int)$filterArg;
                if (strlen($value) > $length) {
                    return substr($value, 0, $length - 3) . '...';
                }
                return $value;

            case 'truncatewords':
                $words = (int)$filterArg;
                if ($value === null || $value === '') {
                    return '';
                }
                $wordArray = preg_split('/\s+/', (string)$value);
                if (count($wordArray) > $words) {
                    return implode(' ', array_slice($wordArray, 0, $words)) . '...';
                }
                return $value;

            case 'upper':
                return strtoupper((string)$value);

            case 'lower':
                return strtolower((string)$value);

            case 'escape':
                return $this->escape($value);

            case 'raw':
                // Return value without escaping (for raw HTML)
                return $value;

            case 'default':
                return $value ?: $filterArg;
            
            case 'date':
                // Convert Django date format to PHP date format
                if ($value === null || $value === '') {
                    return '';
                }
                $djangoFormat = $filterArg ?? 'Y-m-d';
                $phpFormat = $this->convertDjangoDateFormat($djangoFormat);
                return date($phpFormat, strtotime($value));

            case 'title':
                return ucwords(strtolower((string)$value));
            
            case 'length':
                if ($value === null) {
                    return 0;
                }
                return is_array($value) ? count($value) : strlen((string)$value);

            case 'pluralize':
                // Django pluralize: if value is 1, return empty string, otherwise return 's'
                // Can also take custom suffixes like 'es' or ',y'
                $num = (int)$value;
                if ($num === 1) {
                    return '';
                }
                if ($filterArg) {
                    return $filterArg;
                }
                return 's';

            default:
                return $value;
        }
    }

    /**
     * Convert Django date format to PHP date format
     */
    private function convertDjangoDateFormat($format) {
        // Remove quotes from format string
        $format = trim($format, '"\'');
        
        // Django to PHP date format mapping
        $replacements = [
            'F' => 'F',      // Full month name
            'M' => 'M',      // Short month name
            'm' => 'm',      // 2-digit month
            'n' => 'n',      // Numeric month without leading zero
            'd' => 'd',      // Day of month
            'j' => 'j',      // Day without leading zero
            'Y' => 'Y',      // 4-digit year
            'y' => 'y',      // 2-digit year
            'H' => 'H',      // 24-hour format
            'h' => 'h',      // 12-hour format
            'i' => 'i',      // Minutes
            's' => 's',      // Seconds
            'A' => 'A',      // AM/PM uppercase
            'a' => 'a',      // am/pm lowercase
            'l' => 'l',      // Full day name
            'D' => 'D',      // Short day name
            'w' => 'w',      // Numeric day of week
            'g' => 'g',      // 12-hour without leading zero
            'G' => 'G',      // 24-hour without leading zero
        ];
        
        // Replace each Django format character with PHP equivalent
        $phpFormat = strtr($format, $replacements);
        
        return $phpFormat;
    }
    
    /**
     * Evaluate a condition
     */
    private function evaluateCondition($condition, $data) {
        $condition = trim($condition);
        
        // Handle 'not' operator
        if (strpos($condition, 'not ') === 0) {
            return !$this->evaluateCondition(substr($condition, 4), $data);
        }
        
        // Handle 'and' operator
        if (preg_match('/^(.+?)\s+and\s+(.+)$/', $condition, $matches)) {
            return $this->evaluateCondition($matches[1], $data) && $this->evaluateCondition($matches[2], $data);
        }
        
        // Handle 'or' operator
        if (preg_match('/^(.+?)\s+or\s+(.+)$/', $condition, $matches)) {
            return $this->evaluateCondition($matches[1], $data) || $this->evaluateCondition($matches[2], $data);
        }
        
        // Handle comparison operators
        if (preg_match('/^(.+?)\s*(==|!=|>=|<=|>|<)\s*(.+)$/', $condition, $matches)) {
            $left = $this->getVariableValue(trim($matches[1]), $data);
            $operator = $matches[2];
            $right = trim($matches[3]);
            
            // Check if right side is a variable or literal
            if ((is_numeric($right)) || in_array(strtolower($right), ['true', 'false', 'null'])) {
                $right = $this->parseLiteral($right);
            } else {
                $right = $this->getVariableValue($right, $data);
            }
            
            switch ($operator) {
                case '==': return $left == $right;
                case '!=': return $left != $right;
                case '>=': return $left >= $right;
                case '<=': return $left <= $right;
                case '>':  return $left > $right;
                case '<':  return $left < $right;
            }
        }
        
        // Simple truthy check
        $value = $this->getVariableValue($condition, $data);
        return !empty($value) || $value === 0 || $value === '0';
    }
    
    /**
     * Get variable value from data array
     */
    private function getVariableValue($expression, $data) {
        $expression = trim($expression);
        
        // Handle literal strings
        if ((strpos($expression, "'") === 0 && strrpos($expression, "'") === strlen($expression) - 1) ||
            (strpos($expression, '"') === 0 && strrpos($expression, '"') === strlen($expression) - 1)) {
            return substr($expression, 1, -1);
        }
        
        // Handle numeric literals
        if (is_numeric($expression)) {
            return (float)$expression;
        }
        
        // Handle boolean literals
        if (strtolower($expression) === 'true') return true;
        if (strtolower($expression) === 'false') return false;
        if (strtolower($expression) === 'null') return null;
        
        // Handle nested properties (user.is_staff, product.category.name)
        if (strpos($expression, '.') !== false) {
            $parts = explode('.', $expression);
            $value = $data;
            
            foreach ($parts as $part) {
                if (is_array($value) && isset($value[$part])) {
                    $value = $value[$part];
                } elseif (is_object($value)) {
                    if (isset($value->$part)) {
                        $value = $value->$part;
                    } elseif (method_exists($value, '__get')) {
                        $value = $value->$part;
                    } elseif (is_array((array)$value) && isset(((array)$value)[$part])) {
                        $value = ((array)$value)[$part];
                    } else {
                        return null;
                    }
                } else {
                    return null;
                }
            }
            
            return $value;
        }
        
        // Simple variable
        return $data[$expression] ?? null;
    }
    
    /**
     * Parse a literal value
     */
    private function parseLiteral($value) {
        $value = trim($value);
        
        if (strtolower($value) === 'true') return true;
        if (strtolower($value) === 'false') return false;
        if (strtolower($value) === 'null') return null;
        if (is_numeric($value)) return (float)$value;
        
        // String literal
        if ((strpos($value, "'") === 0 && strrpos($value, "'") === strlen($value) - 1) ||
            (strpos($value, '"') === 0 && strrpos($value, '"') === strlen($value) - 1)) {
            return substr($value, 1, -1);
        }
        
        return $value;
    }
    
    /**
     * Process {% csrf_token %} tag
     */
    private function processCSRF($content) {
        $csrfToken = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $csrfToken;
        
        return str_replace('{% csrf_token %}', '<input type="hidden" name="csrf_token" value="' . $csrfToken . '">', $content);
    }
    
    /**
     * Process {% url %} tags
     */
    private function processURLs($content, $data = []) {
        return preg_replace_callback('/{%\s*url\s+[\'"]([^\'"]+)[\'"](?:\s+([\w.]+))*\s*%}/', function($matches) use ($data) {
            $urlName = $matches[1];
            $paramExpr = $matches[2] ?? null;
            
            // Resolve the parameter value from data context
            $param = null;
            if ($paramExpr) {
                $param = $this->getVariableValue($paramExpr, $data);
            }

            $url = $this->resolveURL($urlName, $param);
            return $url;
        }, $content);
    }
    
    /**
     * Resolve a URL name to actual URL
     */
    private function resolveURL($urlName, $param = null) {
        $urlMap = [
            // Public pages
            'home' => '/',
            'shop' => '/shop',
            'cart' => '/cart',
            'checkout' => '/checkout',
            'orders' => '/orders',
            'order_detail' => '/order/' . ($param ?? '{id}'),
            'profile_settings' => '/profile',
            'auth_page' => '/auth',
            'login_page' => '/auth?page=login',
            'logout_page' => '/logout',
            
            // Admin pages
            'admin_dashboard' => '/admin',
            'admin_login' => '/admin/login',
            'manage_products' => '/admin/products',
            'manage_users' => '/admin/users',
            'manage_orders' => '/admin/orders',
            'manage_cart' => '/admin/cart',
            'manage_categories' => '/admin/categories',
            'edit_contact_info' => '/admin/contact',
            'edit_banking_details' => '/admin/banking',
            'developer_payment' => '/admin/developer-payment',
            'create_product' => '/admin/products/create',
            'edit_product' => '/admin/products/' . ($param ?? '{id}') . '/edit',
            'edit_category' => '/admin/categories/' . ($param ?? '{id}') . '/edit',
            
            // Product pages
            'product_detail' => '/product/' . ($param ?? '{id}'),
            
            // Cart actions
            'add_to_cart' => '/api/cart/add',
            'remove_from_cart' => '/api/cart/remove',
            'update_cart' => '/api/cart/update',
            
            // Order actions
            'place_order' => '/api/orders/create',
            'banking_details' => '/banking',
            'order_payment' => '/order/' . ($param ?? '{id}') . '/payment',
            'order_detail' => '/order/' . ($param ?? '{id}'),

            // Password reset
            'password_reset_request' => '/auth/reset-password',
            'password_reset_confirm' => '/auth/reset-password/confirm',
        ];
        
        return $urlMap[$urlName] ?? '#';
    }
    
    /**
     * Escape HTML special characters
     */
    private function escape($value) {
        if (is_array($value) || is_object($value)) {
            return '';
        }
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Get template directory
     */
    public function getTemplateDir() {
        return $this->templateDir;
    }
}

/**
 * Helper function to render templates
 */
function renderTemplate($templateName, $data = []) {
    return Template::getInstance()->render($templateName, $data);
}
