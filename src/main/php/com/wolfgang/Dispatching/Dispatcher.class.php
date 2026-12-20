<?php

namespace Wolfgang\Dispatching;

use ReflectionClass;
use ReflectionMethod;
use Wolfgang\Exceptions\Message\HTTP\BadRequest;
use Wolfgang\Interfaces\IMarshallable;
use Wolfgang\Interfaces\Application\IApplication;
use Wolfgang\Interfaces\ISingleton;
use Wolfgang\Interfaces\Dispatching\IDispatcher;
use Wolfgang\Interfaces\Routing\IRoute;
use Wolfgang\Encoding\JSON;
use Wolfgang\Exceptions\IllegalStateException;
use Wolfgang\Interfaces\Model\IModel;
use Wolfgang\Interfaces\ICliMarshallable;
use Wolfgang\Interfaces\Model\IModelList;
use Wolfgang\Util\AutoCompleteMarshaller;
use Wolfgang\Util\DataTableMarshaller;
use Wolfgang\Traits\TSingleton;
use Wolfgang\Interfaces\IGraph;
use Wolfgang\Exceptions\Exception;
use Wolfgang\Interfaces\Message\IRequest;
use Wolfgang\Attribute\HTTP\RequestMethod;

/**
 *
 * @author Ramone Burrell <ramone@ramoneburrell.com>
 * @since Version 1.0.0
 */
final class Dispatcher extends Component implements IDispatcher, ISingleton
{
    use TSingleton;

    /**
     *
     * @var IApplication
     */
    private $application;

    /**
     * {@inheritdoc}
     * @see \Wolfgang\Interfaces\Dispatching\IDispatcher::dispatch()
     */
    public function dispatch(IRequest $request, IRoute $route): void
    {
        $controller = $route->getController();
        $controller->getAuthenticator()->authenticate($request, $route);

        if ($route->methodExists()) {
            $action = $route->getAction();
            $reflecton_method = new ReflectionMethod($controller, $action);
            $method_attributes = $reflecton_method->getAttributes('Wolfgang\Attribute\HTTP\RequestMethod');

            foreach ($method_attributes as $method_attribute) {
                $attribute_instance = $method_attribute->newInstance();

                if ($attribute_instance->getMethod() != $route->getMethod()) {
                    throw new BadRequest();
                }

                break;
            }

            $context = $this->getApplication()->getContext();
            $result = $route->getController()->{$action}();

            if ($context->isCli()) {
                $this->handleCliResult($request, $result);
            } else {
                $this->handleHttpResult($request, $result);
            }
        }
    }

    private function handleHttpResult($request, mixed $result)
    {
        if ($result) {
            if (is_object($result)) {
                if (($result instanceof IMarshallable)) {
                    if (($result instanceof IModel)) {
                        $result = DataTableMarshaller::recursiveMarshall($result);
                    } elseif (($result instanceof IModelList)) {
                        if ($request->getHeader('HTTP-X-REQUESTED-WITH-DATATABLE')) {
                            $result = DataTableMarshaller::getInstance()->marshall($result);
                        } elseif ($request->getHeader('Http-X-Requested-For-AutoComplete')) {
                            $result = AutoCompleteMarshaller::getInstance()->marshall($result);
                        } else {
                            $result = $result->marshall();
                        }
                    } elseif (($result instanceof IGraph)) {
                        $result = $result->marshall();
                    } else {
                        throw new Exception("Could not interpret dispatch response");
                    }
                } elseif (($result instanceof \JsonSerializable)) {
                    $result = JSON::encode($result);
                } else {
                    throw new IllegalStateException("Object returned but it does not implement Wolfgang\Interfaces\IMarshallable nor \JsonSerializable");
                }
            } elseif (is_array($result)) {
                $result = DataTableMarshaller::recursiveMarshall($result);
            }

            $this->getApplication()->getResponse()->setData($result);
        }
    }

    private function handleCliResult($request, mixed $result)
    {
        if ($result) {
            if (is_object($result)) {
                if (!($result instanceof ICliMarshallable)) {
                    throw new IllegalStateException("Object returned but it does not implement Wolfgang\Interfaces\ICliMarshallable");
                }

                if (($result instanceof IModel)) {
                    throw new Exception("Not implemented");
                } elseif (($result instanceof IModelList)) {
                    $result->climarshall();
                }
            } elseif (is_array($result)) {
                throw new Exception("Not implemented");
            }
        }
    }

    /**
     *
     * @param IApplication $application
     */
    public function setApplication(IApplication $application)
    {
        $this->application = $application;
    }

    /**
     *
     * @return IApplication
     */
    public function getApplication(): IApplication
    {
        return $this->application;
    }
}
