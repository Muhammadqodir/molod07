<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AutoFilter;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer;

class YouthController extends Controller
{

    public function show()
    {
        $youth = $this->youthQuery(request('q'))
            ->select('users.*', 'youth_profiles.name', 'youth_profiles.l_name', 'youth_profiles.f_name')
            ->orderByDesc('users.id')
            ->paginate(10)
            ->appends(request()->query());

        return view('admin.manage.youth', compact('youth'));
    }

    /**
     * Download youth users (respecting the current search) as an .xlsx file.
     */
    public function export(Request $request)
    {
        $points = DB::table('points')
            ->select('user_id', DB::raw('SUM(points) as points_sum'))
            ->groupBy('user_id');

        $rows = $this->youthQuery($request->query('q'))
            ->leftJoinSub($points, 'points_totals', 'points_totals.user_id', '=', 'users.id')
            ->select(
                'users.id', 'users.email', 'users.is_blocked', 'users.created_at',
                'youth_profiles.l_name', 'youth_profiles.name', 'youth_profiles.f_name',
                'youth_profiles.phone', 'youth_profiles.bday', 'youth_profiles.sex',
                'youth_profiles.citizenship', 'youth_profiles.address',
                'youth_profiles.telegram', 'youth_profiles.vk',
                DB::raw('COALESCE(points_totals.points_sum, 0) as points_sum'),
            )
            ->toBase()
            ->lazyByIdDesc(500, 'users.id', 'id');

        $headers = [
            'ID', 'Фамилия', 'Имя', 'Отчество', 'Email', 'Телефон', 'Дата рождения', 'Пол',
            'Гражданство', 'Адрес', 'Telegram', 'VK', 'Баллы', 'Статус', 'Дата регистрации',
        ];

        $path = tempnam(sys_get_temp_dir(), 'youth_export_');
        $writer = new Writer();
        $writer->getOptions()->setColumnWidth(10, 1);
        $writer->getOptions()->setColumnWidthForRange(18, 2, 4);
        $writer->getOptions()->setColumnWidthForRange(22, 5, 12);
        $writer->getOptions()->setColumnWidthForRange(14, 13, 15);
        $writer->openToFile($path);

        $headerStyle = (new Style())->setFontBold()->setBackgroundColor('E5E7EB');
        $writer->addRow(new Row(array_map(fn ($h) => new StringCell($h, null), $headers), $headerStyle));

        $count = 0;
        foreach ($rows as $row) {
            // User-entered values are always written as text cells, so a value
            // like "=HYPERLINK(...)" can never become an Excel formula.
            $writer->addRow(new Row([
                new StringCell(sprintf('%06d', $row->id), null),
                $this->text($row->l_name),
                $this->text($row->name),
                $this->text($row->f_name),
                $this->text($row->email),
                $this->text($row->phone),
                $this->text($row->bday ? Carbon::parse($row->bday)->format('d.m.Y') : null),
                $this->text($row->sex),
                $this->text($row->citizenship),
                $this->text($row->address),
                $this->text($row->telegram),
                $this->text($row->vk),
                new NumericCell((int) $row->points_sum, null),
                new StringCell($row->is_blocked ? 'Заблокирован' : 'Активен', null),
                $this->text($row->created_at ? Carbon::parse($row->created_at)->format('d.m.Y H:i') : null),
            ]));
            $count++;
        }

        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Пользователи');
        $sheet->setSheetView((new SheetView())->setFreezeRow(2));
        $sheet->setAutoFilter(new AutoFilter(0, 1, count($headers) - 1, $count + 1));
        $writer->close();

        $fileName = 'polzovateli_' . now()->format('Y-m-d_H-i') . '.xlsx';

        return response()->download($path, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    private function youthQuery(?string $search): Builder
    {
        $query = User::where('role', 'youth')
            ->join('youth_profiles', 'users.id', '=', 'youth_profiles.user_id');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('youth_profiles.name', 'like', "%{$search}%")
                    ->orWhere('youth_profiles.l_name', 'like', "%{$search}%")
                    ->orWhere('youth_profiles.f_name', 'like', "%{$search}%")
                    ->orWhere('users.email', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    private function text(?string $value): Cell
    {
        return new StringCell((string) $value, null);
    }

    public function remove(Request $request)
    {
        if (!isset($request["id"])) {
            abort(400, 'Bad Request');
        }
        $id = $request["id"];
        $youth = User::where('role', 'youth')->findOrFail($id);
        $youth->youthProfile()->delete();
        $youth->delete();

        return redirect()->route('admin.manage.youth')->with('success', 'Пользователь успешно удален.');
    }


    public function block(Request $request)
    {
        if (!isset($request["id"])) {
            abort(400, 'Bad Request');
        }
        $id = $request["id"];
        $youth = User::where('role', 'youth')->findOrFail($id);

        $youth->is_blocked = true;
        $youth->save();

        return redirect()->route('admin.manage.youth')->with('success', 'Пользователь заблокирован.');
    }

    public function unblock(Request $request)
    {
        if (!isset($request["id"])) {
            abort(400, 'Bad Request');
        }
        $id = $request["id"];
        $youth = User::where('role', 'youth')->findOrFail($id);

        $youth->is_blocked = false;
        $youth->save();

        return redirect()->route('admin.manage.youth')->with('success', 'Пользователь разблокирован.');
    }
}
