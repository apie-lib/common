<?php
namespace Apie\Tests\Common\Actions;

use Apie\Common\Actions\GetListAction;
use Apie\Common\Exceptions\EntityNotModifiedException;
use Apie\Common\Tests\Concerns\ProvidesApieFacade;
use Apie\Core\Context\ApieContext;
use Apie\Core\ContextConstants;
use Apie\Core\Datalayers\ApieDatalayer;
use Apie\Core\Datalayers\ApieDatalayerWithEtag;
use Apie\Core\Lists\ItemHashmap;
use Apie\Fixtures\Entities\UserWithAddress;
use Apie\Serializer\Lists\SerializedList;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;

class GetListActionTest extends TestCase
{
    use ProvidesApieFacade;
    #[\PHPUnit\Framework\Attributes\Test]
    public function it_can_list_items_of_a_resource()
    {
        $testItem = $this->givenAnApieFacade(GetListAction::class);
        $context = new ApieContext([
            ContextConstants::RESOURCE_NAME => UserWithAddress::class,
            ContextConstants::BOUNDED_CONTEXT_ID => 'default',
        ]);
        /** @var GetListAction $action */
        $action = $testItem->getAction('default', 'test', $context);
        $response = $action(
            $context,
            [
                'items_per_page' => 5
            ]
        );

        $this->assertInstanceOf(ItemHashmap::class, $response->getResultAsNativeData());
        $this->assertEquals(
            [
                'totalCount' => 0,
                'filteredCount' => 0,
                'list' => new SerializedList([]),
                'first' => '/default/UserWithAddress?items_per_page=5',
                'last' => '/default/UserWithAddress?items_per_page=5',
            ],
            $response->getResultAsNativeData()->toArray()
        );
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_throws_not_modified_without_listing_when_if_none_match_matches_the_etag()
    {
        $dataLayer = $this->createMock(GetListActionTestDatalayer::class);
        $dataLayer->method('getEtag')->willReturn('4');
        $dataLayer->expects($this->never())->method('all');
        $etag = 'list-v4-s' . md5('{"items_per_page":5}');
        $testItem = $this->givenAnApieFacade(GetListAction::class);
        $context = new ApieContext([
            ContextConstants::REST_API => true,
            ContextConstants::RESOURCE_NAME => UserWithAddress::class,
            ContextConstants::BOUNDED_CONTEXT_ID => 'default',
            ContextConstants::RAW_CONTENTS => ['items_per_page' => 5],
            ApieDatalayer::class => $dataLayer,
            ServerRequestInterface::class => (new ServerRequest('GET', '/'))
                ->withHeader('If-None-Match', 'W/"' . $etag . '"'),
        ]);
        /** @var GetListAction $action */
        $action = $testItem->getAction('default', 'test', $context);

        try {
            $action($context, ['items_per_page' => 5]);
            $this->fail('Expected EntityNotModifiedException');
        } catch (EntityNotModifiedException $exception) {
            $this->assertSame('"' . $etag . '"', $exception->etag);
        }
    }
}

interface GetListActionTestDatalayer extends ApieDatalayer, ApieDatalayerWithEtag
{
}
