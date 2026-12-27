<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Tests;

use HiTechCloud\Reseller\Tests\Support\MockApi;
use HiTechCloud\Reseller\Tests\Support\WhmcsDb;
use HiTechCloud\Reseller\Whmcs\ClientFactory;
use HiTechCloud\Reseller\Whmcs\Links;
use HiTechCloud\Reseller\Whmcs\Settings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Drives the WHMCS entry points of hitechcloud_storage exactly as WHMCS would, against a mocked User API.
 */
final class ModuleTest extends TestCase
{
    private const MODULE = 'hitechcloud_storage';
    /** Actions of this module: key => [routes (any-of), needs input]. Generated from the group. */
    private const ACTIONS = [
        'show_credentials' => [['GET /service/@id/s3/credentials'], false, true],
        'bucket_create' => [['POST /service/@id/s3/buckets'], true, true],
        'bucket_delete' => [['DELETE /service/@id/s3/buckets/@bucket'], true, true],
        'subuser_create' => [['POST /service/@id/s3/subusers'], true, true],
        'subuser_delete' => [['DELETE /service/@id/s3/subusers/@subuser'], true, true],
        'rotate_key' => [['POST /service/@id/s3/key'], false, true],
    ];

    private MockApi $api;

    protected function setUp(): void
    {
        WhmcsDb::reset();
        Settings::forget();
        $this->api = new MockApi();
        ClientFactory::setTestHandler($this->api->handler(), static function (): void {
        });
    }

    protected function tearDown(): void
    {
        ClientFactory::setTestHandler(null);
    }

    /** @return array<string, mixed> */
    private function params(array $extra = []): array
    {
        return $extra + [
            'serviceid' => 77,
            'userid' => 5,
            'serverpassword' => 'hbuat_testtokentesttoken',
            'serverhostname' => 'ote.hitechcloud.vn',
            'configoption1' => '1234',
            'configoption2' => 'auto',
            'configoption3' => 'local',
            'configoption4' => 'end',
            'configoption5' => 'on',
            'configoption7' => 'on',
            'billingcycle' => 'Monthly',
            'domain' => 'example.com',
            'status' => 'Active',
            'customfields' => ['CSR' => "-----BEGIN CERTIFICATE REQUEST-----\nMIIB\n-----END CERTIFICATE REQUEST-----"],
        ];
    }

    private function fn(string $name): string
    {
        return self::MODULE . '_' . $name;
    }

    public function testEntryPointsExist(): void
    {
        foreach (['MetaData', 'ConfigOptions', 'ProductLoader', 'TestConnection', 'CreateAccount', 'SuspendAccount', 'UnsuspendAccount', 'TerminateAccount', 'ChangePackage', 'Renew', 'AdminServicesTabFields', 'AdminServicesTabFieldsSave', 'AdminCustomButtonArray', 'ClientArea', 'syncnow'] as $f) {
            self::assertTrue(function_exists($this->fn($f)), $f);
        }
        foreach (array_keys(self::ACTIONS) as $key) {
            self::assertTrue(function_exists($this->fn('action_' . $key)), 'action_' . $key);
        }
        self::assertSame(false, function_exists($this->fn('ServiceSingleSignOn')));
        $meta = ($this->fn('MetaData'))();
        self::assertStringContainsString('HiTechCloud', $meta['DisplayName']);
        self::assertCount(7, ($this->fn('ConfigOptions'))());
    }

    public function testCreateOrdersUpstreamAndPays(): void
    {
        $order = ['order_num' => 'O1', 'invoice_id' => 991, 'items' => [['id' => 700000077]]];
        $this->api->on('POST /order/1234', $order)->on('POST /certificate/order', $order)->on('POST /invoice/991/credit', ['success' => true]);
        self::assertSame('success', ($this->fn('CreateAccount'))($this->params()));
        self::assertContains('POST /order/1234', $this->api->calls());
        self::assertContains('POST /invoice/991/credit', $this->api->calls());
        self::assertSame(700000077, (int) (Links::find(Links::SERVICE, 77, 'ote')['remote_id'] ?? 0));
    }

    public function testSuspendNeverPretends(): void
    {
        Links::save(Links::SERVICE, 77, 'ote', ['remote_id' => 700000077]);
        $this->api->fallback = ['success' => true, 'vms' => [['id' => 'vm1']]];
        $out = ($this->fn('SuspendAccount'))($this->params(['configoption3' => 'poweroff']));
        self::assertSame('success', $out);
        $note = (string) (Links::find(Links::SERVICE, 77, 'ote')['note'] ?? '');
        self::assertNotSame('', $note, 'every suspend leaves a note saying what really happened upstream');
    }

    public function testTerminateRequestsCancellation(): void
    {
        Links::save(Links::SERVICE, 77, 'ote', ['remote_id' => 700000077]);
        $this->api->on('GET /service/700000077', ['service' => ['id' => 700000077, 'status' => 'Active']])
            ->on('POST /service/700000077/cancel', ['success' => true]);
        self::assertSame('success', ($this->fn('TerminateAccount'))($this->params(['configoption4' => 'immediate'])));
        self::assertTrue($this->api->bodyOf('POST /service/700000077/cancel')['immediate']);
    }

    public function testClientAreaShowsOnlyListedActions(): void
    {
        Links::save(Links::SERVICE, 77, 'ote', ['remote_id' => 700000077]);
        $methods = [];
        foreach (self::ACTIONS as $a) {
            foreach (explode(' + ', $a[0][0]) as $r) {
                [$m, $route] = explode(' ', $r, 2);
                $methods[] = ['method' => $m, 'route' => $route];
            }
        }
        $this->api->on('GET /service/700000077/methods', ['methods' => $methods])
            ->on('GET /service/700000077', ['service' => ['id' => 700000077, 'status' => 'Active', 'password' => 'hidden-pass']]);
        $this->api->fallback = ['success' => true];
        $out = ($this->fn('ClientArea'))($this->params());
        self::assertSame('templates/clientarea', $out['templatefile']);
        self::assertStringNotContainsString('hidden-pass', (string) json_encode($out['vars']));
        self::assertSame('', $out['vars']['hc_error']);
        $shown = array_column($out['vars']['hc_actions'], 'key');
        foreach (self::ACTIONS as $key => $a) {
            if ($a[2]) {
                self::assertContains($key, $shown);
            }
        }

        $this->api->on('GET /service/700000077/methods', ['methods' => []]);
        $out = ($this->fn('ClientArea'))($this->params());
        self::assertSame([], $out['vars']['hc_actions'], 'no listed routes → no buttons');
    }

    /** @return iterable<string, array{string}> */
    public static function simpleActions(): iterable
    {
        foreach (self::ACTIONS as $key => $a) {
            if (!$a[1]) {
                yield $key => [$key];
            }
        }
        yield 'none' => [''];
    }

    #[DataProvider('simpleActions')]
    public function testAdminButtonsCallUpstream(string $key): void
    {
        if ($key === '') {
            self::assertIsArray(($this->fn('AdminCustomButtonArray'))());

            return;
        }
        Links::save(Links::SERVICE, 77, 'ote', ['remote_id' => 700000077]);
        $methods = [];
        foreach (explode(' + ', self::ACTIONS[$key][0][0]) as $r) {
            [$m, $route] = explode(' ', $r, 2);
            $methods[] = ['method' => $m, 'route' => $route];
        }
        $this->api->on('GET /service/700000077/methods', ['methods' => $methods]);
        $this->api->fallback = ['success' => true, 'vms' => [['id' => 'vm1']], 'url' => 'https://console.example/x', 'certificate' => ['crt' => "-----BEGIN CERTIFICATE-----\nAA\n-----END CERTIFICATE-----"], 'details' => ['key' => 'LIC-1']];
        self::assertContains('action_' . $key, ($this->fn('AdminCustomButtonArray'))());
        $out = ($this->fn('action_' . $key))($this->params());
        self::assertIsString($out);
        self::assertGreaterThan(1, count($this->api->requests), 'the action reached the API');
        $this->api->on('GET /service/700000077/methods', ['methods' => []]);
        self::assertNotSame('success', ($this->fn('action_' . $key))($this->params()), 'route not listed → refused');
    }

    public function testTestConnection(): void
    {
        $this->api->on('GET /details', ['client' => ['id' => 1]]);
        self::assertTrue(($this->fn('TestConnection'))($this->params())['success']);
    }
}
