<?php
namespace Apie\Common\Actions;

use Apie\Common\Actions\Concerns\ChecksIfNoneMatch;
use Apie\Common\Events\ApieResourceReadList;
use Apie\Common\Exceptions\EntityNotModifiedException;
use Apie\Core\Actions\ActionInterface;
use Apie\Core\Actions\ActionResponse;
use Apie\Core\Actions\ActionResponseStatus;
use Apie\Core\Actions\ActionResponseStatusList;
use Apie\Core\Actions\ApieFacadeInterface;
use Apie\Core\Attributes\Description;
use Apie\Core\BoundedContext\BoundedContextId;
use Apie\Core\Context\ApieContext;
use Apie\Core\ContextConstants;
use Apie\Core\Datalayers\ApieDatalayer;
use Apie\Core\Datalayers\ApieDatalayerWithEtag;
use Apie\Core\Datalayers\Search\QuerySearch;
use Apie\Core\Dto\ListOf;
use Apie\Core\Entities\EntityInterface;
use Apie\Core\Exceptions\InvalidTypeException;
use Apie\Core\Lists\StringList;
use LogicException;
use Psr\Http\Message\ServerRequestInterface;
use ReflectionClass;

/**
 * Action to get a list of resources.
 */
final class GetListAction implements ActionInterface
{
    use ChecksIfNoneMatch;

    public function __construct(private readonly ApieFacadeInterface $apieFacade)
    {
    }

    public static function isAuthorized(ApieContext $context, bool $runtimeChecks, bool $throwError = false): bool
    {
        $resourceName = $context->getContext(ContextConstants::RESOURCE_NAME, $throwError);
        if (!$resourceName) {
            return false;
        }
        try {
            $refl = new ReflectionClass($resourceName);
        } catch (\ReflectionException) {
            return false;
        }
        return $context->appliesToContext($refl, $runtimeChecks, $throwError ? new LogicException("Class can not be accessed") : null);
    }

    /**
     * @param array<string|int, mixed> $rawContents
     */
    public function __invoke(ApieContext $context, array $rawContents): ActionResponse
    {
        $context->withContext(ContextConstants::APIE_ACTION, __CLASS__)->checkAuthorization();
        $resourceClass = $context->getContext(ContextConstants::RESOURCE_NAME);
        if (!is_a($resourceClass, EntityInterface::class, true)) {
            throw new InvalidTypeException($resourceClass, 'EntityInterface');
        }
        $boundedContextId = new BoundedContextId($context->getContext(ContextConstants::BOUNDED_CONTEXT_ID));
        $request = $context->getContext(ServerRequestInterface::class, false);
        $dataLayer = $context->getContext(ApieDatalayer::class, false);
        if (
            $context->getContext(ContextConstants::REST_API, false)
            && $request instanceof ServerRequestInterface
            && $request->hasHeader('If-None-Match')
            && $dataLayer instanceof ApieDatalayer
        ) {
            $etag = self::createEtag($context, $dataLayer);
            if ($etag !== null && $this->ifNoneMatchIncludes($request->getHeaderLine('If-None-Match'), $etag)) {
                throw new EntityNotModifiedException('"' . $etag . '"');
            }
        }
        $resource =  $this->apieFacade->all(
            $resourceClass,
            $boundedContextId
        );
        $result = $resource->toPaginatedResult(QuerySearch::fromArray($rawContents, $context));
        $context->dispatchEvent(new ApieResourceReadList(
            $result,
            $context
        ));
        return ActionResponse::createRunSuccess($this->apieFacade, $context, $result, $resource);
    }

    /**
     * Creates the ETag for a list response. Returns null if the data layer provides no etag.
     */
    public static function createEtag(ApieContext $context, ApieDatalayer $dataLayer): ?string
    {
        $resourceName = $context->getContext(ContextConstants::RESOURCE_NAME, false);
        if (!$dataLayer instanceof ApieDatalayerWithEtag || !is_a($resourceName, EntityInterface::class, true)) {
            return null;
        }
        $version = $dataLayer->getEtag(
            new ReflectionClass($resourceName),
            new BoundedContextId($context->getContext(ContextConstants::BOUNDED_CONTEXT_ID, false) ?? 'default')
        );
        if ($version === null) {
            return null;
        }
        $rawContents = $context->getContext(ContextConstants::RAW_CONTENTS, false);

        return sprintf(
            'list-v%s-s%s',
            $version,
            md5(json_encode(self::sortRecursively(is_array($rawContents) ? $rawContents : []), JSON_THROW_ON_ERROR))
        );
    }

    /**
     * Sorts the keys so the order of the search filters does not matter.
     *
     * @param array<string|int, mixed> $input
     * @return array<string|int, mixed>
     */
    private static function sortRecursively(array $input): array
    {
        foreach ($input as &$value) {
            if (is_array($value)) {
                $value = self::sortRecursively($value);
            }
        }
        unset($value);
        if (!array_is_list($input)) {
            ksort($input);
        }

        return $input;
    }

    public static function getInputType(ReflectionClass $class): ReflectionClass
    {
        return $class;
    }

    public static function getOutputType(ReflectionClass $class): ListOf
    {
        return new ListOf($class);
    }

    public static function getPossibleActionResponseStatuses(): ActionResponseStatusList
    {
        return new ActionResponseStatusList([
            ActionResponseStatus::SUCCESS
        ]);
    }

    public static function getDescription(ReflectionClass $class): string
    {
        $description = 'Gets a list of resource that are an instance of ' . $class->getShortName();

        foreach ($class->getAttributes(Description::class) as $attribute) {
            $description .= '. ' . $attribute->newInstance()->description;
        }

        return $description;
    }
    
    public static function getTags(ReflectionClass $class): StringList
    {
        return new StringList([$class->getShortName(), 'resource']);
    }

    public static function getRouteAttributes(ReflectionClass $class): array
    {
        return [
            ContextConstants::GET_ALL_OBJECTS => true,
            ContextConstants::GET_OBJECT => true,
            ContextConstants::RESOURCE_NAME => $class->name,
        ];
    }
}
