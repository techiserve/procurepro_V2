<?php

namespace App\Http\Controllers;
use App\Models\userrole;
use App\Models\User;
use App\Models\Sqlserver;
use App\Models\Bank;
use App\Models\Department;
use App\Models\Purchaseorder;
use App\Models\Fpurchaseorder;
use App\Models\Vendor;
use App\Models\ClassificationOfExpense;
use App\Services\WhatsAppService;
use App\Models\Departmentapproval;
use App\Models\Requisition;
use App\Models\Itemizedfpurchaseorder;
use App\Models\RequisitionHistory;
use App\Models\Requisitionfile;
use App\Models\Bankaccount;
use App\Models\VendorType;
use App\Models\FrequisitionVendor;
use App\Models\Company;
use App\Models\Gl;
use App\Models\FormField;
use App\Models\ExecutiveRole;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use App\Models\Frequisition;
use App\Support\BankAccountType;
use Barryvdh\DomPDF\Facade\Pdf;
use setasign\Fpdi\Fpdi;
use setasign\Fpdf\Fpdf;
use iio\libmergepdf\Merger;
use Illuminate\Support\Facades\Storage;
use App\Models\Rolepermission;
use Alert;
use DB;
use App\Models\CompanyRole;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\HtmlString;
use Symfony\Component\Mime\Part\TextPart;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Mail\RequisitionLifecycleEmail;
use App\Mail\RequisitionReturnedEmail;
use App\Mail\SendSampleEmail;
 
class ProcurementController extends Controller
{
    private function validateVendorBankSources(Request $request): void
    {
        foreach ($request->input('vendor_final', []) as $index => $vendorName) {
            if (blank($vendorName)) {
                continue;
            }

            if ($request->input("is_one_time_vendor.$index") === 'yes') {
                foreach (['bank', 'accountNumber', 'accountType', 'branchCode'] as $field) {
                    if (blank($request->input("$field.$index"))) {
                        throw ValidationException::withMessages([
                            "$field.$index" => 'One-time vendor bank details are required.',
                        ]);
                    }
                }
                continue;
            }

            $vendor = Vendor::where('companyId', Auth::user()->companyId)->where('status', 3);
            $vendorId = $request->input("vendor_id.$index");
            $vendorId ? $vendor->whereKey($vendorId) : $vendor->where('name', $vendorName);
            if (!$vendor->exists()) {
                throw ValidationException::withMessages([
                    "vendor_final.$index" => 'The selected vendor is not available for this company.',
                ]);
            }
        }
    }

    /**
     * Display a listing of the resource.
     */
    
    public function createrequisition()
    {  

        // $vendors = DB::connection('sqlsrv')->table('Suppliers')->select('SupplierID', 'SupplierName')->get();

        // $servicetypes = DB::connection('sqlsrv')->table('ServiceTypes')->select('ServiceTypeDescription')->get();

        // $properties = DB::connection('sqlsrv')->table('Properties')->select('PropertyName')->get();

        // $transcations = DB::connection('sqlsrv')->table('TransactionCodes')->select('TransactionDescription')->get();

        // $taxes = DB::connection('sqlsrv')->table('TaxTypes')->select('TaxTypeDescription')->get();

        // $gls = Gl::all();
        
    //    foreach ($gls as $record) {
    //     $value = trim(substr($record->accountDescription, 0, strpos($record->accountDescription, '(')));

    //     $glupdate = Gl::where('id', $record->id)->update([
    //         'account' => $value,
    //     ]);
    //     // dd($value);
    //    }

        
        $gl = Gl::where('companyId', Auth::user()->companyId)->get();
        
        $departments = Department::where('IsActive', '!=' , null)->where('companyId', Auth::user()->companyId)->get();

        $company = Company::where('id', Auth::user()->companyId)->first();

        $vendorTypes = VendorType::where('companyId', Auth::user()->companyId)->get();

        $banks = Bank::all();

        $expenses = ClassificationOfExpense::where('companyId', Auth::user()->companyId)->get();


        if($company->vendor_source == "Vendor Management"){
           $vendors = Vendor::select(
                'id as SupplierID', 
                'name as SupplierName'
            )->where('companyId', Auth::user()->companyId)->where('status','=', '3')->get();
        }

        
        $formFields = FormField::where('companyId', Auth::user()->companyId)->get();
      
            $formFields = $formFields->reject(function ($field) {
                return in_array(strtolower($field->name), ['vendor', 'amount']);
            });

        $expenses = ClassificationOfExpense::all();

        // return view('procurement.createrequisition', compact('departments','vendors','banks','vendorTypes','expenses','servicetypes','properties','transcations','taxes','formFields','company'));
        return view('procurement.createrequisition', compact('departments','gl','vendors','banks','vendorTypes','expenses','formFields','company'));

    }
    

    public function createVendor()
    {
        $vendorTypes = VendorType::where('companyId', Auth::user()->companyId)->get();
        $executiveUserIds = ExecutiveRole::where('companyId', Auth::user()->companyId)
         ->pluck('userId');

        $users = User::where('userrole', '>', 3)->where('companyId', Auth::user()->companyId)->orWhereIn('id', $executiveUserIds )->get();

        //  $users = User::where('companyId','>', 1000)->get();
        return view('procurement.createVendor', compact('vendorTypes','users'));
    }


    /**
     * Show the form for creating a new resource.
     */
    public function indexrequisition()
    {

        // $requisitions = Requisition::with('histories')->where('userId', Auth::user()->id)->where('companyId', Auth::user()->companyId)->orwhere('isActive', '=', 1)->where('companyId', Auth::user()->companyId)->orderby('id','desc')->get();
       // $vendors = DB::connection('sqlsrv')->table('Suppliers')->select('SupplierID', 'SupplierName')->get();   
       // $servicetype = DB::connection('sqlsrv')->table('ServiceTypes')->get();
        $roles = userrole::all(); 
        $departments = Department::all();

        $formFields = FormField::where('companyId', Auth::user()->companyId)->get();

        $vendors = Frequisition::where('companyId', Auth::user()->companyId)
            ->select('vendor')
            ->groupBy('vendor')
            ->distinct()
            ->get();
          //  dd($vendors);
        
        $frequisitions = Frequisition::with('histories')->where('userId', Auth::user()->id)->where('companyId', Auth::user()->companyId)->orderby('id','desc')->get(); 
    //  dd($frequisitions);
        $emailData = $frequisitions;

    
        // Mail::to('b.essop@techiserve.com')->queue(new SendSampleEmail($emailData));
       // dd('send mail');

        $actions = ['Purchase Requisition Approved', 'Purchase Requisition Returned', 'Purchase Requisition Rejected','Purchase Requisition Approved and Purchase Order Created'];

        $history = RequisitionHistory::where('userId', Auth::user()->id)
            ->where('companyId', Auth::user()->companyId)
            ->whereIn('action', $actions)
            ->groupBy('frequisition_id') 
            ->get();

        $frequisitionIds = $history->pluck('frequisition_id')->toArray();

        $historicalFrequisitions = Frequisition::with('histories')
        ->whereIn('id', $frequisitionIds)
        ->orderBy('id', 'desc')
        ->get();

        if($frequisitions->isEmpty()){
          // dd('bho');
            $frequisitions = $historicalFrequisitions;
        }

       // dd($frequisitions,$historicalFrequisitions);

        return view('procurement.indexfrequisiton', compact('formFields', 'frequisitions','roles','departments','vendors'));
    }

    

    public function myrequisition()
    {
        $formFields = FormField::where('companyId', Auth::user()->companyId)->get();
        //dd($formFields);
 
       // $frequisitions = Frequisition::with('histories')->where('userId', Auth::user()->id)->where('companyId', Auth::user()->companyId)->orwhere('isActive', '=', 1)->where('companyId', Auth::user()->companyId)->orderby('id','desc')->get();
        $departments = Department::all();

        $frequisitions = Frequisition::with('histories')->where('approvedby', Auth::user()->userrole)->where('status', '=', 1)->where('companyId', Auth::user()->companyId)->orderby('id','desc')
        ->orwhere('userId', Auth::user()->id)->where('status', '=', 1)->where('companyId', Auth::user()->companyId)->orderby('id','desc')
        ->get();

        $roles = userrole::where('companyId', Auth::user()->companyId)->get(); 
     
        return view('procurement.myrequisiton', compact('frequisitions','roles','formFields','departments'));
    }

        public function viewrequisition(string $id)
    {
      
        $frequisition = Frequisition::where('companyId', Auth::user()->companyId)->findOrFail($id);
        $formFields = FormField::where('companyId', $frequisition->companyId)->get();
        $hiddenTopFormFields = ['vendor', 'vendor list', 'vendors', 'vendor name', 'amount'];
        $normalizeFormField = function ($value) {
            return strtolower(trim(str_replace(['_', '-'], ' ', $value ?? '')));
        };
        $formFields = $formFields->reject(function ($field) use ($hiddenTopFormFields, $normalizeFormField) {
            return in_array($normalizeFormField($field->name), $hiddenTopFormFields, true)
                || in_array($normalizeFormField($field->label), $hiddenTopFormFields, true);
        });
        $frequisitionvendors = FrequisitionVendor::where('frequisition_id', $frequisition->id)->get();
        $files = Requisitionfile::where('requisitionId', $id)->get();
        //$vendors = DB::connection('sqlsrv')->table('Suppliers')->select('SupplierID', 'SupplierName')->get();   
       // $servicetype = DB::connection('sqlsrv')->table('ServiceTypes')->get();
         $departments = Department::where('id', $frequisition->department)->get();
         $bankAccountApproval = Departmentapproval::where('mode', 'PR')
             ->where('departmentId', $frequisition->department)
             ->where('approvalId', $frequisition->approvallevel)
             ->whereNotNull('IsBankAccount')
             ->first();
         $requiresBankAccount = $bankAccountApproval
             && (int) $bankAccountApproval->roleId === (int) Auth::user()->userrole
             && (int) $frequisition->approvedby === (int) Auth::user()->userrole
             && (int) $frequisition->userId !== (int) Auth::id()
             && (int) $frequisition->status === 1;
         $accounts = $requiresBankAccount
             ? Bankaccount::where('companyId', $frequisition->companyId)->get()
             : collect();

       // dd($frequisitionvendors);
        if(!$departments){
             
            return redirect()->route('procurement.myrequisition')->with('warning', 'The department was removed from Tagpay!');
        }

        $history = RequisitionHistory::where('frequisition_id', $id)->where('userId',  Auth::user()->id)->where('action','!=', 'Created Purchase Requisition')->where('action', '!=', 'Purchase Requisition Returned')->first();
    
        // return view('procurement.downloadrequisitionsewrequisition', compact('frequisition','files','vendors','servicetype','formFields','history','departments'));
            
         return view('procurement.fviewrequisition', compact('frequisition','frequisitionvendors','files','formFields','history','departments','requiresBankAccount','accounts'));
    }



    public function editrequisition(string $id)
    {
     
        $frequisition = Frequisition::where('id', $id)->first();
        $formFields = FormField::where('companyId', $frequisition->companyId)->get();
        $hiddenTopFormFields = ['vendor', 'vendor list', 'vendors', 'vendor name', 'amount'];
        $normalizeFormField = function ($value) {
            return strtolower(trim(str_replace(['_', '-'], ' ', $value ?? '')));
        };
        $formFields = $formFields->reject(function ($field) use ($hiddenTopFormFields, $normalizeFormField) {
            return in_array($normalizeFormField($field->name), $hiddenTopFormFields, true)
                || in_array($normalizeFormField($field->label), $hiddenTopFormFields, true);
        });
        $files = Requisitionfile::where('requisitionId', $id)->get();
        $departments = Department::where('id', $frequisition->department)->first();
        $frequisitionvendors = FrequisitionVendor::where('frequisition_id', $frequisition->id)->get();

        $company = Company::where('id', Auth::user()->companyId)->first();
        $vendorTypes = VendorType::where('companyId', Auth::user()->companyId)->get();
            if($company->vendor_source == "Vendor Management"){
           $vendors = Vendor::select(
                'id as SupplierID', 
                'name as SupplierName'
            )->where('companyId', Auth::user()->companyId)->where('status','=', '3')->get();
        }

      //  dd($frequisition,$formFields);


        return view('procurement.editfrequisition', compact('frequisition','formFields','files','departments','frequisitionvendors','company','vendors','vendorTypes'));
    }



    public function indexpurchaseorder()
    {
     
        $fpurchaseorders = Fpurchaseorder::with('histories')->where('userId', Auth::user()->id)->where('companyId', Auth::user()->companyId)->orderby('id','desc')->get();
        $roles = userrole::where('companyId', Auth::user()->companyId)->get();
       // $vendors = DB::connection('sqlsrv')->table('Suppliers')->select('SupplierID', 'SupplierName')->get();   
       // $servicetype = DB::connection('sqlsrv')->table('ServiceTypes')->get();
        $formFields = FormField::where('companyId', Auth::user()->companyId)->get();
        $departments = Department::all();
        $vendors = Fpurchaseorder::where('companyId', Auth::user()->companyId)
            ->select('vendor')
            ->groupBy('vendor')
            ->distinct()
            ->get();


        $actions = ['Purchase Order Approved', 'Purchase Order Approved and Sent to Upload File', 'Purchase Order Returned','Purchase Order Rejected'];

        $history = RequisitionHistory::where('userId', Auth::user()->id)
            ->where('companyId', Auth::user()->companyId)
            ->whereIn('action', $actions)
            ->groupBy('frequisition_id') 
            ->get();

        $frequisitionIds = $history->pluck('frequisition_id')->toArray();

        $historicalFpurchaseorders = Fpurchaseorder::with('histories')
        ->whereIn('frequisition_id', $frequisitionIds)
        ->orderBy('id', 'desc')
        ->get();

        if($fpurchaseorders->isEmpty()){
          // dd('bho');
            $fpurchaseorders = $historicalFpurchaseorders;
        }


         // dd($fpurchaseorders);
        return view('procurement.indexfpurchaseorder', compact('fpurchaseorders','roles','formFields','departments','vendors'));
    }


    public function mypurchaseorder()
    { 

        $formFields = FormField::where('companyId', Auth::user()->companyId)->get();
        $departments = Department::all();
            $vendors = Fpurchaseorder::where('companyId', Auth::user()->companyId)
            ->select('vendor')
            ->groupBy('vendor')
            ->distinct()
            ->get();

        $fpurchaseorders = Fpurchaseorder::with('histories')->where('approvedby', Auth::user()->userrole)->where('status', '=', 1)->where('companyId', Auth::user()->companyId)->get();
        $roles = userrole::where('companyId', Auth::user()->companyId)->get();

        return view('procurement.mypurchaseorder', compact('fpurchaseorders','roles','formFields','departments','vendors'));
        
    }


    public function managepurchaseorder()
    {
        $formFields = FormField::where('companyId', Auth::user()->companyId)->get();
        $departments = Department::all();

        $fpurchaseorders = Fpurchaseorder::with('histories')->where('releaseStatus', '=', null)->where('status', '=', '2')->where('companyId', Auth::user()->companyId)->get();
        $roles = userrole::where('companyId', Auth::user()->companyId)->get();
        // $purchaseorders = Purchaseorder::where('releaseStatus', '=', null)->where('companyId', Auth::user()->companyId)->get();
        // $roles = userrole::where('companyId', Auth::user()->companyId)->get();

        return view('procurement.managepurchaseorder', compact('fpurchaseorders','formFields','roles','departments'));
    }


    public function logs(string $id)
    { 

        $histories = RequisitionHistory::where('frequisition_id', '=', $id)->where('companyId', Auth::user()->companyId)->get();
        return view('procurement.logs', compact('histories'));

    }


    public function purchaseorder(string $id)
    {
     
        $purchaseorder = Fpurchaseorder::where('id', $id)->first();
        $formFields = FormField::where('companyId', $purchaseorder->companyId)->get();
        $history = RequisitionHistory::where('frequisition_id', $id)->where('userId',  Auth::user()->id)->where('action', '=', 'Purchase Order Approved')->first();
        $departments = Department::where('id', $purchaseorder->department)->first();

        return view('procurement.editfpurchaseorder', compact('purchaseorder','history','departments','formFields'));

    }


    public function purchaseorderrelease(Request $request)
    { 
       // dd($request->all());

      $selectedPurchaseOrders = $request->input('selected_items');
     
        if($request->input('action') != 'Complete_Selected_Orders'){
        
      if ($selectedPurchaseOrders) {
       

        foreach ($selectedPurchaseOrders as $orderId) {

            $purchaseOrder = FpurchaseOrder::find($orderId);
            if($purchaseOrder->status == 2 ){
            if ($purchaseOrder) {
                $purchaseOrder->releaseStatus = 1; // Set status to 1 (or any status you want)
                $purchaseOrder->save();
            }
        }
        }

        return back()->with('success', 'Purchase Orders Completed!'); 

    }else{

        return back()->with('warning', 'Please select purchase orders!');

    }


  

}else{

    return $this->exportToCsv();
        
}


    }



     public function paymentRelease(string $id)
     { 

       // dd($id);
            $purchaseOrder = FpurchaseOrder::find($id);
            if($purchaseOrder->status == 2 ){
            if ($purchaseOrder) {
                $purchaseOrder->releaseStatus = 1; // Set status to 1 (or any status you want)
                $purchaseOrder->save();
             }
            }
        

            
           $requisitiond = RequisitionHistory::create([

            'frequisition_id' => $purchaseOrder->frequisition_id,
            // 'amount'  => $frequisition->amount,
            'companyId'  =>Auth::user()->companyId,
            'userId'  =>Auth::user()->id,
            'status'  => 1,
            // 'approvallevel' =>  $level,
            'approvedby' => Auth::user()->userrole, 
            'isActive'  => 1,
            'action'  => "Purchase Order Released",
            'doneby' => Auth::user()->name
            
           ]);
    

            //
        return back()->with('success', 'Payment Release Completed!'); 

     }


         public function view(string $id)
     { 

        $fpurchaseorder = FpurchaseOrder::where('frequisition_id',$id)->first();
        $departments = Department::where('id', $fpurchaseorder->department)->first();
        $invoice = 'uploads/' . $fpurchaseorder->invoice;
        $jobcard = 'uploads/' . $fpurchaseorder->jobcard;

         $formFields = FormField::where('companyId', $fpurchaseorder->companyId)->get();

       // dd($invoice);
        if  (Storage::disk('public')->exists($invoice)) {
            
            $invoicepath = Storage::disk('public')->url($invoice);
        }else{
            $invoicepath = null;

        }

   
        if  (Storage::disk('public')->exists($jobcard)) {
            

            $jobcardpath = Storage::disk('public')->url($jobcard);
        }else{
            $jobcardpath = null;

        }
          
            $frequisition = Frequisition::where('id',$id)->first();
            $vendor = FrequisitionVendor::where('frequisition_id',$id)->where('status','=','1')->first();
            $history = RequisitionHistory::where('frequisition_id', $id)->get();

           // dd($history);

            return view('procurement.viewmanagepurchaseorder', compact('frequisition','departments','fpurchaseorder','formFields','invoicepath','history','jobcardpath','vendor'));

     }





    public function requisitionfilter(Request $request)
    {
        $query = Requisition::query();
         
        if ($request->filled('status')) {
            $query->where('status', 'like', '%' . $request->input('status') . '%');
        }
        if ($request->filled('service')) {
            $query->where('services', 'like', '%' . $request->input('service') . '%');
        }
        if ($request->filled('vendor')) {
            $query->where('vendor', 'like', '%' . $request->input('vendor') . '%');
        }
     
        if ($request->filled('start_date') && $request->filled('end_date')) {
            // If both start_date and end_date are provided
            $start_date = $request->input('start_date') . ' 00:00:00'; // Start of the start_date
            $end_date = $request->input('end_date') . ' 23:59:59';
            $query->whereBetween('created_at', [$start_date,$end_date]);
        } elseif ($request->filled('start_date')) {
            // If only start_date is provided
            $start_date = $request->input('start_date') . ' 00:00:00';
            $query->where('created_at', '>=', $start_date);
        } elseif ($request->filled('end_date')) {
            // If only end_date is provided
            $end_date = $request->input('end_date') . ' 23:59:59';
            $query->where('created_at', '<=', $end_date);
        }

        $requisitions = $query->where('companyId', Auth::user()->companyId)->get();

        $vendors = DB::connection('sqlsrv')->table('Suppliers')->select('SupplierID', 'SupplierName')->get();   
        $servicetype = DB::connection('sqlsrv')->table('ServiceTypes')->get();
        $departments = Department::where('companyId', Auth::user()->companyId)->get();
        $roles = userrole::where('companyId', Auth::user()->companyId)->get(); 

      return view('procurement.indexrequisiton', compact('requisitions','vendors','servicetype','departments','roles'));

    }



    public function purchaseorderfilter(Request $request)
    {
        $query = Purchaseorder::query();
         
       // dd($request->all());
        if ($request->filled('status')) {
            $query->where('status', 'like', '%' . $request->input('status') . '%');
        }
        if ($request->filled('service')) {
            $query->where('services', 'like', '%' . $request->input('service') . '%');
        }
        if ($request->filled('vendor')) {
            $query->where('vendor', 'like', '%' . $request->input('vendor') . '%');
        }
     
        if ($request->filled('start_date') && $request->filled('end_date')) {
            // If both start_date and end_date are provided
            $start_date = $request->input('start_date') . ' 00:00:00'; // Start of the start_date
            $end_date = $request->input('end_date') . ' 23:59:59';
            $query->whereBetween('created_at', [$start_date,$end_date]);
        } elseif ($request->filled('start_date')) {
            // If only start_date is provided
            $start_date = $request->input('start_date') . ' 00:00:00';
            $query->where('created_at', '>=', $start_date);
        } elseif ($request->filled('end_date')) {
            // If only end_date is provided
            $end_date = $request->input('end_date') . ' 23:59:59';
            $query->where('created_at', '<=', $end_date);
        }

        $purchaseorders = $query->where('companyId', Auth::user()->companyId)->get();

        $vendors = DB::connection('sqlsrv')->table('Suppliers')->select('SupplierID', 'SupplierName')->get();   
        $servicetype = DB::connection('sqlsrv')->table('ServiceTypes')->get();
        $departments = Department::where('companyId', Auth::user()->companyId)->get();
        $roles = userrole::where('companyId', Auth::user()->companyId)->get(); 

      return view('procurement.indexpurchaseorder', compact('purchaseorders','vendors','servicetype','departments','roles'));
    }











    public function updaterequisition(Request $request, $id)
    {
        $this->validateVendorBankSources($request);
        $references = $request->validate([
            'benref' => ['nullable', 'string', 'max:255'],
            'ownref' => ['nullable', 'string', 'max:255'],
        ]);
          
        $frequisition = Frequisition::findOrFail($id);
        $departmentName = Department::where('id', $frequisition->department)->first();
        $level = Departmentapproval::where('mode','=','PR')->where('departmentId', $frequisition->department)->min('approvalId');
        $totalapprovallevels = Departmentapproval::where('mode','=','PR')->where('departmentId', $frequisition->department)->count();
        $approver = Departmentapproval::where('mode','=','PR')->where('departmentId', $frequisition->department)->where('approvalId', $level)->first();
       
        $frequisition = Frequisition::findOrFail($id);

            // Fetch dynamic form fields for this companyId or global fields (null)
            $formFields = FormField::where(function($query) use ($frequisition) {
                $query->where('companyId', $frequisition->companyId)
                  ->where('name','!=', 'department')
                  ->orwhere('companyId', $frequisition->companyId)
                   ->where('name','!=', 'Department');
            })->pluck('name')->unique();
                 
          //  dd($frequisition->id);
            // Update each field dynamically from the request
            foreach ($formFields as $fieldName) {
                if ($request->has($fieldName)) {
                    $frequisition->$fieldName = $request->input($fieldName);
                }
            }

            if ($request->has('benref')) {
                $frequisition->benref = $references['benref'] ?? null;
            }
            if ($request->has('ownref')) {
                $frequisition->ownref = $references['ownref'] ?? null;
            }

            $frequisition->approvallevel = $level;
            $frequisition->totalapprovallevels = $totalapprovallevels;
            $frequisition->approvedby = $approver->roleId ?? null;
            $frequisition->isActive = 1;
            $frequisition->status = 1;
            $frequisition->bankAccountName = null;
            $frequisition->bankAccountNumber = null;
            $frequisition->bankAccountType = null;
            // dd($approver,$frequisition);
            $frequisition->save();

        $vendorFinal = $request->input('vendor_final');
        $vendorIds = $request->input('vendor_id', []);
        $isOneTimeVendor = $request->input('is_one_time_vendor', []);
        $amounts = $request->input('damount');
        $banks = $request->input('bank');
        $accountNumbers = $request->input('accountNumber');
        $accountTypes = $request->input('accountType');
        $branchCodes = $request->input('branchCode');

        $files = $request->file('dfile');
        $docs = $request->file('doc', []);
        $docs = is_array($docs) ? $docs : [$docs];

        if(!empty(array_filter($request->vendor_final))){

    foreach ($vendorFinal as $index => $vendorName) {
        if (!$vendorName) {
            continue;
        }

        $frequisition = new FrequisitionVendor();
        $frequisition->vendor_final = $vendorName;
        $frequisition->amount = $amounts[$index];
        $frequisition->frequisition_id = $id;

        if (isset($files[$index])) {
             
             $faira = $files[$index]->store('uploads', 'public');
             $fieldquote =  Str::afterLast($faira, '/');
             $frequisition->file_path = $fieldquote;
        }

        if (($isOneTimeVendor[$index] ?? 'no') === 'yes') {
            $frequisition->modal_vendor_name = $vendorName;
            $frequisition->bank = $banks[$index] ?? null;
            $frequisition->account_number = $accountNumbers[$index] ?? null;
            $frequisition->account_type = BankAccountType::normalize($accountTypes[$index] ?? null);
            $frequisition->branchCode = $branchCodes[$index] ?? null;
            $frequisition->IsOneTimeVendor = 'yes';

            if (isset($docs[$index])) {
                $frequisitionfile = $docs[$index]->store('uploads', 'public');
                $fieldquote1 =  Str::afterLast($frequisitionfile, '/');
                $frequisition->doc_path = $fieldquote1; 
            }
        } else {
            $vendorQuery = Vendor::where('companyId', Auth::user()->companyId)
                ->where('status', 3);
            $vendor = !empty($vendorIds[$index])
                ? $vendorQuery->findOrFail($vendorIds[$index])
                : $vendorQuery->where('name', $vendorName)->firstOrFail();
            $frequisition->vendor_final = $vendor->name;
            $frequisition->bank = $vendor->bank_name;
            $frequisition->account_number = $vendor->account_number;
            $frequisition->account_type = BankAccountType::normalize($vendor->account_type);
            $frequisition->branchCode = $vendor->branch_code;
            $frequisition->IsOneTimeVendor = 'no';
        }

        $frequisition->save();
    }
}


            $requisitiond = RequisitionHistory::create([

            'frequisition_id' => $id,
            'companyId'  =>Auth::user()->companyId,
            'userId'  =>Auth::user()->id,
            'status'  => 1,
            'approvallevel' =>  $level,
            'approvedby' => Auth::user()->userrole, 
            'isActive'  => 1,
            'action'  => "Purchase Requisition Updated",
            'doneby' => Auth::user()->name
            
           ]);

            $updatedFrequisition = Frequisition::find($id);
            if($updatedFrequisition){
                $nextApproverUser = $approver
                    ? User::where('userrole', $approver->roleId)->where('companyId', $updatedFrequisition->companyId)->first()
                    : null;

                $this->queueDepartmentNotificationToUser(
                    $nextApproverUser,
                    $updatedFrequisition->department,
                    new RequisitionLifecycleEmail(
                        'Purchase Requisition Resubmitted',
                        'A purchase requisition has been updated and resubmitted for your review.',
                        $updatedFrequisition->requisitionNumber
                    )
                );
            }
    


      return redirect()->route('procurement.indexrequisition')->with('success', 'Requisition Updated successfully!');

    }



    private function exportToCsv()
    {
        // Fetch all purchase orders where status is 2
        $purchaseOrders = PurchaseOrder::where('status', 2)->where('releaseStatus', '=' , null)->get();

        $response = new StreamedResponse(function () use ($purchaseOrders) {
            $handle = fopen('php://output', 'w');  
            // Add CSV header
            fputcsv($handle, ['Supplier Code','Property Code','Transaction Code','Expense', 'Tax Code', 'Invoice Amount', 'Effective Date']);        
            // Add rows for purchase orders with status = 2
            foreach ($purchaseOrders as $purchaseOrder) {
                fputcsv($handle, [$purchaseOrder->SupplierCode, $purchaseOrder->PropertyCode, $purchaseOrder->TransactionCode, $purchaseOrder->expenses, $purchaseOrder->TaxTypeCode,$purchaseOrder->invoiceamount, $purchaseOrder->created_at->format('Ymd')]);
            }

            fclose($handle);
        });

        // Set headers for the CSV download
        $response->headers->set('Content-Type', 'text/csv');
        $response->headers->set('Content-Disposition', 'attachment; filename="purchase_orders.csv"');

        return $response;
    }

    
    public function viewpurchaseorder(string $id)
    {
  
        $fpurchaseorder = Fpurchaseorder::where('id', $id)->first();
        $departments = Department::where('id', $fpurchaseorder->department)->first();
        $invoice = 'uploads/' . $fpurchaseorder->invoice;
        $jobcard = 'uploads/' . $fpurchaseorder->jobcard;

         $formFields = FormField::where('companyId', $fpurchaseorder->companyId)->get();

       // dd($invoice);
        if  (Storage::disk('public')->exists($invoice)) {
            
            $invoicepath = Storage::disk('public')->url($invoice);
        }else{
            $invoicepath = null;

        }

   
        if  (Storage::disk('public')->exists($jobcard)) {
            

            $jobcardpath = Storage::disk('public')->url($jobcard);
        }else{
            $jobcardpath = null;

        }
          
       $accounts = Bankaccount::where('companyId', $fpurchaseorder->companyId)->get();
       $departmentapproval = Departmentapproval::where('departmentId', $departments->id)
           ->where('mode', 'PO')
           ->where('approvalId', $fpurchaseorder->approvallevel)
           ->whereNotNull('IsBankAccount')
           ->first();

       if ($departmentapproval && $departmentapproval->IsBankAccount !== null) {
            $departmentapproval = $departmentapproval->IsBankAccount;
        } else {
            $departmentapproval = 0;
        }
     //   dd($departmentapproval);

       $itemizedItems = Itemizedfpurchaseorder::where('requisition_id', $fpurchaseorder->frequisition_id)->get();
      // dd($itemizedItems);
       $history = RequisitionHistory::where('frequisition_id', $id)->where('userId',  Auth::user()->id)->where('action', '=', 'Purchase Order Approved')
       ->orwhere('action', '=', 'Purchase Order Rejected')->where('frequisition_id', $id)->where('userId',  Auth::user()->id)
       ->orwhere('action', '!=', 'Purchase Order Returned')->where('frequisition_id', $id)->where('userId',  Auth::user()->id)->first();


        return view('procurement.viewfpurchaseorder', compact('fpurchaseorder','itemizedItems','formFields','invoicepath','jobcardpath','history','departments','departmentapproval','accounts'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function requisitionstore(Request $request,WhatsAppService $whatsapp)
    {
        $this->validateVendorBankSources($request);
        $references = $request->validate([
            'benref' => ['nullable', 'string', 'max:255'],
            'ownref' => ['nullable', 'string', 'max:255'],
        ]);

    //  dd($request->all());

        $company = Company::where('id', Auth::user()->companyId)->first();
        $latest = Frequisition::where('requisitionNumber', 'LIKE', $company->name . '-%')
        ->orderBy('id', 'desc')
        ->first();

          if ($latest) {
        // Extract number part
        $lastNumber = (int) Str::after($latest->requisitionNumber, $company->name . '-');
        $newNumber = $lastNumber + 1;
    } else {
        $newNumber = 1;
    }

     $requisitionNumber = $company->name . '-' . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
       //dd($requisitionNumber);
       $formFields = FormField::where('companyId', Auth::user()->companyId)->get();
       $data = [];
       //  dd($formFields);
    // Collect dynamic form field data
    foreach ($formFields as $field) {
        if ($request->has($field->name)) {
            $data[$field->name] = $request->input($field->name);
        }
    }

    // Add additional static fields
    $data['userId'] = Auth::id();
    $data['requisitionNumber'] = $requisitionNumber;
    $data['companyId'] = Auth::user()->companyId;
    $data['status'] = 1;
    $data['isActive'] = 1;
    $data['benref'] = $references['benref'] ?? null;
    $data['ownref'] = $references['ownref'] ?? null;
   

    if ($request->has('department')) {
        $department = Department::find($request->input('department'));
        if ($department) {
            $level = Departmentapproval::where('mode','=','PR')->where('departmentId', $department->id)->min('approvalId');
            $totalApprovalLevels = Departmentapproval::where('mode','=','PR')->where('departmentId', $department->id)->count();
            $approver = Departmentapproval::where('mode','=','PR')->where('departmentId', $department->id)
                ->where('approvalId', $level)
                ->first();

            $data['approvallevel'] = $level;
            $data['totalapprovallevels'] = $totalApprovalLevels;
            if ($approver) {
                $data['approvedby'] = $approver->roleId;
            }
        }
    }
  
    // Filter out null values
    $filteredData = array_filter($data, function ($value) {
        return !is_null($value);
    });
       
       $requisition = Frequisition::forceCreate($filteredData);


        $user = User::where('userrole', $approver->roleId)->where('companyId', Auth::user()->companyId)->first();
  
        if($user && $department->notifications == 1){
         Mail::to($user->email)->queue($this->approvalRequestEmail($requisition));
           
        }
     

           $requisitiond = RequisitionHistory::create([

            'frequisition_id' => $requisition->id,
            // 'amount'  => $frequisition->amount,
            'companyId'  =>Auth::user()->companyId,
            'userId'  =>Auth::user()->id,
            'status'  => 1,
            'approvallevel' =>  $level,
            'approvedby' => Auth::user()->userrole, 
            'isActive'  => 1,
            'action'  => "Purchase Requisition Created",
            'doneby' => Auth::user()->name
            
           ]);
    

    $vendorFinal = $request->input('vendor_final');
    $vendorIds = $request->input('vendor_id', []);
    $amounts = $request->input('damount');
    $modalVendorNames = $request->input('modal_vendor_name');
    $is_one_time_vendor = $request->input('is_one_time_vendor');
    $types = $request->input('type');
    $vatAllocations = $request->input('Vatallocation');
    $supplierCodes = $request->input('supplierCode');
    $banks = $request->input('bank');
    $accountNumbers = $request->input('accountNumber');
    $accountTypes = $request->input('accountType');
    $branchCode = $request->input('branchCode');
    $files1 = $request->file('dfile1');
     $files2 = $request->file('dfile2');
      $files3 = $request->file('dfile3');
    $docs = $request->file('doc');
    $doc_file1 = $request->file('doc_file');
    $doc_file2 = $request->file('doc_file2');
    $doc_file3 = $request->file('doc_file3');
    // dd($docs,$files);

    foreach ($vendorFinal as $index => $vendorName) {


        if($is_one_time_vendor[$index] == "no"){

              $vendorQuery = Vendor::where('companyId', Auth::user()->companyId)
                  ->where('status', 3);
              $vendor = !empty($vendorIds[$index])
                  ? $vendorQuery->findOrFail($vendorIds[$index])
                  : $vendorQuery->where('name', $vendorName)->firstOrFail();
             
         $frequisition = new FrequisitionVendor();
        $frequisition->vendor_final = $vendor->name;
        $frequisition->amount = $amounts[$index];
        $frequisition->frequisition_id = $requisition->id;

            if (isset($files1[$index])) {
             
             $faira = $files1[$index]->store('uploads', 'public');
             $fieldquote1 =  Str::afterLast($faira, '/');
             $frequisition->file_path = $fieldquote1;
           }

           if (isset($files2[$index])) {
             
             $faira = $files2[$index]->store('uploads', 'public');
             $fieldquote2 =  Str::afterLast($faira, '/');
             $frequisition->file_path2 = $fieldquote2;
            }
 
           if (isset($files3[$index])) {
             
             $faira = $files3[$index]->store('uploads', 'public');
             $fieldquote3 =  Str::afterLast($faira, '/');
             $frequisition->file_path3 = $fieldquote3;

           }

          
            $frequisition->type = $types[$index] ?? null;
            $frequisition->vat_allocation = $vatAllocations[$index] ?? null;
            $frequisition->supplier_code = $supplierCodes[$index] ?? null;
            $frequisition->bank = $vendor->bank_name?? null;
            $frequisition->account_number = $vendor->account_number ?? null;
            $frequisition->account_type = BankAccountType::normalize($vendor->account_type);
            $frequisition->branchCode = $vendor->branch_code?? null;
            $frequisition->IsOneTimeVendor = $is_one_time_vendor[$index]?? null;

  
        }else{

        $frequisition = new FrequisitionVendor();
        $frequisition->vendor_final = $vendorName;
        $frequisition->amount = $amounts[$index];
        $frequisition->frequisition_id = $requisition->id;

          if (isset($files1[$index])) {
             
             $faira = $files1[$index]->store('uploads', 'public');
             $fieldquote1 =  Str::afterLast($faira, '/');
             $frequisition->file_path = $fieldquote1;
           }

           if (isset($files2[$index])) {
             
             $faira = $files2[$index]->store('uploads', 'public');
             $fieldquote2 =  Str::afterLast($faira, '/');
             $frequisition->file_path2 = $fieldquote2;
            }
 
           if (isset($files3[$index])) {
             
             $faira = $files3[$index]->store('uploads', 'public');
             $fieldquote3 =  Str::afterLast($faira, '/');
             $frequisition->file_path3 = $fieldquote3;
           }


           
            $frequisition->type = $types[$index] ?? null;
            $frequisition->vat_allocation = $vatAllocations[$index] ?? null;
            $frequisition->supplier_code = $supplierCodes[$index] ?? null;
            $frequisition->bank = $banks[$index] ?? null;
            $frequisition->account_number = $accountNumbers[$index] ?? null;
            $frequisition->account_type = BankAccountType::normalize($accountTypes[$index] ?? null);
            $frequisition->branchCode = $branchCode[$index] ?? null;
            $frequisition->IsOneTimeVendor = $is_one_time_vendor[$index]?? null;
           

            if (isset($doc_file1[$index])) {
                $frequisitionfile = $doc_file1[$index]->store('uploads', 'public');
                $fieldquote1 =  Str::afterLast($frequisitionfile, '/');
                $frequisition->doc_path = $fieldquote1; 
            }


               if (isset($doc_file2[$index])) {
                $frequisitionfile = $doc_file2[$index]->store('uploads', 'public');
                $fieldquote2 =  Str::afterLast($frequisitionfile, '/');
                $frequisition->doc_path2 = $fieldquote2; 
            }

                if (isset($doc_file3[$index])) {
                 $frequisitionfile = $doc_file3[$index]->store('uploads', 'public');
                 $fieldquote3 =  Str::afterLast($frequisitionfile, '/');
                 $frequisition->doc_path3 = $fieldquote3; 
                }
     
     }
      

        $frequisition->save();
    }

       if($requisition){

    //     $to = "whatsapp:+263778440481";
    //     $message = "🔔 New requisition pending your approval. Login to your dashboard to view it.";
    //     // dd($to);
    //    $whatsapp->send($to, $message);

        return back()->with('success', 'Requisition created successfully!');
    }
      return back()->with('error', 'Failed to create Requiisition!');

    }


    public function updatepurchaseorder(Request $request,$id)
    {   
        // dd("all");

        $fpur = Fpurchaseorder::where('id', $id)->first();
        $subtotal = 0;
        $vattotal = 0;
        $grandtotal = 0;
        
        if ($request->filled('items') && is_array($request->input('items')) && count($request->input('items')) > 0) {

         $items = $request->input('items');

            foreach ($items as $item) {
                $lineTotal = floatval($item['linetotal']);
                $vatAmount = floatval($item['vat']);

                $subtotal += $lineTotal;
                $vattotal += $vatAmount;

                Itemizedfpurchaseorder::create([
                    'requisition_id' => $fpur->frequisition_id,
                    'item'           => $item['item'],
                    'description'    => $item['description'],
                    'quantity'       => $item['quantity'],
                    'price'          => $item['price'],
                    'weight'         => $item['weight'],
                    'linetotal'      => $lineTotal,
                    'vat'            => $vatAmount,
                ]);
            }

          $grandtotal = $subtotal;

        }

        $freq = Frequisition::where('id', $fpur->frequisition_id)->first();
        $departmentName = Department::where('id', $freq->department)->first();
       // dd($departmentName);
        $level = Departmentapproval::where('mode','=','PO')->where('departmentId', $departmentName->id)->min('approvalId');
        //dd($level);
        $totalapprovallevels = Departmentapproval::where('mode','=','PO')->where('departmentId', $departmentName->id)->count();
        $approver = Departmentapproval::where('mode','=','PO')->where('departmentId', $departmentName->id)->where('approvalId', $level)->first();

        if(!$approver){

            return back()->with('error', 'No approval flow found for the selected department!');

        }
  
        $request->validate([
            'invoice' => 'required|mimes:pdf,doc,docx,txt|max:9048',
        ]);

        // Store the file
        $invoicefilePath = $request->file('invoice')->store('uploads', 'public');

        $invoicefilePath =  Str::afterLast($invoicefilePath, '/');
       // dd($invoicefilePath);

        if ($request->hasFile('jobcard')) {
         $jobfilePath = $request->file('jobcard')->store('uploads', 'public');   
         $jobfilePath =  Str::afterLast($jobfilePath, '/');  
        }else{
            $jobfilePath = null;
        }

       $requisition = Fpurchaseorder::where('id',$id)->update([

        'subtotal'      => is_numeric($subtotal) ? $subtotal : 0,
        'vattotal'      => is_numeric($vattotal) ? $vattotal : 0,
        'invoiceamount' => $grandtotal > 0 ? $grandtotal : $request->invoiceamount,       
        'invoice'  => $invoicefilePath,
        'jobcardfile'  => $jobfilePath,
        'benref'  => $request->benref,
        'ownref'  => $request->ownref,
        'status'  => 1,
        'approvallevel'  => $level,
        'totalapprovallevels'  => $totalapprovallevels,
        'approvedby' => $approver->roleId, 
        'isActive'  => 1,
        
       ]);


       if($requisition){

        $user = User::where('userrole', $approver->roleId)->where('companyId', Auth::user()->companyId)->first();
    
        if($user && $departmentName->notifications == 1){
         Mail::to($user->email)->queue($this->approvalRequestEmail($freq));
           
        }

        return redirect()->route('procurement.indexpurchaseorder')->with('success', 'Documents Uploaded successfully!');
    }
      return back()->with('error', 'Failed to update documents!');

    }





    /**
     * Display the specified resource.
     */
    public function requisitionapproval(string $id, Request $request)
    {
        $request->validate(['selected_vendor' => ['required', 'integer']]);
        $updatereq = DB::transaction(function () use ($id, $request) {
        $frequisition = Frequisition::where('companyId', Auth::user()->companyId)
            ->lockForUpdate()->findOrFail($id);
        abort_unless(
            (int) $frequisition->status === 1
                && (int) $frequisition->approvedby === (int) Auth::user()->userrole
                && (int) $frequisition->userId !== (int) Auth::id(),
            403
        );

        $currentApproval = Departmentapproval::where('mode', 'PR')
            ->where('departmentId', $frequisition->department)
            ->where('approvalId', $frequisition->approvallevel)
            ->where('roleId', Auth::user()->userrole)
            ->first();
        if (!$currentApproval) {
            throw ValidationException::withMessages([
                'approval' => 'This approval role is no longer configured for the requisition. Please contact an administrator.',
            ]);
        }

        $nextApproval = Departmentapproval::where('mode', 'PR')
            ->where('departmentId', $frequisition->department)
            ->where('approvalId', '>', $frequisition->approvallevel)
            ->orderBy('approvalId')
            ->first();
        if ($nextApproval && !$nextApproval->roleId) {
            throw ValidationException::withMessages([
                'approval' => 'The next requisition approval level has no role assigned. Please contact an administrator.',
            ]);
        }
        $totalapprovallevels = Departmentapproval::where('mode', 'PR')
            ->where('departmentId', $frequisition->department)
            ->count();

        $bankAccountData = [];
        if ($currentApproval->IsBankAccount !== null) {
            $request->validate(['account_id' => ['required', 'integer']]);
            $bank = Bankaccount::where('companyId', $frequisition->companyId)
                ->findOrFail($request->input('account_id'));
            $bankAccountData = [
                'bankAccountName' => $bank->bankName,
                'bankAccountNumber' => $bank->accountNumber,
                'bankAccountType' => $bank->accountType,
            ];
        }

        $vendor = FrequisitionVendor::where('frequisition_id', $id)
            ->findOrFail($request->input('selected_vendor'));
        FrequisitionVendor::where('frequisition_id', $id)->update(['status' => null]);
        FrequisitionVendor::whereKey($vendor->id)->update(['status' => 1]);

        if (!$nextApproval) {
         
           // dd('zvapera');
            $updatedapprovallevel = $frequisition->approvallevel+1;
                 $updatereq = Frequisition::where('id', $id)->update(array_merge([
                
                'vendor' => $vendor->vendor_final,
                'amount' => $vendor->amount,
                'approvallevel' =>  $updatedapprovallevel,
                 'totalapprovallevels' => $totalapprovallevels,
                'approvedby' => Auth::user()->userrole,
                'isActive'  => 1,
                'status'  => 2,

                 ], $bankAccountData));
                 
                 
             $savefile = Requisitionfile::create([

                'requisitionId' => $frequisition->id,
                'companyId'  =>Auth::user()->companyId,
                'file'  =>  $vendor->file_path,
                'userId'  =>Auth::user()->id,
                'path'  => 1,
                
               ]);

            $frequisition = Frequisition::where('id', $id)->first();

            $hasPurchaseOrderFlow = Departmentapproval::where('mode', 'PO')
                ->where('departmentId', $frequisition->department)
                ->exists();

            if ($hasPurchaseOrderFlow) {
            $formFields = FormField::where(function ($query) use ($frequisition) {
                $query->where('companyId', $frequisition->companyId);
            })->pluck('name')->unique();

             $requisitionData = $frequisition->getAttributes();

            // Normalize keys from $frequisition for case-insensitive matching
            $normalizedRequisition = [];
            foreach ($requisitionData as $key => $value) {
                $normalizedRequisition[strtolower(trim($key))] = [
                    'original' => $key,  // Preserve original casing
                    'value' => $value
                ];
            }

            // Build purchase order data with correct casing
            $purchaseOrderData = [];

            foreach ($formFields as $fieldName) {
                $normalizedField = strtolower(trim($fieldName));

                if (isset($normalizedRequisition[$normalizedField])) {
                    // Use the original column name from $frequisition
                    $originalKey = $normalizedRequisition[$normalizedField]['original'];
                    $purchaseOrderData[$originalKey] = $normalizedRequisition[$normalizedField]['value'];
                }
            }

    // 4. Add other static or required fields if needed
    $purchaseOrderData['companyId'] = $frequisition->companyId;
    $purchaseOrderData['frequisition_id'] = $frequisition->id;
    $purchaseOrderData['requisitionNumber'] = $frequisition->requisitionNumber;
    $purchaseOrderData['userId'] = $frequisition->userId;
    $purchaseOrderData['vendorbankAccountName']  =  $vendor->bank;
    $purchaseOrderData['vendorbankAccountNumber']  =  $vendor->account_number;
    $purchaseOrderData['vendorbankAccountType'] =  BankAccountType::normalize($vendor->account_type);
    $purchaseOrderData['vendorbankBranch'] =  $vendor->branchCode;
    $purchaseOrderData['bankAccountName'] = null;
    $purchaseOrderData['bankAccountNumber'] = null;
    $purchaseOrderData['bankAccountType'] = null;
    $purchaseOrderData['department'] = $frequisition->department;
    $purchaseOrderData['status'] = 0; 
    // $purchaseOrderData['vendor'] = $vendor->vendor_final   ; 
    $purchaseOrderData['approvallevel'] = 0;
    $purchaseOrderData['totalapprovallevels'] = 0;
    $purchaseOrderData['purchaseorderstatus'] = 1;
    $purchaseOrderData['isActive'] = 0;


    $fpurchaseorder = Fpurchaseorder::forceCreate($purchaseOrderData);
            }


           $requisitiond = RequisitionHistory::create([

            'frequisition_id' => $frequisition->id,
           // 'amount'  => $frequisition->amount,
            'companyId'  =>Auth::user()->companyId,
            'userId'  =>Auth::user()->id,
            'status'  => 1,
            'approvallevel' =>  $updatedapprovallevel,
            'approvedby' => Auth::user()->userrole, 
            'isActive'  => 1,
            'action'  => $hasPurchaseOrderFlow
                ? "Purchase Requisition Approved and Purchase Order Created"
                : "Purchase Requisition Approved",
            'doneby' => Auth::user()->name
            
           ]);

            if($updatereq){
                DB::afterCommit(function () use ($frequisition, $hasPurchaseOrderFlow) {
                    $this->queueDepartmentNotificationToUserId(
                        $frequisition->userId,
                        $frequisition->department,
                        new RequisitionLifecycleEmail(
                            'Purchase Requisition Approved',
                            $hasPurchaseOrderFlow
                                ? 'Your purchase requisition has been fully approved and a purchase order has been created.'
                                : 'Your purchase requisition has been fully approved.',
                            $frequisition->requisitionNumber
                        )
                    );
                });
            }
    


        }else{
 
            $updatedapprovallevel = $nextApproval->approvalId;
            $approver = $nextApproval;

            $updatereq = Frequisition::where('id', $id)->update(array_merge([

                'approvallevel' =>  $updatedapprovallevel,
                'totalapprovallevels' => $totalapprovallevels,
                'approvedby' => $approver->roleId,              

                 ], $bankAccountData));
               

                 $frequisitions = RequisitionHistory::create([

                    'companyId'  =>Auth::user()->companyId,
                    'frequisition_id' => $frequisition->id,
                   // 'amount'  => $vendor->amount,
                    'userId'  =>Auth::user()->id,
                    'status'  => 1,
                    'approvallevel' =>  $updatedapprovallevel,
                    'approvedby' => Auth::user()->userrole, 
                    'isActive'  => 1,
                    'action'  => "Purchase Requisition Approved",
                    'doneby' => Auth::user()->name
                    
                   ]);


        $user = User::where('userrole', $approver->roleId)->where('companyId', Auth::user()->companyId)->first();
        $department = Department::find($frequisition->department);

        if($user && $department->notifications == 1){
          DB::afterCommit(function () use ($user, $frequisition) {
              Mail::to($user->email)->queue($this->approvalRequestEmail($frequisition));
          });
           
        }
            
        }


        return $updatereq;
        });

        if($updatereq){

            
        return redirect()->route('procurement.myrequisition')->with('success', 'Requisition Approved!');

        }
    }


    public function requisitionrejection(Request $request, string $id)
    {

        $requisition = Frequisition::where('id', $id)->first();
        $requesterId = $requisition->userId;
        $departmentId = $requisition->department;
        $requisitionNumber = $requisition->requisitionNumber;
        $rejectionReason = $request->message;

                 $updatereq = Frequisition::where('id', $id)->update([

                'approvedby' => Auth::user()->userrole,
                'approvallevel' => $requisition->approvallevel,
                'reason' => $rejectionReason,
                'isActive' => 0, 
                'status'  => 3,
           
                 ]);   



                 $requisition = RequisitionHistory::create([

                    'frequisition_id' => $requisition->id,
                    'amount'  => $requisition->amount,
                    'companyId'  =>Auth::user()->companyId,
                    'userId'  =>Auth::user()->id,
                    'status'  => 1,
                    'approvedby' => Auth::user()->userrole, 
                    'isActive'  => 1,
                    'action'  => "Purchase Requisition Rejected",
                    'doneby' => Auth::user()->name
                    
                   ]);


        if($updatereq){
            $this->queueDepartmentNotificationToUserId(
                $requesterId,
                $departmentId,
                new RequisitionLifecycleEmail(
                    'Purchase Requisition Rejected',
                    'Your purchase requisition has been rejected.',
                    $requisitionNumber,
                    $rejectionReason
                )
            );
   
         return redirect()->route('procurement.myrequisition')->with('success', 'Requisition order rejected!');

        }
    }



    public function sendbackrequistion(Request $request, string $id)
    {

        $requisition = Frequisition::where('id', $id)->first();
        $requester = User::find($requisition->userId);
        $departmentId = $requisition->department;
        $requisitionNumber = $requisition->requisitionNumber;
        $returnReason = $request->message;

                 $updatereq = Frequisition::where('id', $id)->update([

                'approvedby' => Auth::user()->userrole,
                'approvallevel' => $requisition->approvallevel,
                'reason' => $returnReason,
                'isActive' => 0, 
                'status'  => 4,

                 ]);  
                 
                 
                 $requisition = RequisitionHistory::create([

                    'frequisition_id' => $requisition->id,
                    'amount'  => $requisition->amount,
                    'companyId'  =>Auth::user()->companyId,
                    'userId'  =>Auth::user()->id,
                    'status'  => 1,
                    'approvallevel' =>  $requisition->approvallevel,
                    'approvedby' => Auth::user()->userrole, 
                    'isActive'  => 1,
                    'action'  => "Purchase Requisition Returned",
                    'doneby' => Auth::user()->name
                    
                   ]);


        if($updatereq){
            $this->queueDepartmentNotificationToUser(
                $requester,
                $departmentId,
                new RequisitionReturnedEmail($requisitionNumber, $returnReason)
            );
   
         return redirect()->route('procurement.myrequisition')->with('success', 'Requisition returned!');

        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function approvepurchaseorder(string $id)
    {
 
     
        $requisition = Fpurchaseorder::where('companyId', Auth::user()->companyId)->findOrFail($id);
        abort_unless(
            (int) $requisition->status === 1
                && (int) $requisition->approvedby === (int) Auth::user()->userrole
                && (int) $requisition->userId !== (int) Auth::id(),
            403
        );
        abort_if(Departmentapproval::where('mode', 'PO')
            ->where('departmentId', $requisition->department)
            ->where('approvalId', $requisition->approvallevel)
            ->where('roleId', Auth::user()->userrole)
            ->whereNotNull('IsBankAccount')
            ->exists(), 403);

        if($requisition->approvallevel+1 > $requisition->totalapprovallevels){
         
            $updatedapprovallevel = $requisition->approvallevel;
                 $updatereq = Fpurchaseorder::where('id', $id)->update([

                'approvallevel' =>  $updatedapprovallevel,
                'approvedby' => Auth::user()->userrole,
                'isActive'  => 1,
                'status'  => 2,

                 ]);  
                 
                   
                // dd('history1');

                 $requisitiond = RequisitionHistory::create([

                    'frequisition_id' => $requisition->frequisition_id,
                    'amount'  => $requisition->amount,
                    'companyId'  =>Auth::user()->companyId,
                 //   'file'  => $quotation,
                    'userId'  =>Auth::user()->id,
                    'status'  => 1,
                    'approvallevel' =>  $updatedapprovallevel,
                    'approvedby' => Auth::user()->userrole, 
                    'isActive'  => 1,
                    'action'  => "Purchase Order Approved and Sent to Upload File",
                    'doneby' => Auth::user()->name
                    
                   ]);

                if($updatereq){
                    $this->queueDepartmentNotificationToUserId(
                        $requisition->userId,
                        $requisition->department,
                        new RequisitionLifecycleEmail(
                            'Purchase Order Approved',
                            'Your purchase order has been fully approved.',
                            $requisition->requisitionNumber
                        )
                    );
                }
            


        }else{
  
            $updatedapprovallevel = $requisition->approvallevel+1;
            $approver = Departmentapproval::where('mode','=','PO')->where('departmentId', $requisition->department)->where('approvalId', $updatedapprovallevel)->first();

            $updatereq = Fpurchaseorder::where('id', $id)->update([

                'approvallevel' =>  $updatedapprovallevel,
                'approvedby' => $approver->roleId,              

                 ]);   


                 // dd('history2');

                 $requisitiond = RequisitionHistory::create([

                    'frequisition_id' => $requisition->frequisition_id,
                    'amount'  => $requisition->amount,
                    'companyId'  =>Auth::user()->companyId,
                    'userId'  =>Auth::user()->id,
                    'status'  => 1,
                    'approvallevel' =>  $updatedapprovallevel,
                    'approvedby' => Auth::user()->userrole, 
                    'isActive'  => 1,
                    'action'  => "Purchase Order Approved",
                    'doneby' => Auth::user()->name
                    
                   ]);



        $user = User::where('userrole', $approver->roleId)->where('companyId', Auth::user()->companyId)->first();
        $department = Department::find($requisition->department);
        
        if($user && $department->notifications == 1){
         Mail::to($user->email)->queue($this->approvalRequestEmail($requisition));
           
        }
            

        }


        if($updatereq){

         return redirect()->route('procurement.mypurchaseorder')->with('success', 'Purchase order approved successfully!');

        }
    }


    public function approvepurchaseorderbankAccount(string $id,Request $request)
    {
        $request->validate(['account_id' => ['required', 'integer']]);
        $requisition = Fpurchaseorder::where('companyId', Auth::user()->companyId)->findOrFail($id);
        abort_unless(
            (int) $requisition->status === 1
                && (int) $requisition->approvedby === (int) Auth::user()->userrole
                && (int) $requisition->userId !== (int) Auth::id(),
            403
        );
        abort_unless(Departmentapproval::where('mode', 'PO')
            ->where('departmentId', $requisition->department)
            ->where('approvalId', $requisition->approvallevel)
            ->where('roleId', Auth::user()->userrole)
            ->whereNotNull('IsBankAccount')
            ->exists(), 403);
        $bank = Bankaccount::where('companyId', $requisition->companyId)
            ->findOrFail($request->input('account_id'));

        if($requisition->approvallevel+1 > $requisition->totalapprovallevels){
         
            $updatedapprovallevel = $requisition->approvallevel;
                 $updatereq = Fpurchaseorder::where('id', $id)->update([

                 'bankAccountName' =>  $bank->bankName,
                 'bankAccountNumber' =>  $bank->accountNumber,
                 'bankAccountType' =>  $bank->accountType,

                'approvallevel' =>  $updatedapprovallevel,
                'approvedby' => Auth::user()->userrole,
                'isActive'  => 1,
                'status'  => 2,

                 ]);  
                 
                 
                // dd('history3');


                 $requisitiond = RequisitionHistory::create([

                    'frequisition_id' => $requisition->frequisition_id,
                    'amount'  => $requisition->amount,
                    'companyId'  =>Auth::user()->companyId,
                    'userId'  =>Auth::user()->id,
                    'status'  => 1,
                    'approvallevel' =>  $updatedapprovallevel,
                    'approvedby' => Auth::user()->userrole, 
                    'isActive'  => 1,
                    'action'  => "Purchase Order Approved and Sent to Upload File",
                    'doneby' => Auth::user()->name
                    
                   ]);

                if($updatereq){
                    $this->queueDepartmentNotificationToUserId(
                        $requisition->userId,
                        $requisition->department,
                        new RequisitionLifecycleEmail(
                            'Purchase Order Approved',
                            'Your purchase order has been fully approved after bank account approval.',
                            $requisition->requisitionNumber
                        )
                    );
                }
            


        }else{
  
            $updatedapprovallevel = $requisition->approvallevel+1;
            $approver = Departmentapproval::where('mode','=','PO')->where('departmentId', $requisition->department)->where('approvalId', $updatedapprovallevel)->first();

            $updatereq = Fpurchaseorder::where('id', $id)->update([

                'bankAccountName' =>  $bank->bankName,
                'bankAccountNumber' =>  $bank->accountNumber,
                'bankAccountType' =>  $bank->accountType,
                'approvallevel' =>  $updatedapprovallevel,
                'approvedby' => $approver->roleId,              

                 ]);   


                
                //  dd('history4');

                 $requisitiond = RequisitionHistory::create([

                    'frequisition_id' => $requisition->frequisition_id,
                    'amount'  => $requisition->amount,
                    'companyId'  =>Auth::user()->companyId,
                    'userId'  =>Auth::user()->id,
                    'status'  => 1,
                    'approvallevel' =>  $updatedapprovallevel,
                    'approvedby' => Auth::user()->userrole, 
                    'isActive'  => 1,
                    'action'  => "Purchase Order Approved",
                    'doneby' => Auth::user()->name
                    
                   ]);

                $user = User::where('userrole', $approver->roleId)->where('companyId', Auth::user()->companyId)->first();

                $this->queueDepartmentNotificationToUser(
                    $user,
                    $requisition->department,
                    $this->approvalRequestEmail($requisition)
                );
            

        }


        if($updatereq){
         return redirect()->route('procurement.mypurchaseorder')->with('success', 'Purchase order approved successfully!');

        }
    }

    public function rejectpurchaseorder(Request $request, string $id)
    {

        $requisition = Fpurchaseorder::where('id', $id)->first();
        $requesterId = $requisition->userId;
        $departmentId = $requisition->department;
        $requisitionNumber = $requisition->requisitionNumber;
        $rejectionReason = $request->message;

                 $updatereq = Fpurchaseorder::where('id', $id)->update([

                'approvedby' => Auth::user()->userrole,
                'approvallevel' => $requisition->approvallevel,
                'isActive' => 0, 
                'status'  => 3,
                'purchaseorderstatus'  => 3,
                'reason'  => $rejectionReason,

                 ]);  
                                
                 
                 $requisitiond = RequisitionHistory::create([

                    'frequisition_id' => $requisition->requisition_id,
                    'amount'  => $requisition->amount,
                 //   'file'  => $quotation,
                    'userId'  =>Auth::user()->id,
                    'companyId'  =>Auth::user()->companyId,
                    'status'  => 1,
                   // 'approvallevel' =>  $updatedapprovallevel,
                    'approvedby' => Auth::user()->userrole, 
                    'isActive'  => 1,
                    'action'  => "Purchase Order Rejected",
                    'doneby' => Auth::user()->name
                    
                   ]);


        if($updatereq){
            $this->queueDepartmentNotificationToUserId(
                $requesterId,
                $departmentId,
                new RequisitionLifecycleEmail(
                    'Purchase Order Rejected',
                    'Your purchase order has been rejected.',
                    $requisitionNumber,
                    $rejectionReason
                )
            );
   
         return redirect()->route('procurement.mypurchaseorder')->with('success', 'Purchase order rejected!');

        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function sendbackpurchaseorder(Request $request, string $id)
    {
        $purchaseOrder = Fpurchaseorder::where('id', $id)->first();
        $requesterId = $purchaseOrder->userId;
        $departmentId = $purchaseOrder->department;
        $requisitionNumber = $purchaseOrder->requisitionNumber;
        $returnReason = $request->message;

        $updatereq = Fpurchaseorder::where('id', $id)->update([

       'approvedby' => Auth::user()->userrole,
       'status'  => 4,
       'approvallevel'  => 0,
       'totalapprovallevels'  => 0,
       'purchaseorderstatus' => 4, 
       'isActive'  => 0,
       'reason'  => $returnReason,

        ]);   


        $requisition = Fpurchaseorder::where('id', $id)->first();
        
        $requisitiond = RequisitionHistory::create([

            'frequisition_id' => $requisition->requisition_id,
            'amount'  => $requisition->amount,
            'userId'  =>Auth::user()->id,
            'companyId'  =>Auth::user()->companyId,
            'status'  => 1,
            'approvallevel' =>  0,
            'approvedby' => Auth::user()->userrole, 
            'isActive'  => 1,
            'action'  => "Purchase Order Returned",
            'doneby' => Auth::user()->name
            
           ]);

      if($updatereq){
        $this->queueDepartmentNotificationToUserId(
            $requesterId,
            $departmentId,
            new RequisitionLifecycleEmail(
                'Purchase Order Returned',
                'Your purchase order has been returned.',
                $requisitionNumber,
                $returnReason
            )
        );

      return redirect()->route('procurement.mypurchaseorder')->with('success', 'Purchase order sent back!');

      }

    }



     public function pop(Request $request, string $id)
    {

        $purchaseOrder = Fpurchaseorder::where('id', $id)->first();

        // Store the file
        $invoicefilePath = $request->file('pop')->store('uploads', 'public');

        $invoicefilePath =  Str::afterLast($invoicefilePath, '/');

        $updatereq = Fpurchaseorder::where('id', $id)->update([

        'pop'  => $invoicefilePath,
  
        ]);   

      if($updatereq){
        $this->queueDepartmentNotificationToUserId(
            $purchaseOrder->userId,
            $purchaseOrder->department,
            new RequisitionLifecycleEmail(
                'Proof of Payment Uploaded',
                'A proof of payment has been uploaded for your purchase order.',
                $purchaseOrder->requisitionNumber
            )
        );

       return redirect()->route('procurement.managepurchaseorder')->with('success', 'Pop uploaded, well done buddy!');

      }

    }



     public function reqPop(Request $request, string $id)
    {
        $requisition = Frequisition::where('id', $id)->first();
   
        $invoicefilePath = $request->file('pop')->store('uploads', 'public');

        $invoicefilePath =  Str::afterLast($invoicefilePath, '/');

        $updatereq = Frequisition::where('id', $id)->update([

        'pop'  => $invoicefilePath,
  
        ]);   

      if($updatereq){
        $this->queueDepartmentNotificationToUserId(
            $requisition->userId,
            $requisition->department,
            new RequisitionLifecycleEmail(
                'Proof of Payment Uploaded',
                'A proof of payment has been uploaded for your purchase requisition.',
                $requisition->requisitionNumber
            )
        );

       return redirect()->route('procurement.indexrequisition')->with('success', 'Pop uploaded, well done buddy!');

      }

    }

public function generateAndMergePDFs(string $id)
{
    try {
       
        $company = Frequisition::findOrFail($id); 
        $history = Requisitionhistory::where('frequisition_id', $company->id)->get();
        $department = Department::find($company->department);
        $user = User::find($company->userId);
        $formFields = FormField::where('companyId', Auth::user()->companyId)->get();

        // Normalize attributes
        $normalizedCompanyData = [];
        foreach ($company->getAttributes() as $key => $value) {
            $normalizedCompanyData[strtolower(trim($key))] = $value;
        }
          
       // dd($formFields,$normalizedCompanyData,$company);
        
        // Generate new PDF
        $pdf = Pdf::loadView('pdf.requisition', compact('company', 'formFields', 'normalizedCompanyData', 'user','department','history'));
        $newPDFPath = storage_path('app/public/new_report.pdf');
        $pdf->save($newPDFPath);

        // Get existing files
        $existingPDFs = Requisitionfile::where('requisitionId', '=', $id)->pluck('file')->toArray();

        $merger = new Merger();
        $merger->addFile($newPDFPath);

        foreach ($existingPDFs as $existingPDFPath) {
            $fullPath = storage_path('app/public/uploads/' . $existingPDFPath);
            $convertedExistingPDF = $this->convertPdfToVersion($fullPath); // might throw
            if (!$convertedExistingPDF) {
                 return back()->with('error', 'Non PDF found in the documents!.');
            }
            $merger->addFile($convertedExistingPDF);
        }

        // Merge and output
        $mergedPdf = $merger->merge();
        $consolidatedPath = storage_path('app/public/consolidated_report.pdf');
        file_put_contents($consolidatedPath, $mergedPdf);

        return response()->download($consolidatedPath);

    } catch (Exception $e) {

        Log::error('PDF generation/merging error: ' . $e->getMessage());

        return back()->with('error', 'Non PDF found in the documents!.');
    }
}

    
    /**
     * Convert PDF to version 1.4 using Ghostscript.
     *
     * @param string $pdfPath
     * @return string Path to the converted PDF.
     */
    private function convertPdfToVersion(string $pdfPath): ?string
    {
        // Define the path for the converted PDF
        $convertedPdfPath = pathinfo($pdfPath, PATHINFO_DIRNAME) . '/' . pathinfo($pdfPath, PATHINFO_FILENAME) . '_converted.pdf';
    
        // Ghostscript command
        $command = "gs -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dNOPAUSE -dBATCH -sOutputFile={$convertedPdfPath} {$pdfPath}";
    
        // Execute the command
        $output = [];
        $returnVar = 0;
        exec($command, $output, $returnVar);

       // dd($returnVar);
    
        if ($returnVar !== 0) {
            // Handle the error (you may want to log this or throw an exception)
        session()->flash('pdf_conversion_error', 'PDF conversion failed for file: ' . basename($pdfPath));
        return null;
        }
    
        return $convertedPdfPath;
    }



public function downloadrequisitions(Request $request)
{
    try {
        $requisitionIds = $request->input('requisition_ids');
        $consolidatedPDFs = [];

        foreach ($requisitionIds as $id) {
            // Fetch requisition data
            $company = Frequisition::findOrFail($id);
            $user = User::find($company->userId);
            $history = Requisitionhistory::where('frequisition_id', $company->id)->get();
            $department = Department::find($company->department);
            $formFields = FormField::where('companyId', Auth::user()->companyId)->get();

            $normalizedCompanyData = [];
            foreach ($company->getAttributes() as $key => $value) {
                $normalizedCompanyData[strtolower(trim($key))] = $value;
            }

            // Generate individual PDF
            $pdf = Pdf::loadView('pdf.requisition', compact('company', 'user', 'history', 'normalizedCompanyData', 'department', 'formFields'));
            $newPDFPath = storage_path("app/public/new_report_{$id}.pdf");
            $pdf->save($newPDFPath);

            // Merge with existing uploaded files
            $existingPDFs = Requisitionfile::where('requisitionId', $id)->pluck('file')->toArray();
            $merger = new Merger();
            $merger->addFile($newPDFPath);

            foreach ($existingPDFs as $existingPDFPath) {
                $fullPath = storage_path('app/public/uploads/' . $existingPDFPath);
                $convertedExistingPDF = $this->convertPdfToVersion($fullPath); // may throw exception
                  if (!$convertedExistingPDF) {
                 return back()->with('error', 'Non PDF found in the documents!.');
            }
                $merger->addFile($convertedExistingPDF);
            }

            $mergedPdf = $merger->merge();
            $consolidatedPDFPath = storage_path("app/public/consolidated_report_{$id}.pdf");
            file_put_contents($consolidatedPDFPath, $mergedPdf);

            $consolidatedPDFs[] = $consolidatedPDFPath;
        }

        // Create zip archive
        $zipFileName = 'consolidated_requisitions.zip';
        $zipPath = storage_path('app/public/' . $zipFileName);

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
            foreach ($consolidatedPDFs as $pdfPath) {
                $zip->addFile($pdfPath, basename($pdfPath));
            }
            $zip->close();
        } else {
            throw new Exception('Failed to create ZIP file.');
        }

        return response()->download($zipPath)->deleteFileAfterSend(true);

    } catch (Exception $e) {
        Log::error('Download requisitions error: ' . $e->getMessage());
        return back()->with('error', 'Non PDF documents found.');
    }
}






public function downloadpurchaseorder(Request $request)
{
    try {
        $requisitionIds = $request->input('requisition_ids');
        $consolidatedPDFs = [];

        foreach ($requisitionIds as $id) {
            // Fetch requisition data
            $company = Fpurchaseorder::findOrFail($id);
            $user = User::find($company->userId);
            $history = Requisitionhistory::where('frequisition_id', $company->frequisition_id)->get();
            $department = Department::find($company->department);
           // dd($department);
           $formFields = FormField::where('companyId', Auth::user()->companyId)
    ->where('name', '!=', 'department')
    ->orwhere('name','!=', 'Department')
   -> where('companyId', Auth::user()->companyId)
    ->get();
     //   dd($formFields);
            $normalizedCompanyData = [];
            foreach ($company->getAttributes() as $key => $value) {
                $normalizedCompanyData[strtolower(trim($key))] = $value;
            }

            // Generate individual PDF
            $pdf = Pdf::loadView('pdf.requisition', compact('company', 'user', 'history', 'normalizedCompanyData', 'department', 'formFields'));
            $newPDFPath = storage_path("app/public/new_report_{$id}.pdf");
            $pdf->save($newPDFPath);

            // Merge with existing uploaded files
            $existingPDFs = [];
          //  dd($existingPDFs,$id);
            $merger = new Merger();
            $merger->addFile($newPDFPath);

            foreach ($existingPDFs as $existingPDFPath) {
                $fullPath = storage_path('app/public/uploads/' . $existingPDFPath);
                $convertedExistingPDF = $this->convertPdfToVersion($fullPath); // may throw exception
                  if (!$convertedExistingPDF) {
                 return back()->with('error', 'Non PDF found in the documents!.');
            }
                $merger->addFile($convertedExistingPDF);
            }

            $mergedPdf = $merger->merge();
            $consolidatedPDFPath = storage_path("app/public/consolidated_report_{$id}.pdf");
            file_put_contents($consolidatedPDFPath, $mergedPdf);

            $consolidatedPDFs[] = $consolidatedPDFPath;
        }

        // Create zip archive
        $zipFileName = 'consolidated_requisitions.zip';
        $zipPath = storage_path('app/public/' . $zipFileName);

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
            foreach ($consolidatedPDFs as $pdfPath) {
                $zip->addFile($pdfPath, basename($pdfPath));
            }
            $zip->close();
        } else {
            throw new Exception('Failed to create ZIP file.');
        }

        return response()->download($zipPath)->deleteFileAfterSend(true);

    } catch (Exception $e) {
        Log::error('Download purchaseorders error: ' . $e->getMessage());
        return back()->with('error', 'Non PDF documents found.');
    }
}
    
    



    private function approvalRequestEmail(Frequisition|Fpurchaseorder $record): SendSampleEmail
    {
        $requisition = $record;
        if ($record instanceof Fpurchaseorder) {
            $requisition = Frequisition::where('companyId', $record->companyId)
                ->find($record->frequisition_id)
                ?? Frequisition::where('companyId', $record->companyId)
                    ->where('requisitionNumber', $record->requisitionNumber)
                    ->first()
                ?? $record;
        }

        $department = Department::where('companyId', $requisition->companyId)
            ->find($requisition->department);
        $requester = User::find($requisition->userId);
        $createdAt = $requisition->created_at?->copy()
            ->timezone(config('app.timezone'))
            ->format('d M Y, H:i T');

        return new SendSampleEmail(
            $requisition->requisitionNumber,
            $department?->name ?? 'Not available',
            $requester?->name ?? 'Not available',
            $createdAt ?? 'Not available'
        );
    }

    private function departmentNotificationsEnabled($departmentId): bool
    {
        $department = Department::find($departmentId);

        return $department && (int) $department->notifications === 1;
    }

    private function queueDepartmentNotificationToUser($user, $departmentId, $mailable): void
    {
        if (!$this->departmentNotificationsEnabled($departmentId)) {
            return;
        }

        if (!$user || empty($user->email)) {
            return;
        }

        Mail::to($user->email)->queue($mailable);
    }

    private function queueDepartmentNotificationToUserId($userId, $departmentId, $mailable): void
    {
        $this->queueDepartmentNotificationToUser(User::find($userId), $departmentId, $mailable);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function void(string $id)
    {
       
        $requisition = Frequisition::where('id', $id)->update([

            'isActive' => 0,
            'status' => 6,
        ]);

        $requisitionHistory = RequisitionHistory::create([
            'frequisition_id' => $id,
            'amount' => 0, // Assuming amount is not relevant for voiding
            'companyId' => Auth::user()->companyId,
            'userId' => Auth::user()->id,
            'status' => 1,
            'approvallevel' => 0, // Assuming no approval level for voiding
            'approvedby' => Auth::user()->userrole,
            'isActive' => 1,
            'action' => "Purchase Requisition Voided",
            'doneby' => Auth::user()->name
        ]);

        if ($requisition && $requisitionHistory) {
          //  return redirect()->route('procurement.myrequisition')->with('success', 'Requisition voided successfully!');
              return back()->with('success', 'Requisition voided successfully!');
        } else {
            return back()->with('error', 'Failed to void requisition!');
        }
    }


     public function removeDocument(string $id)
    {
       
        $requisition = FrequisitionVendor::where('id', $id)->delete();


        if ($requisition) {
          //  return redirect()->route('procurement.myrequisition')->with('success', 'Requisition voided successfully!');
              return back()->with('success', 'Document removed successfully!');
        } else {
            return back()->with('error', 'Failed to remove document!');
        }
    }
}
