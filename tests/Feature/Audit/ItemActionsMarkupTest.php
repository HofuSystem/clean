<?php

namespace Tests\Feature\Audit;

use Core\Pages\Models\Section;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Mockery;
use Tests\Support\IsolatedAuditTestCase;

class ItemActionsMarkupTest extends IsolatedAuditTestCase
{
    public function test_delete_action_does_not_close_its_containing_table_cell(): void
    {
        $user = new class {
            public function can(string $permission): bool { return true; }
        };
        $guard = Mockery::mock();
        $guard->shouldReceive('check')->andReturn(true);
        $guard->shouldReceive('user')->andReturn($user);
        Auth::shouldReceive('guard')->with('web')->andReturn($guard);
        Route::get('/test-sections/{id}/edit', fn () => '')->name('dashboard.sections.edit');
        Route::delete('/test-sections/{id}', fn () => '')->name('dashboard.sections.delete');

        $section = new Section();
        $section->id = 1;
        $html = '<table><tbody><tr><td id="actions">'.$section->itemsActions.'<button id="move">move</button></td></tr></tbody></table>';
        $document = new DOMDocument();
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);

        $this->assertSame(1, $xpath->query('//td[@id="actions"]//button[@id="move"]')->length);
        $this->assertSame(2, $xpath->query('//td[@id="actions"]//div/button')->length);
    }
}
