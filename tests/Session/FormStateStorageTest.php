<?php
namespace Apie\Tests\Common\Session;

use Apie\Common\Session\FormStateStorage;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

class FormStateStorageTest extends TestCase
{
    #[Test]
    public function it_stores_errors_per_form(): void
    {
        $session = new Session(new MockArraySessionStorage());
        $testItem = new FormStateStorage();
        $testItem->store($session, '/a', ['name' => 'A'], ['name' => 'error A']);
        $testItem->store($session, '/b', ['name' => 'B'], ['name' => 'error B']);

        $this->assertEquals(['filled_in' => ['name' => 'A'], 'validation_errors' => ['name' => 'error A']], $testItem->load($session, '/a'));
        $this->assertEquals(['filled_in' => ['name' => 'B'], 'validation_errors' => ['name' => 'error B']], $testItem->load($session, '/b'));
        $this->assertEquals(['filled_in' => [], 'validation_errors' => []], $testItem->load($session, '/c'));

        $testItem->forget($session, '/a');
        $this->assertFalse($testItem->has($session, '/a'));
        $this->assertTrue($testItem->has($session, '/b'));
    }

    #[Test]
    public function it_forgets_the_least_recently_stored_form_when_over_the_limit(): void
    {
        $session = new Session(new MockArraySessionStorage());
        $testItem = new FormStateStorage(2);
        $testItem->store($session, '/a', [], ['' => 'a']);
        $testItem->store($session, '/b', [], ['' => 'b']);
        $testItem->store($session, '/a', [], ['' => 'a again']);
        $testItem->store($session, '/c', [], ['' => 'c']);

        $this->assertFalse($testItem->has($session, '/b'));
        $this->assertEquals(['' => 'a again'], $testItem->load($session, '/a')['validation_errors']);
        $this->assertTrue($testItem->has($session, '/c'));
    }

    #[Test]
    public function it_creates_a_form_key_from_path_and_query(): void
    {
        $this->assertSame('/cms/a?b=1', FormStateStorage::createFormKey('https://example.com/cms/a?b=1#c'));
        $this->assertSame('/cms/a', FormStateStorage::createFormKey('/cms/a'));
    }
}
