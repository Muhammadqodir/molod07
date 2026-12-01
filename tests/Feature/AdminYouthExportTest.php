<?php

namespace Tests\Feature;

use App\Models\Points;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class AdminYouthExportTest extends TestCase
{
    use RefreshDatabase;

    private function youth(string $email, array $profile = []): User
    {
        $user = User::create(['email' => $email, 'password' => bcrypt('x'), 'role' => 'youth']);
        $user->youthProfile()->create(array_merge([
            'name' => 'Иван', 'l_name' => 'Иванов', 'f_name' => 'Иванович',
            'phone' => '+79990000000', 'bday' => '2001-02-03',
        ], $profile));

        return $user;
    }

    /** @return array<int, array<int, \OpenSpout\Common\Entity\Cell>> */
    private function readCells(string $path): array
    {
        $reader = new Reader();
        $reader->open($path);
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->getCells();
            }
        }
        $reader->close();

        return $rows;
    }

    private function download(User $as, array $query = []): array
    {
        $response = $this->actingAs($as)->get(route('admin.manage.youth.export', $query));
        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('.xlsx', $response->headers->get('Content-Disposition'));

        return $this->readCells($response->getFile()->getPathname());
    }

    public function test_admin_downloads_all_youth_with_points(): void
    {
        $admin = User::create(['email' => 'admin@test', 'password' => bcrypt('x'), 'role' => 'admin']);
        $a = $this->youth('a@test');
        $b = $this->youth('b@test', ['name' => 'Пётр', 'l_name' => 'Петров']);
        $b->is_blocked = true;
        $b->save();
        Points::create(['user_id' => $a->id, 'points' => 10]);
        Points::create(['user_id' => $a->id, 'points' => 5]);

        $rows = $this->download($admin);

        $this->assertCount(3, $rows); // header + 2 youth, admin excluded
        $this->assertSame('Фамилия', $rows[0][1]->getValue());
        // newest first, like the page
        $this->assertSame('b@test', $rows[1][4]->getValue());
        $this->assertSame('Заблокирован', $rows[1][13]->getValue());
        $this->assertEquals(0, $rows[1][12]->getValue());
        $this->assertSame('a@test', $rows[2][4]->getValue());
        $this->assertSame(sprintf('%06d', $a->id), $rows[2][0]->getValue());
        $this->assertSame('03.02.2001', $rows[2][6]->getValue());
        $this->assertEquals(15, $rows[2][12]->getValue());
        $this->assertSame('Активен', $rows[2][13]->getValue());
    }

    public function test_export_respects_search_query(): void
    {
        $admin = User::create(['email' => 'admin@test', 'password' => bcrypt('x'), 'role' => 'admin']);
        $this->youth('a@test');
        $this->youth('b@test', ['l_name' => 'Петров']);

        $rows = $this->download($admin, ['q' => 'Петров']);

        $this->assertCount(2, $rows);
        $this->assertSame('b@test', $rows[1][4]->getValue());
    }

    public function test_user_values_are_never_written_as_formulas(): void
    {
        $admin = User::create(['email' => 'admin@test', 'password' => bcrypt('x'), 'role' => 'admin']);
        $this->youth('a@test', ['name' => '=HYPERLINK("http://evil","x")']);

        $response = $this->actingAs($admin)->get(route('admin.manage.youth.export'))->assertOk();

        // Check the raw sheet XML: OpenSpout's *reader* re-labels any "=..." text as a
        // formula, so only the file itself tells us what Excel will see.
        $zip = new \ZipArchive();
        $zip->open($response->getFile()->getPathname());
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        $this->assertStringNotContainsString('<f>', $xml);
        $this->assertStringContainsString(
            '<c r="C2" s="0" t="inlineStr"><is><t>=HYPERLINK(&quot;http://evil&quot;,&quot;x&quot;)</t></is></c>',
            $xml
        );
    }

    public function test_youth_page_lists_users_and_shows_export_button(): void
    {
        $admin = User::create(['email' => 'admin@test', 'password' => bcrypt('x'), 'role' => 'admin']);
        $admin->adminsProfile()->create(['name' => 'Админ', 'l_name' => 'Главный']);
        $this->youth('a@test');
        $this->youth('b@test', ['l_name' => 'Петров']);

        $this->withoutVite();

        $this->actingAs($admin)->get(route('admin.manage.youth', ['q' => 'Петров']))
            ->assertOk()
            ->assertSee('Скачать Excel')
            ->assertSee(route('admin.manage.youth.export', ['q' => 'Петров']), false)
            ->assertSee('b@test')
            ->assertDontSee('a@test');
    }

    public function test_non_admin_cannot_export(): void
    {
        $youth = $this->youth('a@test');

        $this->actingAs($youth)->get(route('admin.manage.youth.export'))->assertForbidden();
        auth()->logout();
        $this->get(route('admin.manage.youth.export'))->assertRedirect();
    }
}
