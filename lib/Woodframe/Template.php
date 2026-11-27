<?php

namespace Loom73\Woodframe;
use Loom73\Woodframe\Errata;
use Loom73\Gauge\Collector;
use Loom73\Gauge\PostCollector;

class Template
{
    protected array $variables = array();
    protected $_controller;
    protected $_method;

    /** These will be populated by the Config in the constructor*/
    private array $viewOnly;
    private array $standalone;

    public function __construct($controller, $method)
    {
        $this->_controller = $controller;
        $this->_method = $method;

        $config = Config::get('template', []);

        $this->viewOnly = $config['view_only'] ?? [];
        $this->standalone = $config['standalone'] ?? [];
    }

    public function set($name, $value)
    {
        $this->variables[$name] = $value;
    }

    /** Display Template **/
    public function render(): void
    {
        /** Defining the type of view depending on the Config */
        $viewOnly = $this->matchesRules($this->viewOnly);
        $standalone = !$viewOnly && $this->matchesRules($this->standalone);

        extract($this->variables);

        if(!isset($title)):
            $title = \appName();
        endif;


        /** Check existence of the View file */
        $viewsDirectory = ROOT_DIR . DIRECTORY_SEPARATOR . 'application' . DIRECTORY_SEPARATOR . 'views';
        $dirname = strtolower($this->_controller);
        $viewPath = $viewsDirectory . DIRECTORY_SEPARATOR . $dirname . DIRECTORY_SEPARATOR . $this->_method . '.php';

        if (!file_exists($viewPath)):
            http_response_code(500);

            $missingView = $viewPath;

            $title = 'Something went wrong';
            $meta_description = 'The requested page cannot be displayed.';
            $bodyClass = 'error error-500';

            $dirname = 'errors';

            $viewPath = $viewsDirectory
                . DIRECTORY_SEPARATOR
                . 'errors'
                . DIRECTORY_SEPARATOR
                . '500.php';
        endif;

        // Check for excluded routes
        if ($viewOnly):
            include $viewPath;
            return;
        endif;

        /** Documento HTML: apertura **/
        include $viewsDirectory . DIRECTORY_SEPARATOR . 'head.php';

        if (!$standalone):
            /** Header **/
            $headerPath = $viewsDirectory
                . DIRECTORY_SEPARATOR . $dirname
                . DIRECTORY_SEPARATOR . 'header.php';

            if (!is_file($headerPath)):
                $headerPath = $viewsDirectory
                    . DIRECTORY_SEPARATOR . 'header.php';
            endif;

            include $headerPath;

            /** Sottomenu **/
            $submenuPath = $viewsDirectory
                . DIRECTORY_SEPARATOR . $dirname
                . DIRECTORY_SEPARATOR . 'sub-menu.php';

            if (is_file($submenuPath)):
                include $submenuPath;
            endif;

            /** Errori del modulo **/
            if (isset($errors) && $errors instanceof Errata):
                include $viewsDirectory
                    . DIRECTORY_SEPARATOR . '_partials'
                    . DIRECTORY_SEPARATOR . 'errors.php';
            endif;
        endif;

        /** Contenuto della pagina **/
        include $viewPath;

        if (!$standalone):
            /** Footer **/
            $footerPath = $viewsDirectory
                . DIRECTORY_SEPARATOR . $dirname
                . DIRECTORY_SEPARATOR . 'footer.php';

            if (!is_file($footerPath)):
                $footerPath = $viewsDirectory
                    . DIRECTORY_SEPARATOR . 'footer.php';
            endif;

            include $footerPath;

            /** Gauge **/
            if (($gauge_render ?? false) === true):
                $gauge = Collector::snapshot();

                if ($gauge !== null):
                    $postGauge = $gauge['method'] === 'GET'
                        ? PostCollector::take()
                        : null;

                    include $viewsDirectory
                        . DIRECTORY_SEPARATOR . '_partials'
                        . DIRECTORY_SEPARATOR . 'gauge.php';
                endif;
            endif;
        endif;

        /** Documento HTML: chiusura **/
        include $viewsDirectory . DIRECTORY_SEPARATOR . 'foot.php';
    }

    /** Figure out what kind of view we want */
    private function matchesRules(array $rules): bool
    {
        $controller = strtolower($this->_controller);
        $method = strtolower($this->_method);
        $route = $controller . '/' . $method;

        if (in_array($controller, $rules['controllers'] ?? [], true)):
            return true;
        endif;

        if (in_array($method, $rules['methods'] ?? [], true)):
            return true;
        endif;

        return in_array($route, $rules['routes'] ?? [], true);
    }
}