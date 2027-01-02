<?php

namespace App\Http\Controllers;

use App\Exports\WonInfluencerVisitExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Employee;
use App\Models\EmployeeType;
use App\Models\District;
use App\Models\Order;
use App\Models\Target;
use App\Models\Lead;
use App\Models\Regions;
use App\Models\ProductDetails;
use App\Models\Product;
use Yajra\DataTables\Facades\DataTables;
use App\Helpers\ProductHelper;
use Redirect;
use App\Models\InfluencerVisit;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use App\Models\Dealer;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class AdminController extends Controller
{

    
    public function getFilterEmployees(Request $request)
    {
        $productId = ProductHelper::getSelectedProductId();
          $employees = Employee::query()
            ->whereRaw("JSON_CONTAINS(products, ?)", ['["' . $productId . '"]'])
            ->select('id', 'name', 'employee_type_id', 'district_id')
            ->whereHas('district', function ($query) use ($request) {

                if ($request->filled('region_id')) {
                    $query->where('regions_id', $request->region_id);
                }

            })
            ->when($request->filled('employee_type_id'), function ($query) use ($request) {
                $query->where('employee_type_id', $request->employee_type_id);
            })
            ->orderBy('name')
            ->get();

        return response()->json([
            'employees' => $employees,
            'employee_count' => $employees->count()
        ]);
    }
    public function filterDashboard(Request $request)
    {
        $productId = ProductHelper::getSelectedProductId();
        // 1. Get employees based on filters
        $employeeQuery = Employee::whereRaw("JSON_CONTAINS(products, ?)", ['["' . $productId . '"]']);

        // Region filter
        if ($request->filled('region_id')) {
            $employeeQuery->whereHas('district', function ($query) use ($request) {
                $query->where('regions_id', $request->region_id);
            });
        }

        // Executive / Employee Type filter
        if ($request->filled('employee_type_id')) {
            $employeeQuery->where('employee_type_id', $request->employee_type_id);
        }

        // Specific employee filter
        if ($request->filled('employee_id')) {
            $employeeQuery->where('id', $request->employee_id);
        }

        // Get employee IDs
        $employeeIds = $employeeQuery->pluck('id');

        // 2. Get Influencer Visits
        $influencerQuery = InfluencerVisit::whereIn('created_by', $employeeIds);
        $leadQuery = Lead::whereIn('created_by', $employeeIds)->whereIn('status', ['Opened', 'Follow Up']);
        $wonLeadQuery = Lead::whereIn('created_by', $employeeIds)->where('status', 'Won');
        $openLeadQuery = Lead::whereIn('created_by', $employeeIds)->whereIn('status', ['Opened', 'Follow Up']);
        $openInfluencerQuery = InfluencerVisit::whereIn('created_by', $employeeIds)->where('status', 'Opened');
        $fromDate = $request->fromDate;
        $toDate = !empty($request->toDate)
            ? $request->toDate
            : now()->toDateString();
        
        $uniqueLeadCount = Lead::whereDate('created_at', '>=', $request->from_date)
            ->whereDate('created_at', '<=', $request->to_date)
            ->whereIn('created_by', $employeeIds)
            ->where(function ($q) {
                $q->where('status', '!=', 'Follow Up')
                ->orWhere(function ($q2) {
                    $q2->where('status', 'Follow Up')
                        ->whereNotNull('follow_up_date');
                });
            })
            ->selectRaw('phone, MAX(total_quantity) as total_quantity')
            ->groupBy('phone')
            ->get()
            ->sum('total_quantity');
        $wonLeadCount = Lead::
        
         where(function ($q) use ($request) {

        $fromDate = $request->from_date . ' 00:00:00';
        $toDate   = $request->to_date . ' 23:59:59';

        $q->whereBetween('created_at', [$fromDate, $toDate])
          ->orWhereBetween('updated_at', [$fromDate, $toDate]);

    })
    // whereDate('created_at', '>=', $request->from_date)
    //         ->whereDate('created_at', '<=', $request->to_date)
            ->whereIn('created_by', $employeeIds)
            ->where('status', 'Won')
            // ->selectRaw('phone, MAX(total_quantity) as total_quantity')
            // ->groupBy('phone')
            ->get()
            ->sum('total_quantity');
        $lostLeadCount = Lead:: where(function ($q) use ($request) {

        $fromDate = $request->from_date . ' 00:00:00';
        $toDate   = $request->to_date . ' 23:59:59';

        $q->whereBetween('created_at', [$fromDate, $toDate])
          ->orWhereBetween('updated_at', [$fromDate, $toDate]);

    })
    // whereDate('created_at', '>=', $request->from_date)
            // ->whereDate('created_at', '<=', $request->to_date)
            ->whereIn('created_by', $employeeIds)
            ->where('status', 'Lost')
            // ->selectRaw('phone, MAX(total_quantity) as total_quantity')
            // ->groupBy('phone')
            ->get()
            ->sum('total_quantity');
        $uniqueInfluencerCount = InfluencerVisit::whereDate('created_at', '>=', $request->from_date)
            ->whereDate('created_at', '<=', $request->to_date)
            ->whereIn('created_by', $employeeIds)
            ->where(function ($q) {
                $q->where('status', '!=', 'Follow Up')
                ->orWhere(function ($q2) {
                    $q2->where('status', 'Follow Up')
                        ->whereNotNull('follow_up_date');
                });
            })
            ->selectRaw('phone, MAX(total_deal_volume) as total_deal_volume')
            ->groupBy('phone')
            ->get()
            ->sum('total_deal_volume');
        
        // $wonInfluencerCount = InfluencerVisit::whereDate('updated_at', '>=', $request->from_date)
        //     ->whereDate('updated_at', '<=', $request->to_date)
        //     ->whereIn('created_by', $employeeIds)
        //     ->where('status', 'Won')
        //     // ->selectRaw('phone, MAX(won_volume) as won_volume')
        //     ->groupBy('phone')
        //     ->get()
        //     ->sum('won_volume');
        // $lostInfluencerCount = InfluencerVisit::whereDate('updated_at', '>=', $request->from_date)
        //     ->whereDate('updated_at', '<=', $request->to_date)
        //     ->whereIn('created_by', $employeeIds)
        //     ->where('status', 'Lost')
        //     // ->selectRaw('phone, MAX(lost_volume) as lost_volume')
        //     ->groupBy('phone')
        //     ->get()
        //     ->sum('lost_volume');
        $wonInfluencerCount = InfluencerVisit::whereDate('updated_at', '>=', $request->from_date)
            ->whereDate('updated_at', '<=', $request->to_date)
            ->whereIn('created_by', $employeeIds)
            ->where('status', 'Won')
            ->sum('won_volume');

        $lostInfluencerCount = InfluencerVisit::whereDate('updated_at', '>=', $request->from_date)
            ->whereDate('updated_at', '<=', $request->to_date)
            ->whereIn('created_by', $employeeIds)
            ->where('status', 'Lost')
            ->sum('lost_volume');
            
        $LeadLostCountQuery=Lead::whereIn('created_by', $employeeIds)->where('status', 'Lost');    
        $InfluencerWonCountQuery=InfluencerVisit::whereIn('created_by', $employeeIds)->where('status', 'Won');       
        $InfluencerLostCountQuery=InfluencerVisit::whereIn('created_by', $employeeIds)->where('status', 'Lost');     

          // From date
        if ($request->filled('from_date')) {
            $influencerQuery->whereDate('created_at', '>=', $request->from_date);
            $leadQuery->whereDate('created_at', '>=', $request->from_date);
             $openLeadQuery->whereDate('created_at', '>=', $request->from_date);
            $wonLeadQuery->whereDate('created_at', '>=', $request->from_date);
            $LeadLostCountQuery->whereDate('created_at', '>=', $request->from_date);
            $InfluencerWonCountQuery->whereDate('created_at', '>=', $request->from_date);
            $InfluencerLostCountQuery->whereDate('created_at', '>=', $request->from_date);
        }

        // To date
        if ($request->filled('to_date')) {
            $influencerQuery->whereDate('created_at', '<=', $request->to_date);
            $leadQuery->whereDate('created_at', '<=', $request->to_date);
             $openLeadQuery->whereDate('created_at', '<=', $request->to_date);
            $wonLeadQuery->whereDate('created_at', '<=', $request->to_date);
            $LeadLostCountQuery->whereDate('created_at', '<=', $request->to_date);
            $InfluencerWonCountQuery->whereDate('created_at', '<=', $request->to_date);
            $InfluencerLostCountQuery->whereDate('created_at', '<=', $request->to_date);
        }
        $monthlyTargetCount = 0;


        if ($request->filled('from_date')) {

            $fromDate = Carbon::parse($request->from_date)->startOfMonth();

            $toDate = $request->filled('to_date')
                ? Carbon::parse($request->to_date)->endOfMonth()
                : now()->endOfMonth();

            // $targetQuery = Target::whereIn('employee_id', $employeeIds)
            //     ->where('product_id', $productId);

            // $targetQuery->where(function ($query) use ($fromDate, $toDate) {

            //     $currentDate = $fromDate->copy()->startOfMonth();
            //     $endDate = $toDate->copy()->startOfMonth();

            //     while ($currentDate->lte($endDate)) {

            //         $year = $currentDate->year;
            //         $month = $currentDate->format('F');

            //         $query->orWhere(function ($q) use ($year, $month) {
            //             $q->where('year', $year)
            //             ->where('month', $month);
            //         });

            //         $currentDate->addMonth();
            //     }
            // });

            // $monthlyTargetCount = $targetQuery->sum('order_quantity');
            $monthlyTargetCount = Target::whereIn('employee_id', $employeeIds)
                ->where('product_id', $productId)
                ->whereRaw(
                    "STR_TO_DATE(CONCAT(year, '-', month, '-01'), '%Y-%M-%d') BETWEEN ? AND ?",
                    [
                        $fromDate->toDateString(),
                        $toDate->toDateString()
                    ]
                )
                ->sum('order_quantity');
        }
        $achievedQuery = DB::table('order_items')
            ->where('product_id', $productId)
            ->whereIn('order_id', function ($query) use ($employeeIds, $productId, $request) {

                $query->select('id')
                    ->from('orders')
                    ->whereIn('created_by', $employeeIds)
                    ->where('product_id', $productId)
                    ->where('order_approved', '1');

                // From Date
                if ($request->filled('from_date')) {
                    $query->whereDate('created_at', '>=', $request->from_date);
                }

                // To Date
                if ($request->filled('to_date')) {
                    $query->whereDate('created_at', '<=', $request->to_date);
                }
            });
            
        $achievementCount = $achievedQuery->sum('total_quantity');
        // Sum order quantity
        // Total influencer count
        $influencerCount = $influencerQuery->count();
        $openFollowupCount = $leadQuery->count();
        $openLeadCount = $openLeadQuery->sum('total_volume');

        $openInfluencerCount = $openInfluencerQuery->sum("total_deal_volume");
        $LeadWonCount = $wonLeadQuery->count();

        $LeadLostCount=$LeadLostCountQuery->count();     
        $InfluencerLostCount=$InfluencerLostCountQuery->count();     
        $InfluencerWonCount=$InfluencerWonCountQuery->count();     

        // using the same request filters.
        $period = CarbonPeriod::create(
            $fromDate,
            '1 month',
            $toDate
        );

        $labels = [];
        $targetData = [];
        $achievedData = [];
        // dd($employeeIds);
        foreach ($period as $date) {
            $labels[] = $date->format('F');

            $monthKey = $date->format('Y-m');

            $targetData[$monthKey] = 0;
            $achievedData[$monthKey] = 0;
        }

        $monthlyTargets = DB::table('targets')
            ->selectRaw('year, month, SUM(order_quantity) as total,SUM(unique_lead) as unique_leads,SUM(customer_visit) as customer_visits')
            ->where('product_id', $productId)
            ->whereIn('employee_id', $employeeIds)
            ->whereRaw(
                "STR_TO_DATE(CONCAT(year, '-', month, '-01'), '%Y-%M-%d') BETWEEN ? AND ?",
                [
                    $fromDate->toDateString(),
                    $toDate->toDateString()
                ]
            )
            ->groupBy('year', 'month')
            ->get();
        $TargetUniqueLeads=0;
        $TargetCustomerVisits=0;
        foreach ($monthlyTargets as $row) {

            // Convert month name to numeric month
            $monthNumber = Carbon::parse($row->month . ' 1 ' . $row->year)->format('m');

            $key = sprintf('%04d-%02d', $row->year, $monthNumber);

            if (array_key_exists($key, $targetData)) {
                $targetData[$key] = (float) $row->total;
            }
            $TargetUniqueLeads=$TargetUniqueLeads+$row->unique_leads;
            $TargetCustomerVisits=$TargetCustomerVisits+$row->customer_visits;
        }
        $monthlyAchievements = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->selectRaw('
                YEAR(orders.created_at) as year,
                MONTH(orders.created_at) as month,
                SUM(order_items.total_quantity) as total
            ')
            ->where('order_items.product_id', $productId)
            ->where('orders.product_id', $productId)
            ->whereIn('orders.created_by', $employeeIds)
            ->where('orders.order_approved', '1')
            ->when($request->filled('from_date'), function ($query) use ($request) {
                $query->whereDate('orders.created_at', '>=', $request->from_date);
            })
            ->when($request->filled('to_date'), function ($query) use ($request) {
                $query->whereDate('orders.created_at', '<=', $request->to_date);
            })
            ->groupByRaw('YEAR(orders.created_at), MONTH(orders.created_at)')
            ->orderByRaw('YEAR(orders.created_at), MONTH(orders.created_at)')
            ->get();
            foreach ($monthlyAchievements as $row) {

                $key = sprintf('%04d-%02d', $row->year, $row->month);

                if (array_key_exists($key, $achievedData)) {
                    $achievedData[$key] = (float) $row->total ;
                }
            }
       
        $dealerWiseData = Order::query()
        ->join('order_items', 'orders.id', '=', 'order_items.order_id')
        ->select('orders.dealer_id')
        ->selectRaw('SUM(order_items.total_quantity) as total_quantity')
        ->whereIn('orders.created_by', $employeeIds)
        ->where('orders.product_id', $productId)
        ->whereNotNull('orders.dealer_id')
        ->whereNotNull('orders.created_by')
        ->when($request->filled('from_date'), function ($query) use ($request) {
            $query->whereDate('orders.created_at', '>=', $request->from_date);
        })
        ->when($request->filled('to_date'), function ($query) use ($request) {
            $query->whereDate('orders.created_at', '<=', $request->to_date);
        })
        ->groupBy('orders.dealer_id')
        ->get();


        $dealerLabels = [];
        $dealerQuantities = [];
        foreach ($dealerWiseData as $row) {

            $dealerLabels[] = $row->dealer
                ? $row->dealer->dealer_name
                : 'Unknown Dealer';
            
            $dealerQuantities[] = (float) $row->total_quantity;
        }
      
        return response()->json([
            'influencerCount'     => $influencerCount,
            'openFollowupCount'   => $openFollowupCount,
            'LeadWonCount'   => $LeadWonCount,
            'monthlyTargetCount'  => $monthlyTargetCount,
            'achievementCount'    => $achievementCount,
            'openLeadCount'    => $openLeadCount,
            'uniqueLeadCount'    => $uniqueLeadCount,
            'wonLeadCount'        => $wonLeadCount,
            'lostLeadCount'    => $lostLeadCount,
            'openInfluencerCount'    => $openInfluencerCount,
            'uniqueInfluencerCount'    => $uniqueInfluencerCount,
            'wonInfluencerCount'        => $wonInfluencerCount,
            'lostInfluencerCount'    => $lostInfluencerCount,
            'LeadLostCount'    => $LeadLostCount,
            'InfluencerLostCount'    => $InfluencerLostCount,
            'InfluencerWonCount'    => $InfluencerWonCount,
            'executiveChart' => [
                    'labels'   => $labels,
                    'target'   => array_values($targetData),
                    'achieved' => array_values($achievedData),
                ],
            'performance' => [
                    'TargetUniqueLeads'   =>  $TargetUniqueLeads,
                    'TargetCustomerVisits'   =>  $TargetCustomerVisits,

                    'LeadWonCount'   =>  $LeadWonCount,
                    'InfluencerWonCount'   =>  $InfluencerWonCount,

                    'uniqueLeadCreationQty'   =>  $uniqueLeadCount,
                    'uniqueinfluencerCreationQty'   =>  $uniqueInfluencerCount,
                ],
            'dealerChart' => [
                'labels' => $dealerLabels,
                'quantities' => $dealerQuantities,
            ],
        ]);
    }
    public function login()
    {
        return view('login');
    }

    public function doLogin(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $credentials = $request->only('username', 'password');
        if (Auth::attempt($credentials)) {
            $user = Auth::user();

            switch ($user->role_id) {
                case 1: // Super Admin
                    return redirect()->route('admin.dashboard');
                case 2: // Sales
                    return redirect()->route('sales.dashboard');
                case 3: // Accounts
                    return redirect()->route('accounts.dashboard');
                case 4: // Logistics
                    return redirect()->route('logistics.dashboard');
                case 5: // MD
                    return redirect()->route('md.dashboard'); 
                case 6: // MD
                    return redirect()->route('operations.dashboard'); 
                default:
                    Auth::logout();
                    return back()->with('error', 'Unauthorized role access');
            }
        }

        return back()->with('error', 'Invalid Username or Password');
    }
      
    public function productivity(){
        $productId = ProductHelper::getSelectedProductId();
        $employeeTypes = EmployeeType::select('id', 'type_name')->get();
        $regions = Regions::select('id', 'name')->get();
        $employeeCount = Employee::whereRaw("JSON_CONTAINS(products, ?)", ['["' . $productId . '"]'])
        ->count();
        return view('sales.dashboard',compact('employeeTypes', 'regions','employeeCount'));

    }
    public function dashboard()
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        switch ($user->role_id) {
            case 1: return view('admin.dashboard', compact('user')); 
            case 2: 
                $productId = ProductHelper::getSelectedProductId();
                $employeeTypes = EmployeeType::select('id', 'type_name')->get();
                $regions = Regions::select('id', 'name')->get();
                $employeeCount = Employee::whereRaw("JSON_CONTAINS(products, ?)", ['["' . $productId . '"]'])
                ->count();
                return view('sales.dashboard_bkp',compact('employeeTypes', 'regions','employeeCount'));
            case 3: return view('accounts.dashboard', compact('user')); 
            case 4: return view('logistics.dashboard', compact('user')); 
            case 5: 
                $selectedProductCode = session('selected_product_code');$products=[];
                if ($selectedProductCode) {
                    $products = Product::where('product_code', $selectedProductCode)->first();
                }else{
                    $user = auth()->user();
                    $productIds = $user->product_ids ?? [];

                    $products = Product::whereIn('id', $productIds)
                        ->select('id', 'product_name', 'product_code')
                        ->first();       
                }
                        
                        // $stocks = ProductDetails::select('type_id')
                        // ->where('product_id', $products->id)
                        // ->selectRaw('SUM(total_available_quantity) as total_stock_quantity')
                        // ->groupBy('type_id')
                        // ->with('productType:id,type_name')
                        // ->get()
                        // ->map(function ($item) {
                        //     return [
                        //         'type_id' => $item->type_id,
                        //         'type_name' => $item->productType->type_name ?? 'Unknown',
                        //         'total_stock_quantity' => (float) $item->total_stock_quantity,
                        //     ];
                        // });
                        $stocks = [];

                        if ($products) {
                            $stocks = ProductDetails::select('type_id')
                                ->where('product_id', $products->id)
                                ->selectRaw('SUM(total_available_quantity) as total_stock_quantity')
                                ->groupBy('type_id')
                                ->with('productType:id,type_name')
                                ->get()
                                ->map(function ($item) {
                                    return [
                                        'type_id' => $item->type_id,
                                        'type_name' => $item->productType->type_name ?? 'Unknown',
                                        'total_stock_quantity' => (float) $item->total_stock_quantity,
                                    ];
                                });
                        }
                        $employeeTypes = EmployeeType::select('id', 'type_name')->get();
                        $regions = Regions::select('id', 'name')->get();

                        $currentMonth = now()->month - 1;
            $currentYear = now()->year;
            $startYear = $currentYear - 3;
            $endYear = $currentYear + 5;

            $months = [
                'January','February','March','April','May','June',
                'July','August','September','October','November','December'
            ];

            return view('md.dashboard', [
                'months'        => $months,
                'currentMonth'  => $currentMonth,
                'currentYear'   => $currentYear,
                'startYear'     => $startYear,
                'endYear'       => $endYear,
                'stocks'        => $stocks ?? [],   // supply your data here
                'employeeTypes'        => $employeeTypes ?? [],   // supply your data here
                'regions'       => $regions ?? []   // supply your data here
            ]);
                // return view('md.dashboard',compact('stocks', 'employeeTypes', 'regions'));
            case 6: return view('operations.dashboard', compact('user')); 
            default:
                Auth::logout();
                return redirect()->route('login')->with('error', 'Unauthorized role access');
        }
    }

   public function loadProduct()
    {
        $sessionProductCode = session('selected_product_code');
        if ($sessionProductCode) {
            $products = Product::where('product_code', $sessionProductCode)
                ->select('id', 'product_name', 'product_code')
                ->get();
            if ($products->count() === 0) {
                $products = Product::select('id', 'product_name', 'product_code')
                    ->orderBy('id')
                    ->limit(1)
                    ->get();
            }
        } else {
            $user = auth()->user();
            $product_ids = is_array($user->product_ids)? $user->product_ids : json_decode($user->product_ids, true);
            $products = Product::where('id', $product_ids[0])->select('id', 'product_name', 'product_code')
                ->orderBy('id')
                ->limit(1)
                ->get();
        }

        return response()->json([
            'products' => $products
        ]);
    }
    public function logout(Request $request)
    {
        Cookie::queue(Cookie::forget('selectedLink'));

        if (Auth::check()) {
            Auth::logout();
            $request->session()->flush();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('login');
    }
    public function employeeIndex()
    {
        return view('admin.users.employee-index');
    }
    public function dealersIndex()
    {
        return view('admin.users.dealers-index');
    }
    public function employeeList(Request $request)
    {
	    $productId = ProductHelper::getSelectedProductId();
	    $employees = Employee::with('reportingManager') 
		    ->whereRaw("JSON_CONTAINS(products, ?)", ['["' . $productId . '"]'])// Load the reporting manager relationship
            ->select([
                'id', 'employee_code', 'name', 'email', 'phone', 
                'district', 'area', 'designation', 'reporting_manager', 
                'address', 'emergency_contact'
            ])->get();

        return DataTables::of($employees)
            ->addColumn('reporting_manager', function ($employee) {
                return $employee->reportingManager ? $employee->reportingManager->name : 'N/A';
	    })
	     ->addColumn('reset_password', function ($employee) {
                return '<button onClick="resetEmployeePassword('.$employee->id.');" class="btn btn-sm btn-success">Reset</button>';
	     })
	      ->rawColumns(['reset_password'])
            ->make(true);
    }
    public function dealersList(Request $request)
    {
        $productId = ProductHelper::getSelectedProductId();

        $dealers = Dealer::with(['assignRoute', 'district'])
            ->whereJsonContains('products', (string) $productId)
            ->get();

        return DataTables::of($dealers)

            ->addColumn('route', function ($dealer) {
                return $dealer->assignRoute
                    ? $dealer->assignRoute->route_name
                    : 'N/A';
            })

            ->addColumn('reset_password', function ($dealer) {
                return '<button onclick="resetDealerPassword('.$dealer->id.')"
                            class="btn btn-sm btn-danger">
                            Reset Password
                        </button>';
            })

            ->rawColumns(['reset_password'])

            ->make(true);
    }
    public function importEmployees(Request $request)
    {
        if (!$request->hasFile('file')) {
            return response()->json(['message' => 'No file uploaded'], 400);
        }
    
        $file = $request->file('file');
        $extension = $file->getClientOriginalExtension();
    
        // Allowed file types
        if (!in_array($extension, ['csv', 'xlsx', 'xls'])) {
            return response()->json(['message' => 'Invalid file format. Upload CSV or Excel file.'], 400);
        }
    
        try {
            DB::transaction(function () use ($file) {
                $spreadsheet = IOFactory::load($file->getPathname());
                $sheet = $spreadsheet->getActiveSheet();
                $rows = $sheet->toArray();
    
                unset($rows[0]);
    
                foreach ($rows as $row) {
                    $employeeCode = $row[0]; 
                    $name = $row[1];
                    $email = $row[2];
                    $phone = $row[3];
                    $districtName = $row[4]; 
                    $area = $row[5];
                    $designation = trim($row[6]);
                    $reportingManagerName = $row[7];
                    $address = $row[8];
                    $emergencyContact = $row[9];

                    if (empty($designation)) {
                        continue; 
                    }
                    if (Employee::where('employee_code', $employeeCode)->exists()) {
                        continue;
                    }
                    $district = District::where('name', $districtName)->first();
                    $districtId = $district ? $district->id : null;
    
                    $employeeType = EmployeeType::firstOrCreate(
                        ['type_name' => $designation],
                        ['created_at' => now(), 'updated_at' => now()]
                    );
                   
                    $reportingManager = Employee::where('name', $reportingManagerName)->first();
                    $reportingManagerId = $reportingManager ? $reportingManager->id : null;
    
                    $passwordString = strtoupper(substr($name, 0, 3)) . $employeeCode;
                    
                    $hashedPassword = Hash::make($passwordString);
    $productId = ProductHelper::getSelectedProductId(); 
                    // Insert Employee
                    Employee::create([
                        'employee_code' => $employeeCode,
                        'name' => $name,
                        'email' => $email,
                        'phone' => $phone,
                        'district_id' => $districtId,
                        'district' => $districtName,
			'area' => $area,
			'products' => '["' . $productId . '"]',
                        'designation' => $designation,
                        'employee_type_id' => $employeeType->id,
                        'reporting_manager' => $reportingManagerId,
                        'reporting_manager_name' => $reportingManagerName, 
                        'address' => $address,
                        'emergency_contact' => $emergencyContact,
                        'password' => $hashedPassword, // Store encrypted password
                        'status' => '1',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
    
            return response()->json(['message' => 'Employees imported successfully'], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }
	
	public function resetEmployeePassword($id)
    {
        try {
            $employee = Employee::findOrFail($id);
            $name = strtoupper(substr($employee->name, 0, 3));
            $data['password'] = Hash::make($name.$employee->employee_code."@");
            $employee->update($data);

            return response()->json([
                'success' => true,
                'statusCode' => 200,
                'message' => 'User password resetted successfully!'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'statusCode' => 500,
                'message' => 'Failed to reset pasword of user: ' . $e->getMessage(),
            ], 500);
        }
    }
     public function resetDealerPassword($id)
    {
        try {
            $dealer = Dealer::findOrFail($id);
            $data['password'] = Hash::make("D00".$dealer->dealer_code."@");
            $dealer->update($data);

            return response()->json([
                'success' => true,
                'statusCode' => 200,
                'message' => 'Dealer password resetted successfully!'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'statusCode' => 500,
                'message' => 'Failed to reset pasword of dealer: ' . $e->getMessage(),
            ], 500);
        }
    }
    
    public function usersIndex(){
        return view('admin.users.user');
    }
    public function exportWonInfluencer(Request $request)
    {
        $request->validate([
            'from_date' => 'required|date',
            'to_date'   => 'required|date|after_or_equal:from_date',
        ]);
        $productId = ProductHelper::getSelectedProductId();
        // 1. Get employees based on filters
        $employeeQuery = Employee::whereRaw("JSON_CONTAINS(products, ?)", ['["' . $productId . '"]']);

        // Region filter
        if ($request->filled('region_id')) {
            $employeeQuery->whereHas('district', function ($query) use ($request) {
                $query->where('regions_id', $request->region_id);
            });
        }

        // Executive / Employee Type filter
        if ($request->filled('employee_type_id')) {
            $employeeQuery->where('employee_type_id', $request->employee_type_id);
        }

        // Specific employee filter
        if ($request->filled('employee_id')) {
            $employeeQuery->where('id', $request->employee_id);
        }

        // Get employee IDs
        $employeeIds = $employeeQuery->pluck('id');


        return Excel::download(
            new WonInfluencerVisitExport(
                $request->from_date,
                $request->to_date,
                $employeeIds
            ),
            'Won_Influencer_Visits.xlsx'
        );
    }
}
