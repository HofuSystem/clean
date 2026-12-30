<?php

namespace Tests\Feature\Audit;

use Illuminate\Support\Facades\DB;
use Tests\Support\IsolatedAuditTestCase;

final class AccountingApiTest extends IsolatedAuditTestCase
{
    private const ROOT = 'https://localhost/api/v1/accounting';

    public function test_docs_are_unindexed_and_show_the_contract_without_authentication(): void
    {
        $catalog = $this->getJson(self::ROOT)->json('resources');
        $this->flushHeaders();
        $page = $this->get('https://localhost/accounting/docs')->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertSee('<meta name="robots" content="noindex, nofollow, noarchive">', false)
            ->assertSee('https://cleanstation.app/api/v1/accounting')
            ->assertDontSee('csacct_')->assertDontSee(config('accounting.token_hash'));
        foreach ($catalog as $resource => $fields) {
            $page->assertSee('id="resource-'.$resource.'"', false);
            foreach ($fields as $field) {
                $page->assertSee('<code>'.$field.'</code>', false);
            }
        }
        $this->getJson(self::ROOT.'/orders')->assertUnauthorized();
    }

    public function test_public_downloads_are_allowlisted_unindexed_and_secret_free(): void
    {
        $this->flushHeaders();
        $root = 'https://localhost/accounting/docs/download/';
        foreach (['openapi', 'dictionary', 'postman'] as $file) {
            $response = $this->get($root.$file)->assertOk()
                ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
                ->assertDontSee('csacct_')->assertDontSee('example.invalid');
            $this->assertStringStartsWith('attachment;', $response->headers->get('Content-Disposition'));
            if ($file === 'postman') {
                $response->assertJsonPath('auth.bearer.0.value', '{{vault:accounting_token}}')
                    ->assertJsonPath('variable.0.value', 'https://cleanstation.app/api/v1/accounting')
                    ->assertJsonCount(20, 'item');
            } elseif ($file === 'openapi') {
                $response->assertJsonPath('servers.0.url', 'https://cleanstation.app')->assertJsonCount(18, 'paths');
            }
        }
        $this->getJson($root.'OPERATIONS.md')->assertNotFound();
    }

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement('CREATE TABLE settings ("key" TEXT, value TEXT)');
        $token = 'csacct_'.bin2hex(random_bytes(32));
        config([
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'accounting.token_hash' => hash('sha256', $token),
            'accounting.expires_at' => time() + 600,
        ]);
        $this->withToken($token);
    }

    public function test_access_is_restricted_and_fails_closed(): void
    {
        $this->getJson(self::ROOT)->assertOk()->assertJsonCount(17, 'resources');
        $this->getJson(str_replace('https:', 'http:', self::ROOT))->assertUnauthorized();
        $this->getJson(self::ROOT.'/users')->assertNotFound();
        config(['accounting.expires_at' => time() - 1]);
        $this->getJson(self::ROOT)->assertUnauthorized();
        config(['accounting.expires_at' => time() + 600]);
        $this->withToken('csacct_'.str_repeat('0', 64))->getJson(self::ROOT)->assertUnauthorized();
        $this->flushHeaders()->getJson(self::ROOT)->assertUnauthorized();
    }

    public function test_write_methods_and_unsupported_filters_are_rejected(): void
    {
        foreach (['POST', 'PUT', 'PATCH', 'DELETE'] as $method) {
            $this->json($method, self::ROOT.'/orders')->assertStatus(405);
        }
        foreach (['limit=501', 'after_id=-1', 'since=abc', 'fields=*'] as $query) {
            $this->getJson(self::ROOT.'/orders?'.$query)->assertUnprocessable();
        }
    }

    public function test_all_published_resources_match_the_contract(): void
    {
        $spec = json_decode(file_get_contents(base_path('docs/accounting/client/openapi.json')), true, 512, JSON_THROW_ON_ERROR);
        $postman = json_decode(file_get_contents(base_path('docs/accounting/client/CleanStation.postman_collection.json')), true, 512, JSON_THROW_ON_ERROR);
        $catalog = $this->getJson(self::ROOT)->json('resources');
        $this->assertSame($catalog, $spec['paths']['/api/v1/accounting']['get']['responses'][200]['content']['application/json']['example']['resources']);
        $requests = collect($postman['item'])->keyBy('name');
        $this->assertSame($catalog, json_decode($requests['Catalog']['response'][0]['body'], true, 512, JSON_THROW_ON_ERROR)['resources']);
        $this->artisan('accounting:check-schema')->assertFailed();
        foreach ($catalog as $resource => $fields) {
            $schema = $spec['paths']['/api/v1/accounting/'.$resource]['get']['responses'][200]['content']['application/json']['schema'];
            $this->assertSame($fields, array_keys($schema['properties']['data']['items']['properties']));
            $this->assertSame($fields, $schema['properties']['data']['items']['required']);
            $this->assertContains('id', $fields);
            $this->assertSame(! in_array($resource, ['order-adjustments', 'fixed-costs', 'daily-financial-reports'], true), in_array('deleted_at', $fields, true));
            $this->assertSame($spec['paths']['/api/v1/accounting/'.$resource]['get']['description'], $requests[$resource]['request']['description']);
            foreach (array_intersect($fields, ['status', 'type', 'operation', 'pay_type', 'wallet_bucket', 'frequency']) as $key) {
                $this->assertNotEmpty($schema['properties']['data']['items']['properties'][$key]['x-known-values']);
            }
            $table = str_replace('-', '_', $resource);
            $columns = str_replace('payment_ref', 'transaction_id', $fields);
            if ($table === 'companies') {
                $columns[] = 'owner_id';
            }
            DB::statement('CREATE TABLE "'.$table.'" ("'.implode('", "', $columns).'", "private_note")');
            DB::table($table)->insert(['id' => 1, 'private_note' => 'hidden']);
            $row = $this->getJson(self::ROOT.'/'.$resource.'?since=0')->assertOk();
            $this->assertSame([], $row->json('data'));
            $row = $this->getJson(self::ROOT.'/'.$resource)->assertOk()->json('data.0');
            $this->assertSame($fields, array_keys($row));
        }
        $this->artisan('accounting:check-schema')->assertSuccessful();
    }

    public function test_excludes_test_accounts_and_related_records_before_paging_and_sync(): void
    {
        $catalog = $this->getJson(self::ROOT)->json('resources');
        foreach ($catalog as $resource => $fields) {
            $table = str_replace('-', '_', $resource);
            $columns = str_replace('payment_ref', 'transaction_id', $fields);
            if ($table === 'companies') {
                $columns[] = 'owner_id';
            }
            DB::statement('CREATE TABLE "'.$table.'" ("'.implode('" INTEGER, "', $columns).'" INTEGER)');
            DB::table($table)->insert(['id' => 8, 'updated_at' => now()]);
        }
        DB::table('settings')->insert(['key' => 'testing_accounts', 'value' => '["42",43]']);
        DB::table('companies')->insert(['id' => 2, 'owner_id' => 42]);
        DB::table('orders')->insert(['id' => 1, 'client_id' => 43, 'deleted_at' => now(), 'transaction_id' => 'test-ref']);
        DB::table('orders')->insert(['id' => 2, 'company_id' => 2]);
        DB::table('orders')->insert(['id' => 9, 'client_id' => 100, 'updated_at' => now()]);
        foreach ($catalog as $resource => $fields) {
            $table = str_replace('-', '_', $resource);
            foreach (['order_id' => 1, 'user_id' => 42, 'company_id' => 2, 'client_id' => 43] as $field => $id) {
                if (in_array($field, $fields, true) && $table !== 'orders') {
                    DB::table($table)->insert(['id' => 100 + array_search($field, $fields), $field => $id, 'updated_at' => now()]);
                }
            }
        }
        DB::table('wallet_transactions')->insert(['id' => 4, 'user_id' => 42, 'transaction_id' => 'wallet-test']);
        DB::table('payment_transactions')->insert(['id' => 4, 'user_id' => 43, 'transaction_id' => 'payment-test']);
        DB::table('points')->insert(['id' => 5, 'user_id' => 43]);
        DB::table('order_transactions')->insert(['id' => 6, 'wallet_transaction_id' => 4]);
        DB::table('order_transactions')->insert(['id' => 7, 'point_id' => 5]);
        foreach (['order_transactions', 'payment_transactions', 'wallet_transactions'] as $table) {
            foreach (['test-ref', 'wallet-test', 'payment-test'] as $index => $reference) {
                DB::table($table)->insert(['id' => 20 + $index, 'transaction_id' => $reference, 'updated_at' => now()]);
            }
            DB::table($table)->insert(['id' => 30, 'transaction_id' => 'normal', 'updated_at' => now()]);
        }
        DB::table('invoices')->insert(['id' => 3, 'order_id' => 2]);
        foreach (array_keys($catalog) as $resource) {
            foreach (['', '?since=0'] as $suffix) {
                $rows = $this->getJson(self::ROOT.'/'.$resource.$suffix)->assertOk()->json('data');
                $expected = match ($resource) {
                    'orders' => ['8', '9'],
                    'order-transactions', 'payment-transactions', 'wallet-transactions' => ['8', '30'],
                    default => ['8'],
                };
                $this->assertSame($expected, array_column($rows, 'id'), $resource);
            }
        }
        $this->getJson(self::ROOT.'/orders?limit=1')->assertJsonPath('meta.next_after_id', '8');
        DB::table('settings')->update(['value' => '[]']);
        $this->getJson(self::ROOT.'/orders')->assertJsonCount(4, 'data');
    }

    public function test_history_incremental_changes_and_redaction(): void
    {
        DB::statement('CREATE TABLE order_transactions (id INTEGER PRIMARY KEY, order_id, type,
            online_payment_method, amount, transaction_id, point_id, wallet_transaction_id,
            notes, created_at, updated_at, deleted_at)');
        foreach ([1, 7, 9] as $id) {
            DB::table('order_transactions')->insert([
                'id' => $id, 'notes' => 'private', 'transaction_id' => 'checkout-secret',
                'amount' => '12.30', 'created_at' => '2019-01-01 00:00:00',
                'updated_at' => $id === 7 ? now() : null,
                'deleted_at' => $id === 9 ? now() : null,
            ]);
        }
        $url = self::ROOT.'/order-transactions';
        $page = $this->getJson($url.'?limit=2')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', '1')->assertJsonPath('data.0.amount', '12.30')
            ->assertDontSee('private')->assertDontSee('checkout-secret')
            ->assertJsonMissingPath('data.0.transaction_id')->assertJsonPath('meta.next_after_id', '7');
        $this->assertSame(64, strlen($page->json('data.0.payment_ref')));
        $this->assertStringContainsString('no-store', $page->headers->get('Cache-Control'));
        $this->getJson($url.'?after_id=7')->assertJsonPath('data.0.id', '9')
            ->assertJsonPath('meta.next_after_id', null);
        $this->getJson($url.'?since='.$page->json('meta.checkpoint'))->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', '7')->assertJsonPath('data.1.id', '9');
    }
}
