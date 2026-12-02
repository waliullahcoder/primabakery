<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\AdminSetting;
use App\Models\Client;
use App\Models\Collection;
use App\Models\LiftingProduct;
use App\Models\LiftingReturnList;
use App\Models\Region;
use App\Models\SalesList;
use App\Models\SalesReturnList;
use App\Models\Store;
use App\Models\VendorPayment;
use DateInterval;
use DatePeriod;
use DateTime;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

class AdminController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (Auth::check()) {
            if (Auth::user()->role == 1) {
                $intendedUrl = Session::pull('url.intended', route('admin.dashboard'));
                return redirect()->intended($intendedUrl);
            } elseif (Auth::user()->role == 0) {
                return redirect()->route('customer.profile');
            }
        } else {
            return view('admin.auth.login');
        }
    }

    public function login(Request $request)
    {
        $input = $request->all();
        if (auth()->attempt(array('user_name' => $input['user_name'], 'password' => $input['password']))) {
            $intendedUrl = Session::pull('url.intended', route('admin.dashboard'));
            return redirect()->intended($intendedUrl)->with('success', 'Logged in Successfully!');
        } else {
            return redirect()->back()->with('error', 'Invalid Email or Password!');
        }
    }

   public function dashboard()
    {
        if (request()->ajax()) {
            $date = date('Y-m-d');
            $start_year = date('Y-m-d', strtotime($date . '-1 year'));
            $end_year = date('Y-m-d');

            $start    = new DateTime(date('Y-m-d', strtotime($start_year)));
            $start->modify('first day of this month');
            $end      = new DateTime(date('Y-m-d', strtotime($end_year)));
            $end->modify('first day of next month');
            $interval = DateInterval::createFromDateString('1 month');
            $period   = new DatePeriod($start, $interval, $end);
            $one_year_months = [];
            $one_year_sales = [];
            $one_year_collections = [];
            foreach ($period as $dt) {
                $start_date = $dt->format("Y-m-01");
                $end_date = $dt->format("Y-m-t");
                $sales = SalesList::with('sales')->whereHas('sales', function ($query) use ($start_date, $end_date) {
                    $query->where('date', '>=', $start_date)->where('date', '<=', $end_date)->whereNull('deleted_at');
                })->sum(DB::raw('amount - discount'));

                $salesReturn = SalesReturnList::with('return')->whereHas('return', function ($query) use ($start_date, $end_date) {
                    $query->where('date', '>=', $start_date)->where('date', '<=', $end_date)->where('approve', 1)->whereNull('deleted_at');
                })->sum(DB::raw('amount - sales_discount'));
                $totalSales = $sales - $salesReturn;

                $collectons = Collection::where('payment_date', '>=', $start_date)->where('payment_date', '<=', $end_date)->where('collection_type', '!=', 'adjust')->sum('amount');
                $one_year_months[] = $dt->format("M-y");
                $one_year_sales[] = $totalSales;
                $one_year_collections[] = $collectons;
            }
            $monthlyData = [
                'month' => $one_year_months,
                'sales_amount' => $one_year_sales,
                'collection_amount' => $one_year_collections,
            ];

            $admin_setting = AdminSetting::latest('id')->first();
            $start    = new DateTime(date('Y-m-d', strtotime($admin_setting->compare_chart_start)));
            $end      = new DateTime(date('Y-m-d', strtotime($admin_setting->compare_chart_end)));
            $interval = DateInterval::createFromDateString('7 day');
            $period   = new DatePeriod($start, $interval, $end);
            $two_years_sales = [];
            $two_years_collections = [];
            $two_years_months = [];
            foreach ($period as $dt) {
                $start_date = date('Y-m-d', strtotime('20-12-2023'));
                $end_date = $dt->format("Y-m-d");
                $sales = SalesList::with('sales')->whereHas('sales', function ($query) use ($start_date, $end_date) {
                    $query->where('date', '>=', $start_date)->where('date', '<=', $end_date);
                })->sum(DB::raw('amount - discount'));

                $salesReturn = SalesReturnList::with('return')->whereHas('return', function ($query) use ($start_date, $end_date) {
                    $query->where('date', '>=', $start_date)->where('date', '<=', $end_date)->where('approve', 1);
                })->sum(DB::raw('amount - sales_discount'));
                $totalSales = $sales - $salesReturn;

                $collectons = Collection::where('payment_date', '>=', $start_date)->where('payment_date', '<=', $end_date)->where('collection_type', '!=', 'adjust')->sum('amount');
                $two_years_months[] = $dt->format("d-M");
                if ($end_date < date('Y-m-d')) {
                    $two_years_sales[] = $totalSales;
                    $two_years_collections[] = $collectons;
                }
            }

            return response()->json([
                'status' => 'success',
                'month' => $monthlyData['month'],
                'sales_amount' => $monthlyData['sales_amount'],
                'collection_amount' => $monthlyData['collection_amount'],
                'two_years_months' => $two_years_months,
                'two_years_sales' => $two_years_sales,
                'two_years_collections' => $two_years_collections,
            ]);
        }

        // ---------- Summary cards ----------
        $offlineSales = SalesList::with(['sales'])->whereHas('sales', function ($q) {
            $q->whereNull('deleted_at');
        })->sum(DB::raw('amount - discount'));

        $salesReturn = SalesReturnList::with('return')->whereHas('return', function ($query) {
            $query->whereNull('deleted_at')->where('approve', 1);
        })->sum(DB::raw('amount - sales_discount'));
        $totalSales = $offlineSales - $salesReturn;

        $collections = Collection::where('collection_type', '!=', 'adjust')->whereNull('deleted_at')->sum('amount');

        $outstanding   = $totalSales - $collections;
        $total_clients = Client::where('status', 1)->count();
        $lifting       = LiftingProduct::sum(DB::raw('total_amount - discount'));
        $liftingReturn = LiftingReturnList::with('return')->whereHas('return')->sum(DB::raw('amount - lifting_discount'));
        $paid          = VendorPayment::where('type', '!=', 'adjust')->sum('amount');
        $paymentDue    = $lifting - ($liftingReturn + $paid);

        // ---------- Stock value (view chhara, direct table theke) ----------
        $company_id = Auth::user()->company_id;
        $store_id   = Store::where('status', 1)->pluck('id')->toArray();

        // Lifting (purchase) - product wise qty & amount
        $liftings = DB::table('lifting_products as lp')
            ->join('liftings as l', 'l.id', '=', 'lp.lifting_id')
            ->whereNull('l.deleted_at')
            ->whereIn('lp.store_id', $store_id)
            ->when($company_id, fn($q) => $q->where('lp.company_id', $company_id))
            ->groupBy('lp.product_id')
            ->select(
                'lp.product_id',
                DB::raw('SUM(lp.qty) as qty'),
                DB::raw('SUM(lp.total_amount - lp.discount) as amount')
            )
            ->get()
            ->keyBy('product_id');

        // Purchase return
        $lifting_returns = DB::table('lifting_return_lists as lrl')
            ->join('lifting_returns as lr', 'lr.id', '=', 'lrl.lifting_return_id')
            ->whereNull('lr.deleted_at')
            ->whereIn('lrl.store_id', $store_id)
            ->when($company_id, fn($q) => $q->where('lrl.company_id', $company_id))
            ->groupBy('lrl.product_id')
            ->select('lrl.product_id', DB::raw('SUM(lrl.qty) as qty'))
            ->pluck('qty', 'product_id');

        // Offline sales
        $sales = DB::table('sales_lists as sl')
            ->join('sales as s', 's.id', '=', 'sl.sales_id')
            ->whereNull('s.deleted_at')
            ->whereIn('sl.store_id', $store_id)
            ->when($company_id, fn($q) => $q->where('sl.company_id', $company_id))
            ->groupBy('sl.product_id')
            ->select('sl.product_id', DB::raw('SUM(sl.qty) as qty'))
            ->pluck('qty', 'product_id');

        // Sales return (approved)
        $sales_returns = DB::table('sales_return_lists as srl')
            ->join('sales_returns as sr', 'sr.id', '=', 'srl.sales_return_id')
            ->whereNull('sr.deleted_at')
            ->where('sr.approve', 1)
            ->whereIn('srl.store_id', $store_id)
            ->when($company_id, fn($q) => $q->where('srl.company_id', $company_id))
            ->groupBy('srl.product_id')
            ->select('srl.product_id', DB::raw('SUM(srl.qty) as qty'))
            ->pluck('qty', 'product_id');

        // Online sales
        $online_sales = DB::table('order_products as op')
            ->join('orders as o', 'o.id', '=', 'op.order_id')
            ->whereNull('o.deleted_at')
            ->whereNotNull('o.store_id')
            ->whereIn('o.store_id', $store_id)
            ->where('op.sold', 1)
            ->when($company_id, fn($q) => $q->where('o.company_id', $company_id))
            ->groupBy('op.product_id')
            ->select('op.product_id', DB::raw('SUM(op.quantity) as qty'))
            ->pluck('qty', 'product_id');

        // Jei product gulo lifting hoyeche tader sale price
        $product_prices = DB::table('products as p')
            ->join('product_prices as pp', 'pp.product_id', '=', 'p.id')
            ->whereIn('p.id', $liftings->keys())
            ->select('p.id as product_id', 'pp.sale_price')
            ->get();

        $total_lifting_amount = 0;
        $total_sales_amount   = 0;

        foreach ($product_prices as $row) {
            $lifting_row = $liftings[$row->product_id];
            $lifting_qty = (float) $lifting_row->qty;
            $avg_price   = $lifting_qty > 0 ? $lifting_row->amount / $lifting_qty : 0;

            $balance_qty = $lifting_qty
                + ($sales_returns[$row->product_id] ?? 0)
                - ($lifting_returns[$row->product_id] ?? 0)
                - ($sales[$row->product_id] ?? 0)
                - ($online_sales[$row->product_id] ?? 0);

            $total_lifting_amount += $balance_qty * $avg_price;
            $total_sales_amount   += $balance_qty * $row->sale_price;
        }

        $info = [
            'clients'     => number_format($total_clients),
            'sales'       => number_format($totalSales, 2, '.', ','),
            'collections' => number_format($collections, 2, '.', ','),
            'outstanding' => number_format($outstanding, 2, '.', ','),
            'payment_due' => number_format($paymentDue, 2, '.', ','),
            'stock_value' => number_format($total_lifting_amount, 2, '.', ','),
        ];

        // ---------- Region wise sales ----------
        $RegionSales = [];
        $regions = Region::where('status', 1)->orderBy('name', 'asc')->get();
        foreach ($regions as $region) {
            $region_id = $region->id;
            $offlineSales = SalesList::with(['sales', 'sales.client.area'])->whereHas('sales')->whereHas('sales.client.area', function ($query) use ($region_id) {
                $query->where('region_id', $region_id);
                $query->whereNull('deleted_at');
            })->sum(DB::raw('amount - discount'));

            $salesReturn = SalesReturnList::with('return', 'return.client.area')->whereHas('return')->whereHas('return.client.area', function ($query) use ($region_id) {
                $query->where('region_id', $region_id);
                $query->whereNull('deleted_at')->where('approve', 1);
            })->sum(DB::raw('amount - sales_discount'));
            $totalSales = $offlineSales - $salesReturn;

            $RegionSales[] = ['name' => $region->name, 'amount' => number_format($totalSales, 2, '.', '')];
        }

        return view('admin.profile.dashbaord', compact('info', 'RegionSales'));
    }
    /**
     * Manage Sidebar
     */
    public function sidebar()
    {
        if (!Session::has('sidebar-collapse')) {
            Session()->put('sidebar-collapse', 'active');
        } else {
            Session::forget('sidebar-collapse');
        }
    }


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit()
    {
        $admin = Auth::user();
        return view('admin.profile.index', compact('admin'));
    }

    public function changeImages(Request $request)
    {
        $images = User::findOrFail(Auth::user()->id);
        $cover = $request->file('cover_image');
        if (isset($cover)) {
            $path = 'backend/images/avatar/';
            $file_name = 'cover-' . Str::random(40) . '.' . $cover->getClientOriginalExtension();
            $path_file_name = $path . $file_name;
            $cover->move($path, $file_name);
            if (file_exists($images->cover_image)) {
                unlink($images->cover_image);
            }
            $images->cover_image = $path_file_name;
        }

        $profile = $request->file('profile_image');
        if (isset($profile)) {
            $path = 'backend/images/avatar/';
            $file_name = 'profile-' . Str::random(40) . '.' . $profile->getClientOriginalExtension();
            $path_file_name = $path . $file_name;
            $profile->move($path, $file_name);
            if (file_exists($images->image)) {
                unlink($images->image);
            }
            $images->image = $path_file_name;
        }
        $images->save();
        return redirect()->back()->withSuccessMessage('Image Changed Successfully!');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $request->validate([
            'email' => 'unique:users,email,' . Auth::user()->id,
            'name' => 'required',
        ]);
        $admin = User::findOrFail(Auth::user()->id);
        $admin->name = $request->name;
        $admin->email = $request->email;
        $admin->phone = $request->phone;
        $admin->address = $request->address;
        $admin->save();
        return redirect()->back()->withSuccessMessage('Information Updated Successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'old_password' => 'required',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        $admin = User::findOrFail(Auth::user()->id);
        if (Hash::check($request->old_password, $admin->password)) {
            $admin->password = bcrypt($request->new_password);
            $admin->save();
            return redirect()->back()->withSuccessMessage('Updated Successfully!');
        } else {
            return redirect()->back()->withErrors('Old Password Does not Matched!');
        }
    }

    public function logout()
    {
        Auth::logout();
        return redirect()->route('admin.login.index');
    }
}
