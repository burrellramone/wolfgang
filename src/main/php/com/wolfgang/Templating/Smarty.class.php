<?php

namespace Wolfgang\Templating;

use Override;
use Smarty\Smarty as Smartest;
//Wolfgang
use Wolfgang\Interfaces\ITemplater;
use Wolfgang\Exceptions\Templating\TemplateNotExistException;
use Wolfgang\Exceptions\Templating\Exception as TemplatingException;
use Wolfgang\Util\Filesystem;
use Wolfgang\Exceptions\Filesystem\FileNotExistException;
use Wolfgang\Application\Context;
use Wolfgang\Exceptions\IllegalArgumentException;
use Wolfgang\Application\Application;
use Wolfgang\Interfaces\ISingleton;
use Wolfgang\Config\App as AppConfig;

/**
 *
 * @author Ramone Burrell <ramone@ramoneburrell.com>
 * @since Version 1.0.0
 */
final class Smarty extends Templater implements ITemplater
{
    /**
     *
     * @var Smarty
     */
    private static $instance;

    /**
     *
     * @var Smartest
     */
    private $smarty;

    /**
     *
     * @var string
     */
    private $layout;

    /**
     *
     * @var string
     */
    private $template;

    private array $modifiers = ['substr', 'ucfirst', 'method_exists', 'date', 'strtolower',
        'htmlentities', 'intval', 'print_r', 'phpinfo',
    ];


    protected function __construct()
    {
        $this->smarty = new Smartest();

        parent::__construct();
    }

    /**
     *
     * @return ISingleton
     */
    public static function getInstance(): ISingleton
    {
        if (empty(self::$instance)) {
            self::$instance = new Smarty();
        }
        return self::$instance;
    }

    /**
     *
     * {@inheritdoc}
     * @see \Wolfgang\Component::init()
     */
    protected function init()
    {
        parent::init();

        $this->setSmartyLocations();

        $templater_config = AppConfig::get('templater');

        if (isset($templater_config['caching']) && $templater_config['caching'] != Smartest::CACHING_OFF) {
            // Turn caching on
            $this->smarty->caching = 2;

            if (!empty($templater_config['cache_lifetime'])) {
                $this->smarty->cache_lifetime = $templater_config['cache_lifetime'];
            } else {
                // set the cache_lifetime to -1 so that cached files never expire
                $this->smarty->cache_lifetime = - 1;
            }
        }

        // native PHP functions used as modifiers need to be registered
        foreach ($this->modifiers as $modifier) {
            $this->smarty->registerPlugin('modifier', $modifier, $modifier);
        }

        // userland PHP functions used as modifiers need to be registered
        $this->smarty->registerPlugin('modifier', '__', '__');
    }

    /**
     *
     * {@inheritdoc}
     * @see \Wolfgang\Interfaces\ITemplater::assign()
     */
    public function assign(string $name, $val): void
    {
        $this->smarty->assign($name, $val);
    }

    /**
     *
     * {@inheritdoc}
     * @see \Wolfgang\Interfaces\ITemplater::display()
     */
    public function display(): void
    {
        if ($this->getLayout()) {
            echo $this->cleanMarkup($this->smarty->fetch($this->getLayout()));
        } else {
            echo $this->cleanMarkup($this->smarty->fetch($this->template));
        }
    }

    /**
     *
     * {@inheritdoc}
     * @see \Wolfgang\Interfaces\ITemplater::fetch()
     */
    public function fetch(string|null $template = null): string
    {
        if (! empty($template)) {
            if (! Filesystem::exists($template) && ! Filesystem::exists(TEMPLATE_DIRECTORY . $template)) {
                throw new FileNotExistException("Template {$template} does not exist");
            }

            return $this->smarty->fetch($template);
        }

        if (! empty($this->layout)) {
            return $this->cleanMarkup($this->smarty->fetch($this->getLayout()));
        }

        $context = Application::getInstance()->getContext();
        $action = $context->getAction();

        if (preg_match("/^(edit|view)_tab_/", $action)) {
            return $this->cleanMarkup($this->smarty->fetch($this->template));
        }

        return '';
    }

    /**
     *
     * {@inheritdoc}
     * @see \Wolfgang\Interfaces\ITemplater::setLayout()
     */
    public function setLayout(string $layout)
    {
        if (empty($layout)) {
            throw new TemplatingException("Unable to set layout. Layout is empty");
        }

        $this->layout = TEMPLATE_DIRECTORY . $layout;
    }

    /**
     *
     * @return string|NULL
     */
    public function getLayout(): ?string
    {
        return $this->layout;
    }

    /**
     *
     * {@inheritdoc}
     * @see \Wolfgang\Interfaces\ITemplater::setTemplate()
     */
    public function setTemplate(string $path)
    {
        if (! $path) {
            throw new IllegalArgumentException("Template file path must be provided");
        } elseif (! $this->templateExists($path)) {
            throw new TemplatingException("Template '{$path}' does not exist");
        }

        $this->template = $path;
        $this->assign("template", $this->template);
    }

    /**
     *
     * {@inheritdoc}
     * @see \Wolfgang\Interfaces\ITemplater::getTemplate()
     */
    public function getTemplate()
    {
        return $this->template;
    }

    /**
     *
     * @param string $markup
     * @return string
     */
    private function cleanMarkup(string $markup): string
    {
        if (! Context::getInstance()->isProduction()) {
            return $markup;
        }

        $searches = array (
                "/[\t]{1,}/",
                "/[ ]{2,}/",
                "/<\!--.*?-->/",
                "/\s(\/>)/",
                "/(\n){1,}/"
        );

        $replacements = array (
                "",
                " ",
                "",
                "$1",
                ""
        );

        return preg_replace($searches, $replacements, $markup);
    }

    /**
     *
     * @return void
     */
    private function setSmartyLocations(): void
    {
        if (php_sapi_name() != 'cli') {
            $context = Context::getInstance();
            $skin = $context->getSkin();
            $skin_name = $skin->getName();

            $this->smarty->addTemplateDir(TEMPLATE_DIRECTORY);
            $this->smarty->addTemplateDir(SMARTY_DIRECTORY);

            $this->smarty->setCompileDir(SMARTY_DIRECTORY . DIRECTORY_SEPARATOR . "templates_c/{$skin_name}");
            $this->smarty->setCacheDir(SMARTY_DIRECTORY . DIRECTORY_SEPARATOR . "cache/{$skin_name}");
            $this->smarty->setConfigDir(SMARTY_DIRECTORY . DIRECTORY_SEPARATOR . "configs/{$skin_name}");
        }
    }

    /**
     */
    public function determineLayout(): void
    {
        $context = Application::getInstance()->getContext();
        $templater = Templater::getInstance();
        $skin = Context::getInstance()->getSkin();

        if (!$this->layout) {
            $layout = null;
            $common_default_layout = "Common/layout/default.tmpl";
            $default_layout = $skin->getName() . "/layout/default.tmpl";

            $layout = $this->getLayoutFromDirectives($skin->getName(), $context->getController(), $context->getAction());

            if (! $layout) {
                $layout = $default_layout;
            }

            if (! $templater->templateExists($layout)) {
                $layout = $common_default_layout;
            }

            $this->setLayout($layout);
        }



        $this->determineTemplate();
    }

    /**
     *
     * @throws TemplateNotExistException
     */
    private function determineTemplate()
    {
        $context = Application::getInstance()->getContext();
        $app = $context->getSkin()->getName();
        $controller = $context->getController();
        $action = $context->getAction();

        if (!$this->template) {
            $template = $app . "/sections/" . strtolower($controller) . "/{$action}.tmpl";

            if (! $this->templateExists($template) && $action === 'add') {
                $template = preg_replace("/add\.tmpl/", "edit.tmpl", $template);
            }

            if (! $this->templateExists($template)) {
                // See if there is a template rewrite for this application/controller/action
                $temp = self::getRewrite($app, $controller, $action);

                if (empty($temp) || ! $this->templateExists($temp)) {
                    $template = preg_replace("/($app)/", "Common", $template, 1);

                    if (! $this->templateExists($template)) {
                        throw new TemplateNotExistException("Template file `{$template}` does not exist");
                    }
                } else {
                    $template = $temp;
                }
            }

            $this->setTemplate($template);
        }
        $this->determineStylesheetAndScript($app, $controller, $action);
    }

    /**
     *
     * @param string|null $app
     * @param string|null $controller
     * @param string|null $action
     */
    public function determineStylesheetAndScript(string|null $app = null, string|null $controller = null, string|null $action = null): void
    {
        $context = Application::getInstance()->getContext();
        $app = $context->getSkin()->getName();


        if (!$app || !$controller || !$action) {
            $app = $context->getSkin()->getName();
            $controller = $context->getController();
            $action = $context->getAction();
        }

        if ($action == 'add') {
            $action = 'edit';
        }

        // Determine CSS Stylesheet
        $app = strtolower($app);
        // Seek minified version first
        $stylesheet = PUBLIC_DIRECTORY . 'css/' . $app . '/' . 'sections/' . $controller . '/' . $action . '.min.css';

        if (! file_exists($stylesheet)) {
            $stylesheet = PUBLIC_DIRECTORY . 'css/' . $app . '/' . 'sections/' . $controller . '/' . $action . '.css';

            if (! file_exists($stylesheet)) {
                $stylesheet = str_replace($app, 'Common', $stylesheet);
            }
        }

        // Determine Script File
        $script_file = PUBLIC_DIRECTORY . 'js/' . $app . '/' . 'sections/' . $controller . '/' . $action . '.js';
        $script_file_min = PUBLIC_DIRECTORY . 'js/' . $app . '/' . 'sections/' . $controller . '/' . $action . '-min.js';

        if ($context->isProduction() && file_exists($script_file_min)) {
            $script_file = $script_file_min;
        }

        if (! file_exists($script_file)) {
            $script_file = str_replace($app, 'Common', $script_file);
        }

        if (file_exists($stylesheet)) {
            $stylesheet = str_replace(PUBLIC_DIRECTORY, "/", $stylesheet);
            $this->assign('stylesheet', $stylesheet);
        } else {
            // Defailt Stylesheet
            $this->assign('stylesheet', null);
        }

        if (file_exists($script_file)) {
            $script_file = str_replace(PUBLIC_DIRECTORY, "/", $script_file);
            $this->assign('script_file', $script_file);
        } else {
            $this->assign('script_file', '');
        }
    }

    /**
     *
     * @param string $path
     * @throws IllegalArgumentException
     * @return bool
     */
    public function templateExists(string $path)
    {
        if (empty($path)) {
            throw new IllegalArgumentException("Template file path must be provided");
        }

        return $this->smarty->templateExists($path);
    }

    /**
     *
     * {@inheritdoc}
     * @see \Wolfgang\Templating\Templater::setLayoutDirectives()
     */
    public function setLayoutDirectives(array $layout_directives)
    {
        $this->layout_directives = $layout_directives;
    }

    #[Override]
    public function __call(string $method, array $arguments)
    {
        return call_user_func_array([$this->smarty, $method], $arguments);
    }
}
