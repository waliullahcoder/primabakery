<?php

namespace App\DataTables;

use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\QueryDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Button;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class CollectionHistoryDataTable extends DataTable
{
    /**
     * Filter shoho base query (controller er print e o eta use hobe)
     */
    public static function baseQuery(?Request $request = null): QueryBuilder
    {
        $request = $request ?? request();

        $client_id       = $request->client_id;
        $collection_type = $request->collection_type;
        $staff_id        = $request->staff_id;

        if (!is_null($request->date_range)) {
            $date_range = explode('to', $request->date_range);
            $start_date = date('Y-m-d', strtotime($date_range[0]));
            $end_date   = date('Y-m-d', strtotime($date_range[1] ?? $date_range[0]));
        } else {
            $start_date = date('Y-m-01');
            $end_date   = date('Y-m-t');
        }

        $query = DB::table('collections as c')
            ->join('clients as cl', 'cl.id', '=', 'c.client_id')
            ->leftJoin('client_categories as cc', 'cc.id', '=', 'cl.client_category_id')
            ->leftJoin('areas as ar', 'ar.id', '=', 'cl.area_id')
            ->leftJoin('territories as t', 't.id', '=', 'cl.territory_id')
            ->leftJoin('users as u', 'u.id', '=', 'c.staff_id')
            ->whereNull('c.deleted_at');

        // CompanyScope er poriborte
        if (Auth::check() && Auth::user()->company_id) {
            $query->where('c.company_id', Auth::user()->company_id);
        }

        if (!is_null($collection_type)) {
            $query->where('c.collection_type', $collection_type);
        }
        if (!empty($client_id)) {
            $query->whereIn('c.client_id', (array) $client_id);
        }
        if (!empty($staff_id)) {
            $query->whereIn('c.staff_id', (array) $staff_id);
        }

        return $query->whereBetween('c.payment_date', [$start_date, $end_date]);
    }

    /**
     * Print/PDF er jonno o ei query use hobe
     */
    public static function reportQuery(?Request $request = null): QueryBuilder
    {
        $request = $request ?? request();
        $query = self::baseQuery($request);

        if ($request->report_type == 'summary') {
            return $query->select([
                'cl.id as client_id',
                'cl.name as client_name',
                'cc.name as client_category_name',
                'ar.name as area_name',
                't.name as territory_name',
                DB::raw('SUM(c.amount) as total_amount'),
            ])->groupBy('cl.id', 'cl.name', 'cc.name', 'ar.name', 't.name');
        }

        return $query->select([
            'c.id',
            'c.payment_no',
            'c.payment_type',
            'c.amount',
            'c.payment_date as date',
            'cl.name as client_name',
            'u.name as staff_name',
        ])->orderBy('c.payment_date', 'desc');
    }

    public function dataTable($query): QueryDataTable
    {
        $table = (new QueryDataTable($query))
            ->addIndexColumn()
            // total ekbar-i calculate hobe, row prti na
            ->with('sum_amount', function () {
                return number_format(self::baseQuery()->sum('c.amount'), 2, '.', ',');
            });

        if (request('report_type') != 'summary') {
            $table->editColumn('date', function ($row) {
                return date('d-m-Y', strtotime($row->date));
            });
        }

        return $table;
    }

    public function query(): QueryBuilder
    {
        return self::reportQuery(request());
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('dataTable')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->dom('Bfrtip')
            ->selectStyleSingle()
            ->parameters([
                'buttons' => [
                    Button::make('reload'),
                    [
                        'extend' => 'excel',
                        'text'   => '<i class="fal fa-file-spreadsheet"></i> Exel',
                    ],
                    // [
                    //     'text'      => '<i class="fal fa-file-pdf"></i> Print',
                    //     'className' => 'getPdf',
                    // ],
                ],
                'responsive'   => true,
                'drawCallback' => 'function() {
                    let json = this.api().ajax.json();
                    $("#total_amount").html(json.sum_amount ?? 0);
                }',
            ]);
    }

    public function getColumns(): array
    {
        $index = Column::make([
            'data' => 'DT_RowIndex', 'name' => 'DT_RowIndex', 'title' => 'SL#',
            'orderable' => false, 'searchable' => false, 'width' => '60', 'class' => 'text-center',
        ]);

        if (request('report_type') == 'summary') {
            return [
                $index,
                Column::make(['data' => 'area_name', 'name' => 'ar.name', 'title' => 'Area', 'class' => 'text-nowrap']),
                Column::make(['data' => 'territory_name', 'name' => 't.name', 'title' => 'Territory', 'class' => 'text-nowrap']),
                Column::make(['data' => 'client_category_name', 'name' => 'cc.name', 'title' => 'Client Type', 'class' => 'text-nowrap']),
                Column::make(['data' => 'client_name', 'name' => 'cl.name', 'title' => 'Client Name', 'class' => 'text-nowrap']),
                Column::make([
                    'data' => 'total_amount', 'name' => 'total_amount', 'title' => 'Amount',
                    'class' => 'text-nowrap', 'searchable' => false,
                    'footer' => '<span id="total_amount"></span>',
                ]),
            ];
        }

        return [
            $index,
            Column::make(['data' => 'date', 'name' => 'c.payment_date', 'title' => 'Date', 'class' => 'text-nowrap']),
            Column::make(['data' => 'client_name', 'name' => 'cl.name', 'title' => 'Client Name', 'class' => 'text-nowrap']),
            // Column::make(['data' => 'staff_name', 'name' => 'u.name', 'title' => 'Employee Name', 'class' => 'text-nowrap']),
            Column::make(['data' => 'payment_no', 'name' => 'c.payment_no', 'title' => 'Payment No', 'class' => 'text-nowrap']),
            Column::make(['data' => 'payment_type', 'name' => 'c.payment_type', 'title' => 'Pay Mode', 'class' => 'text-nowrap']),
            Column::make([
                'data' => 'amount', 'name' => 'c.amount', 'title' => 'Amount',
                'class' => 'text-nowrap',
                'footer' => '<span id="total_amount"></span>',
            ]),
        ];
    }

    protected function filename(): string
    {
        return 'collection_history_' . date('d_m_Y_h_i_s_A');
    }
}