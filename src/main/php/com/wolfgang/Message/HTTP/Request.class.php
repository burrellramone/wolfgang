<?php

namespace Wolfgang\Message\HTTP;

use Exception;
use Wolfgang\Interfaces\Message\HTTP\IRequest;
use Wolfgang\Interfaces\ISingleton;
use Wolfgang\Interfaces\Network\IUri;
use Wolfgang\Network\Uri\Uri;
use Wolfgang\Traits\Message\TRequest;
use Wolfgang\Traits\TSingleton;

/**
 *
 * @author Ramone Burrell <ramone@ramoneburrell.com>
 * @uses Wolfgang\Message\HTTP\Message
 * @uses Wolfgang\Interfaces\ISingleton
 * @uses Wolfgang\Interfaces\HTTP\IRequest
 * @since Version 1.0.0
 */
class Request extends Message implements ISingleton, IRequest
{
    use TSingleton;
    use TRequest;

    /**
     *
     * @var string
     */
    protected $method;

    /**
     *
     * @var IUri
     */
    protected $uri;

    final protected function __construct()
    {
        parent::__construct();
    }

    /**
     *
     * {@inheritdoc}
     * @see \Wolfgang\Component::init()
     */
    protected function init()
    {
        parent::init();

        $this->setMethod($_SERVER['REQUEST_METHOD']);

        $_REQUEST = array_merge(array_merge($_REQUEST, $_POST), $_GET);

        if ($this->method == IRequest::METHOD_PUT || $this->method == IRequest::METHOD_PATCH) {
            $body = file_get_contents('php://input');

            if (!empty($body)) {
                try {
                    // For JSON body
                    $array = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
                    $_REQUEST = array_merge($_REQUEST, $array);
                } catch (Exception $e) {
                    // For URL-encoded body
                    parse_str($body, $array);
                    $_REQUEST = array_merge($_REQUEST, $array);
                }
            }
        }

        foreach ($_REQUEST as $param => $value) {
            $this->params->{$param} = $value;
        }


        $this->headers = getallheaders();

        $this->setUri(isset($_SERVER[ 'REDIRECT_URL' ]) ? new Uri($_SERVER[ 'REDIRECT_URL' ] . '?' . $_SERVER[ 'QUERY_STRING' ]) : new Uri($_SERVER[ 'REQUEST_URI' ]));
    }

    /**
     *
     * @param string $method
     */
    private function setMethod(string $method)
    {
        $this->method = $method;
    }

    /**
     *
     * {@inheritdoc}
     * @see \Wolfgang\Interfaces\Message\HTTP\IRequest::getMethod()
     */
    public function getMethod(): string
    {
        return $this->method;
    }

    /**
     *
     * @param IUri $uri
     */
    private function setUri(IUri $uri)
    {
        $this->uri = $uri;
    }

    /**
     *
     * {@inheritdoc}
     * @see \Wolfgang\Interfaces\Message\HTTP\IRequest::getUri()
     */
    public function getUri(): IUri
    {
        return $this->uri;
    }

    public function is(string $what): bool
    {
        switch (strtolower($what)) {
            case 'post':
                return $this->getMethod() == IRequest::METHOD_POST;
            break;

            default:
                return false;
            break;
        }
    }

    public function getHttpHost(): string
    {
        return $_SERVER['HTTP_HOST'];
    }

    public function getScheme(): string
    {
        return $_SERVER['REQUEST_SCHEME'];
    }
}
