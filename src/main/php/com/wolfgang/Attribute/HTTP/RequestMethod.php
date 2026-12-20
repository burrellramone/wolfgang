<?php

namespace Wolfgang\Attribute\HTTP;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD)]
class RequestMethod
{
    /**
     * @see https://httpwg.org/specs/rfc9110.html#GET
     * @var string
     */
    public const METHOD_GET = 'GET';

    /**
     * @see https://www.rfc-editor.org/info/rfc10008/
     * @var string
     */
    public const METHOD_QUERY = 'QUERY';

    /**
     * @see https://httpwg.org/specs/rfc9110.html#HEAD
     * @var string
     */
    public const METHOD_HEAD = 'HEAD';

    /**
     * @see https://httpwg.org/specs/rfc9110.html#POST
     * @var string
     */
    public const METHOD_POST = 'POST';

    /**
     * @see https://httpwg.org/specs/rfc9110.html#PUT
     * @var string
     */
    public const METHOD_PUT = 'PUT';

    /**
     * @see https://httpwg.org/specs/rfc9110.html#DELETE
     * @var string
     */
    public const METHOD_DELETE = 'DELETE';

    /**
     * @see https://httpwg.org/specs/rfc9110.html#CONNECT
     * @var string
     */
    public const METHOD_CONNECT = 'CONNECT';

    /**
     * @see https://httpwg.org/specs/rfc9110.html#OPTIONS
     * @var string
     */
    public const METHOD_OPTIONS = 'OPTIONS';

    /**
     * @see https://httpwg.org/specs/rfc9110.html#TRACE
     * @var string
     */
    public const METHOD_TRACE = 'TRACE';

    /**
     * @see https://www.rfc-editor.org/rfc/rfc5789.html
     * @var string
     */
    public const METHOD_PATCH = 'PATCH';

    private string $method;

    public function __construct(string $method)
    {
        $this->method = $method;
    }

    /**
     * @return string
     */
    public function getMethod(): string
    {
        return $this->method;
    }
}
